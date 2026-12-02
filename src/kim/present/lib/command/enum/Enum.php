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

namespace kim\present\lib\command\enum;

use pocketmine\network\mcpe\protocol\types\command\CommandHardEnum;
use pocketmine\network\mcpe\protocol\types\command\CommandSoftEnum;
use function array_key_exists;
use function array_keys;
use function array_map;
use function str_contains;

/**
 * A named set of values (name => value) a parameter accepts, and that the client uses for autocompletion.
 *
 * - A *fixed* enum (e.g. `bool`) is sent as a hard enum, compiled into the command list.
 * - A *dynamic* enum (e.g. the online players) is sent as a soft enum, whose values can change at runtime; the change
 *   is delivered to the clients with the `onUpdate` closure given to the constructor.
 */
class Enum{
    public const BOOLEAN = "bool";
    public const PLAYERS = "target";
    public const PLAYERS_INCLUDE_OFFLINE = "allplayer";
    public const WORLDS = "worlds";

    /** @var array<string, mixed> */
    protected array $values = [];

    private CommandHardEnum|CommandSoftEnum|null $network = null;

    /**
     * @param array<string|int, mixed>|null $values name => value
     * @param \Closure(Enum) : void|null $onUpdate called when the values of a dynamic enum are changed
     */
    public function __construct(
        protected string $name,
        ?array $values = null,
        protected bool $dynamic = false,
        protected ?\Closure $onUpdate = null
    ){
        foreach($values ?? [] as $key => $value){
            $this->values[(string) $key] = $value;
        }
    }

    public function getName() : string{
        return $this->name;
    }

    public function isDynamic() : bool{
        return $this->dynamic;
    }

    /**
     * The values the client sees, the ones with a space are quoted.
     *
     * @return list<string>
     */
    public function getValues() : array{
        return array_values(array_map(
            static fn(string $name) : string => str_contains($name, " ") ? "\"$name\"" : $name,
            array_keys($this->values)
        ));
    }

    /** @return array<string, mixed> name => value */
    public function getAll() : array{
        return $this->values;
    }

    /** @param array<string|int, mixed> $values name => value */
    public function setAll(array $values) : Enum{
        $this->values = [];
        foreach($values as $name => $value){
            $this->values[(string) $name] = $value;
        }
        $this->onUpdate();
        return $this;
    }

    public function has(string $name) : bool{
        return array_key_exists($name, $this->values);
    }

    public function get(string $name) : mixed{
        return $this->values[$name] ?? null;
    }

    public function set(string $name, mixed $value) : Enum{
        if(!array_key_exists($name, $this->values) || $this->values[$name] !== $value){
            $this->values[$name] = $value;
            $this->onUpdate();
        }
        return $this;
    }

    public function remove(string $name) : Enum{
        if(array_key_exists($name, $this->values)){
            unset($this->values[$name]);
            $this->onUpdate();
        }
        return $this;
    }

    /**
     * The protocol structure of this enum. The same object is returned until the values change, so that the packet
     * assembler sends an enum used by several parameters once.
     */
    public function toNetwork() : CommandHardEnum|CommandSoftEnum{
        return $this->network ??= $this->dynamic
            ? new CommandSoftEnum($this->name, $this->getValues())
            : new CommandHardEnum($this->name, $this->getValues());
    }

    protected function onUpdate() : void{
        $this->network = null;
        if($this->dynamic && $this->onUpdate !== null){
            ($this->onUpdate)($this);
        }
    }
}
