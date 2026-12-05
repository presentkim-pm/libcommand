<?php

/*
 *
 *  ____                           _   _  ___
 * |  _ \ _ __ ___  ___  ___ _ __ | |_| |/ (_)_ __ ___
 * | |_) | '__/ _ \/ __|/ _ \ '_ \| __| ' /| | '_ ` _ \
 * |  __/| | |  __/\__ \  __/ | | | |_| . \| | | | | | |
 * |_|   |_|  \___||___/\___|_| |_|\__|_|\_\_|_| |_| |_|
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the MIT License. see <https://opensource.org/licenses/MIT>.
 *
 * @author  PresentKim (debe3721@gmail.com)
 * @link    https://github.com/PresentKim
 * @license https://opensource.org/licenses/MIT MIT License
 *
 *   (\ /)
 *  ( . .) ♥
 *  c(")(")
 */

declare(strict_types=1);

namespace kim\present\lib\command;

use kim\present\lib\command\completion\CompletionRegistry;
use kim\present\lib\command\config\CommandConfigData;
use kim\present\lib\command\config\PermissionDefaults;
use kim\present\lib\command\constraint\Constraint;
use kim\present\lib\command\handler\HelpHandler;
use kim\present\lib\command\overload\NamedOverload;
use kim\present\lib\command\overload\Overload;
use kim\present\lib\command\translator\DefaultMessages;
use kim\present\lib\command\translator\MessageTranslator;
use pocketmine\command\Command;
use pocketmine\command\CommandMap;
use pocketmine\command\CommandSender;
use pocketmine\network\mcpe\protocol\types\command\CommandOverload;
use pocketmine\permission\PermissionManager;
use pocketmine\plugin\Plugin;
use pocketmine\plugin\PluginOwned;
use pocketmine\utils\TextFormat;
use function array_map;
use function array_slice;
use function count;
use function implode;
use function strtolower;
use function trim;

/**
 * A command with typed parameters.
 *
 * - The command has {@link Overload overloads}; the first one the arguments fit is run with the parsed arguments.
 *   A {@link NamedOverload} is a subcommand.
 * - The name, aliases and permission defaults come from the {@link CommandConfigData}, so server owners can change them.
 * - {@link listener\AvailableCommandsListener} tells the clients the parameters of the overloads for autocompletion.
 *
 * The "label" of the command is its stable id (messages are `commands.<label>.*`, permission is `<label>.cmd`), while
 * `getName()` / `getLabel()` of PocketMine's {@link Command} are the configured name the command is registered with.
 */
class BaseCommand extends Command implements PluginOwned{
    public const HELP_LABEL = "help";

    /** @var Constraint[] */
    protected array $constraints = [];

    /** @var Overload[] */
    protected array $overloads = [];

    protected string $commandLabel;

    protected string $mainPermission;

    /** @param string $label the id of the command, see the class description */
    public function __construct(
        string $label,
        protected Plugin $owningPlugin,
        protected CommandConfigData $configData,
        protected ?MessageTranslator $translator = null
    ){
        parent::__construct($configData->getName(), "", null, $configData->getAliases());
        $this->commandLabel = strtolower(trim($label));

        $this->mainPermission = "{$this->commandLabel}.cmd";
        $this->recalculatePermission($this->mainPermission, $configData->getPermission());
        $this->setPermission($this->mainPermission);

        $this->setDescription($this->getMessage("commands.{$this->commandLabel}.description"));
    }

