<?php

namespace Jaber\Warehouses;

use Jaber\CentersManagement\Controllers\Centers;
use Jaber\CentersManagement\Models\Center;
use Jaber\Warehouses\Behaviors\WarehousesAuthModel;
use Jaber\Warehouses\FormWidgets\QrCode;
use Jaber\Warehouses\Models\InputDetail;
use Jaber\Warehouses\Models\OutputDetail;
use Jaber\Warehouses\Models\ReportInput;
use Jaber\Warehouses\Models\ReportOutput;
use Jaber\Warehouses\Models\Transfare;
use Jaber\Warehouses\Models\Warehouse;
use Backend\Controllers\Users;
use Backend\Models\User;
use System\Classes\PluginBase;
use BackendAuth;
use Event;
use Backend;
use Backend\Models\UserRole;

class Plugin extends PluginBase
{

    public $require = ['jaber.centersmanagement'];


    public function registerSettings()
    {
        return [
            'settings' => [
                'label'       => 'jaber.warehouses::lang.plugin.setting_warehouses',
                'description' => 'jaber.warehouses::lang.plugin.setting_warehouses_description',
                'category'    => 'jaber.warehouses::lang.plugin.setting_warehouses',
                'icon'        => 'icon-cog',
                'class'       => 'Jaber\Warehouses\Models\Settings',
                'permissions' => ['warehouses_config_setting_warehouses']
            ]
        ];
    }


    public function boot()
    {

        $this->extendCenterModel();

        $this->extendCentersController();

        $this->extendListColumnsCenters();

        $this->extendUserRoleModel();


        // backend user


        $this->extendUserModel();


        $this->extendFormFieldsUsersController();


        $this->extendListColumnsUsersController();
    }

    protected function extendCenterModel()
    {
        // Extend the Center model to add a hasMany relationship with the Warehouse model
        Center::extend(function ($model) {
            // Add a 'warehouses' relation where 'center_id' is the foreign key and count relation items
            $model->addHasManyRelation('warehouses', [
                Warehouse::class,
                'key' => 'center_id',
                'softDelete' => true,
                'count' => true,

            ]);
            $model->bindEvent('model.beforeDelete', function () use ($model) {
                if ($model->warehouses->count() > 0) {
                    throw new \ValidationException(['name' => trans('jaber.warehouses::lang.plugin.message_delete')]);
                }
            });
        });
    }

    protected function extendCentersController()
    {

        Centers::extend(function ($controller) {

            $controller->addCss('/plugins/jaber/warehouses/assets/css/style.css', 'Jaber.Warehouses');
        });
    }

    protected function extendListColumnsCenters()
    {
        // Extend the list columns in the Centers backend list to include the count of warehouses
        Centers::extendListColumns(function ($list, $model) {
            // Ensure this extension only applies to the Center model
            if (!$model instanceof Center) {
                return;
            }


            // Add a new column 'warehouses_count' to display the number of related warehouses
            $list->addColumns([
                'warehouses_count' => [
                    'label'   => 'jaber.warehouses::lang.plugin.warehouses_count',
                    'relation' => 'warehouses',
                    'useRelationCount' => true,
                    'cssClass' => 'text-count',
                ],
            ]);
        });
    }

    protected function extendUserRoleModel()
    {
        UserRole::extend(function ($model) {

            $model->bindEvent('model.beforeDelete', function () use ($model) {
                if (($model->code == 'warehouses') || ($model->code == 'setting-warehouses') || ($model->code == 'manager-warehouses')) {
                    // If associated records exist, prevent deletion and throw a validation exception
                    throw new \ValidationException(['code' => trans('jaber.warehouses::lang.plugin.message_delete')]);
                }
            });
        });
    }
    protected function extendUserModel()
    {

        // add relation warehouse and add rule valiton to model user
        User::extend(function ($model) {
            // add relaiton center_id
            $model->addBelongsToRelation('warehouse', [Warehouse::class]);
            //add validation for center_id

            $model->addDynamicMethod('getWarehouseIdOptions', function () use ($model) {
                if (isset($model->center_id) && !empty($model->center_id)) {
                    return Warehouse::where('center_id', $model->center_id)->get()->lists('name', 'id');
                } else {
                    return [];
                }
            });
            $model->addHasManyRelation('inputdetails', [InputDetail::class]);
            $model->addHasManyRelation('outputdetails', [OutputDetail::class]);
            $model->addHasManyRelation('reportinputs', [ReportInput::class]);
            $model->addHasManyRelation('reportoutputs', [ReportOutput::class]);
            $model->addHasManyRelation('transfares', [Transfare::class]);

            $model->bindEvent('model.beforeDelete', function () use ($model) {
                foreach ($model->hasMany as $relation => $details) {
                    if ($model->{$relation}->count() > 0) {
                        // If associated records exist, prevent deletion and throw a validation exception
                        throw new \ValidationException(['name' => trans('jaber.warehouses::lang.plugin.message_delete')]);
                    }
                }
            });
            $model->bindEvent('model.beforeValidate', function () use ($model) {
                if (!empty($model->role->code)) {
                    if (($model->role->code == 'warehouses') || ($model->role->code == 'setting-warehouses') || ($model->role->code == 'manager-warehouses')) {
                        $model->rules = array_merge($model->rules, [
                            'warehouse_id' => 'required|exists:jaber_warehouses_warehouses,id',
                        ]);
                    } else {
                        $model->warehouse_id = null;
                    }
                } else {
                    $model->warehouse_id = null;
                }
            });
        });
    }

    protected function extendFormFieldsUsersController()
    {
        // field warehouse to user form
        Users::extendFormFields(function ($form, $model, $context) {
            if (!$model instanceof User) {
                return;
            }
            if ($context == 'myaccount') {
                
                $form->addTabFields([
                    'warehouse_id' => [
                        'label'   => 'jaber.warehouses::lang.plugin.warehouse',
                        'type' => 'dropdown',
                        'span' => 'auto',
                        'dependsOn' => 'center_id',
                        'disabled' => true,
                        'context' => ['create', 'update' , 'myaccount'],
                        'placeholder' => 'jaber.warehouses::lang.plugin.select',
                    ],
                ]);
            }else{
                $form->addTabFields([
                    'warehouse_id' => [
                        'label'   => 'jaber.warehouses::lang.plugin.warehouse',
                        'type' => 'dropdown',
                        'span' => 'auto',
                        'dependsOn' => 'center_id',
                        'context' => ['create', 'update' , 'myaccount'],
                        'placeholder' => 'jaber.warehouses::lang.plugin.select',
                    ],
                ]);

            }
        });
    }

    protected function extendListColumnsUsersController()
    {

        // add column warehouse on list
        Users::extendListColumns(function ($list, $model) {
            if (!$model instanceof User) {
                return;
            }
            $list->addColumns([
                'warehouse' => [
                    'label'   => 'jaber.warehouses::lang.plugin.warehouse',
                    'relation' => 'warehouse',
                    'select' => 'name',
                ],
            ]);
        });
    }

    public function registerFormWidgets()
    {
        return [
            QrCode::class => 'QrCode',
        ];
    }

    /**
     * Register custom list type
     *
     * @return array
     */
    public function registerListColumnTypes()
    {
        return [
            'qrcode' => [\Jaber\Warehouses\Listwidgets\QrCodeList::class, 'render'],
        ];
    }
}
