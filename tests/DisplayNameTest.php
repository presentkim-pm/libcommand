<?php

declare(strict_types=1);

namespace kim\present\lib\command\tests;

use kim\present\lib\command\enum\Enum;
use kim\present\lib\command\overload\Overload;
use kim\present\lib\command\parameter\defaults\EnumParameter;
use kim\present\lib\command\translator\ClosureMessageTranslator;
use pocketmine\command\CommandSender;

final class DisplayNameTest extends CommandTestCase{
    private function enumParameter(?string $displayName = null) : EnumParameter{
        $parameter = (new EnumParameter("mode"))
            ->setEnum(new Enum("consoleexporter.mode", ["a" => 1, "b" => 2]))
            ->setDisplayName($displayName);
        return $parameter;
    }

    public function testUsageShowsTheParameterNameByDefault() : void{
        $command = $this->createCommand("exporter");
        $command->addOverload((new Overload($command))->addParameter($this->enumParameter()));

        self::assertSame("/exporter <mode>", $command->getUsage());
        $network = $command->toNetworkOverloads()[0]->getParameters()[0];
        self::assertSame("consoleexporter.mode", $network->enum?->getName(), "the client still gets the unique enum name");
    }

    public function testUsageShowsTheDisplayName() : void{
        $command = $this->createCommand("exporter");
        $command->addOverload((new Overload($command))->addParameter($this->enumParameter("export mode")));

        self::assertSame("/exporter <mode: export mode>", $command->getUsage());
        self::assertSame("consoleexporter.mode", $command->toNetworkOverloads()[0]->getParameters()[0]->enum?->getName());
    }

    public function testDisplayNameCanBeATranslationKey() : void{
        $command = $this->createCommand("exporter");
        $command->setTranslator(new ClosureMessageTranslator(
            static fn(string $id, array $params, ?CommandSender $sender) : ?string => $id === "exporter.mode" ? "내보내기 방식" : null
        ));
        $command->addOverload((new Overload($command))->addParameter($this->enumParameter("exporter.mode")));

        self::assertSame("/exporter <mode: 내보내기 방식>", $command->getUsage());
    }
}
