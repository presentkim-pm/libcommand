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

namespace kim\present\lib\command\handler;

use kim\present\lib\command\overload\NamedOverload;
use kim\present\lib\command\overload\Overload;
use pocketmine\command\CommandSender;
use pocketmine\utils\TextFormat;
use function count;

/**
 * The handler of the `help` subcommand, see {@link \kim\present\lib\command\BaseCommand::enableHelp()}: lists the
 * subcommands the sender has the permission for, with their usage and description.
 */
final class HelpHandler implements ICommandHandler{
    public function handle(CommandSender $sender, array $args, Overload $overload) : bool{
        $command = $overload->getBaseCommand();
        $label = $command->getName();

        $lines = [];
        foreach($command->getOverloads() as $other){
            if(!$other instanceof NamedOverload || $other === $overload || !$other->testPermission($sender)){
                continue;
            }
            $usage = $other->toUsageString($sender);
            $description = $other->getDescription($sender);
            $lines[] = $description === null || $description === ""
                ? $command->getMessage("commands.generic.help.entryNoDescription", [$label, $usage], $sender)
                : $command->getMessage("commands.generic.help.entry", [$label, $usage, $description], $sender);
        }

        if(count($lines) === 0){
            $sender->sendMessage(TextFormat::RED . $command->getMessage("commands.generic.help.empty", [], $sender));
            return true;
        }
        $sender->sendMessage(TextFormat::YELLOW . $command->getMessage("commands.generic.help.header", [$label], $sender));
        foreach($lines as $line){
            $sender->sendMessage($line);
        }
        return true;
    }
}
