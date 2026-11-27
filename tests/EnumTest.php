<?php

declare(strict_types=1);

namespace kim\present\lib\command\tests;

use kim\present\lib\command\enum\Enum;
use pocketmine\network\mcpe\protocol\types\command\CommandHardEnum;
use pocketmine\network\mcpe\protocol\types\command\CommandSoftEnum;
use PHPUnit\Framework\TestCase;

final class EnumTest extends TestCase{
    public function testValuesAreQuotedWhenTheyHaveSpaces() : void{
        $enum = new Enum("test", ["one" => 1, "two words" => 2, 3 => 3]);
        self::assertSame(["one", "\"two words\"", "3"], $enum->getValues());
        self::assertSame(2, $enum->get("two words"));
        self::assertTrue($enum->has("3"));
        self::assertFalse($enum->has("four"));
    }

    public function testFixedEnumIsHard() : void{
        $enum = new Enum("fixed", ["a" => 1]);
        $network = $enum->toNetwork();
        self::assertInstanceOf(CommandHardEnum::class, $network);
        self::assertSame("fixed", $network->getName());
        self::assertSame(["a"], $network->getValues());
        self::assertSame($network, $enum->toNetwork(), "the same object is sent while nothing changes");
    }

    public function testDynamicEnumIsSoftAndNotifies() : void{
        $updates = [];
        $enum = new Enum("dynamic", ["a" => 1], true, function(Enum $enum) use (&$updates) : void{
            $updates[] = $enum->getValues();
        });
        $before = $enum->toNetwork();
        self::assertInstanceOf(CommandSoftEnum::class, $before);

        $enum->set("b", 2);
        $enum->set("b", 2); //no change
        $enum->remove("a");
        $enum->remove("zzz"); //no change
        $enum->setAll(["x" => 1, "y" => 2]);
        self::assertSame([["a", "b"], ["b"], ["x", "y"]], $updates);

        $after = $enum->toNetwork();
        self::assertNotSame($before, $after);
        self::assertSame(["x", "y"], $after->getValues());
    }

    public function testFixedEnumDoesNotNotify() : void{
        $called = false;
        $enum = new Enum("fixed", [], false, function() use (&$called) : void{
            $called = true;
        });
        $enum->set("a", 1);
        self::assertFalse($called);
        self::assertInstanceOf(CommandHardEnum::class, $enum->toNetwork());
    }
}
