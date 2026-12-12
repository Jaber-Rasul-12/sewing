<?php

namespace Jaber\Warehouses\Updates\Seeders;

use Seeder;
use Backend\Models\User;
use Backend\Models\UserRole;

class CreateRuleWarhouses extends Seeder
{

    public function run()
    {

        print("\t\t\Create Role Warehouses\n");
        

        UserRole::create(
            [
                'name' => 'Manager Warehouses',
                'code' => 'manager-warehouses',
                'description' => 'This role manages everything related to warehouses.',
                'permissions' => [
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
                'is_system' => false,
            ]
        );
        UserRole::create(
            [
                'name' => 'Warehouses',
                'code' => 'warehouses',
                'description' => 'This role manages only your warehouses.',
                'permissions' => [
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
                'is_system' => false,
            ]
        );

        UserRole::create(
            [
                'name' => 'Setting Warehouses',
                'code' => 'setting-warehouses',
                'description' => 'This section manages the main settings of the warehouse.',
                'permissions' => [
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
                    "warehouses_setting_warehouses",
                    "product_categories",
                    "products",
                    "units",
                    "suppliers"
                ],
                'is_system' => false,
            ]
        );

    }
}
