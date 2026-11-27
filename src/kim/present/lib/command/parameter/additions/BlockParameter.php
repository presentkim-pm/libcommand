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

namespace kim\present\lib\command\parameter\additions;

use kim\present\lib\command\parameter\defaults\StringParameter;
use pocketmine\block\Block;
use pocketmine\command\CommandSender;
use pocketmine\item\ItemBlock;
use pocketmine\item\StringToItemParser;

/** A block by its name (`stone`, `minecraft:stone`, ...) */
class BlockParameter extends StringParameter{
    public function getTypeName() : string{
        return "block";
    }

    public function getFailureMessage(CommandSender $sender, string $argument) : ?string{
        return "commands.give.block.notFound";
    }

    public function parseSilent(CommandSender $sender, string $argument) : ?Block{
        $item = StringToItemParser::getInstance()->parse($argument);
        return $item instanceof ItemBlock ? $item->getBlock() : null;
    }
}
