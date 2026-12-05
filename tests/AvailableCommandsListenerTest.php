<?php

declare(strict_types=1);

namespace kim\present\lib\command\tests;

use kim\present\lib\command\enum\Enum;
use kim\present\lib\command\listener\AvailableCommandsListener;
use kim\present\lib\command\overload\NamedOverload;
use kim\present\lib\command\overload\Overload;
use kim\present\lib\command\parameter\defaults\EnumParameter;
use kim\present\lib\command\parameter\defaults\IntegerParameter;
use kim\present\lib\command\parameter\defaults\StringParameter;
use kim\present\lib\command\translator\ClosureMessageTranslator;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\network\mcpe\NetworkSession;
use pocketmine\network\mcpe\protocol\AvailableCommandsPacket;
use pocketmine\network\mcpe\protocol\serializer\AvailableCommandsPacketAssembler;
use pocketmine\network\mcpe\protocol\serializer\AvailableCommandsPacketDisassembler;
use pocketmine\network\mcpe\protocol\types\command\CommandData;
use pocketmine\network\mcpe\protocol\types\command\CommandHardEnum;
use pocketmine\network\mcpe\protocol\types\command\CommandOverload;
use pocketmine\network\mcpe\protocol\types\command\CommandParameter;
use pocketmine\network\mcpe\protocol\types\command\CommandPermissions;

