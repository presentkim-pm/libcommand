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
use pocketmine\lang\Translatable;
use pocketmine\network\mcpe\protocol\types\command\CommandData;
use pocketmine\network\mcpe\protocol\types\command\CommandPermissions;
use pocketmine\network\mcpe\protocol\types\command\CommandSoftEnum;
use pocketmine\plugin\Plugin;
use pocketmine\Server;
use function class_exists;
use function is_callable;
use function method_exists;

/**
 * Hands the commands to the public plugin "EasyCommandAutofill" (jasonw4331/EasyCommandAutofill), which rebuilds the whole
 * command list of the clients itself, so the library does not rewrite the packets when this backend is used.
 *
 * - The plugin is reached only by its name and its methods (`addManualOverride()`, `addSoftEnum()`, `updateSoftEnum()`),
 *   there is no class dependency on it.
 * - It is available only when the plugin is enabled and can work with this protocol: the plugin of the old versions uses
 *   the `CommandEnum` class that the protocol of axolotl-pm/PocketMine-MP 5.51 does not have. When a call fails anyway,
 *   the backend logs once at debug level and becomes unavailable, so the registry falls back to the next backend
 *   ({@link PacketMergeBackend}).
 * - The plugin sends the same data to every player, so the description of the commands is not translated per player,
 *   and a command registered with it can not be removed again.
 */
final class EasyCommandAutofillBackend implements CompletionBackend{
    public const PLUGIN_NAME = "EasyCommandAutofill";

    /** The class the plugin builds its data with, removed from the protocol when it started to have separate enum classes */
    private const REQUIRED_CLASS = "pocketmine\\network\\mcpe\\protocol\\types\\command\\CommandEnum";

    private bool $failed = false;

    private ?Plugin $logOwner = null;

    /** @var array<string, true> the names of the soft enums the plugin knows */
    private array $softEnums = [];

    /** @param (\Closure() : ?object)|null $finder finds the plugin, by default from the plugin manager of the server */
    public function __construct(private readonly ?\Closure $finder = null){}

    public function getName() : string{
        return self::PLUGIN_NAME;
    }

    public function isAvailable() : bool{
        return !$this->failed && class_exists(self::REQUIRED_CLASS) && $this->findPlugin() !== null;
    }

    public function activate(Plugin $plugin) : void{
        $this->logOwner = $plugin;
    }

    public function register(BaseCommand $command) : void{
        $this->call(function(object $plugin) use ($command) : void{
            $overloads = $command->toNetworkOverloads();
            foreach($overloads as $overload){
                foreach($overload->getParameters() as $parameter){
                    if($parameter->enum instanceof CommandSoftEnum && !isset($this->softEnums[$parameter->enum->getName()])){
                        $this->invoke($plugin, "addSoftEnum", $parameter->enum, false);
                        $this->softEnums[$parameter->enum->getName()] = true;
                    }
                }
            }

            $description = $command->getDescription();
            $this->invoke($plugin, "addManualOverride", $command->getName(), new CommandData(
                $command->getName(),
                $description instanceof Translatable ? $description->getText() : $description,
                0,
                CommandPermissions::NORMAL,
                null, //the plugin makes the aliases
                $overloads,
                []
            ));
        });
    }

    public function unregister(BaseCommand $command) : void{
        //the plugin has no way to remove an override, and an unregistered command is not in the list anyway
    }

    public function refresh(BaseCommand $command) : void{
        $this->register($command);
    }

    public function onEnumUpdate(Enum $enum) : void{
        if(!$enum->isDynamic()){
            return;
        }
        $this->call(function(object $plugin) use ($enum) : void{
            $softEnum = new CommandSoftEnum($enum->getName(), $enum->getValues());
            if(isset($this->softEnums[$enum->getName()])){
                $this->invoke($plugin, "updateSoftEnum", $softEnum);
            }else{
                $this->invoke($plugin, "addSoftEnum", $softEnum);
                $this->softEnums[$enum->getName()] = true;
            }
        });
    }

    /** @param \Closure(object) : void $action */
    private function call(\Closure $action) : void{
        $plugin = $this->failed ? null : $this->findPlugin();
        if($plugin === null){
            return;
        }
        try{
            $action($plugin);
        }catch(\Throwable $e){
            $this->failed = true;
            $this->logOwner?->getLogger()->debug(
                self::PLUGIN_NAME . " is not usable (" . $e->getMessage() . "), falling back to the next completion backend"
            );
        }
    }

    /** Calls a method of the plugin by its name, the library has no dependency on its classes */
    private function invoke(object $plugin, string $method, mixed ...$arguments) : void{
        $callback = [$plugin, $method];
        if(!is_callable($callback)){
            throw new \LogicException("The plugin has no method $method");
        }
        $callback(...$arguments);
    }

    private function findPlugin() : ?object{
        try{
            $plugin = $this->finder !== null
                ? ($this->finder)()
                : Server::getInstance()->getPluginManager()->getPlugin(self::PLUGIN_NAME);
        }catch(\Throwable){
            return null;
        }
        if($plugin === null || ($plugin instanceof Plugin && !$plugin->isEnabled())){
            return null;
        }
        foreach(["addManualOverride", "addSoftEnum", "updateSoftEnum"] as $method){
            if(!method_exists($plugin, $method)){
                return null;
            }
        }
        return $plugin;
    }
}
