<?php

declare(strict_types=1);

namespace kim\present\lib\command\tests;

use kim\present\lib\command\constraint\ClosureConstraint;
use kim\present\lib\command\overload\NamedOverload;
use kim\present\lib\command\overload\Overload;
use kim\present\lib\command\parameter\defaults\FloatParameter;
use kim\present\lib\command\parameter\defaults\IntegerParameter;
use kim\present\lib\command\parameter\defaults\StringParameter;
use kim\present\lib\command\parameter\defaults\TextParameter;
use kim\present\lib\command\translator\MessageTranslator;
use pocketmine\command\CommandSender;
use pocketmine\permission\PermissionManager;

final class BaseCommandTest extends CommandTestCase{
    /** @var string[] */
    private array $messages = [];

    /** @var array<int, array<int|string, mixed>> the arguments the handlers received */
    private array $handled = [];

    private function sender(bool $hasPermission = true) : CommandSender{
        $this->messages = [];
        $this->handled = [];
        return $this->createSender($this->messages, $hasPermission);
    }

    private function handler(string $name, bool $result = true) : \Closure{
        return function(CommandSender $sender, array $args, Overload $overload) use ($name, $result) : bool{
            $this->handled[] = [$name, $args];
            return $result;
        };
    }

    public function testPermissionIsRegistered() : void{
        $command = $this->createCommand("permtest", ["permission" => "true"]);
        self::assertSame(["permtest.cmd"], $command->getPermissions());
        self::assertNotNull(PermissionManager::getInstance()->getPermission("permtest.cmd"));
    }

    public function testNameAndAliasesComeFromTheConfig() : void{
        $command = $this->createCommand("example", ["name" => "ex", "aliases" => ["e", "x"]]);
        self::assertSame("ex", $command->getName());
        self::assertSame(["e", "x"], $command->getAliases());
        self::assertSame("example", $command->getCommandLabel());
    }

    public function testSingleOverload() : void{
        $command = $this->createCommand("give");
        $command->addOverload((new Overload($command))
            ->addParameter(new StringParameter("target"))
            ->addParameter((new IntegerParameter("amount", true))->setDefault(1)->setMin(1))
            ->setHandler($this->handler("give"))
        );

        $sender = $this->sender();
        $command->execute($sender, "give", ["steve", "5"]);
        self::assertSame([["give", [0 => "steve", "target" => "steve", 1 => 5, "amount" => 5]]], $this->handled);

        $sender = $this->sender();
        $command->execute($sender, "give", ["steve"]);
        self::assertSame([["give", [0 => "steve", "target" => "steve", "amount" => 1]]], $this->handled, "the default of an omitted optional parameter");

        $sender = $this->sender();
        $command->execute($sender, "give", []);
        self::assertSame([], $this->handled);
        self::assertSame(["Usage: /give <target: string> [amount: int]"], $this->messages);

        $sender = $this->sender();
        $command->execute($sender, "give", ["steve", "many"]);
        self::assertSame([], $this->handled);
        self::assertSame([
            "'many' is not a valid number",
            "Syntax error: unexpected \"many\" at \"/give steve >>many<<\"",
            "Usage: /give <target: string> [amount: int]"
        ], $this->messages);

        $sender = $this->sender();
        $command->execute($sender, "give", ["steve", "0"]);
        self::assertSame([
            "The number you have entered (0) is too small, it must be at least 1",
            "Syntax error: unexpected \"0\" at \"/give steve >>0<<\"",
            "Usage: /give <target: string> [amount: int]"
        ], $this->messages);
    }

