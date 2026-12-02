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

use function str_replace;

/** The English messages of the library itself, used when the {@link MessageTranslator} does not know an id */
final class DefaultMessages{
    public const MESSAGES = [
        "commands.generic.onlyPlayer" => "Available in game only",
        "commands.generic.onlyConsole" => "Available in console only",
        "commands.generic.permission" => "You do not have permission to use this command",
        "commands.generic.usage" => "Usage: {%0}",
        "commands.generic.syntax" => "Syntax error: unexpected \"{%1}\" at \"{%0}>>{%1}<<{%2}\"",
        "commands.generic.help.header" => "Subcommands of /{%0}",
        "commands.generic.help.entry" => "/{%0} {%1} - {%2}",
        "commands.generic.help.entryNoDescription" => "/{%0} {%1}",
        "commands.generic.help.empty" => "There is no subcommand you can use",
        "commands.generic.parameter.invalid" => "'{%0}' is not a valid argument",
        "commands.generic.num.invalid" => "'{%0}' is not a valid number",
        "commands.generic.num.tooBig" => "The number you have entered ({%0}) is too big, it must be at most {%1}",
        "commands.generic.num.tooSmall" => "The number you have entered ({%0}) is too small, it must be at least {%1}",
        "commands.generic.boolean.invalid" => "'{%0}' is not true or false",
        "commands.generic.player.notFound" => "Player '{%0}' cannot be found",
        "commands.generic.invalidWorld" => "'{%0}' is not a valid world name",
        "commands.give.item.notFound" => "There is no such item with name '{%0}'",
        "commands.give.block.notFound" => "There is no such block with name '{%0}'",
    ];

    private function __construct(){
    }

    /**
     * @param array<int, string|int|float> $params
     *
     * @return string|null null if the id is not one of the library's messages
     */
    public static function translate(string $id, array $params = []) : ?string{
        return isset(self::MESSAGES[$id]) ? self::replace(self::MESSAGES[$id], $params) : null;
    }

    /** @param array<int, string|int|float> $params */
    public static function replace(string $message, array $params) : string{
        foreach($params as $i => $param){
            $message = str_replace("{%$i}", (string) $param, $message);
        }
        return $message;
    }
}
