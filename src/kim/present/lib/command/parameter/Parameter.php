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

namespace kim\present\lib\command\parameter;

use kim\present\lib\command\BaseCommand;
use kim\present\lib\command\enum\Enum;
use kim\present\lib\command\overload\Overload;
use kim\present\lib\command\traits\LabelHolderTrait;
use pocketmine\command\CommandSender;
use pocketmine\network\mcpe\protocol\types\command\CommandParameter;
use pocketmine\network\mcpe\protocol\types\command\CommandSoftEnum;
use function explode;

/**
 * One parameter of an overload: how the arguments are parsed, and how the client is told about it.
 *
 * Parameter objects are templates: {@link Overload::getParameters()} gives a prepared clone of each.
 */
abstract class Parameter{
    use LabelHolderTrait;

    protected ?Overload $overload = null;

    /** @var int how many arguments (words) the parameter takes */
    protected int $length = 1;

    protected mixed $default = null;

    protected ?string $postfix = null;

    /** @var string|null the name shown in the usage instead of the internal one (a literal or a translation key) */
    protected ?string $displayName = null;

    protected int $flags = 0;

    public function __construct(
        protected string $name,
        protected bool $optional = false,
        public ?Enum $enum = null,
        ?Overload $overload = null
    ){
        $this->overload = $overload;
        $this->setLabel($name);
    }

    public function getOverload() : ?Overload{
        return $this->overload;
    }

    public function setOverload(Overload $overload) : static{
        $this->overload = $overload;
        return $this;
    }

    public function getBaseCommand() : ?BaseCommand{
        return $this->overload?->getBaseCommand();
    }

    /** @param array<int, string|int|float> $params */
    public function sendMessage(CommandSender $sender, string $str, array $params = []) : void{
        $this->getBaseCommand()?->sendMessage($sender, $str, $params);
    }

    public function getName() : string{
        return $this->name;
    }

    public function setName(string $name) : static{
        $this->name = $name;
        return $this;
    }

    public function isOptional() : bool{
        return $this->optional;
    }

    public function setOptional(bool $optional) : static{
        $this->optional = $optional;
        return $this;
    }

    public function getFlags() : int{
        return $this->flags;
    }

    public function setFlags(int $flags) : static{
        $this->flags = $flags;
        return $this;
    }

    public function getEnum() : ?Enum{
        return $this->enum;
    }

    public function setEnum(?Enum $enum) : static{
        $this->enum = $enum;
        return $this;
    }

    /** The value of the parameter when it is optional and not given */
    public function getDefault() : mixed{
        return $this->default;
    }

    public function setDefault(mixed $default) : static{
        $this->default = $default;
        return $this;
    }

    public function getPostfix() : ?string{
        return $this->postfix;
    }

    public function setPostfix(?string $postfix) : static{
        $this->postfix = $postfix;
        return $this;
    }

    /** @return string|null the display name that is set: a literal or a translation key, null for the name of the parameter */
    public function getDisplayName() : ?string{
        return $this->displayName;
    }

    /**
     * Sets the name that the usage shows for the value (e.g. for the enum of an {@link defaults\EnumParameter}) instead of the
     * internal name, which stays unique in the packet for the client. It can be a translation key: when the translator of the
     * command knows the id for the sender, the translation is shown, otherwise the text itself.
     */
    public function setDisplayName(?string $displayName) : static{
        $this->displayName = $displayName;
        return $this;
    }

    /** The display name for the sender: the translation if the display name is a known key, the display name, or the translated name of the parameter */
    public function getTranslatedDisplayName(Overload $overload, ?CommandSender $sender = null) : string{
        if($this->displayName === null){
            return $this->getTranslatedName($overload, $sender);
        }
        return $overload->getBaseCommand()->findMessage($this->displayName, [], $sender) ?? $this->displayName;
    }

    public function getLength() : int{
        return $this->length;
    }

    public function setLength(int $length) : static{
        $this->length = $length;
        return $this;
    }

    /** @return string|null the id of the message sent when the argument is invalid, null to send nothing */
    public function getFailureMessage(CommandSender $sender, string $argument) : ?string{
        return "commands.generic.parameter.invalid";
    }

    public function toUsageString(Overload $overload, ?CommandSender $sender = null) : string{
        $name = $this->getTranslatedName($overload, $sender) . ": " . $this->getTypeName();
        return $this->isOptional() ? "[$name]" : "<$name>";
    }

    public function getTranslatedName(Overload $overload, ?CommandSender $sender = null) : string{
        return $overload->getBaseCommand()->findMessage($overload->getMessageId("parameter.{$this->getLabel()}"), [], $sender) ?? $this->getName();
    }

    /** Applies what depends on the overload and on the sender (the translated name, the enum, ...) */
    public function prepare(Overload $overload, ?CommandSender $sender = null) : static{
        return $this->setName($this->getTranslatedName($overload, $sender));
    }

    /** Whether the argument looks like a value of this parameter, without any side effect */
    public function valid(CommandSender $sender, string $argument) : bool{
        return true;
    }

    /**
     * Parses the argument, and tells the sender if it is invalid.
     *
     * @return mixed null if the argument is invalid
     */
    public function parse(CommandSender $sender, string $argument) : mixed{
        $result = $this->parseSilent($sender, $argument);
        if($result === null){
            $failureMessage = $this->getFailureMessage($sender, $argument);
            if($failureMessage !== null){
                $this->sendMessage($sender, $failureMessage, explode(" ", $argument));
            }
        }
        return $result;
    }

    /**
     * Parses the argument without telling anything to the sender.
     *
     * @return mixed null if the argument is invalid
     */
    public function parseSilent(CommandSender $sender, string $argument) : mixed{
        return $argument;
    }

    /** @return int one of the AvailableCommandsPacket::ARG_TYPE_* constants */
    abstract public function getType() : int;

    abstract public function getTypeName() : string;

    /** The protocol structure the client gets */
    public function toNetwork() : CommandParameter{
        if($this->enum !== null){
            $network = $this->enum->toNetwork();
            return $network instanceof CommandSoftEnum
                ? CommandParameter::softEnum($this->name, $network, $this->flags, $this->optional)
                : CommandParameter::enum($this->name, $network, $this->flags, $this->optional);
        }
        if($this->postfix !== null){
            return CommandParameter::postfixed($this->name, $this->postfix, $this->flags, $this->optional);
        }
        return CommandParameter::standard($this->name, $this->getType(), $this->flags, $this->optional);
    }
}
