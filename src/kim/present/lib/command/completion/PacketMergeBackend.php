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

use kim\present\lib\command\BaseCommand;
use kim\present\lib\command\enum\Enum;
use kim\present\lib\command\listener\AvailableCommandsListener;
use pocketmine\network\mcpe\protocol\UpdateSoftEnumPacket;
use pocketmine\plugin\Plugin;
use pocketmine\Server;

/**
 * The default backend: merges the overloads of the commands into the `AvailableCommandsPacket` the server sends
 * ({@link AvailableCommandsListener}), keeping what other plugins and libraries put there, and updates the dynamic
 * enums with `UpdateSoftEnumPacket`. It is always available.
 */
final class PacketMergeBackend implements CompletionBackend{
    private ?Plugin $owner = null;

    public function getName() : string{
        return "PacketMerge";
    }

    public function isAvailable() : bool{
        return true;
    }

    public function activate(Plugin $plugin) : void{
        //the listener belongs to the first plugin, and to the next one when that is disabled
        if($this->owner !== null && $this->owner->isEnabled()){
            return;
        }
        $this->owner = $plugin;
        AvailableCommandsListener::registerEvents($plugin);
    }

    public function register(BaseCommand $command) : void{
        //the packet is rewritten when it is sent, there is nothing to prepare
    }

    public function unregister(BaseCommand $command) : void{
    }

    public function refresh(BaseCommand $command) : void{
        foreach(Server::getInstance()->getOnlinePlayers() as $player){
            if($player->isConnected()){
                $player->getNetworkSession()->syncAvailableCommands();
            }
        }
    }

    public function onEnumUpdate(Enum $enum) : void{
        $packet = UpdateSoftEnumPacket::create($enum->getName(), $enum->getValues(), UpdateSoftEnumPacket::TYPE_SET);
        foreach(Server::getInstance()->getOnlinePlayers() as $player){
            if($player->isConnected()){
                $player->getNetworkSession()->sendDataPacket($packet);
            }
        }
    }
}
