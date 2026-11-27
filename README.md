<!-- PROJECT BADGES -->
<div align="center">

[![Packagist][packagist-badge]][packagist-url]
[![CI][ci-badge]][ci-url]
[![Stars][stars-badge]][stars-url]
[![License][license-badge]][license-url]

</div>


<!-- PROJECT LOGO -->
<br />
<div align="center">
  <img src="https://raw.githubusercontent.com/presentkim-pm/libcommand/main/assets/icon.png" alt="Logo" width="80" height="80"/>
  <h3>libcommand</h3>
  <p align="center">
    Command library for PocketMine-MP: typed parameters, overloads, subcommands and client-side autocompletion.

[Packagist][packagist-url] · [Changelog](CHANGELOG.md) · [Report a bug][issues-url] · [Request a feature][issues-url]

  </p>
</div>



### Overview

- **What it does**
  - Describes a command as **overloads** of typed **parameters** instead of parsing `$args` by hand.
  - Tells the clients the parameters (types, enums, optional flags), so they autocomplete and validate the command.
  - Names, aliases and default permissions of commands and subcommands are configurable (`command.yml`).
  - Messages are translatable.
- **Key concepts**
  - `BaseCommand` - a PocketMine `Command` made of `Overload`s and `Constraint`s.
  - `Overload` / `NamedOverload` - one way to call the command; a named overload is a subcommand.
  - `Parameter` - `String`, `Text`, `Integer`, `Float`, `Value`, `Json`, `Command`, `Vector3` (with `~`), `Enum`, `Player`,
    `Boolean`, `Const`, `World`, `Item`, `Block`.
  - `Enum` / `EnumFactory` - values the parameter accepts and the client completes: fixed (hard enum) or dynamic like the
    online players (soft enum).
  - `Constraint` - `InGameConstraint`, `ConsoleConstraint`, `ClosureConstraint`.
  - `MessageTranslator` - your language system for the messages of the commands.

---

### Installation & Requirements

- **Server**
  - [axolotl-pm/PocketMine-MP](https://github.com/axolotl-pm/PocketMine-MP) `5.51` (BedrockProtocol 64, Bedrock `1.26.60`) or
    higher. The library needs the high level `AvailableCommandsPacketAssembler`.
  - PHP `8.4` or higher.
- **Installation**
  - `composer require presentkim/libcommand` in your plugin. At release, the
    [plugin-template](https://github.com/presentkim-pm/plugin-template) build bundles it into your phar with a shaded namespace.
- **Old versions**
  - The Poggit virion for the original [pmmp/PocketMine-MP](https://github.com/pmmp/PocketMine-MP) is kept on the
    [`legacy/pmmp-5.44`](https://github.com/presentkim-pm/libcommand/tree/legacy/pmmp-5.44) branch.
- **Development**
  - `composer install` then `composer test` runs the PHPUnit tests.

---

### Quick Start

```php
use kim\present\lib\command\BaseCommandTrait;
use kim\present\lib\command\constraint\InGameConstraint;
use kim\present\lib\command\listener\AvailableCommandsListener;
use kim\present\lib\command\listener\EnumUpdateListener;
use kim\present\lib\command\overload\NamedOverload;
use kim\present\lib\command\overload\Overload;
use kim\present\lib\command\parameter\defaults\PlayerParameter;
use kim\present\lib\command\parameter\defaults\IntegerParameter;
use kim\present\lib\command\parameter\defaults\TextParameter;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;
use pocketmine\plugin\PluginBase;

final class Main extends PluginBase{
    use BaseCommandTrait; // reads plugin_data/<Plugin>/command.yml, see resources-example/

    protected function onEnable() : void{
        AvailableCommandsListener::register($this); // autocompletion in the clients
        EnumUpdateListener::register($this);        // keeps the player / world lists up to date

        $command = $this->getBaseCommand()->addConstraint(new InGameConstraint());

        // /example move <target> [amount]
        $command->addOverload((new NamedOverload($command, "move"))
            ->addParameter((new PlayerParameter("target"))->setExact(false))
            ->addParameter((new IntegerParameter("amount", true))->setMin(1)->setDefault(1))
            ->setHandler(function(CommandSender $sender, array $args, Overload $overload) : bool{
                /** @var Player $target */
                $target = $args["target"];
                $sender->sendMessage("Moving {$target->getName()} by {$args["amount"]}");
                return true; // false shows the usage
            })
        );

        // /example tell <message...>
        $command->addOverload((new NamedOverload($command, "tell"))
            ->addParameter(new TextParameter("message"))
            ->setHandler(function(CommandSender $sender, array $args, Overload $overload) : bool{
                $sender->sendMessage($args["message"]);
                return true;
            })
        );

        $this->getServer()->getCommandMap()->register($this->getName(), $command);
    }
}
```

`resources/command/eng.yml` of your plugin (copied to `command.yml` on the first start, see `resources-example/`):

```yaml
example:
  name: "example"
  permission: "op"        # true | false | op | notop
  aliases: ["examplecommand"]
  children:
    move:
      name: "Move"
      aliases: ["go"]
      permission: "op"
    tell:
      name: "Tell"
```

Permissions are registered for you: `example.cmd`, `example.cmd.move` and `example.cmd.tell`.

#### Messages

The messages of the library (`commands.generic.*`) are built in, in English. To translate them, and the messages of your
commands (`commands.<label>.description`, `commands.<label>.<subcommand>.name`,
`commands.<label>.<subcommand>.parameter.<parameter>`, ...), implement `MessageTranslator` and give it to the command
(`$command->setTranslator()`), or implement `MessageTranslatorHolder` in your plugin class when you use `BaseCommandTrait`.

---

### License

Distributed under the **MIT License**. See [LICENSE][license-url] for more information.

-----

[author-discord]: https://discordapp.com/users/345772340279508993

[packagist-badge]: https://img.shields.io/packagist/v/presentkim/libcommand.svg?style=for-the-badge

[packagist-url]: https://packagist.org/packages/presentkim/libcommand

[ci-badge]: https://img.shields.io/github/actions/workflow/status/presentkim-pm/libcommand/ci.yml?branch=main&style=for-the-badge&label=CI

[ci-url]: https://github.com/presentkim-pm/libcommand/actions/workflows/ci.yml

[stars-badge]: https://img.shields.io/github/stars/presentkim-pm/libcommand.svg?style=for-the-badge

[stars-url]: https://github.com/presentkim-pm/libcommand/stargazers

[license-badge]: https://img.shields.io/github/license/presentkim-pm/libcommand.svg?style=for-the-badge

[license-url]: https://github.com/presentkim-pm/libcommand/blob/main/LICENSE

[issues-url]: https://github.com/presentkim-pm/libcommand/issues