    /** @param string[] $args */
    public function execute(CommandSender $sender, string $commandLabel, array $args) : void{
        if(!$this->owningPlugin->isEnabled() || !$this->testPermission($sender)){
            return;
        }

        foreach($this->constraints as $constraint){
            if(!$constraint->test($sender, $this, $args)){
                $constraint->onFailure($sender, $this, $args);
                return;
            }
        }
        if(count($this->overloads) === 0){
            $sender->sendMessage($this->getUsageMessage($sender, $commandLabel));
            return;
        }

        //The first overload the arguments fit is run. When none fits, the first failure is the one that is told.
        $failed = null;
        foreach($this->overloads as $overload){
            $result = $overload->parse($sender, $args, true);
            if(is_array($result)){
                if(!$overload->onParse($sender, $result)){
                    $this->sendMessage($sender, "commands.generic.usage", ["/$commandLabel " . $overload->toUsageString($sender)]);
                }
                return;
            }

            switch($result){
                case Overload::ERROR_NAME_MISMATCH:
                    break;
                case Overload::ERROR_CONSTRAINT_VIOLATION:
                    return; //the constraint told the sender already
                case Overload::ERROR_PERMISSION_DENIED:
                    $sender->sendMessage(TextFormat::RED . $this->getMessage("commands.generic.permission", [], $sender));
                    return;
                case Overload::ERROR_PARAMETER_TOO_MANY:
                    //of the overloads that took too few words, the one that takes the most is the likeliest to be meant
                    if($failed === null || (
                        $failed[1] === Overload::ERROR_PARAMETER_TOO_MANY &&
                        count($overload->getParameters($sender)) > count($failed[0]->getParameters($sender))
                    )){
                        $failed = [$overload, $result];
                    }
                    break;
                default:
                    if($failed === null || $failed[1] === Overload::ERROR_PARAMETER_TOO_MANY){
                        $failed = [$overload, $result];
                    }
            }
        }

        if($failed !== null){
            [$overload, $result] = $failed;
            if($result === Overload::ERROR_PARAMETER_INVALID || $result === Overload::ERROR_PARAMETER_TOO_MANY){
                $overload->parse($sender, $args); //not silent: tells which argument is invalid
                $this->sendSyntaxMessage($sender, $commandLabel, $args, $overload->locateInvalid($sender, $args));
            }
            $this->sendMessage($sender, "commands.generic.usage", ["/$commandLabel " . $overload->toUsageString($sender)]);
            return;
        }
        $sender->sendMessage($this->getUsageMessage($sender, $commandLabel));
    }

    /**
     * Tells where the arguments go wrong, like the vanilla commands do: `/cmd a >>b<< c`.
     *
     * @param string[] $args
     * @param array{int, int}|null $position the index of the first word of the invalid argument and how many words it has,
     *                                       see {@link Overload::locateInvalid()}
     */
    protected function sendSyntaxMessage(CommandSender $sender, string $commandLabel, array $args, ?array $position) : void{
        if($position === null){
            return;
        }
        [$index, $length] = $position;
        $before = "/$commandLabel " . implode(" ", array_slice($args, 0, $index));
        $after = implode(" ", array_slice($args, $index + $length));
        $this->sendMessage($sender, "commands.generic.syntax", [
            $index > 0 ? "$before " : $before,
            implode(" ", array_slice($args, $index, $length)),
            $after === "" ? "" : " $after"
        ]);
    }

    public function register(CommandMap $commandMap) : bool{
        $registered = parent::register($commandMap);
        if($registered){
            CompletionRegistry::getInstance()->registerCommand($this);
        }
        return $registered;
    }

    public function unregister(CommandMap $commandMap) : bool{
        $unregistered = parent::unregister($commandMap);
        if($unregistered){
            CompletionRegistry::getInstance()->unregisterCommand($this);
        }
        return $unregistered;
    }

    /** The usage of the command: `/<name> <overload>` for a single overload, otherwise `/<name> <overload | overload>` */
    public function getUsage() : string{
        return $this->buildUsage(null, $this->getName());
    }

    public function getUsageMessage(?CommandSender $sender = null, ?string $commandLabel = null) : string{
        return $this->getMessage("commands.generic.usage", [$this->buildUsage($sender, $commandLabel ?? $this->getName())], $sender);
    }

    private function buildUsage(?CommandSender $sender, string $commandLabel) : string{
        $usage = "/" . $commandLabel;
        $count = count($this->overloads);
        if($count === 0){
            return $usage;
        }
        if($count === 1){
            return "$usage {$this->overloads[0]->toUsageString($sender)}";
        }
        return "$usage <" . implode(" | ", array_map(
            static fn(Overload $overload) : string => $overload instanceof NamedOverload ? $overload->getTranslatedName($sender) : $overload->toUsageString($sender),
            $this->overloads
        )) . ">";
    }

