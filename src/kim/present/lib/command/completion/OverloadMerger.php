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

namespace kim\present\lib\command\completion;

use pocketmine\network\mcpe\protocol\AvailableCommandsPacket;
use pocketmine\network\mcpe\protocol\serializer\DisassembledAvailableCommandsData;
use pocketmine\network\mcpe\protocol\types\command\CommandData;
use pocketmine\network\mcpe\protocol\types\command\CommandHardEnum;
use pocketmine\network\mcpe\protocol\types\command\CommandOverload;
use pocketmine\network\mcpe\protocol\types\command\CommandParameter;
use pocketmine\network\mcpe\protocol\types\command\CommandSoftEnum;
use pocketmine\network\mcpe\protocol\types\command\ConstrainedEnumValue;
use function array_filter;
use function array_map;
use function array_values;
use function count;
use function implode;
use function md5;
use function spl_object_id;
use function substr;

/**
 * Adds the overloads of the library to the commands of an `AvailableCommandsPacket` without overwriting what is there,
 * as another plugin or library (one that rewrote the packet earlier, or a copy of this library shaded into another
 * plugin) may have put its own overloads.
 *
 * - The placeholder overload of the server (one optional raw text named "args") is dropped, every other overload is kept.
 * - An overload that is structurally identical to an existing one (the same parameters: name, type, flags, optional flag,
 *   postfix, and enum name with values) is not added again, so merging twice, or in any order, gives the same overloads.
 * - A hard enum whose name is used by a different enum (other values) in the packet is renamed (`name#<hash of the values>`),
 *   because the client identifies the enums by their name. A soft enum is not renamed, its name is the key the updates of its
 *   values are sent with, so the names of the soft enums must be unique among the plugins.
 *
 * Use one merger for one packet.
 */
final class OverloadMerger{
    /** @var array<string, CommandHardEnum> */
    private array $hardEnums = [];

    /** @var array<string, CommandSoftEnum> */
    private array $softEnums = [];

    /** @var array<int, CommandHardEnum|CommandSoftEnum> spl_object_id of the enum of the library => the enum to use */
    private array $resolved = [];

    public function __construct(DisassembledAvailableCommandsData $data){
        foreach($data->commandData as $commandData){
            if($commandData->aliases !== null){
                $this->index($commandData->aliases);
            }
            foreach($commandData->overloads as $overload){
                foreach($overload->getParameters() as $parameter){
                    if($parameter->enum !== null){
                        $this->index($parameter->enum);
                    }
                }
            }
        }
        foreach($data->unusedHardEnums as $enum){
            $this->index($enum);
        }
        foreach($data->unusedSoftEnums as $enum){
            $this->index($enum);
        }
    }

    /**
     * @param CommandOverload[] $overloads the overloads of the library for the command
     *
     * @return bool whether the overloads of the command are changed
     */
    public function merge(CommandData $commandData, array $overloads) : bool{
        $existing = $commandData->overloads;
        $merged = array_values(array_filter($existing, static fn(CommandOverload $overload) : bool => !self::isPlaceholder($overload)));
        $changed = count($merged) !== count($existing);

        foreach($overloads as $overload){
            $overload = $this->resolve($overload);
            foreach($merged as $other){
                if(self::equals($other, $overload)){
                    continue 2;
                }
            }
            $merged[] = $overload;
            $changed = true;
        }

        if(count($merged) === 0){
            return false; //never leave the command without overloads: the client rejects it
        }
        if($changed){
            $commandData->overloads = $merged;
        }
        return $changed;
    }

    /** The overload the server sends for every command: one optional raw text named "args" */
    public static function isPlaceholder(CommandOverload $overload) : bool{
        $parameters = $overload->getParameters();
        if($overload->isChaining() || count($parameters) !== 1){
            return false;
        }
        $parameter = $parameters[0];
        return $parameter->paramName === "args"
            && $parameter->paramType === AvailableCommandsPacket::ARG_TYPE_RAWTEXT
            && $parameter->flags === 0
            && $parameter->isOptional
            && $parameter->enum === null
            && $parameter->postfix === null;
    }

