# Changelog

## 3.2.1 (2026-12-05)

### 🐛 Fixes
- Players could not join (the server kicked them on the `AvailableCommandsPacket`): the listener read the single target of
  the packet at `$targets[0]`, but `DataPacketSendEvent` keeps the keys of the session list. It is found with
  `AvailableCommandsListener::singleTarget()` now.
- An overload no longer runs when arguments are left over after its parameters (`Overload::ERROR_PARAMETER_TOO_MANY`).
  Before, an overload without parameters registered before the subcommands took every `/cmd <subcommand>`. When no overload
  fits, the failure told is that of an overload that takes arguments, with the leftover words marked like the other syntax errors.

## 3.2.0 (2026-12-02)

### ✨ Features
- Display names of parameters: `Parameter::setDisplayName()` (a literal or a translation key) replaces the internal enum name in the
  usage, e.g. `<mode: export mode>` instead of `<mode: consoleexporter.mode>`. By default the usage shows the name of the parameter.
  The enum name the client gets is unchanged and stays unique.
- The invalid argument is shown like in vanilla: `commands.generic.syntax` (`Syntax error: unexpected "b" at "/cmd a >>b<< c"`),
  sent between the message of the parameter and the usage. `Overload::locateInvalid()` finds the argument.
- `BaseCommand::enableHelp()` adds the `help` subcommand that lists the subcommands the sender may use, with their usage and
  description. The description of a subcommand is `commands.<label>.<subcommand>.description` (`Overload::getDescription()`).
  New messages: `commands.generic.help.header`, `.entry`, `.entryNoDescription`, `.empty`.
- Commands without parameters (a command with one `Overload` that has none) are covered by tests: the overload merge and the
  translated description work for them.

### 🐛 Fixes
- The usage of a subcommand without parameters has no trailing space.

### 🔧 Maintenance
- PHPStan level 9 with the strict rules (`composer analyse`), run in CI.

### 📝 Documentation
- README: display names, commands without parameters, the syntax message, `enableHelp()` and the new message keys (with Korean examples
  in README_KOR); resources-example has the new keys.

## 3.1.0 (2026-12-01)

### ✨ Features
- Autocompletion never conflicts with other plugins or libraries:
  - The overloads of the `BaseCommand`s are **merged** into the `AvailableCommandsPacket`: only the placeholder overload of the
    server is dropped, the overloads put there by others (plugins, CortexPE/Commando based plugins, other shaded copies of this
    library) are kept, and the ones that are there already are not added again. Merging is idempotent and does not depend on
    the order. A hard enum whose name is used by a different enum is renamed (`<name>#<hash of the values>`).
  - `CompletionBackend` / `CompletionRegistry`: the backend that tells the clients the parameters is picked by priority when the
    library is activated (`CompletionRegistry::getInstance()->activate($plugin)`), and plugins can add their own with
    `addBackend()`. `AvailableCommandsListener::register()` / `EnumUpdateListener::register()` activate it too.
  - `PacketMergeBackend` (default) and `EasyCommandAutofillBackend` (priority 100, used when the plugin EasyCommandAutofill
    is enabled and usable; falls back to `PacketMergeBackend` if it fails).
- `ClosureMessageTranslator` makes a `MessageTranslator` of a closure, e.g. to use libmultilingual in one line.
- The description of a command in the packet is translated for the player (`commands.<label>.description`) if the translator
  knows it and nobody changed the description.

### 🐛 Fixes
- The listeners are registered without `Plugin::getServer()`, which the `Plugin` interface does not have.

### 📝 Documentation
- README: merging with other plugins, backends, EasyCommandAutofill, and `ClosureMessageTranslator` with libmultilingual.

## 3.0.0 (2026-11-27)

