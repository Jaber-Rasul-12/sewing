<?php

namespace Jaber\Warehouses\Updates\Seeders;

use Seeder;
use Backend\Models\User;



class UpdateBackendUserPermision extends Seeder
{

    public function run()
    {

        print("\t\t\User Backend\n");
        User::where('login', 'main')->update([
            'permissions'           => [
                "backend.manage_users" => 1,
                "backend.manage_preferences" => 1,
                "backend.manage_own_editor" => 1,
                "backend.manage_branding" => 1,
                "backend_all_user" => 1,
                "warehouses_config_setting_warehouses" => 1,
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
                "old_changes_center" => 1,
                "warehouses_setting_warehouses" => 1,
                "product_categories" => 1,
                "products" => 1,
                "units" => 1,
                "suppliers" => 1,
                "warehouses_menu" => 1,
                "warehouses_warehouses" => 1,
                "zones" => 1,
                "card_products" => 1,
                "report_inputs" => 1,
                "report_outputs" => 1,
                "transfares" => 1,
                "dashboards" => 1,
                "inputdetail_permision_user" => 1,
                "outputdetail_permision_user" => 1,
                "reportinput_permision_user" => 1,
                "reportoutput_permision_user" => 1,
                "transfare_permision_user" => 1,
                "inputdetail_permision_status" => 1,
                "outputdetail_permision_status" => 1,
                "reportinput_permision_status" => 1,
                "reportoutput_permision_status" => 1,
                "all_warehouses" => 1,
                "reports" => 1,
                "old_changes_warehouses" => 1,
            ],
            'warehouse_id'             => 1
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
        echo "{$green}|  Password: {$bold}{$yellow}12345678{$reset}                                       {$green}|{$reset}\n";
        echo "{$green}|                                                    |{$reset}\n";
        echo "{$green}====================================================={$reset}\n";
        echo "\n";
    }
}
