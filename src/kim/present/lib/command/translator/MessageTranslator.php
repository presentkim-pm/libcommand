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
 * Translates the messages of the commands (ids like `commands.generic.onlyPlayer` or `commands.<label>.<overload>.success`).
 *
 * Implement it with the language system of your plugin and give it to {@link \kim\present\lib\command\BaseCommand}
 * (or return it from {@link MessageTranslatorHolder}). The messages the library itself needs are provided in English
 * by {@link DefaultMessages}, so a translator only has to know the ids it wants to override.
 */
interface MessageTranslator{
    /**
     * @param array<int, string|int|float> $params the values of `{%0}`, `{%1}`, ... in the message; the translator replaces
     *                                             them ({@link DefaultMessages::replace()} does)
     *
     * @return string|null null if the id is unknown to this translator
     */
    public function translate(string $id, array $params = [], ?CommandSender $sender = null) : ?string;
}
