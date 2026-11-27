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

namespace kim\present\lib\command\config;

use pocketmine\permission\DefaultPermissions;
use pocketmine\permission\Permission;
use pocketmine\permission\PermissionManager;
use pocketmine\permission\PermissionParser;

/**
 * PocketMine-MP 5 permissions have no default value of their own: the default is "who is granted the permission by
 * the user / operator root groups". This sets it the way plugin.yml does.
 */
final class PermissionDefaults{
    private function __construct(){
    }

    /**
     * Registers the permission when it is unknown, and (re)sets its default.
     *
     * @param string $default one of the {@link PermissionParser}::DEFAULT_* values
     */
    public static function apply(string $name, string $default, PermissionManager $manager) : void{
        $permission = $manager->getPermission($name);
        if($permission === null){
            $manager->addPermission($permission = new Permission($name));
        }

        $everyone = $manager->getPermission(DefaultPermissions::ROOT_USER);
        $operator = $manager->getPermission(DefaultPermissions::ROOT_OPERATOR);
        if($everyone === null || $operator === null){
            return;
        }

        $everyone->removeChild($name);
        $operator->removeChild($name);
        switch($default){
            case PermissionParser::DEFAULT_TRUE:
                $everyone->addChild($name, true);
                break;
            case PermissionParser::DEFAULT_OP:
                $operator->addChild($name, true);
                break;
            case PermissionParser::DEFAULT_NOT_OP:
                //granted to everyone, but denied to the operators
                $everyone->addChild($name, true);
                $operator->addChild($name, false);
                break;
        }
    }
}