    public static function equals(CommandOverload $a, CommandOverload $b) : bool{
        $parametersA = $a->getParameters();
        $parametersB = $b->getParameters();
        if($a->isChaining() !== $b->isChaining() || count($parametersA) !== count($parametersB)){
            return false;
        }
        foreach($parametersA as $i => $parameter){
            if(!self::parameterEquals($parameter, $parametersB[$i])){
                return false;
            }
        }
        return true;
    }

    private static function parameterEquals(CommandParameter $a, CommandParameter $b) : bool{
        return $a->paramName === $b->paramName
            && $a->paramType === $b->paramType
            && $a->flags === $b->flags
            && $a->isOptional === $b->isOptional
            && $a->postfix === $b->postfix
            && self::enumEquals($a->enum, $b->enum);
    }

    private static function enumEquals(CommandHardEnum|CommandSoftEnum|null $a, CommandHardEnum|CommandSoftEnum|null $b) : bool{
        if($a === null || $b === null){
            return $a === $b;
        }
        if($a instanceof CommandSoftEnum || $b instanceof CommandSoftEnum){
            //the values of a soft enum change at runtime, so only the name identifies it
            return $a instanceof CommandSoftEnum && $b instanceof CommandSoftEnum && $a->getName() === $b->getName();
        }
        return $a->getName() === $b->getName() && self::valuesOf($a) === self::valuesOf($b);
    }

    /** @return string[] */
    private static function valuesOf(CommandHardEnum|CommandSoftEnum $enum) : array{
        return array_map(
            static fn(string|ConstrainedEnumValue $value) : string => $value instanceof ConstrainedEnumValue ? $value->getValue() : $value,
            $enum->getValues()
        );
    }

    private function index(CommandHardEnum|CommandSoftEnum $enum) : void{
        if($enum instanceof CommandSoftEnum){
            $this->softEnums[$enum->getName()] ??= $enum;
        }else{
            $this->hardEnums[$enum->getName()] ??= $enum;
        }
    }

    private function resolve(CommandOverload $overload) : CommandOverload{
        $changed = false;
        $parameters = [];
        foreach($overload->getParameters() as $parameter){
            if($parameter->enum !== null){
                $enum = $this->resolveEnum($parameter->enum);
                if($enum !== $parameter->enum){
                    $parameter = CommandParameter::allFields(
                        $parameter->paramName,
                        $parameter->paramType,
                        $parameter->isOptional,
                        $parameter->flags,
                        $enum,
                        $parameter->postfix
                    );
                    $changed = true;
                }
            }
            $parameters[] = $parameter;
        }
        return $changed ? new CommandOverload($overload->isChaining(), $parameters) : $overload;
    }

    private function resolveEnum(CommandHardEnum|CommandSoftEnum $enum) : CommandHardEnum|CommandSoftEnum{
        return $this->resolved[spl_object_id($enum)] ??= $enum instanceof CommandSoftEnum
            ? $this->resolveSoftEnum($enum)
            : $this->resolveHardEnum($enum);
    }

    private function resolveSoftEnum(CommandSoftEnum $enum) : CommandSoftEnum{
        $existing = $this->softEnums[$enum->getName()] ?? null;
        if($existing !== null && $existing->getValues() === $enum->getValues()){
            return $existing; //one object, so the packet has the enum once
        }
        $this->softEnums[$enum->getName()] ??= $enum;
        return $enum;
    }

    private function resolveHardEnum(CommandHardEnum $enum) : CommandHardEnum{
        $name = $enum->getName();
        $existing = $this->hardEnums[$name] ?? null;
        if($existing === null && !isset($this->softEnums[$name])){
            $this->hardEnums[$name] = $enum;
            return $enum;
        }
        if($existing !== null && self::valuesOf($existing) === self::valuesOf($enum)){
            return $existing;
        }

        //the name is taken by another enum: the same values always give the same new name
        $renamed = $name . "#" . substr(md5(implode("\0", self::valuesOf($enum))), 0, 6);
        return $this->hardEnums[$renamed] ??= new CommandHardEnum($renamed, $enum->getValues());
    }
}
