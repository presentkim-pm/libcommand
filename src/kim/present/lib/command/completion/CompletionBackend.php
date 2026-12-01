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
use pocketmine\plugin\Plugin;

/**
 * Tells the clients the parameters of the {@link BaseCommand}s, so they can autocomplete them.
 *
 * The {@link CompletionRegistry} picks one backend: the first {@link isAvailable() available} one by priority, when the
 * library is {@link CompletionRegistry::activate() activated}. A plugin can add its own with
 * {@link CompletionRegistry::addBackend()}.
 */
interface CompletionBackend{
    /** The unique name of the backend, for logs */
    public function getName() : string;

    /**
     * Whether the backend can be used now (e.g. the plugin it depends on is enabled and compatible).
     * A backend that failed at runtime returns false from now on, then the registry falls back to the next backend.
     */
    public function isAvailable() : bool;

    /**
     * Called when the backend is selected, and each time a plugin activates the library afterwards. Registers what the
     * backend needs (listeners, ...) and must be safe to call repeatedly.
     */
    public function activate(Plugin $plugin) : void;

    /** The command is registered to a command map (or the backend is selected for a command that is registered already) */
    public function register(BaseCommand $command) : void;

    /** The command is unregistered from its command map */
    public function unregister(BaseCommand $command) : void;

    /** The overloads of the command are changed, the clients should get the new ones */
    public function refresh(BaseCommand $command) : void;

    /** The values of a dynamic enum are changed (e.g. a player joined), the clients should get the new ones */
    public function onEnumUpdate(Enum $enum) : void;
}
