<?php

declare(strict_types=1);

namespace kim\present\lib\command\tests;

use kim\present\lib\command\listener\AvailableCommandsListener;
use kim\present\lib\command\overload\NamedOverload;
use kim\present\lib\command\overload\Overload;
use kim\present\lib\command\parameter\defaults\IntegerParameter;
use kim\present\lib\command\parameter\defaults\StringParameter;
use pocketmine\command\Command;
use pocketmine\network\mcpe\protocol\AvailableCommandsPacket;
use pocketmine\network\mcpe\protocol\serializer\AvailableCommandsPacketAssembler;
use pocketmine\network\mcpe\protocol\serializer\AvailableCommandsPacketDisassembler;
use pocketmine\network\mcpe\protocol\types\command\CommandData;
use pocketmine\network\mcpe\protocol\types\command\CommandHardEnum;
use pocketmine\network\mcpe\protocol\types\command\CommandOverload;
use pocketmine\network\mcpe\protocol\types\command\CommandParameter;
use pocketmine\network\mcpe\protocol\types\command\CommandPermissions;

final class AvailableCommandsListenerTest extends CommandTestCase{
    /** What the server sends: every command takes a raw text */
    private function serverPacket(string ...$names) : AvailableCommandsPacket{
        $data = [];
        foreach($names as $name){
            $data[] = new CommandData(
                $name,
                "description",
                0,
                CommandPermissions::NORMAL,
                $name === "example" ? new CommandHardEnum("ExampleAliases", ["ex", "example"]) : null,
                [new CommandOverload(false, [CommandParameter::standard("args", AvailableCommandsPacket::ARG_TYPE_RAWTEXT, 0, true)])],
                []
            );
        }
        return AvailableCommandsPacketAssembler::assemble($data, [], []);
    }

    public function testOverloadsOfBaseCommandsAreReplaced() : void{
        $command = $this->createCommand("example", ["aliases" => ["ex"], "children" => ["move" => ["name" => "Move", "aliases" => ["go"]]]]);
        $command->addOverload((new NamedOverload($command, "move"))->addParameter(new IntegerParameter("steps", true)));
        $command->addOverload((new Overload($command))->addParameter(new StringParameter("name")));

        $other = $this->createStub(Command::class);
        $lookup = static fn(string $name) : ?Command => match($name){
            "example" => $command,
            "help" => $other,
            default => null,
        };

        $packet = AvailableCommandsListener::rewrite($this->serverPacket("example", "help", "kill"), $lookup);
        self::assertNotNull($packet);

        $disassembled = AvailableCommandsPacketDisassembler::disassemble($packet);
        self::assertCount(3, $disassembled->commandData);
        [$example, $help, $kill] = $disassembled->commandData;

        self::assertSame("example", $example->name);
        self::assertSame("ExampleAliases", $example->aliases?->getName(), "the aliases of the server are kept");
        self::assertCount(2, $example->overloads);
        [$named, $plain] = $example->overloads;

        $parameters = $named->getParameters();
        self::assertSame("Move", $parameters[0]->paramName);
        self::assertSame(["Move", "go"], $parameters[0]->enum?->getValues());
        self::assertSame("steps", $parameters[1]->paramName);
        self::assertTrue($parameters[1]->isOptional);
        self::assertSame(AvailableCommandsPacket::ARG_TYPE_INT, $parameters[1]->paramType);

        self::assertSame("name", $plain->getParameters()[0]->paramName);
        self::assertSame(AvailableCommandsPacket::ARG_TYPE_STRING, $plain->getParameters()[0]->paramType);

        //the other commands are untouched
        foreach([$help, $kill] as $untouched){
            self::assertCount(1, $untouched->overloads);
            self::assertSame("args", $untouched->overloads[0]->getParameters()[0]->paramName);
            self::assertSame(AvailableCommandsPacket::ARG_TYPE_RAWTEXT, $untouched->overloads[0]->getParameters()[0]->paramType);
        }
    }

    public function testPacketWithoutBaseCommandsIsLeftAlone() : void{
        $lookup = static fn(string $name) : ?Command => null;
        self::assertNull(AvailableCommandsListener::rewrite($this->serverPacket("help", "kill"), $lookup));
    }

    public function testRewrittenPacketIsStable() : void{
        $command = $this->createCommand("example");
        $command->addOverload((new Overload($command))->addParameter(new StringParameter("name")));
        $lookup = static fn(string $name) : ?Command => $name === "example" ? $command : null;

        $first = AvailableCommandsListener::rewrite($this->serverPacket("example"), $lookup);
        self::assertNotNull($first);
        $second = AvailableCommandsListener::rewrite($first, $lookup);
        self::assertNotNull($second);
        self::assertEquals($first->commandData, $second->commandData);
        self::assertEquals($first->enums, $second->enums);
    }
}
