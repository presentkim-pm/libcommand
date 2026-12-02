<?php

declare(strict_types=1);

namespace kim\present\lib\command\tests;

use kim\present\lib\command\BaseCommand;
use kim\present\lib\command\config\CommandConfigData;
use pocketmine\command\CommandSender;
use pocketmine\lang\Translatable;
use pocketmine\plugin\Plugin;
use PHPUnit\Framework\TestCase;

abstract class CommandTestCase extends TestCase{
    /**
     * A sender (neither a player nor the console) that appends the messages it receives to $messages
     *
     * @param string[] $messages
     */
    protected function createSender(array &$messages, bool $hasPermission = true) : CommandSender{
        $sender = self::createStub(CommandSender::class);
        $sender->method("sendMessage")->willReturnCallback(static function(Translatable|string $message) use (&$messages) : void{
            $messages[] = $message instanceof Translatable ? $message->getText() : $message;
        });
        $sender->method("hasPermission")->willReturn($hasPermission);
        return $sender;
    }

    /** @param array<mixed> $config the entry of command.yml of the command */
    protected function createCommand(string $label, array $config = [], bool $enabled = true) : BaseCommand{
        $plugin = self::createStub(Plugin::class);
        $plugin->method("isEnabled")->willReturn($enabled);
        return new BaseCommand($label, $plugin, new CommandConfigData($label, $config + ["name" => $label]));
    }
}
