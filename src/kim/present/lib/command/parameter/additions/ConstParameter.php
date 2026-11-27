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

use kim\present\lib\command\enum\Enum;
use kim\present\lib\command\overload\Overload;
use kim\present\lib\command\parameter\defaults\EnumParameter;
use pocketmine\command\CommandSender;
use function implode;

/** A fixed word (e.g. the name of a subcommand); the parsed result is that word */
class ConstParameter extends EnumParameter{
    /** @var string[] the word and the aliases of the word */
    protected array $words;

    /** @param string[] $aliases other words accepted instead of the name */
    public function __construct(string $name, array $aliases = []){
        parent::__construct($name);
        $this->words = [$name, ...$aliases];
    }

    public function getTypeName() : string{
        return $this->getName();
    }

    public function prepare(Overload $overload, ?CommandSender $sender = null) : static{
        $values = [];
        foreach($this->words as $word){
            $values[$word] = $word;
        }
        $this->enum = new Enum("const-" . implode("|", $this->words), $values);
        return parent::prepare($overload, $sender);
    }
}
