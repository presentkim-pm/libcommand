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
use kim\present\lib\command\listener\EnumUpdateListener;
use pocketmine\plugin\Plugin;
use function array_map;
use function array_values;
use function spl_object_id;
use function usort;

/**
 * Picks the {@link CompletionBackend} that tells the clients the parameters of the commands.
 *
 * The backend is picked once, when the library is activated for the first time ({@link activate()}, which is what
 * `AvailableCommandsListener::register()` does): the available backend with the highest priority. When the picked backend
 * fails later (it says so by becoming unavailable), the next available one takes over.
 *
 * Every plugin using the library has its own copy of this class (the library is shaded into the plugin), so each plugin
 * picks and uses its own backend; the backends are written not to conflict with each other.
 */
final class CompletionRegistry{
    /** The priority of {@link EasyCommandAutofillBackend}: preferred when the plugin is enabled */
    public const PRIORITY_EASY_COMMAND_AUTOFILL = 100;
    /** The priority of {@link PacketMergeBackend}, the default and the last resort */
    public const PRIORITY_PACKET_MERGE = 0;

    private static ?self $instance = null;

    public static function getInstance() : self{
        return self::$instance ??= new self();
    }

    /** Replaces the registry the library uses (null: a new one is made when needed), for tests */
    public static function setInstance(?self $instance) : void{
        self::$instance = $instance;
    }

    /** @var array<int, array{int, int, CompletionBackend}> spl_object_id => [priority, order, backend] */
    private array $backends = [];

    private int $order = 0;

    private ?CompletionBackend $active = null;

    private PacketMergeBackend $default;

    private ?Plugin $activator = null;

    private ?Plugin $enumListenerOwner = null;

    /** @var \Closure(Plugin) : void */
    private \Closure $enumListenerRegistrar;

    /** @var array<int, BaseCommand> spl_object_id => the registered commands, to hand them to the next backend */
    private array $commands = [];

    /** @param (\Closure(Plugin) : void)|null $enumListenerRegistrar registers the {@link EnumUpdateListener} to the plugin */
    public function __construct(?\Closure $enumListenerRegistrar = null){
        $this->enumListenerRegistrar = $enumListenerRegistrar ?? EnumUpdateListener::registerEvents(...);
        $this->default = new PacketMergeBackend();
        $this->addBackend(new EasyCommandAutofillBackend(), self::PRIORITY_EASY_COMMAND_AUTOFILL);
        $this->addBackend($this->default, self::PRIORITY_PACKET_MERGE);
    }

    /**
     * Adds a backend. It is used if it is the available one with the highest priority when the library is activated
     * (a backend added after that is used only when the picked one fails). Of the same priority, the earlier added wins.
     *
     * @param int $priority higher is preferred
     */
    public function addBackend(CompletionBackend $backend, int $priority) : void{
        $this->backends[spl_object_id($backend)] = [$priority, $this->order++, $backend];
    }

    public function removeBackend(CompletionBackend $backend) : void{
        unset($this->backends[spl_object_id($backend)]);
    }

    /**
     * @return CompletionBackend[] the backends, the preferred first
     */
    public function getBackends() : array{
        $entries = array_values($this->backends);
        usort($entries, static fn(array $a, array $b) : int => [$b[0], $a[1]] <=> [$a[0], $b[1]]);
        return array_map(static fn(array $entry) : CompletionBackend => $entry[2], $entries);
    }

    /** @return CompletionBackend|null the picked backend, null before the library is activated */
    public function getActiveBackend() : ?CompletionBackend{
        return $this->active;
    }

    /**
     * Activates the library for the plugin: picks the backend (the first time), lets it set up, and keeps the dynamic
     * enums (online players, worlds) up to date. Can be called by every plugin, and repeatedly.
     *
     * @return CompletionBackend the backend in use
     * @throws \LogicException if no backend is available
     */
    public function activate(Plugin $plugin) : CompletionBackend{
        $this->activator = $plugin;
        if($this->enumListenerOwner === null || !$this->enumListenerOwner->isEnabled()){
            $this->enumListenerOwner = $plugin;
            ($this->enumListenerRegistrar)($plugin);
        }

        if($this->active === null || !$this->active->isAvailable()){
            $this->switchTo($this->findAvailable()); //activates it
        }else{
            $this->dispatch(static fn(CompletionBackend $backend) => $backend->activate($plugin));
        }
        return $this->active ?? throw new \LogicException("No completion backend is available");
    }

    /** Called by {@link BaseCommand} when it is registered to a command map */
    public function registerCommand(BaseCommand $command) : void{
        $this->commands[spl_object_id($command)] = $command;
        $this->dispatch(static fn(CompletionBackend $backend) => $backend->register($command));
    }

    /** Called by {@link BaseCommand} when it is unregistered from a command map */
    public function unregisterCommand(BaseCommand $command) : void{
        unset($this->commands[spl_object_id($command)]);
        $this->dispatch(static fn(CompletionBackend $backend) => $backend->unregister($command));
    }

    /** Tells the clients the changed overloads of a command that is registered already */
    public function refreshCommand(BaseCommand $command) : void{
        $this->dispatch(static fn(CompletionBackend $backend) => $backend->refresh($command));
    }

    /** Tells the clients the changed values of a dynamic enum, with the backend in use (before activation: the default) */
    public function onEnumUpdate(Enum $enum) : void{
        if($this->active === null){
            $this->default->onEnumUpdate($enum);
            return;
        }
        $this->dispatch(static fn(CompletionBackend $backend) => $backend->onEnumUpdate($enum));
    }

    /** @param \Closure(CompletionBackend) : mixed $call */
    private function dispatch(\Closure $call) : void{
        $active = $this->active;
        if($active === null){
            return;
        }
        $call($active);
        //a backend that failed says so by being unavailable: the next one takes over
        if(!$active->isAvailable()){
            $this->switchTo($this->findAvailable());
        }
    }

    private function findAvailable() : CompletionBackend{
        foreach($this->getBackends() as $backend){
            if($backend->isAvailable()){
                return $backend;
            }
        }
        throw new \LogicException("No completion backend is available");
    }

    private function switchTo(CompletionBackend $backend) : void{
        if($backend === $this->active){
            return;
        }
        $this->active = $backend;
        if($this->activator !== null){
            $backend->activate($this->activator);
        }
        foreach($this->commands as $command){
            $backend->register($command);
        }
    }
}
