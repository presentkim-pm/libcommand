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

use pocketmine\network\mcpe\protocol\UpdateSoftEnumPacket;
use pocketmine\player\Player;
use pocketmine\Server;
use pocketmine\world\World;
use function array_filter;
use function basename;
use function is_array;
use function scandir;
use function str_ends_with;
use function strtolower;
use function substr;

/** The registry of the enums, with the builtin ones: bool, online players, all players and worlds */
class EnumFactory{
    private static ?self $instance = null;

    public static function getInstance() : self{
        return self::$instance ??= new self(Server::getInstance());
    }

    /** @var Enum[] */
    protected array $enums = [];

    private function __construct(Server $server){
        $this->set(Enum::BOOLEAN, ["true" => true, "false" => false]);

        $players = [];
        foreach($server->getOnlinePlayers() as $player){
            $players[strtolower($player->getName())] = $player;
        }
        $this->set(Enum::PLAYERS, $players, true);

        $offline = [];
        $files = @scandir($server->getDataPath() . "players/");
        foreach(is_array($files) ? array_filter($files, static fn(string $file) : bool => str_ends_with($file, ".dat")) : [] as $file){
            $name = basename($file, ".dat");
            $offline[strtolower($name)] = isset($players[strtolower($name)]) ? $players[strtolower($name)]->getName() : $name;
        }
        $this->set(Enum::PLAYERS_INCLUDE_OFFLINE, $offline, true);

        $worlds = [];
        foreach($server->getWorldManager()->getWorlds() as $world){
            $worlds[strtolower($world->getFolderName())] = $world;
        }
        $this->set(Enum::WORLDS, $worlds, true);
    }

    /** @return Enum[] name => enum */
    public function getAll() : array{
        return $this->enums;
    }

    public function get(string $name) : ?Enum{
        return $this->enums[$name] ?? null;
    }

    /**
     * Creates the enum, or changes the values of the existing one.
     *
     * @param array<string|int, mixed> $values name => value
     * @param bool $dynamic whether the values change at runtime (sent as a soft enum); ignored for an existing enum
     */
    public function set(string $name, array $values = [], bool $dynamic = false) : Enum{
        if(!isset($this->enums[$name])){
            $this->enums[$name] = new Enum($name, $values, $dynamic, $dynamic ? self::syncSoftEnum(...) : null);
        }elseif($this->enums[$name]->getAll() !== $values){
            $this->enums[$name]->setAll($values);
        }
        return $this->enums[$name];
    }

    /** Sends the new values of a dynamic enum to all the players */
    private static function syncSoftEnum(Enum $enum) : void{
        $server = Server::getInstance();
        $packet = UpdateSoftEnumPacket::create($enum->getName(), $enum->getValues(), UpdateSoftEnumPacket::TYPE_SET);
        foreach($server->getOnlinePlayers() as $player){
            if($player->isConnected()){
                $player->getNetworkSession()->sendDataPacket($packet);
            }
        }
    }
}