The Poggit virion version for PocketMine-MP API 3 / 4 and for the original [pmmp/PocketMine-MP](https://github.com/pmmp/PocketMine-MP) 5.x
is kept on the [`legacy/pmmp-5.44`](https://github.com/presentkim-pm/libcommand/tree/legacy/pmmp-5.44) branch.

### ⚠️ Breaking changes
- Rewritten for [axolotl-pm/PocketMine-MP](https://github.com/axolotl-pm/PocketMine-MP) `5.51` (BedrockProtocol 64,
  Bedrock `1.26.60`) and **PHP 8.4+**. The client side of the library uses the high level
  `AvailableCommandsPacketAssembler` / `AvailableCommandsPacketDisassembler`, so it does not work with an older protocol.
- Distributed with Composer (`presentkim/libcommand`) instead of Poggit: `virion.yml` is removed.
- The dependencies `libtranslator`, `arrayutils`, `stringutils` and `SingletonTrait` are gone:
  - Messages go through the new `MessageTranslator` interface (`BaseCommand::setTranslator()`, or
    `MessageTranslatorHolder` with `BaseCommandTrait`) instead of `TranslatorHolder`. The messages of the library are
    built in, in English (`DefaultMessages`).
  - `BaseCommand` / `BaseCommandTrait` no longer require the plugin to implement `TranslatorHolder`.
- Parameters are no longer `CommandParameter` subclasses: `Parameter::toNetwork()` makes the protocol structure.
  `Enum` is no longer a `CommandEnum`: it has `toNetwork()` and an `isDynamic()` flag (dynamic enums, i.e. the players and
  the worlds, are sent as soft enums and updated with `UpdateSoftEnumPacket` instead of resending all the commands).
- `BaseCommand`:
  - `Command::getLabel()` / `getName()` are the configured name the command is registered with (PocketMine-MP 5 registers a
    command under its label), the id used for messages and permissions is `getCommandLabel()`.
  - `getPlugin()` is `getOwningPlugin()` (`PluginOwned`), the constructor takes a `Plugin`.
  - `getMessage(string $id, array $params = [], ?CommandSender $sender = null)` (the sender used to be first) and the new
    `findMessage()` (null instead of the id when the message is unknown). `sendMessage($sender, $id, $params)` is unchanged.
  - `asOverloadsArray()` is `toNetworkOverloads()`. `execute()` returns `void`.
- `Overload`: `addParamater()` is `addParameter()` (the old name is a deprecated alias), `parse()` has a `$silent` argument.
- Permissions: `Permission::setDefault()` does not exist in PocketMine-MP 5, so the default of `<label>.cmd` and of the
  subcommands comes from the `permission` of `command.yml` (`true`, `false`, `op`, `notop`), applied like `plugin.yml` does.
  The permission of a subcommand is `<label>.cmd.<subcommand label>` (it used the configurable *name* before).
- Renamed: `ClousreConstraint` -> `ClosureConstraint`, `AvaliableCommandListener` -> `AvailableCommandsListener`,
  `Enum::PLAYERS_INCLUE_OFFLINE` -> `Enum::PLAYERS_INCLUDE_OFFLINE`, `CommandConfigData::getChildrens()` / `getChildren(name)` ->
  `getChildren()` / `getChild(label)`.
- `ItemParameter` / `BlockParameter` parse names with `StringToItemParser` (there are no numeric ids any more) and return an
  `Item` / `Block`. `WorldParameter` is an enum parameter now and returns the `World`.

### ✨ Features
- `ConstParameter` takes aliases, and the aliases of a subcommand are shown to the client.
- Unit tests of the parsing, the overloads, the commands and the `AvailableCommandsPacket` rewriting.

### 🐛 Fixes
- Aliases of a subcommand (`NamedOverload`) were rejected when the arguments were parsed.
- When no overload fit, the first overload that failed decided, even if a later one fit. The first overload that fits is run now.
- `TextParameter` / `Vector3Parameter` lengths were applied after the required length of the overload was computed.
- An optional parameter after the omitted one did not get its default. The check for an omitted argument treated `"0"` as empty.
- `EnumParameter` with `exact = false` selected the longest name that the *argument starts with*; it selects the shortest name that
  starts with the argument.
- `JsonParameter::valid()` / `PlayerParameter::valid()` returned an int / always true; `Vector3Parameter` did not accept a lone `~`.

### 🗑️ Removed
- The fallback to the server language for unknown messages: a message is the translator's, then the built-in English one,
  then the id itself.
