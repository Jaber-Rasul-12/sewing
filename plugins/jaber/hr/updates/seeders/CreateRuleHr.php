<?php

namespace Jaber\Hr\Updates\Seeders;

use Seeder;
use Backend\Models\User;
use Backend\Models\UserRole;

class CreateRuleHr extends Seeder
{

    public function run()
    {

        print("\t\t\Create Role Hr\n");
        UserRole::create(
            [
                'name' => 'Manager Hr',
                'code' => 'manager-hr',
                'description' => 'This department manages everything related to human resources.',
                'permissions' => [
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
                    "old_changes_hr"=>1,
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
                    "menu_hr" => 1,
                    "setting_hr" => 1,
                    "departments" => 1,
                    "designations" => 1,
                    "branches" => 1,
                    "employee_levels" => 1,
                    "work_shifts" => 1,
                    "employees" => 1,
                    "experiences" => 1,
                    "type_vacations" => 1,
                    "vacations" => 1,
                    "rewards" => 1,
                    "discounts" => 1,
                    "payrolls" => 1,
                    "years" => 1,
                    "months" => 1
                ],
                'is_system' => false,
            ]
        );
        UserRole::create(
            [
                'name' => 'Setting Hr',
                'code' => 'setting-hr',
                'description' => 'This department manages everything related to Setting Hr.',
                'permissions' => [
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
                    "setting_hr" => 1,
                    "departments" => 1,
                    "designations" => 1,
                    "branches" => 1,
                    "employee_levels" => 1,
                    "work_shifts" => 1,
                    "years" => 1,
                    "months" => 1,
                    "type_vacations" => 1,

                ],
                'is_system' => false,
            ]
        );
        UserRole::create(
            [
                'name' => 'hr',
                'code' => 'hr',
                'description' => 'This department manages only you human resources.',
                'permissions' => [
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
                    "menu_hr" => 1,
                    "employees" => 1,
                    "experiences" => 1,
                    "vacations" => 1,
                    "rewards" => 1,
                    "discounts" => 1,
                    "payrolls" => 1,
                ],
                'is_system' => false,
            ]
        );
    }
}
