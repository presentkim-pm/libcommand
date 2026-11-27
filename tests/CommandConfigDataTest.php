<?php

declare(strict_types=1);

namespace kim\present\lib\command\tests;

use kim\present\lib\command\config\CommandConfigData;
use kim\present\lib\command\config\CommandConfigException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CommandConfigDataTest extends TestCase{
    public function testFullConfig() : void{
        $map = CommandConfigData::parse([
            "example" => [
                "name" => "example",
                "permission" => "true",
                "aliases" => ["ex", "예제"],
                "children" => [
                    "move" => ["name" => "Move", "aliases" => ["go"], "permission" => "op"],
                    "tell" => ["name" => "Tell"],
                ],
            ],
        ]);
        $data = $map["example"];
        self::assertSame("example", $data->getLabel());
        self::assertSame("example", $data->getName());
        self::assertSame("true", $data->getPermission());
        self::assertSame(["ex", "예제"], $data->getAliases());
        self::assertSame(["move", "tell"], array_keys($data->getChildren()));
        self::assertSame("Move", $data->getChild("move")?->getName());
        self::assertSame(["go"], $data->getChild("move")?->getAliases());
        self::assertSame("op", $data->getChild("tell")?->getPermission(), "op is the default");
        self::assertNull($data->getChild("nope"));
    }

    public function testPermissionSpellings() : void{
        self::assertSame("op", (new CommandConfigData("a", ["name" => "a", "permission" => "Admin"]))->getPermission());
        self::assertSame("notop", (new CommandConfigData("a", ["name" => "a", "permission" => "!op"]))->getPermission());
        self::assertSame("true", (new CommandConfigData("a", ["name" => "a", "permission" => true]))->getPermission());
        self::assertSame("false", (new CommandConfigData("a", ["name" => "a", "permission" => false]))->getPermission());
    }

    /** @return iterable<string, array{array<mixed>}> */
    public static function invalidProvider() : iterable{
        yield "no name" => [["a" => []]];
        yield "name is not a string" => [["a" => ["name" => 5]]];
        yield "unknown permission" => [["a" => ["name" => "a", "permission" => "sometimes"]]];
        yield "permission is an array" => [["a" => ["name" => "a", "permission" => []]]];
        yield "aliases is not an array" => [["a" => ["name" => "a", "aliases" => "b"]]];
        yield "alias is not a string" => [["a" => ["name" => "a", "aliases" => [1]]]];
        yield "children is not an array" => [["a" => ["name" => "a", "children" => "b"]]];
        yield "child is not an array" => [["a" => ["name" => "a", "children" => ["b" => "c"]]]];
        yield "entry is not an array" => [["a" => "b"]];
    }

    /** @param array<mixed> $map */
    #[DataProvider('invalidProvider')]
    public function testInvalid(array $map) : void{
        $this->expectException(CommandConfigException::class);
        CommandConfigData::parse($map);
    }
}
