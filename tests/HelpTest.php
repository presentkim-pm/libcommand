<?php

declare(strict_types=1);

namespace kim\present\lib\command\tests;

use kim\present\lib\command\overload\NamedOverload;
use kim\present\lib\command\parameter\defaults\IntegerParameter;
use kim\present\lib\command\translator\ClosureMessageTranslator;
use pocketmine\command\CommandSender;
use pocketmine\lang\Translatable;

final class HelpTest extends CommandTestCase{
    private function command() : \kim\present\lib\command\BaseCommand{
        $command = $this->createCommand("example", ["children" => ["move" => ["name" => "move"], "secret" => ["name" => "secret"]]]);
        $command->setTranslator(new ClosureMessageTranslator(static fn(string $id) : ?string => match($id){
            "commands.example.move.description" => "Moves things",
            "commands.example.help.description" => "Shows this list",
            default => null,
        }));
        $command->addOverload((new NamedOverload($command, "move"))->addParameter(new IntegerParameter("x"))->setHandler(static fn() : bool => true));
        $command->addOverload((new NamedOverload($command, "secret"))->setHandler(static fn() : bool => true));
        $command->addNamedOverload("plain");
        return $command->enableHelp();
    }

    public function testListsTheSubcommandsTheSenderMayUse() : void{
        $messages = [];
        $sender = self::createStub(CommandSender::class);
        $sender->method("sendMessage")->willReturnCallback(static function(Translatable|string $message) use (&$messages) : void{
            $messages[] = $message instanceof Translatable ? $message->getText() : $message;
        });
        $sender->method("hasPermission")->willReturnCallback(static fn(mixed $permission) : bool => $permission !== "example.cmd.secret");

        $command = $this->command();
        $command->execute($sender, "example", ["help"]);
        self::assertSame([
            "§eSubcommands of /example",
            "/example move <x: int> - Moves things",
            "/example plain",
        ], $messages);
    }

    public function testHelpIsInTheUsageAndEnabledOnce() : void{
        $command = $this->command();
        self::assertTrue($command->isHelpEnabled());
        $command->enableHelp();
        self::assertCount(4, $command->getOverloads());
        self::assertSame("/example <move | secret | plain | help>", $command->getUsage());
    }

    public function testNoPermissionForTheCommandShowsNothing() : void{
        $messages = [];
        $command = $this->createCommand("example");
        $command->addNamedOverload("secret")->enableHelp();
        $command->execute($this->createSender($messages, false), "example", ["help"]);
        foreach($messages as $message){
            self::assertStringNotContainsString("Subcommands", $message, "no permission for the command itself");
        }
    }

    public function testAnotherHelpSubcommandIsRejected() : void{
        $command = $this->createCommand("example");
        $command->addNamedOverload("help");
        $this->expectException(\LogicException::class);
        $command->enableHelp();
    }

    public function testNotEnabledByDefault() : void{
        $command = $this->createCommand("example");
        $command->addNamedOverload("move");
        self::assertFalse($command->isHelpEnabled());
    }
}
