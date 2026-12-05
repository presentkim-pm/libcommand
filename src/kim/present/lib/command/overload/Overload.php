<?php

/*
 *
 *  ____                           _   _  ___
 * |  _ \ _ __ ___  ___  ___ _ __ | |_| |/ (_)_ __ ___
 * | |_) | '__/ _ \/ __|/ _ \ '_ \| __| ' /| | '_ ` _ \
 * |  __/| | |  __/\__ \  __/ | | | |_| . \| | | | | | |
 * |_|   |_|  \___||___/\___|_| |_|\__|_|\_\_|_| |_| |_|
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the MIT License. see <https://opensource.org/licenses/MIT>.
 *
 * @author  PresentKim (debe3721@gmail.com)
 * @link    https://github.com/PresentKim
 * @license https://opensource.org/licenses/MIT MIT License
 *
 *   (\ /)
 *  ( . .) ♥
 *  c(")(")
 */

declare(strict_types=1);

namespace kim\present\lib\command\overload;

use kim\present\lib\command\BaseCommand;
use kim\present\lib\command\constraint\Constraint;
use kim\present\lib\command\handler\ClosureCommandHandler;
use kim\present\lib\command\handler\ICommandHandler;
use kim\present\lib\command\parameter\Parameter;
use pocketmine\command\CommandSender;
use pocketmine\network\mcpe\protocol\types\command\CommandOverload;
use function array_map;
use function array_slice;
use function count;
use function implode;

/**
 * One way to call a command: a list of parameters and the handler that receives the parsed arguments.
 */
class Overload{
    public const ERROR_NAME_MISMATCH = -1;
    public const ERROR_PARAMETER_INSUFFICIENT = -2;
    public const ERROR_PARAMETER_INVALID = -3;
    public const ERROR_PERMISSION_DENIED = -4;
    public const ERROR_CONSTRAINT_VIOLATION = -5;
    /** More arguments than the parameters take: the words left over belong to another overload */
    public const ERROR_PARAMETER_TOO_MANY = -6;

    /** @var Constraint[] */
    protected array $constraints = [];

    /** @var Parameter[] */
    protected array $parameters = [];

    /** @var int how many arguments are required */
    protected int $requireLength = 0;

    protected ?ICommandHandler $handler = null;

    public function __construct(protected BaseCommand $baseCommand){
    }

    public function getBaseCommand() : BaseCommand{
        return $this->baseCommand;
    }

    /** @param array<int, string|int|float> $params */
    public function sendMessage(CommandSender $sender, string $str, array $params = []) : void{
        $this->getBaseCommand()->sendMessage($sender, $this->getMessageId($str), $params);
    }

    /** @param array<int, string|int|float> $params */
    public function getMessage(CommandSender $sender, string $str, array $params = []) : string{
        return $this->getBaseCommand()->getMessage($this->getMessageId($str), $params, $sender);
    }

    /**
     * The description of the overload for the sender, null if the translator does not know it. For a subcommand it is
     * `commands.<label>.<subcommand>.description`.
     */
    public function getDescription(?CommandSender $sender = null) : ?string{
        return $this->getBaseCommand()->findMessage($this->getMessageId("description"), [], $sender);
    }

    public function getMessageId(string $str) : string{
        return "commands.{$this->baseCommand->getCommandLabel()}.$str";
    }

    public function getPermission() : string{
        return $this->baseCommand->getPermission();
    }

    public function testPermission(CommandSender $sender) : bool{
        return $this->getPermission() === "" || $sender->hasPermission($this->getPermission());
    }

    /** @return Constraint[] */
    public function getConstraints() : array{
        return $this->constraints;
    }

    public function addConstraint(Constraint $constraint) : static{
        $this->constraints[] = $constraint;
        return $this;
    }

    /**
     * The parameters prepared for the sender (translated names, ...)
     *
     * @return Parameter[]
     */
    public function getParameters(?CommandSender $sender = null) : array{
        return array_map(
            fn(Parameter $parameter) : Parameter => (clone $parameter)->prepare($this, $sender),
            $this->parameters
        );
    }

    /** @throws \InvalidArgumentException if the parameter cannot follow the parameters before it */
    public function addParameter(Parameter $parameter) : static{
        $before = $this->parameters[count($this->parameters) - 1] ?? null;
        if($before !== null){
            if($before->getLength() === PHP_INT_MAX){
                throw new \InvalidArgumentException("You can't register parameter after infinite-length parameter");
            }
            if($before->isOptional() && !$parameter->isOptional()){
                throw new \InvalidArgumentException("You can't register not-optional parameter after optional parameter");
            }
            foreach($this->parameters as $oldParam){
                if($oldParam->getLabel() === $parameter->getLabel()){
                    throw new \InvalidArgumentException("You can't register multiple parameters with the same name");
                }
            }
        }

        $parameter->setOverload($this);
        $this->parameters[] = $parameter;
        if(!$parameter->isOptional()){
            //a text parameter needs at least one word
            $this->requireLength += $parameter->getLength() === PHP_INT_MAX ? 1 : $parameter->getLength();
        }
        return $this;
    }

