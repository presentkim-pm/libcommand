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

namespace kim\present\lib\command\config;

use pocketmine\permission\PermissionParser;
use pocketmine\permission\PermissionParserException;
use function gettype;
use function is_array;
use function is_bool;
use function is_string;

/** The configuration of a command (or of a subcommand) read from `command.yml` */
class CommandConfigData{
    protected string $name;

    /** One of the {@link PermissionParser}::DEFAULT_* values */
    protected string $permission = PermissionParser::DEFAULT_OP;

    /** @var list<string> */
    protected array $aliases = [];

    /** @var CommandConfigData[] */
    protected array $children = [];

    /**
     * @param array<mixed> $configData
     *
     * @throws CommandConfigException
     */
    public function __construct(
        protected string $label,
        array $configData
    ){
        if(!isset($configData["name"])){
            throw new CommandConfigException("Command configuration must have \"name\" string");
        }
        if(!is_string($configData["name"])){
            throw new CommandConfigException("\"name\" data is must be string, " . gettype($configData["name"]) . " given");
        }
        $this->name = $configData["name"];

        if(isset($configData["permission"])){
            try{
                $permission = $configData["permission"];
                if(!is_string($permission) && !is_bool($permission)){
                    throw new PermissionParserException("must be string or boolean, " . gettype($permission) . " given");
                }
                $this->permission = PermissionParser::defaultFromString($permission);
            }catch(PermissionParserException $e){
                throw new CommandConfigException("Invalid permission default of \"$label\": " . $e->getMessage(), 0, $e);
            }
        }

        if(isset($configData["aliases"])){
            if(!is_array($configData["aliases"])){
                throw new CommandConfigException("\"aliases\" is must be array, " . gettype($configData["aliases"]) . " given");
            }
            foreach($configData["aliases"] as $alias){
                if(!is_string($alias)){
                    throw new CommandConfigException("\"aliases\" data is must be string, " . gettype($alias) . " given");
                }
                $this->aliases[] = $alias;
            }
        }

        if(isset($configData["children"])){
            if(!is_array($configData["children"])){
                throw new CommandConfigException("\"children\" is must be array, " . gettype($configData["children"]) . " given");
            }
            $this->children = self::parse($configData["children"]);
        }
    }

    public function getLabel() : string{
        return $this->label;
    }

    public function getName() : string{
        return $this->name;
    }

    /** @return string one of the {@link PermissionParser}::DEFAULT_* values */
    public function getPermission() : string{
        return $this->permission;
    }

    /** @return list<string> */
    public function getAliases() : array{
        return $this->aliases;
    }

    /** @return CommandConfigData[] label => data */
    public function getChildren() : array{
        return $this->children;
    }

    public function getChild(string $label) : ?CommandConfigData{
        return $this->children[$label] ?? null;
    }

    /**
     * @param array<mixed> $dataMap label => config data
     *
     * @return CommandConfigData[] label => data
     * @throws CommandConfigException
     */
    public static function parse(array $dataMap) : array{
        $result = [];
        foreach($dataMap as $label => $dataConfig){
            if(!is_array($dataConfig)){
                throw new CommandConfigException("data is must be array, " . gettype($dataConfig) . " given");
            }
            $data = new CommandConfigData((string) $label, $dataConfig);
            $result[$data->getLabel()] = $data;
        }
        return $result;
    }
}
