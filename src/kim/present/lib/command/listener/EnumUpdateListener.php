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

namespace kim\present\lib\command\listener;

use kim\present\lib\command\completion\CompletionRegistry;
use kim\present\lib\command\enum\Enum;
use kim\present\lib\command\enum\EnumFactory;
use pocketmine\event\Listener;
use pocketmine\event\player\PlayerJoinEvent;
use pocketmine\event\player\PlayerQuitEvent;
use pocketmine\event\world\WorldLoadEvent;
use pocketmine\event\world\WorldUnloadEvent;
use pocketmine\plugin\Plugin;
use function strtolower;

/**
 * Keeps the builtin enums (online players, all players, worlds) up to date. The clients get the changes from the
 * {@link CompletionRegistry}'s backend.
 */
class EnumUpdateListener implements Listener{
    use ListenerTrait;

    /** Same as {@link AvailableCommandsListener::register()}: activates the library, which registers this listener too */
    public static function register(Plugin $plugin) : void{
        CompletionRegistry::getInstance()->activate($plugin);
    }

    /** @priority MONITOR */
    public function onPlayerJoin(PlayerJoinEvent $event) : void{
        $player = $event->getPlayer();
        $name = strtolower($player->getName());
        $factory = EnumFactory::getInstance();
        $factory->get(Enum::PLAYERS)?->set($name, $player);
        $factory->get(Enum::PLAYERS_INCLUDE_OFFLINE)?->set($name, $player->getName());
    }

    /** @priority MONITOR */
    public function onPlayerQuit(PlayerQuitEvent $event) : void{
        EnumFactory::getInstance()->get(Enum::PLAYERS)?->remove(strtolower($event->getPlayer()->getName()));
    }

    /** @priority MONITOR */
    public function onWorldLoad(WorldLoadEvent $event) : void{
        $world = $event->getWorld();
        EnumFactory::getInstance()->get(Enum::WORLDS)?->set(strtolower($world->getFolderName()), $world);
    }

    /** @priority MONITOR */
    public function onWorldUnload(WorldUnloadEvent $event) : void{
        EnumFactory::getInstance()->get(Enum::WORLDS)?->remove(strtolower($event->getWorld()->getFolderName()));
    }
}
