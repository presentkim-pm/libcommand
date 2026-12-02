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
use kim\present\lib\command\completion\CompletionRegistry;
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
        CompletionRegistry::getInstance()->activate($this); // autocompletion in the clients, and the player / world lists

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
`commands.<label>.<subcommand>.description`, `commands.<label>.<subcommand>.parameter.<parameter>`, ...), implement
`MessageTranslator` and give it to the command (`$command->setTranslator()`), or implement `MessageTranslatorHolder` in your
plugin class when you use `BaseCommandTrait`.

| Key | Parameters | Default (English) |
|-----|------------|-------------------|
| `commands.generic.syntax` | `{%0}` the text before the invalid argument, `{%1}` the invalid argument, `{%2}` the text after it | `Syntax error: unexpected "{%1}" at "{%0}>>{%1}<<{%2}"` |
| `commands.generic.help.header` | `{%0}` the command | `Subcommands of /{%0}` |
| `commands.generic.help.entry` | `{%0}` the command, `{%1}` the subcommand and its parameters, `{%2}` the description | `/{%0} {%1} - {%2}` |
| `commands.generic.help.entryNoDescription` | `{%0}`, `{%1}` as above | `/{%0} {%1}` |
| `commands.generic.help.empty` | | `There is no subcommand you can use` |

#### Display names of parameters

The usage shows an enum parameter as `<name: enum name>`, and the enum name is the unique id the client gets
(e.g. `consoleexporter.mode`). Give the parameter a display name to show something readable instead. By default the usage
shows just the name of the parameter (`<mode>`):

```php
$parameter = (new EnumParameter("mode"))
    ->setEnum($modeEnum)                   // the enum keeps its unique name in the packet
    ->setDisplayName("export-mode");       // /cmd <mode: export-mode>
```

The display name can be a translation key: when the translator of the command knows the id for the sender, the translation is
shown (in the language of the player), otherwise the text itself.

#### Commands without parameters

A command without parameters is a command with one `Overload` that has no parameters. It gets everything the other commands
get: the translated description (`commands.<label>.description`) and the overload merge, which replaces the placeholder
`[args: text]` of the server with the empty overload. (A command with no overload at all keeps the placeholder, as it parses
its own arguments.)

```php
$command = $this->getBaseCommand(); // "reload" in command.yml
$command->addOverload((new Overload($command))->setHandler(function(CommandSender $sender) : bool{
    $this->reloadConfig();
    $sender->sendMessage("Reloaded");
    return true;
}));
$this->getServer()->getCommandMap()->register($this->getName(), $command);
```

#### Where the arguments go wrong

When an argument is invalid, the sender gets the message of the parameter (e.g. `'many' is not a valid number`), then the
position, like in the vanilla commands, then the usage:

```
'many' is not a valid number
Syntax error: unexpected "many" at "/give steve >>many<< 3"
Usage: /give <target: string> <amount: int> [extra: int]
```

The position is `commands.generic.syntax`. It is not sent when arguments are missing (the usage is enough).

#### Automatic `help`

`$command->enableHelp()` adds the `help` subcommand to a command with subcommands (`NamedOverload`s). It lists the subcommands
the sender has the permission for, with the usage and the description. Call it after the other subcommands are added. Its
name, aliases and permission are configured like those of any subcommand (`children.help` in `command.yml`; the permission is
`<label>.cmd.help`). It throws if you have a subcommand labeled `help` already.

The description of a subcommand is `commands.<label>.<subcommand>.description` (the label is the key in `children`, not the
configured name):

```ini
commands.example.move.description = Moves a player
commands.example.help.description = Shows the subcommands
```

```
Subcommands of /example
/example move <target: player> [amount: int] - Moves a player
/example tell <message: text> - Sends a message
```

A subcommand without a description is listed without the ` - ...` part.

---

### Autocompletion

#### Merging with other plugins

The server sends every command with one placeholder overload (an optional raw text named `args`). libcommand does **not**
overwrite the overloads of the commands; for each of its `BaseCommand`s in the `AvailableCommandsPacket` it

- drops only that placeholder and keeps every other overload (e.g. the ones another plugin or a
  [CortexPE/Commando](https://github.com/CortexPE/Commando)-based plugin put there),
- adds its overloads that are not in the command yet (same parameters: name, type, flags, optional flag, postfix, enum name
  and values; the chaining flag is kept),
- leaves the commands that are not `BaseCommand`s untouched.

Merging twice, or in any order, gives the same packet, so it is fine that every plugin has its own shaded copy of the library
and each copy rewrites the same packet. CortexPE/Commando and its forks are virions shaded into each plugin, not plugins you
can detect, so this merge is how libcommand lives with them.

The client identifies a hard enum by its name. If the name is used by another enum with different values, the enum of
libcommand is renamed to `<name>#<hash of the values>`. The names of dynamic (soft) enums are not renamed, because the updates
of their values are sent by name: give your own enums unique names (e.g. a prefix of your plugin).

#### Backends

`CompletionRegistry::activate($plugin)` picks, once, the available `CompletionBackend` with the highest priority.
`AvailableCommandsListener::register()` and `EnumUpdateListener::register()` do the same, so old code keeps working.

| Backend | Priority | Used when |
|---------|---------:|-----------|
| `EasyCommandAutofillBackend` | 100 | the plugin [EasyCommandAutofill](https://github.com/jasonw4331/EasyCommandAutofill) is enabled and works with this protocol |
| `PacketMergeBackend` | 0 | always (the default: the merge above and `UpdateSoftEnumPacket` for the dynamic enums) |

With EasyCommandAutofill, that plugin rebuilds the whole command list itself, so libcommand gives it the commands
(`addManualOverride()`, `addSoftEnum()`, ...) and does not rewrite the packets. It is reached by its name and methods only,
there is no dependency on its classes. If it does not fit (an old version that uses classes the protocol of axolotl-pm
does not have) or a call fails, libcommand logs once at debug level and uses `PacketMergeBackend`. Through that plugin the
data is the same for every player, so the description of the commands is not translated per player, and a command can not
be removed from it.

To add your own backend implement `CompletionBackend` and register it with a priority before the library is activated:

```php
$registry = CompletionRegistry::getInstance();
$registry->addBackend(new MyBackend(), 50); // higher is preferred, used if isAvailable()
$registry->activate($this);
```

A backend that fails at runtime starts to return `false` from `isAvailable()`, and the next backend takes over (the
registered commands are handed to it).

#### Translated descriptions

`ClosureMessageTranslator` makes a `MessageTranslator` of a closure. When the translator knows
`commands.<label>.description` for a player, and nobody changed the description of the command in the packet, the client
gets the translated description (for a packet that is sent to a single player). With
[libmultilingual](https://github.com/presentkim-pm/libmultilingual):

```php
$this->getBaseCommand()->setTranslator(new ClosureMessageTranslator(
    fn(string $id, array $params, ?CommandSender $sender) : ?string => $this->translator->hasKey($id, $sender instanceof Player ? $sender->getLocale() : null)
        ? $this->translator->translate($id, $params, $sender instanceof Player ? $sender->getLocale() : null) : null
));
```

(or return it from `getMessageTranslator()` of `MessageTranslatorHolder`)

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
