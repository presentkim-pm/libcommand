<?php

declare(strict_types=1);

namespace kim\present\lib\command\tests;

use kim\present\lib\command\BaseCommand;
use kim\present\lib\command\completion\CompletionBackend;
use kim\present\lib\command\completion\CompletionRegistry;
use kim\present\lib\command\completion\EasyCommandAutofillBackend;
use kim\present\lib\command\completion\PacketMergeBackend;
use kim\present\lib\command\enum\Enum;
use pocketmine\command\CommandMap;
use pocketmine\plugin\Plugin;

final class FakeBackend implements CompletionBackend{
    /** @var string[] */
    public array $calls = [];

    public function __construct(private readonly string $name, public bool $available = true){}

    public function getName() : string{
        return $this->name;
    }

    public function isAvailable() : bool{
        return $this->available;
    }

    public function activate(Plugin $plugin) : void{
        $this->calls[] = "activate";
    }

    public function register(BaseCommand $command) : void{
        $this->calls[] = "register:" . $command->getCommandLabel();
    }

    public function unregister(BaseCommand $command) : void{
        $this->calls[] = "unregister:" . $command->getCommandLabel();
    }

    public function refresh(BaseCommand $command) : void{
        $this->calls[] = "refresh:" . $command->getCommandLabel();
    }

    public function onEnumUpdate(Enum $enum) : void{
        $this->calls[] = "enum:" . $enum->getName();
    }
}

final class CompletionRegistryTest extends CommandTestCase{
    private function createPlugin() : Plugin{
        $plugin = $this->createStub(Plugin::class);
        $plugin->method("isEnabled")->willReturn(true);
        return $plugin;
    }

    public function testDefaultBackendsAreOrderedByPriority() : void{
        $backends = (new CompletionRegistry(static function(Plugin $plugin) : void{}))->getBackends();
        self::assertInstanceOf(EasyCommandAutofillBackend::class, $backends[0]);
        self::assertInstanceOf(PacketMergeBackend::class, $backends[1]);
    }

    public function testEasyCommandAutofillIsUnavailableWithoutThePlugin() : void{
        self::assertFalse((new EasyCommandAutofillBackend(static fn() : ?object => null))->isAvailable());
        self::assertFalse((new EasyCommandAutofillBackend(static fn() : object => new \stdClass()))->isAvailable());
    }

    public function testActivationPicksTheAvailableBackendWithTheHighestPriority() : void{
        $registry = new CompletionRegistry(static function(Plugin $plugin) : void{});
        $low = new FakeBackend("low");
        $high = new FakeBackend("high");
        $unavailable = new FakeBackend("unavailable", false);
        $registry->addBackend($low, 10);
        $registry->addBackend($unavailable, 50);
        $registry->addBackend($high, 20);
        self::assertNull($registry->getActiveBackend());

        self::assertSame($high, $registry->activate($this->createPlugin()));
        self::assertSame($high, $registry->getActiveBackend());
        self::assertSame(["activate"], $high->calls);
        self::assertSame([], $low->calls);
    }

    public function testSamePriorityPicksTheEarlierAdded() : void{
        $registry = new CompletionRegistry(static function(Plugin $plugin) : void{});
        $first = new FakeBackend("first");
        $registry->addBackend($first, 5);
        $registry->addBackend(new FakeBackend("second"), 5);
        self::assertSame($first, $registry->activate($this->createPlugin()));
    }

    public function testCommandsAndEnumsReachTheBackend() : void{
        $registry = new CompletionRegistry(static function(Plugin $plugin) : void{});
        $backend = new FakeBackend("fake");
        $registry->addBackend($backend, 10);
        $registry->activate($this->createPlugin());

        $command = $this->createCommand("example");
        $registry->registerCommand($command);
        $registry->refreshCommand($command);
        $registry->onEnumUpdate(new Enum("worlds", [], true));
        $registry->unregisterCommand($command);

        self::assertSame(
            ["activate", "register:example", "refresh:example", "enum:worlds", "unregister:example"],
            $backend->calls
        );
    }

    public function testCommandRegisteredBeforeActivationIsHandedOver() : void{
        $registry = new CompletionRegistry(static function(Plugin $plugin) : void{});
        $backend = new FakeBackend("fake");
        $registry->addBackend($backend, 10);
        $registry->registerCommand($this->createCommand("early"));
        self::assertSame([], $backend->calls);

        $registry->activate($this->createPlugin());
        self::assertSame(["activate", "register:early"], $backend->calls);
    }

    public function testFailingBackendFallsBackToTheNextOne() : void{
        $registry = new CompletionRegistry(static function(Plugin $plugin) : void{});
        $preferred = new FakeBackend("preferred");
        $fallback = new FakeBackend("fallback");
        $registry->addBackend($preferred, 20);
        $registry->addBackend($fallback, 10);
        $registry->activate($this->createPlugin());
        $registry->registerCommand($this->createCommand("example"));

        $preferred->available = false; //what a backend does when a call fails
        $registry->refreshCommand($this->createCommand("other"));

        self::assertSame($fallback, $registry->getActiveBackend());
        self::assertSame(["activate", "register:example"], $fallback->calls, "the registered commands are handed over");
        self::assertSame(["activate", "register:example", "refresh:other"], $preferred->calls);
    }

    public function testBaseCommandRegistersItselfToTheRegistry() : void{
        $registry = new CompletionRegistry(static function(Plugin $plugin) : void{});
        $backend = new FakeBackend("fake");
        $registry->addBackend($backend, 10);
        $registry->activate($this->createPlugin());
        CompletionRegistry::setInstance($registry);
        try{
            $command = $this->createCommand("example");
            $map = $this->createStub(CommandMap::class);
            $command->register($map);
            $command->unregister($map);
            self::assertSame(["activate", "register:example", "unregister:example"], $backend->calls);
        }finally{
            CompletionRegistry::setInstance(null);
        }
    }
}
