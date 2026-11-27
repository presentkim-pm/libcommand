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

use pocketmine\plugin\PluginBase;
use function copy;
use function file_exists;
use function preg_match;

/**
 * Loads `command.yml` of the plugin data folder, the default is copied from `resources/command/<server language>.yml`
 * (or from the first `resources/command/<lang>.yml`).
 *
 * @phpstan-require-extends PluginBase
 */
trait CommandConfigTrait{
    private ?CommandConfig $commandConfig = null;

    public function getCommandConfig() : CommandConfig{
        if($this->commandConfig === null){
            $this->loadCommandConfig();
        }
        return $this->commandConfig;
    }

    /** @throws CommandConfigException */
    public function loadCommandConfig() : void{
        if(!$this->saveDefaultCommandConfig()){
            throw new CommandConfigException("Default command configuration file not found");
        }
        $this->commandConfig = new CommandConfig($this);
    }

    /** @return bool false if there is no `command.yml` and no default for it */
    public function saveDefaultCommandConfig() : bool{
        $configFile = $this->getDataFolder() . "command.yml";
        if(file_exists($configFile)){
            return true;
        }

        $source = $this->getResourcePath("command/{$this->getServer()->getLanguage()->getLang()}.yml");
        if(!file_exists($source)){
            $source = null;
            foreach($this->getResources() as $filePath => $info){
                if(preg_match('/^command\/[a-zA-Z]{3}\.yml$/', (string) $filePath) === 1){
                    $source = $this->getResourcePath((string) $filePath);
                    break;
                }
            }
        }
        return $source !== null && copy($source, $configFile);
    }
}