    public function testNamedOverloadsAreSubcommands() : void{
        $command = $this->createCommand("example", ["children" => [
            "move" => ["name" => "Move", "aliases" => ["go", "이동"]],
            "tell" => ["name" => "Tell"],
        ]]);
        $command->addOverload((new NamedOverload($command, "move"))
            ->addParameter(new FloatParameter("x"))
            ->setHandler($this->handler("move"))
        );
        $command->addOverload((new NamedOverload($command, "tell"))
            ->addParameter(new TextParameter("message"))
            ->setHandler($this->handler("tell"))
        );

        $sender = $this->sender();
        $command->execute($sender, "example", ["move", "1.5"]);
        $command->execute($sender, "example", ["GO", "2"]);
        $command->execute($sender, "example", ["이동", "3"]);
        $command->execute($sender, "example", ["tell", "hello", "big", "world"]);
        self::assertSame([
            ["move", [0 => 1.5, "x" => 1.5]],
            ["move", [0 => 2.0, "x" => 2.0]],
            ["move", [0 => 3.0, "x" => 3.0]],
            ["tell", [0 => "hello big world", "message" => "hello big world"]],
        ], $this->handled);
        self::assertSame([], $this->messages);

        $sender = $this->sender();
        $command->execute($sender, "example", ["move"]);
        self::assertSame(["Usage: /example Move <x: decimal>"], $this->messages);

        $sender = $this->sender();
        $command->execute($sender, "example", ["dance"]);
        self::assertSame(["Usage: /example <Move | Tell>"], $this->messages);

        $sender = $this->sender();
        $command->execute($sender, "example", []);
        self::assertSame(["Usage: /example <Move | Tell>"], $this->messages);
    }

    public function testSubcommandPermissions() : void{
        $command = $this->createCommand("subperm", ["permission" => "true", "children" => [
            "open" => ["name" => "Open", "permission" => "true"],
        ]]);
        $command->addOverload((new NamedOverload($command, "open"))->setHandler($this->handler("open")));
        self::assertSame("subperm.cmd.open", $command->getOverloads()[0]->getPermission());
        self::assertNotNull(PermissionManager::getInstance()->getPermission("subperm.cmd.open"));
    }

    public function testFirstFittingOverloadWins() : void{
        $command = $this->createCommand("test");
        $command->addOverload((new Overload($command))->addParameter(new IntegerParameter("n"))->setHandler($this->handler("int")));
        $command->addOverload((new Overload($command))->addParameter(new StringParameter("s"))->setHandler($this->handler("string")));

        $sender = $this->sender();
        $command->execute($sender, "test", ["12"]);
        $command->execute($sender, "test", ["abc"]);
        self::assertSame([
            ["int", [0 => 12, "n" => 12]],
            ["string", [0 => "abc", "s" => "abc"]],
        ], $this->handled);
        self::assertSame([], $this->messages, "the failure of the first overload is not told when another one fits");
    }

    public function testExtraArgumentsDoNotFitAShorterOverload() : void{
        $command = $this->createCommand("extra", ["children" => ["open" => ["name" => "open"]]]);
        //registered first: it must not take "/extra open" or "/extra other"
        $command->addOverload((new Overload($command))->setHandler($this->handler("none")));
        $command->addOverload((new NamedOverload($command, "open"))->setHandler($this->handler("open")));
        $command->addOverload((new Overload($command))->addParameter(new IntegerParameter("n"))->setHandler($this->handler("int")));

        $sender = $this->sender();
        $command->execute($sender, "extra", []);
        $command->execute($sender, "extra", ["open"]);
        $command->execute($sender, "extra", ["5"]);
        self::assertSame([
            ["none", []],
            ["open", []],
            ["int", [0 => 5, "n" => 5]],
        ], $this->handled);
        self::assertSame([], $this->messages);

        //"5 6" fits none: the failure told is the one of an overload that takes arguments, not of the shorter one
        $command->execute($sender, "extra", ["5", "6"]);
        self::assertCount(3, $this->handled);
        self::assertContains("Usage: /extra <n: int>", $this->messages);
    }

    public function testHandlerReturningFalseShowsTheUsage() : void{
        $command = $this->createCommand("test");
        $command->addOverload((new Overload($command))->addParameter(new StringParameter("s"))->setHandler($this->handler("no", false)));
        $sender = $this->sender();
        $command->execute($sender, "test", ["x"]);
        self::assertSame(["Usage: /test <s: string>"], $this->messages);
    }

