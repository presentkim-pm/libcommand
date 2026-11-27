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

namespace kim\present\lib\command;

use kim\present\lib\command\config\CommandConfigTrait;
use kim\present\lib\command\translator\MessageTranslatorHolder;
use pocketmine\plugin\PluginBase;
use function strtolower;
use function trim;

/**
 * For the main class of a plugin: creates the {@link BaseCommand} of the plugin from `command.yml`.
 * Implement {@link MessageTranslatorHolder} too to translate the messages of the commands.
 *
 * @phpstan-require-extends PluginBase
 */
trait BaseCommandTrait{
    use CommandConfigTrait;

    /** @var BaseCommand[] */
    private array $baseCommand = [];

    /** @param string|null $label the id of the command, the name of the plugin by default */
    public function getBaseCommand(?string $label = null) : BaseCommand{
        $label = trim(strtolower($label ?? $this->getName()));
        return $this->baseCommand[$label] ??= $this->createCommand($label);
    }

    public function createCommand(?string $label = null) : BaseCommand{
        $label = trim(strtolower($label ?? $this->getName()));
        $data = $this->getCommandConfig()->getData($label)
            ?? throw new config\CommandConfigException("Command configuration of \"$label\" not found in command.yml");
        return new BaseCommand($label, $this, $data, $this instanceof MessageTranslatorHolder ? $this->getMessageTranslator() : null);
    }
}
