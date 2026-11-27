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

use kim\present\lib\command\BaseCommand;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\event\Listener;
use pocketmine\event\server\DataPacketSendEvent;
use pocketmine\network\mcpe\protocol\AvailableCommandsPacket;
use pocketmine\network\mcpe\protocol\serializer\AvailableCommandsPacketAssembler;
use pocketmine\network\mcpe\protocol\serializer\AvailableCommandsPacketDisassembler;
use pocketmine\Server;
use function array_values;
use function count;

/**
 * The server tells the clients that every command takes a raw text. This replaces that, for the {@link BaseCommand}s,
 * with their overloads, so the clients can autocomplete the parameters.
 */
class AvailableCommandsListener implements Listener{
    use ListenerTrait;

    /** @priority HIGHEST */
    public function onDataPacketSend(DataPacketSendEvent $event) : void{
        $targets = $event->getTargets();
        //the overloads depend on the player (translated names), so only a packet for a single player is personalized
        $player = count($targets) === 1 ? $targets[0]->getPlayer() : null;
        $commandMap = Server::getInstance()->getCommandMap();
        $lookup = static fn(string $name) : ?Command => $commandMap->getCommand($name);

        $packets = $event->getPackets();
        $changed = false;
        foreach($packets as $index => $packet){
            if($packet instanceof AvailableCommandsPacket){
                $rewritten = self::rewrite($packet, $lookup, $player);
                if($rewritten !== null){
                    $packets[$index] = $rewritten;
                    $changed = true;
                }
            }
        }

        if($changed){
            $event->setPackets(array_values($packets));
        }
    }

    /**
     * Replaces the overloads of the {@link BaseCommand}s in the packet.
     *
     * @param \Closure(string) : ?Command $lookup finds the command by the name in the packet
     *
     * @return AvailableCommandsPacket|null the new packet, null if no command of the packet is a BaseCommand
     */
    public static function rewrite(AvailableCommandsPacket $packet, \Closure $lookup, ?CommandSender $sender = null) : ?AvailableCommandsPacket{
        $data = AvailableCommandsPacketDisassembler::disassemble($packet);
        $modified = false;
        foreach($data->commandData as $commandData){
            $command = $lookup($commandData->name);
            if($command instanceof BaseCommand){
                $commandData->overloads = $command->toNetworkOverloads($sender);
                $modified = true;
            }
        }
        if(!$modified){
            return null;
        }
        return AvailableCommandsPacketAssembler::assemble(
            $data->commandData,
            array_values($data->unusedHardEnums),
            array_values($data->unusedSoftEnums)
        );
    }
}