    public function testConstraint() : void{
        $command = $this->createCommand("test");
        $command->addConstraint(new ClosureConstraint(
            fn(CommandSender $sender, \kim\present\lib\command\BaseCommand $command, array $args) : bool => false,
            function(CommandSender $sender, \kim\present\lib\command\BaseCommand $command, array $args) : void{
                $command->sendMessage($sender, "commands.generic.onlyPlayer");
            }
        ));
        $command->addOverload((new Overload($command))->setHandler($this->handler("x")));
        $sender = $this->sender();
        $command->execute($sender, "test", []);
        self::assertSame([], $this->handled);
        self::assertSame(["Available in game only"], $this->messages);
    }

    public function testOverloadConstraintAndPermission() : void{
        $command = $this->createCommand("test");
        $command->addOverload((new Overload($command))->setHandler($this->handler("x")));
        $sender = $this->sender(false);
        $command->execute($sender, "test", []);
        self::assertSame([], $this->handled);
        self::assertNotSame([], $this->messages, "the sender is told that the permission is missing");
    }

    public function testDisabledPluginDoesNothing() : void{
        $command = $this->createCommand("test", [], false);
        $command->addOverload((new Overload($command))->setHandler($this->handler("x")));
        $sender = $this->sender();
        $command->execute($sender, "test", []);
        self::assertSame([], $this->handled);
        self::assertSame([], $this->messages);
    }

    public function testTranslator() : void{
        $command = $this->createCommand("test", ["children" => ["move" => ["name" => "Move"]]]);
        $command->setTranslator(new class implements MessageTranslator{
            public function translate(string $id, array $params = [], ?CommandSender $sender = null) : ?string{
                return match($id){
                    "commands.test.description" => "A test command",
                    "commands.test.move.name" => "이동",
                    "commands.test.move.parameter.x" => "좌표",
                    "commands.generic.usage" => \kim\present\lib\command\translator\DefaultMessages::replace("사용법: {%0}", $params),
                    default => null,
                };
            }
        });
        $command->addOverload((new NamedOverload($command, "move"))->addParameter(new FloatParameter("x"))->setHandler($this->handler("move")));

        $sender = $this->sender();
        $command->execute($sender, "test", ["이동"]);
        self::assertSame(["사용법: /test 이동 <좌표: decimal>"], $this->messages);

        $sender = $this->sender();
        $command->execute($sender, "test", ["move", "1"]);
        self::assertSame("move", $this->handled[0][0] ?? null, "the configured name still works");
        self::assertSame("commands.test.unknown", $command->getMessage("commands.test.unknown"));
        self::assertNull($command->findMessage("commands.test.unknown"));
    }

    public function testParametersAreValidated() : void{
        $command = $this->createCommand("test");
        $overload = new Overload($command);
        $overload->addParameter((new TextParameter("text")));
        $this->expectException(\InvalidArgumentException::class);
        $overload->addParameter(new StringParameter("after"));
    }

    public function testOptionalBeforeRequiredIsRejected() : void{
        $overload = new Overload($this->createCommand("test"));
        $overload->addParameter(new StringParameter("a", true));
        $this->expectException(\InvalidArgumentException::class);
        $overload->addParameter(new StringParameter("b"));
    }

    public function testDuplicateParameterIsRejected() : void{
        $overload = new Overload($this->createCommand("test"));
        $overload->addParameter(new StringParameter("a"));
        $this->expectException(\InvalidArgumentException::class);
        $overload->addParameter(new StringParameter("a"));
    }

    public function testNetworkOverloads() : void{
        $command = $this->createCommand("test", ["children" => ["move" => ["name" => "Move", "aliases" => ["go"]]]]);
        $command->addOverload((new NamedOverload($command, "move"))->addParameter(new FloatParameter("x", true)));
        $command->addOverload((new Overload($command))->addParameter(new StringParameter("name")));

        [$named, $plain] = $command->toNetworkOverloads();
        $parameters = $named->getParameters();
        self::assertCount(2, $parameters);
        self::assertSame("Move", $parameters[0]->paramName);
        self::assertSame(["Move", "go"], $parameters[0]->enum?->getValues());
        self::assertFalse($parameters[0]->isOptional);
        self::assertSame("x", $parameters[1]->paramName);
        self::assertTrue($parameters[1]->isOptional);

        self::assertCount(1, $plain->getParameters());
        self::assertFalse($plain->isChaining());
    }
}
