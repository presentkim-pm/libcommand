<?php

declare(strict_types=1);

namespace kim\present\lib\command\tests;

use kim\present\lib\command\listener\AvailableCommandsListener;
use kim\present\lib\command\overload\Overload;
use kim\present\lib\command\translator\ClosureMessageTranslator;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\lang\Translatable;
use pocketmine\network\mcpe\protocol\AvailableCommandsPacket;
use pocketmine\network\mcpe\protocol\serializer\AvailableCommandsPacketAssembler;
use pocketmine\network\mcpe\protocol\serializer\AvailableCommandsPacketDisassembler;
use pocketmine\network\mcpe\protocol\types\command\CommandData;
use pocketmine\network\mcpe\protocol\types\command\CommandOverload;
use pocketmine\network\mcpe\protocol\types\command\CommandParameter;
use pocketmine\network\mcpe\protocol\types\command\CommandPermissions;

/** A command without parameters is a command with one {@link Overload} that has no parameters */
final class ParameterlessCommandTest extends CommandTestCase{
    /** @var string[] */
    private array $ignored = [];

    private function packet(string $description) : AvailableCommandsPacket{
        return AvailableCommandsPacketAssembler::assemble([new CommandData(
            "reload",
            $description,
            0,
            CommandPermissions::NORMAL,
            null,
            [new CommandOverload(false, [CommandParameter::standard("args", AvailableCommandsPacket::ARG_TYPE_RAWTEXT, 0, true)])],
            []
        )], [], []);
    }

    private function descriptionOf(Command $command) : string{
        $description = $command->getDescription();
        return $description instanceof Translatable ? $description->getText() : $description;
    }

    private function command() : \kim\present\lib\command\BaseCommand{
        $command = $this->createCommand("reload");
        $command->setTranslator(new ClosureMessageTranslator(
            static fn(string $id, array $params, ?CommandSender $sender) : ?string => $id === "commands.reload.description" ? "설정을 다시 읽습니다" : null
        ));
        return $command->addOverload((new Overload($command))->setHandler(static function(CommandSender $sender) : bool{
            $sender->sendMessage("reloaded");
            return true;
        }));
    }

    public function testHandlerRuns() : void{
        $messages = [];
        $this->command()->execute($this->createSender($messages), "reload", []);
        self::assertSame(["reloaded"], $messages);
    }

    public function testPlaceholderIsReplacedAndDescriptionIsTranslated() : void{
        $command = $this->command();
        $lookup = static fn(string $name) : ?Command => $name === "reload" ? $command : null;

        $rewritten = AvailableCommandsListener::rewrite($this->packet($this->descriptionOf($command)), $lookup, $this->createSender($this->ignored));
        self::assertNotNull($rewritten);
        $data = AvailableCommandsPacketDisassembler::disassemble($rewritten)->commandData[0];
        self::assertSame("설정을 다시 읽습니다", $data->description);
        self::assertCount(1, $data->overloads);
        self::assertSame([], $data->overloads[0]->getParameters(), "no more [args: text] in the client");

        self::assertNull(AvailableCommandsListener::rewrite($rewritten, $lookup, $this->createSender($this->ignored)), "stable");
    }

    public function testDescriptionIsTranslatedWithoutOverloads() : void{
        $command = $this->createCommand("reload");
        $command->setTranslator(new ClosureMessageTranslator(
            static fn(string $id) : ?string => $id === "commands.reload.description" ? "다시 읽기" : null
        ));
        $lookup = static fn(string $name) : Command => $command;
        $rewritten = AvailableCommandsListener::rewrite($this->packet($this->descriptionOf($command)), $lookup, $this->createSender($this->ignored));
        self::assertNotNull($rewritten);
        $data = AvailableCommandsPacketDisassembler::disassemble($rewritten)->commandData[0];
        self::assertSame("다시 읽기", $data->description);
        self::assertSame("args", $data->overloads[0]->getParameters()[0]->paramName, "the placeholder stays: the command parses its own arguments");
    }
}
