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

use pocketmine\plugin\Plugin;
use pocketmine\utils\Config;

/** The `command.yml` file of the plugin data folder */
class CommandConfig extends Config{
    /** @var CommandConfigData[] label => data */
    protected array $dataMap;

    /** @throws CommandConfigException */
    public function __construct(protected Plugin $owningPlugin){
        parent::__construct($owningPlugin->getDataFolder() . "command.yml", self::YAML);
        $this->dataMap = CommandConfigData::parse($this->getAll());
    }

    /** @return CommandConfigData[] label => data */
    public function getDataMap() : array{
        return $this->dataMap;
    }

    public function getData(string $label) : ?CommandConfigData{
        return $this->dataMap[$label] ?? null;
    }

    public function getOwningPlugin() : Plugin{
        return $this->owningPlugin;
    }
}