use function array_map;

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

        $other = self::createStub(Command::class);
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
        //nothing is left to merge
        self::assertNull(AvailableCommandsListener::rewrite($first, $lookup));
    }

    private function placeholder() : CommandOverload{
        return new CommandOverload(false, [CommandParameter::standard("args", AvailableCommandsPacket::ARG_TYPE_RAWTEXT, 0, true)]);
    }

    /**
     * A packet as another plugin leaves it: the command has the given overloads instead of the placeholder
     *
     * @param CommandOverload[] $overloads
     */
    private function packetWith(string $name, string $description, array $overloads) : AvailableCommandsPacket{
        return AvailableCommandsPacketAssembler::assemble(
            [new CommandData($name, $description, 0, CommandPermissions::NORMAL, null, $overloads, [])],
            [],
            []
        );
    }

    /** @return CommandOverload[] */
    private function overloadsOf(AvailableCommandsPacket $packet, string $name) : array{
        foreach(AvailableCommandsPacketDisassembler::disassemble($packet)->commandData as $data){
            if($data->name === $name){
                return $data->overloads;
            }
        }
        self::fail("$name is not in the packet");
    }

    /** @param CommandOverload[] $overloads
     *
     * @return list<list<string>> the names of the parameters */
    private function namesOf(array $overloads) : array{
        return array_values(array_map(
            static fn(CommandOverload $overload) : array => array_values(array_map(static fn(CommandParameter $p) : string => $p->paramName, $overload->getParameters())),
            $overloads
        ));
    }

    private function exampleCommand() : \kim\present\lib\command\BaseCommand{
        $command = $this->createCommand("example");
        $command->addOverload((new Overload($command))->addParameter(new StringParameter("name")));
        return $command;
    }

    public function testPlaceholderIsDroppedAndOverloadsAreAdded() : void{
        $command = $this->exampleCommand();
        $lookup = static fn(string $name) : ?Command => $name === "example" ? $command : null;

        $packet = AvailableCommandsListener::rewrite($this->serverPacket("example"), $lookup);
        self::assertNotNull($packet);
        self::assertSame([["name"]], $this->namesOf($this->overloadsOf($packet, "example")));
    }

    public function testForeignOverloadsAreKept() : void{
        $command = $this->exampleCommand();
        $lookup = static fn(string $name) : ?Command => $name === "example" ? $command : null;
        $foreign = new CommandOverload(true, [CommandParameter::standard("count", AvailableCommandsPacket::ARG_TYPE_INT)]);

        $packet = AvailableCommandsListener::rewrite($this->packetWith("example", "d", [$this->placeholder(), $foreign]), $lookup);
        self::assertNotNull($packet);
        $overloads = $this->overloadsOf($packet, "example");
        self::assertSame([["count"], ["name"]], $this->namesOf($overloads));
        self::assertTrue($overloads[0]->isChaining(), "the chaining flag of the foreign overload is kept");
    }

    public function testExistingPlaceholderOnlyCommandKeepsItWithoutOverloads() : void{
        $command = $this->createCommand("example");
        $lookup = static fn(string $name) : ?Command => $name === "example" ? $command : null;
        self::assertNull(AvailableCommandsListener::rewrite($this->serverPacket("example"), $lookup));
    }

    public function testIdenticalOverloadIsNotAddedTwice() : void{
        $command = $this->exampleCommand();
        $lookup = static fn(string $name) : ?Command => $name === "example" ? $command : null;
        $same = new CommandOverload(false, [CommandParameter::standard("name", AvailableCommandsPacket::ARG_TYPE_STRING)]);

        self::assertNull(
            AvailableCommandsListener::rewrite($this->packetWith("example", "d", [$same]), $lookup),
            "nothing to change: the overload is there"
        );

        $other = new CommandOverload(false, [CommandParameter::standard("name", AvailableCommandsPacket::ARG_TYPE_INT)]);
        $packet = AvailableCommandsListener::rewrite($this->packetWith("example", "d", [$other]), $lookup);
        self::assertNotNull($packet);
        self::assertCount(2, $this->overloadsOf($packet, "example"), "a different type is a different overload");
    }

    public function testMergingTwiceGivesTheSamePacket() : void{
        $command = $this->exampleCommand();
        $lookup = static fn(string $name) : ?Command => $name === "example" ? $command : null;
        $foreign = new CommandOverload(false, [CommandParameter::standard("count", AvailableCommandsPacket::ARG_TYPE_INT)]);

        $first = AvailableCommandsListener::rewrite($this->packetWith("example", "d", [$this->placeholder(), $foreign]), $lookup);
        self::assertNotNull($first);
        self::assertNull(AvailableCommandsListener::rewrite($first, $lookup));
    }

    public function testEnumOfAnotherPluginWithTheSameNameIsNotMixedUp() : void{
        $command = $this->createCommand("example");
        $command->addOverload((new Overload($command))->addParameter(new EnumParameter("flag", false, new Enum("bool", ["true" => true, "false" => false]))));
        $lookup = static fn(string $name) : ?Command => $name === "example" ? $command : null;
        $foreignEnum = new CommandHardEnum("bool", ["yes", "no"]);
        $foreign = new CommandOverload(false, [CommandParameter::enum("answer", $foreignEnum, 0)]);

        $packet = AvailableCommandsListener::rewrite($this->packetWith("example", "d", [$foreign]), $lookup);
        self::assertNotNull($packet);
        $overloads = $this->overloadsOf($packet, "example");
        self::assertSame(["yes", "no"], $overloads[0]->getParameters()[0]->enum?->getValues());
        $ours = $overloads[1]->getParameters()[0]->enum;
        self::assertNotNull($ours);
        self::assertStringStartsWith("bool#", $ours->getName());
        self::assertSame(["true", "false"], $ours->getValues());

        self::assertNull(AvailableCommandsListener::rewrite($packet, $lookup), "the renamed enum is the same one the next time");
    }

    public function testEnumOfAnotherCopyWithTheSameValuesIsShared() : void{
        $command = $this->createCommand("example");
        $command->addOverload((new Overload($command))->addParameter(new EnumParameter("flag", false, new Enum("bool", ["true" => true, "false" => false]))));
        $lookup = static fn(string $name) : ?Command => $name === "example" ? $command : null;
        $foreign = new CommandOverload(false, [CommandParameter::enum("flag", new CommandHardEnum("bool", ["true", "false"]), 0)]);

        self::assertNull(AvailableCommandsListener::rewrite($this->packetWith("example", "d", [$foreign]), $lookup));
    }

    public function testDescriptionIsTranslatedForThePlayer() : void{
        $command = $this->exampleCommand();
        $command->setTranslator(new ClosureMessageTranslator(
            static fn(string $id, array $params, ?CommandSender $sender) : ?string => $id === "commands.example.description" ? "translated" : null
        ));
        $lookup = static fn(string $name) : ?Command => $name === "example" ? $command : null;
        $description = $command->getDescription();
        self::assertIsString($description);
        $sender = self::createStub(CommandSender::class);

        $packet = $this->packetWith("example", $description, [$this->placeholder()]);
        $translated = AvailableCommandsListener::rewrite($packet, $lookup, $sender);
        self::assertNotNull($translated);
        self::assertSame(
            "translated",
            AvailableCommandsPacketDisassembler::disassemble($translated)->commandData[0]->description
        );

        //without a player (a packet for several of them) and with a description another plugin changed, it is left alone
        $untranslated = AvailableCommandsListener::rewrite($packet, $lookup);
        self::assertNotNull($untranslated);
        self::assertSame($description, AvailableCommandsPacketDisassembler::disassemble($untranslated)->commandData[0]->description);

        $changed = AvailableCommandsListener::rewrite($this->packetWith("example", "custom", [$this->placeholder()]), $lookup, $sender);
        self::assertNotNull($changed);
        self::assertSame("custom", AvailableCommandsPacketDisassembler::disassemble($changed)->commandData[0]->description);
    }

    public function testSingleTargetIsFoundWhateverItsKey() : void{
        $first = self::createStub(NetworkSession::class);
        $second = self::createStub(NetworkSession::class);
        //DataPacketSendEvent keeps the keys of the session list, e.g. [7 => $session] for a packet sent to one player
        self::assertSame($first, AvailableCommandsListener::singleTarget([7 => $first]));
        self::assertSame($first, AvailableCommandsListener::singleTarget(["a" => $first]));
        self::assertNull(AvailableCommandsListener::singleTarget([3 => $first, 9 => $second]));
        self::assertNull(AvailableCommandsListener::singleTarget([]));
    }
}
