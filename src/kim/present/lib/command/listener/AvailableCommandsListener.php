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
use kim\present\lib\command\completion\CompletionRegistry;
use kim\present\lib\command\completion\OverloadMerger;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\event\Listener;
use pocketmine\event\server\DataPacketSendEvent;
use pocketmine\network\mcpe\NetworkSession;
use pocketmine\network\mcpe\protocol\AvailableCommandsPacket;
use pocketmine\network\mcpe\protocol\serializer\AvailableCommandsPacketAssembler;
use pocketmine\network\mcpe\protocol\serializer\AvailableCommandsPacketDisassembler;
use pocketmine\plugin\Plugin;
use pocketmine\Server;
use function array_values;
use function count;
use function is_string;
use function reset;

/**
 * The server tells the clients that every command takes a raw text. This replaces that placeholder, for the
 * {@link BaseCommand}s, with their overloads, so the clients can autocomplete the parameters.
 *
 * The overloads are merged into the packet ({@link OverloadMerger}), not overwritten: the overloads that other plugins or
 * libraries put there are kept, and running this listener more than once (every plugin has its own copy of the library)
 * gives the same packet.
 *
 * It is registered by the {@link CompletionRegistry} when its backend is the default one ({@link PacketMergeBackend}).
 */
class AvailableCommandsListener implements Listener{
    use ListenerTrait;

    /** Activates the library, see {@link CompletionRegistry::activate()}: the backend registers this listener when it needs it */
    public static function register(Plugin $plugin) : void{
        CompletionRegistry::getInstance()->activate($plugin);
    }

    /**
     * The session a packet is personalized for: the only target, or null when there are several (or none).
     *
     * The targets keep the keys of the list they were picked from, so the only one is not always at 0.
     *
     * @param NetworkSession[] $targets
     */
    public static function singleTarget(array $targets) : ?NetworkSession{
        if(count($targets) !== 1){
            return null;
        }
        $target = reset($targets);
        return $target === false ? null : $target;
    }

    /** @priority HIGHEST */
    public function onDataPacketSend(DataPacketSendEvent $event) : void{
        $targets = $event->getTargets();
        //the overloads depend on the player (translated names), so only a packet for a single player is personalized
        $player = self::singleTarget($targets)?->getPlayer();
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
     * Merges the overloads of the {@link BaseCommand}s into the packet, see {@link OverloadMerger}. If the translator of
     * a command knows `commands.<label>.description` for the sender, and the packet still has the description of the
     * command (nobody changed it), the translated description is put.
     *
     * @param \Closure(string) : ?Command $lookup finds the command by the name in the packet
     *
     * @return AvailableCommandsPacket|null the new packet, null if nothing is changed (no BaseCommand in the packet, or
     *                                      the packet has everything already)
     */
    public static function rewrite(AvailableCommandsPacket $packet, \Closure $lookup, ?CommandSender $sender = null) : ?AvailableCommandsPacket{
        $data = AvailableCommandsPacketDisassembler::disassemble($packet);
        $merger = new OverloadMerger($data);
        $modified = false;
        foreach($data->commandData as $commandData){
            $command = $lookup($commandData->name);
            if(!$command instanceof BaseCommand){
                continue;
            }

            $modified = $merger->merge($commandData, $command->toNetworkOverloads($sender)) || $modified;

            $description = $command->getDescription();
            if($sender !== null && is_string($description) && $commandData->description === $description){
                $translated = $command->findMessage("commands.{$command->getCommandLabel()}.description", [], $sender);
                if($translated !== null && $translated !== $description){
                    $commandData->description = $translated;
                    $modified = true;
                }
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