    /** @deprecated misspelled, use {@link addParameter()} */
    public function addParamater(Parameter $parameter) : static{
        return $this->addParameter($parameter);
    }

    public function getRequireLength() : int{
        return $this->requireLength;
    }

    public function getHandler() : ?ICommandHandler{
        return $this->handler;
    }

    /** @param ICommandHandler|\Closure(CommandSender, array<int|string, mixed>, Overload) : bool|null $handler */
    public function setHandler(ICommandHandler|\Closure|null $handler) : static{
        $this->handler = $handler instanceof \Closure ? new ClosureCommandHandler($handler) : $handler;
        return $this;
    }

    public function toUsageString(?CommandSender $sender = null) : string{
        return implode(" ", array_map(
            fn(Parameter $parameter) : string => $parameter->toUsageString($this, $sender),
            $this->parameters
        ));
    }

    /**
     * Whether there are enough arguments to try this overload
     *
     * @param string[] $args
     */
    public function valid(CommandSender $sender, array $args) : bool{
        return count($args) >= $this->getRequireLength();
    }

    /**
     * Checks the constraints and the permission, then parses the arguments.
     *
     * @param string[] $args
     * @param bool $silent whether the failure of a parameter is not told to the sender
     *
     * @return array<int|string, mixed>|int the parsed arguments (parameter label => value, and also argument offset =>
     *                                      value), or one of the ERROR_* constants
     */
    public function parse(CommandSender $sender, array $args, bool $silent = false) : array|int{
        $baseCommand = $this->getBaseCommand();
        foreach($this->constraints as $constraint){
            if(!$constraint->test($sender, $baseCommand, $args)){
                $constraint->onFailure($sender, $baseCommand, $args);
                return self::ERROR_CONSTRAINT_VIOLATION;
            }
        }
        if(!$this->testPermission($sender)){
            return self::ERROR_PERMISSION_DENIED;
        }
        return $this->parseArguments($sender, $args, $silent);
    }

    /**
     * @param string[] $args
     *
     * @return array<int|string, mixed>|int
     */
    protected function parseArguments(CommandSender $sender, array $args, bool $silent) : array|int{
        return $this->walkArguments($sender, $args, $silent, $position);
    }

    /**
     * Finds the argument the parsing fails at.
     *
     * @param string[] $args
     *
     * @return array{int, int}|null [index of the first word of the invalid argument, how many words it has], null if no
     *                              argument is invalid (the arguments fit, or there are not enough of them)
     */
    public function locateInvalid(CommandSender $sender, array $args) : ?array{
        $this->walkArguments($sender, $args, true, $position);
        return $position;
    }

    /**
     * @param string[] $args
     * @param array{int, int}|null $position set to the position of the invalid argument, see {@link locateInvalid()}
     *
     * @return array<int|string, mixed>|int
     */
    private function walkArguments(CommandSender $sender, array $args, bool $silent, ?array &$position) : array|int{
        $position = null;
        $argsCount = count($args);
        if($argsCount < $this->getRequireLength()){
            return self::ERROR_PARAMETER_INSUFFICIENT;
        }

        $offset = 0;
        $results = [];
        foreach($this->getParameters($sender) as $parameter){
            if($offset >= $argsCount){
                if($parameter->isOptional()){
                    $results[$parameter->getLabel()] = $parameter->getDefault();
                    continue;
                }
                return self::ERROR_PARAMETER_INSUFFICIENT;
            }

            $length = $parameter->getLength();
            $words = array_slice($args, $offset, $length === PHP_INT_MAX ? null : $length);
            if(count($words) < $length && $length !== PHP_INT_MAX){
                return self::ERROR_PARAMETER_INSUFFICIENT;
            }
            $argument = implode(" ", $words);
            $result = $silent ? $parameter->parseSilent($sender, $argument) : $parameter->parse($sender, $argument);
            if($result === null){
                $position = [$offset, count($words)];
                return self::ERROR_PARAMETER_INVALID;
            }

            $results[$offset] ??= $result;
            $results[$parameter->getLabel()] = $result;
            $offset += $length === PHP_INT_MAX ? $argsCount : $length;
        }
        if($offset < $argsCount){
            $position = [$offset, $argsCount - $offset];
            return self::ERROR_PARAMETER_TOO_MANY;
        }
        return $results;
    }

    /** @param array<int|string, mixed> $args parameter label => value */
    public function onParse(CommandSender $sender, array $args) : bool{
        return $this->handler?->handle($sender, $args, $this) ?? false;
    }

    /**
     * The overload as the client gets it.
     *
     * @param Parameter[] $parameters the prepared parameters
     */
    protected function toNetworkOverload(array $parameters) : CommandOverload{
        return new CommandOverload(false, array_map(static fn(Parameter $parameter) => $parameter->toNetwork(), $parameters));
    }

    public function toNetwork(?CommandSender $sender = null) : CommandOverload{
        return $this->toNetworkOverload($this->getParameters($sender));
    }
}
