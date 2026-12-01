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

namespace kim\present\lib\command\translator;

use pocketmine\command\CommandSender;

/**
 * A {@link MessageTranslator} made of a closure, to plug the language system of a plugin in without a class.
 *
 * ```php
 * new ClosureMessageTranslator(fn(string $id, array $params, ?CommandSender $sender) : ?string => ...);
 * ```
 */
final class ClosureMessageTranslator implements MessageTranslator{
    /** @param \Closure(string, array<int, string|int|float>, ?CommandSender) : ?string $translator returns null if the id is unknown */
    public function __construct(private readonly \Closure $translator){}

    public function translate(string $id, array $params = [], ?CommandSender $sender = null) : ?string{
        return ($this->translator)($id, $params, $sender);
    }
}
