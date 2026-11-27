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

use kim\present\lib\command\enum\Enum;
use kim\present\lib\command\overload\Overload;
use kim\present\lib\command\parameter\Parameter;
use pocketmine\command\CommandSender;
use pocketmine\math\Vector3;
use pocketmine\network\mcpe\protocol\AvailableCommandsPacket;
use pocketmine\player\Player;
use function count;
use function explode;
use function floor;
use function preg_match;
use function str_starts_with;
use function substr;

/** Three coordinates; a player may use `~` (relative to the position of the player) like in vanilla */
class Vector3Parameter extends Parameter{
    protected bool $isFloor = false;

    public function getType() : int{
        return AvailableCommandsPacket::ARG_TYPE_POSITION;
    }

    public function getTypeName() : string{
        return "x y z";
    }

    public function __construct(string $name, bool $optional = false, ?Enum $enum = null, ?Overload $overload = null){
        parent::__construct($name, $optional, $enum, $overload);
        $this->length = 3;
    }

    public function valid(CommandSender $sender, string $argument) : bool{
        $coords = explode(" ", $argument);
        if(count($coords) !== 3){
            return false;
        }
        $number = "[+-]?(?:\\d+|\\d*\\.\\d+)";
        $pattern = $sender instanceof Player ? "/^(?:~(?:$number)?|$number)$/" : "/^$number$/";
        foreach($coords as $coord){
            if(preg_match($pattern, $coord) !== 1){
                return false;
            }
        }
        return true;
    }

    public function parseSilent(CommandSender $sender, string $argument) : ?Vector3{
        if(!$this->valid($sender, $argument)){
            return null;
        }

        $coords = [];
        foreach(explode(" ", $argument) as $i => $coord){
            if($sender instanceof Player && str_starts_with($coord, "~")){
                $location = $sender->getLocation();
                $base = [$location->x, $location->y, $location->z][$i];
                $coord = $base + (float) substr($coord, 1);
            }else{
                $coord = (float) $coord;
            }
            $coords[] = $this->isFloor ? (int) floor($coord) : $coord;
        }
        return new Vector3(...$coords);
    }

    public function isFloor() : bool{
        return $this->isFloor;
    }

    public function setFloor(bool $isFloor) : static{
        $this->isFloor = $isFloor;
        return $this;
    }
}
