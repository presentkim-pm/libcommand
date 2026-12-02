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
use kim\present\lib\command\enum\EnumFactory;
use kim\present\lib\command\overload\Overload;
use pocketmine\command\CommandSender;
use pocketmine\network\mcpe\protocol\AvailableCommandsPacket;
use pocketmine\player\Player;
use function preg_match;

/**
 * A player. The parsed result is the online {@link Player}, or the name (string) of an offline player when
 * {@link setIncludeOffline()} is on and the player has no online session.
 */
class PlayerParameter extends EnumParameter{
    protected bool $includeOffline = false;

    public function getType() : int{
        return AvailableCommandsPacket::ARG_TYPE_TARGET;
    }

    public function getTypeName() : string{
        return "target";
    }

    public function getFailureMessage(CommandSender $sender, string $argument) : ?string{
        return "commands.generic.player.notFound";
    }

    public function prepare(Overload $overload, ?CommandSender $sender = null) : static{
        $this->enum = EnumFactory::getInstance()->get($this->isIncludeOffline() ? Enum::PLAYERS_INCLUDE_OFFLINE : Enum::PLAYERS);
        return parent::prepare($overload, $sender);
    }

    public function valid(CommandSender $sender, string $argument) : bool{
        return preg_match("/^[a-zA-Z0-9_][a-zA-Z0-9_ ]*$/", $argument) === 1;
    }

    /** @return mixed the {@link Player} (or its name if exact is off), null if there is no such player */
    public function parseSilent(CommandSender $sender, string $argument) : mixed{
        return parent::parseSilent($sender, $argument);
    }

    public function isIncludeOffline() : bool{
        return $this->includeOffline;
    }

    public function setIncludeOffline(bool $includeOffline) : static{
        $this->includeOffline = $includeOffline;
        return $this;
    }
}