    /**
     * @param array<int, string|int|float> $params
     *
     * @return string|null null if neither the translator nor the library knows the message id */
    public function findMessage(string $id, array $params = [], ?CommandSender $sender = null) : ?string{
        return $this->translator?->translate($id, $params, $sender) ?? DefaultMessages::translate($id, $params);
    }

    /**
     * @param array<int, string|int|float> $params
     *
     * @return string the message, or the id if it is unknown
     */
    public function getMessage(string $id, array $params = [], ?CommandSender $sender = null) : string{
        return $this->findMessage($id, $params, $sender) ?? $id;
    }

    /** @param array<int, string|int|float> $params */
    public function sendMessage(CommandSender $sender, string $id, array $params = []) : void{
        $sender->sendMessage($this->getMessage($id, $params, $sender));
    }

    public function getTranslator() : ?MessageTranslator{
        return $this->translator;
    }

    public function setTranslator(?MessageTranslator $translator) : void{
        $this->translator = $translator;
    }

    /** @return Constraint[] */
    public function getConstraints() : array{
        return $this->constraints;
    }

    public function addConstraint(Constraint $constraint) : static{
        $this->constraints[] = $constraint;
        return $this;
    }

    /** @return Overload[] */
    public function getOverloads() : array{
        return $this->overloads;
    }

    public function addOverload(?Overload $overload = null) : static{
        $overload ??= new Overload($this);
        $this->overloads[] = $overload;

        if($overload instanceof NamedOverload){
            $childData = $this->getConfigData()->getChild($overload->getLabel());
            if($childData !== null){
                $overload->setName($childData->getName());
                $overload->setAliases($childData->getAliases());
            }
            $this->recalculatePermission($overload->getPermission(), $childData?->getPermission() ?? $this->getConfigData()->getPermission());
        }
        if($this->isRegistered()){
            CompletionRegistry::getInstance()->refreshCommand($this); //the clients know the older overloads
        }
        return $this;
    }

    public function addNamedOverload(string $name) : static{
        return $this->addOverload(new NamedOverload($this, $name));
    }

    /**
     * Adds the `help` subcommand: it lists the subcommands (the {@link NamedOverload}s) the sender may use, with their
     * usage and description (`commands.<label>.<subcommand>.description`).
     *
     * Call it after the other subcommands are added, so `help` is the last one in the usage. Calling it again does nothing.
     *
     * @throws \LogicException if the command has another subcommand with the label "help"
     */
    public function enableHelp() : static{
        foreach($this->overloads as $overload){
            if($overload instanceof NamedOverload && $overload->getLabel() === self::HELP_LABEL){
                if($overload->getHandler() instanceof HelpHandler){
                    return $this;
                }
                throw new \LogicException("The command \"{$this->commandLabel}\" has a subcommand labeled \"" . self::HELP_LABEL . "\" already");
            }
        }
        return $this->addOverload((new NamedOverload($this, self::HELP_LABEL))->setHandler(new HelpHandler()));
    }

    /** Whether {@link enableHelp()} is called */
    public function isHelpEnabled() : bool{
        foreach($this->overloads as $overload){
            if($overload instanceof NamedOverload && $overload->getHandler() instanceof HelpHandler){
                return true;
            }
        }
        return false;
    }

    /**
     * The overloads as the client gets them
     *
     * @return CommandOverload[]
     */
    public function toNetworkOverloads(?CommandSender $sender = null) : array{
        return array_map(static fn(Overload $overload) : CommandOverload => $overload->toNetwork($sender), $this->overloads);
    }

    /** @param string $default one of the PermissionParser::DEFAULT_* values */
    public function recalculatePermission(string $permissionName, string $default) : void{
        PermissionDefaults::apply($permissionName, $default, PermissionManager::getInstance());
    }

    public function getConfigData() : CommandConfigData{
        return $this->configData;
    }

    /** The permission of the command, `<label>.cmd` (the permissions of its subcommands are `<label>.cmd.<subcommand label>`) */
    public function getPermission() : string{
        return $this->mainPermission;
    }

    /** The id of the command, `getName()` is the configured name */
    public function getCommandLabel() : string{
        return $this->commandLabel;
    }

    public function getOwningPlugin() : Plugin{
        return $this->owningPlugin;
    }
}
