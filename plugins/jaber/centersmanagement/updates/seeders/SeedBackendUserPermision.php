<?php

namespace Jaber\CentersManagement\Updates\Seeders;

use Seeder;
use Backend\Models\User;



class SeedBackendUserPermision extends Seeder
{

    public function run()
    {

        print("\t\t\User Backend\n");
        User::create([
            'email'                 => 'main@gmail.com',
            'login'                 => 'main',
            'password'              => '12345678',
            'password_confirmation' => '12345678',
            'first_name'            => 'main',
            'last_name'             => 'main',
            'permissions'           => [
                "backend.manage_users" => 1,
                "backend.manage_preferences" => 1,
                "backend.manage_own_editor" => 1,
                "backend.manage_branding" => 1,
                "backend_all_user" => 1,
                "jaber.rtler.change_settings" => 1,
                "winter.location.access_settings" => 1,
                "winter.tailwindui.manage_own_appearance.dark_mode" => 1,
                "winter.tailwindui.manage_own_appearance.menu_location" => 1,
                "winter.tailwindui.manage_own_appearance.item_location" => 1,
                "Centers Management" => 1,
                "Centers Management Country" => 1,
                "Centers Management City" => 1,
                "Centers Management Center" => 1,
                "active_center" => 1,
                "delete_center" => 1,
                "show_trashed"=>1,
                "forece_delete_center" => 1,
                "restore_center" => 1,
                "create_center" => 1,
                "update_center" => 1,
                "all_center" => 1,
                "center_permision_user" => 1,
                "old_changes_center"=> 1,
            ],
            'center_id'             => 1
        ]);

        
        $bold = "\e[1m";
        $yellow = "\e[33m";
        $green = "\e[32m";
        $reset = "\e[0m";
        echo "\n";
        echo "{$green}====================================================={$reset}\n";
        echo "{$green}|                                                    |{$reset}\n";
        echo "{$green}|                                                    |{$reset}\n";
        echo "{$green}|  Account: {$bold}{$yellow}main{$reset}                                       {$green}|{$reset}\n";
        echo "{$green}|  Password: {$bold}{$yellow}12122121{$reset}                                       {$green}|{$reset}\n";
        echo "{$green}|                                                    |{$reset}\n";
        echo "{$green}====================================================={$reset}\n";
        echo "\n";
    }
}
