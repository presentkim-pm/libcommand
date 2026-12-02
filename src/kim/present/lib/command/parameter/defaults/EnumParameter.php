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

namespace kim\present\lib\command\parameter\defaults;

use kim\present\lib\command\overload\Overload;
use kim\present\lib\command\parameter\Parameter;
use pocketmine\command\CommandSender;
use pocketmine\network\mcpe\protocol\AvailableCommandsPacket;
use function count;
use function strlen;
use function str_starts_with;
use function strcasecmp;
use function strtolower;

/** One of the values of an enum; the argument is the name of the value, the parsed result is the value */
class EnumParameter extends Parameter{
    /** @var bool whether the argument must be a whole name, otherwise the beginning of a name is enough */
    protected bool $exact = true;
    protected bool $caseSensitive = false;

    public function getType() : int{
        return AvailableCommandsPacket::ARG_TYPE_STRING;
    }

    public function getTypeName() : string{
        return "unknown";
    }

    public function toUsageString(Overload $overload, ?CommandSender $sender = null) : string{
        if($this->enum === null){
            return parent::toUsageString($overload, $sender);
        }
        if(count($this->enum->getValues()) === 1){
            return $this->enum->getValues()[0];
        }
        $name = $this->getTranslatedName($overload, $sender);
        $display = $this->getTranslatedDisplayName($overload, $sender);
        if($display !== $name){
            $name .= ": " . $display;
        }
        return $this->isOptional() ? "[$name]" : "<$name>";
    }

    public function parseSilent(CommandSender $sender, string $argument) : mixed{
        if($this->enum === null){
            return null;
        }

        $found = null;
        $minDiff = PHP_INT_MAX;
        $length = strlen($argument);
        foreach($this->enum->getAll() as $name => $value){
            $name = (string) $name;
            if($this->isExact()){
                if($this->caseSensitive ? $argument === $name : strcasecmp($argument, $name) === 0){
                    return $value;
                }
                continue;
            }

            //the shortest name that starts with the argument wins
            $startsWith = $this->caseSensitive
                ? str_starts_with($name, $argument)
                : str_starts_with(strtolower($name), strtolower($argument));
            if($startsWith && ($diff = strlen($name) - $length) < $minDiff){
                $found = $value;
                if($diff === 0){
                    break;
                }
                $minDiff = $diff;
            }
        }
        return $found;
    }

    public function isExact() : bool{
        return $this->exact;
    }

    public function setExact(bool $exact) : static{
        $this->exact = $exact;
        return $this;
    }

    public function isCaseSensitive() : bool{
        return $this->caseSensitive;
    }

    public function setCaseSensitive(bool $caseSensitive) : static{
        $this->caseSensitive = $caseSensitive;
        return $this;
    }
}
