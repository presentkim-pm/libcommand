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
use kim\present\lib\command\parameter\additions\ConstParameter;
use kim\present\lib\command\parameter\Parameter;
use kim\present\lib\command\traits\LabelHolderTrait;
use kim\present\lib\command\traits\NameHolderTrait;
use pocketmine\command\CommandSender;
use pocketmine\network\mcpe\protocol\types\command\CommandOverload;
use function array_shift;
use function array_slice;
use function strcasecmp;
use function trim;

/**
 * An overload that starts with a word (a subcommand): `/command <name> <parameters...>`.
 *
 * The name and the aliases come from the `children` of the command configuration, the label (the key there) is what
 * the messages and the permission are made from: `commands.<command>.<label>.*` and `<command permission>.<label>`.
 */
class NamedOverload extends Overload{
    use LabelHolderTrait, NameHolderTrait;

    /** @var string[] */
    private array $aliases = [];

    public function __construct(BaseCommand $baseCommand, string $name){
        parent::__construct($baseCommand);
        $this->setLabel($name);
        $this->setName($name);
    }

    public function getMessageId(string $str) : string{
        return "commands.{$this->baseCommand->getCommandLabel()}.{$this->getLabel()}.$str";
    }

    /** @return string[] */
    public function getAliases() : array{
        return $this->aliases;
    }

    /** @param string[] $aliases */
    public function setAliases(array $aliases) : static{
        $this->aliases = $aliases;
        return $this;
    }

    public function getPermission() : string{
        return $this->baseCommand->getPermission() . "." . $this->getLabel();
    }

    public function addParameter(Parameter $parameter) : static{
        parent::addParameter($parameter);
        $childData = $this->getBaseCommand()->getConfigData()->getChild($this->getLabel())?->getChild($parameter->getLabel());
        if($childData !== null){
            $parameter->setName($childData->getName());
        }
        return $this;
    }

    public function toUsageString(?CommandSender $sender = null) : string{
        return trim($this->getTranslatedName($sender) . " " . parent::toUsageString($sender));
    }

    public function getTranslatedName(?CommandSender $sender = null) : string{
        return $this->getBaseCommand()->findMessage($this->getMessageId("name"), [], $sender) ?? $this->getName();
    }

    /** The parameter of the word of this overload, which is shown to the client (with the aliases) */
    public function getNameParameter(?CommandSender $sender = null) : ConstParameter{
        return (new ConstParameter($this->getTranslatedName($sender), $this->aliases))->setOverload($this);
    }

    public function testName(?string $name) : bool{
        if($name === null){
            return false;
        }
        if(strcasecmp($this->getName(), $name) === 0 || strcasecmp($this->getTranslatedName(), $name) === 0){
            return true;
        }
        foreach($this->aliases as $alias){
            if(strcasecmp($alias, $name) === 0){
                return true;
            }
        }
        return false;
    }

    /** @param string[] $args */
    public function valid(CommandSender $sender, array $args) : bool{
        return $this->testName($args[0] ?? null);
    }

    public function parse(CommandSender $sender, array $args, bool $silent = false) : array|int{
        if(!$this->testName($args[0] ?? null)){
            return self::ERROR_NAME_MISMATCH;
        }
        array_shift($args);
        return parent::parse($sender, $args, $silent);
    }

    public function locateInvalid(CommandSender $sender, array $args) : ?array{
        $position = parent::locateInvalid($sender, array_slice($args, 1));
        return $position === null ? null : [$position[0] + 1, $position[1]]; //the name is the first word
    }

    public function toNetwork(?CommandSender $sender = null) : CommandOverload{
        return $this->toNetworkOverload([$this->getNameParameter($sender)->prepare($this, $sender), ...$this->getParameters($sender)]);
    }
}
