<?php

declare(strict_types=1);

namespace kim\present\lib\command\tests;

use kim\present\lib\command\overload\NamedOverload;
use kim\present\lib\command\overload\Overload;
use kim\present\lib\command\parameter\defaults\IntegerParameter;
use kim\present\lib\command\parameter\defaults\StringParameter;
use kim\present\lib\command\parameter\defaults\TextParameter;

final class SyntaxMessageTest extends CommandTestCase{
    /** @var string[] */
    private array $messages = [];

    private function plain() : \kim\present\lib\command\BaseCommand{
        $command = $this->createCommand("give");
        $command->addOverload((new Overload($command))
            ->addParameter(new StringParameter("target"))
            ->addParameter(new IntegerParameter("amount"))
            ->addParameter(new IntegerParameter("extra", true))
            ->setHandler(static fn() : bool => true)
        );
        return $command;
    }

    public function testTheInvalidArgumentIsMarked() : void{
        $this->messages = [];
        $this->plain()->execute($this->createSender($this->messages), "give", ["steve", "many", "3"]);
        self::assertSame([
            "'many' is not a valid number",
            "Syntax error: unexpected \"many\" at \"/give steve >>many<< 3\"",
            "Usage: /give <target: string> <amount: int> [extra: int]"
        ], $this->messages);
    }

    public function testFirstAndLastArgument() : void{
        $this->messages = [];
        $command = $this->createCommand("n");
        $command->addOverload((new Overload($command))->addParameter(new IntegerParameter("a"))->setHandler(static fn() : bool => true));
        $command->execute($this->createSender($this->messages), "n", ["x"]);
        self::assertSame("Syntax error: unexpected \"x\" at \"/n >>x<<\"", $this->messages[1]);

        $this->messages = [];
        $this->plain()->execute($this->createSender($this->messages), "give", ["steve", "5", "z"]);
        self::assertSame("Syntax error: unexpected \"z\" at \"/give steve 5 >>z<<\"", $this->messages[1]);
    }

    public function testSubcommandPositionCountsTheName() : void{
        $this->messages = [];
        $command = $this->createCommand("example");
        $command->addOverload((new NamedOverload($command, "move"))
            ->addParameter(new IntegerParameter("x"))
            ->addParameter(new IntegerParameter("y"))
            ->setHandler(static fn() : bool => true)
        );
        $command->execute($this->createSender($this->messages), "example", ["move", "1", "up"]);
        self::assertSame("Syntax error: unexpected \"up\" at \"/example move 1 >>up<<\"", $this->messages[1]);
    }

    public function testNothingIsMarkedWhenArgumentsAreMissing() : void{
        $this->messages = [];
        $this->plain()->execute($this->createSender($this->messages), "give", ["steve"]);
        self::assertSame(["Usage: /give <target: string> <amount: int> [extra: int]"], $this->messages);
    }

    public function testTranslatedSyntaxMessage() : void{
        $this->messages = [];
        $command = $this->createCommand("n");
        $command->setTranslator(new \kim\present\lib\command\translator\ClosureMessageTranslator(
            static fn(string $id, array $params) : ?string => $id === "commands.generic.syntax"
                ? \kim\present\lib\command\translator\DefaultMessages::replace("문법 오류: {%0}>>{%1}<<{%2}", $params) : null
        ));
        $command->addOverload((new Overload($command))->addParameter(new IntegerParameter("a"))->addParameter(new TextParameter("t", true))->setHandler(static fn() : bool => true));
        $command->execute($this->createSender($this->messages), "n", ["x", "b"]);
        self::assertSame("문법 오류: /n >>x<< b", $this->messages[1] ?? null);
    }
}
