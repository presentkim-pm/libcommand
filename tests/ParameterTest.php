<?php

declare(strict_types=1);

namespace kim\present\lib\command\tests;

use kim\present\lib\command\enum\Enum;
use kim\present\lib\command\parameter\additions\BooleanParameter;
use kim\present\lib\command\parameter\additions\ConstParameter;
use kim\present\lib\command\parameter\defaults\EnumParameter;
use kim\present\lib\command\parameter\defaults\FloatParameter;
use kim\present\lib\command\parameter\defaults\IntegerParameter;
use kim\present\lib\command\parameter\defaults\JsonParameter;
use kim\present\lib\command\parameter\defaults\StringParameter;
use kim\present\lib\command\parameter\defaults\TextParameter;
use kim\present\lib\command\parameter\defaults\Vector3Parameter;
use pocketmine\math\Vector3;
use pocketmine\network\mcpe\protocol\AvailableCommandsPacket;
use pocketmine\network\mcpe\protocol\types\command\CommandHardEnum;
use pocketmine\network\mcpe\protocol\types\command\CommandSoftEnum;

final class ParameterTest extends CommandTestCase{
    /** @var string[] */
    private array $messages = [];

    private function sender() : \pocketmine\command\CommandSender{
        $this->messages = [];
        return $this->createSender($this->messages);
    }

    public function testInteger() : void{
        $sender = $this->sender();
        $parameter = (new IntegerParameter("amount"))->setMin(1)->setMax(10);
        self::assertSame(5, $parameter->parseSilent($sender, "5"));
        self::assertSame(5, $parameter->parseSilent($sender, "5.9"));
        self::assertNull($parameter->parseSilent($sender, "0"));
        self::assertNull($parameter->parseSilent($sender, "11"));
        self::assertNull($parameter->parseSilent($sender, "abc"));
        self::assertTrue($parameter->valid($sender, "7"));
        self::assertFalse($parameter->valid($sender, "seven"));
        self::assertSame(AvailableCommandsPacket::ARG_TYPE_INT, $parameter->getType());
    }

    public function testFloat() : void{
        $sender = $this->sender();
        $parameter = new FloatParameter("speed");
        self::assertSame(1.5, $parameter->parseSilent($sender, "1.5"));
        self::assertSame(-2.0, $parameter->parseSilent($sender, "-2"));
        self::assertNull($parameter->parseSilent($sender, "x"));
        self::assertSame(AvailableCommandsPacket::ARG_TYPE_FLOAT, $parameter->getType());
    }

    public function testEnumExactAndPrefix() : void{
        $sender = $this->sender();
        $enum = new Enum("names", ["steve" => "S", "stevenson" => "SN", "alex" => "A"]);

        $exact = (new EnumParameter("who"))->setEnum($enum);
        self::assertSame("S", $exact->parseSilent($sender, "Steve"));
        self::assertNull($exact->parseSilent($sender, "ste"));
        self::assertNull($exact->parseSilent($sender, "bob"));

        $prefix = (new EnumParameter("who"))->setEnum($enum)->setExact(false);
        self::assertSame("S", $prefix->parseSilent($sender, "ste"), "the shortest name wins");
        self::assertSame("SN", $prefix->parseSilent($sender, "steven"));
        self::assertSame("A", $prefix->parseSilent($sender, "AL"));
        self::assertNull($prefix->parseSilent($sender, "bob"));
        self::assertNull($prefix->parseSilent($sender, "alexa"));

        $caseSensitive = (new EnumParameter("who"))->setEnum($enum)->setCaseSensitive(true);
        self::assertNull($caseSensitive->parseSilent($sender, "Steve"));
        self::assertSame("S", $caseSensitive->parseSilent($sender, "steve"));

        self::assertNull((new EnumParameter("who"))->parseSilent($sender, "steve"), "no enum, no value");
    }

    public function testBooleanKeepsFalse() : void{
        $sender = $this->sender();
        $parameter = (new BooleanParameter("flag"))->setEnum(new Enum(Enum::BOOLEAN, ["true" => true, "false" => false]));
        self::assertTrue($parameter->parseSilent($sender, "TRUE"));
        self::assertFalse($parameter->parseSilent($sender, "false"));
        self::assertNull($parameter->parseSilent($sender, "maybe"));
    }

    public function testJson() : void{
        $sender = $this->sender();
        $parameter = new JsonParameter("data");
        self::assertSame(["a" => [1, 2]], $parameter->parseSilent($sender, '{"a": [1, 2]}'));
        self::assertNull($parameter->parseSilent($sender, "{broken"));
        self::assertNull($parameter->parseSilent($sender, "5"));
        self::assertTrue($parameter->valid($sender, '{"a": 1}'));
        self::assertFalse($parameter->valid($sender, "[1]"));
    }

    public function testVector3OfAConsole() : void{
        $sender = $this->sender();
        $parameter = new Vector3Parameter("pos");
        $vector = $parameter->parseSilent($sender, "1 -2.5 .5");
        self::assertEquals(new Vector3(1, -2.5, 0.5), $vector);
        self::assertNull($parameter->parseSilent($sender, "~ ~ ~"), "relative coordinates need a player");
        self::assertNull($parameter->parseSilent($sender, "1 2"));
        self::assertNull($parameter->parseSilent($sender, "a b c"));
        self::assertEquals(new Vector3(1, -3, 0), $parameter->setFloor(true)->parseSilent($sender, "1.9 -2.5 .5"));
    }

    public function testToNetwork() : void{
        $string = (new StringParameter("name", true))->toNetwork();
        self::assertSame("name", $string->paramName);
        self::assertTrue($string->isOptional);
        self::assertNull($string->enum);
        self::assertSame(AvailableCommandsPacket::ARG_TYPE_STRING, $string->paramType);

        $fixed = (new EnumParameter("flag"))->setEnum(new Enum("bool", ["true" => true]))->toNetwork();
        self::assertInstanceOf(CommandHardEnum::class, $fixed->enum);

        $dynamic = (new EnumParameter("who"))->setEnum(new Enum("target", [], true))->toNetwork();
        self::assertInstanceOf(CommandSoftEnum::class, $dynamic->enum);

        $postfixed = (new IntegerParameter("level"))->setPostfix("L")->toNetwork();
        self::assertSame("L", $postfixed->postfix);
    }

    public function testTextTakesTheRest() : void{
        self::assertSame(PHP_INT_MAX, (new TextParameter("message"))->getLength());
        self::assertSame(3, (new Vector3Parameter("pos"))->getLength());
        self::assertSame(1, (new StringParameter("name"))->getLength());
    }

    public function testConstParameterListsTheAliases() : void{
        $command = $this->createCommand("test");
        $overload = new \kim\present\lib\command\overload\Overload($command);
        $parameter = (new ConstParameter("Move", ["go", "Move"]))->setOverload($overload)->prepare($overload);
        self::assertSame(["Move", "go"], $parameter->getEnum()?->getValues());
        self::assertSame("Move", $parameter->parseSilent($this->sender(), "move"));
    }
}
