<?php

namespace Jaber\CentersManagement;

use Jaber\CentersManagement\Controllers\Centers;
use Jaber\CentersManagement\Models\Center;
use Jaber\Warehouses\Behaviors\WarehousesAuthModel;
use Backend\Controllers\Users;
use Backend\Models\User;
use System\Classes\PluginBase;
use Event;
use BackendMenu;
use BackendAuth;

class Plugin extends PluginBase
{

    public $require = ['jaber.listswitch', 'jaber.listrevisionhistory' ,   'winter.notes', 'winter.translate', 'winter.location', 'jaber.backendlocalization' , 'jaber.supporttranslatelocationwinter'];



    public function boot()
    {
        $this->extendBackendListQuery();

        $this->backendPageBeforeDisplay();

        $this->extendUserModel();

        $this->extendFormFields();

        $this->extendListColumns();

        $this->extendListFilterScopes();

        $this->extendUsers();
    }

    protected function extendBackendListQuery()
    {

        Event::listen('backend.list.extendQuery', function ($listWidget, $query) {
            if ($listWidget->config->model instanceof User) {
                $user = BackendAuth::getUser();
                if (!$user->hasAccess('all_center')) {
                    $centers = Center::where('id', $user->center_id)->orWhere('parent_id', $user->center_id)->get()->pluck('id')->toArray();
                    $query->whereIn('center_id', $centers);
                    if (!$user->hasAccess('backend_all_user')) {
                        $query->where('id', $user->id);
                    }
                }
            }
        });
    }

    protected function backendPageBeforeDisplay()
    {
        // Override BackendMenu for Winter Location's Locations controller
        Event::listen('backend.page.beforeDisplay', function ($controller, $action) {
            // Check if the controller is the Locations controller in Winter.Location
            if ($controller instanceof \Winter\Location\Controllers\Locations) {
                // Override the BackendMenu context
                BackendMenu::setContext('Jaber.CentersManagement', 'CentersManagement', 'Country_City');
            }
        });
    }

    protected function extendUserModel()
    {
        // add relation center and add rule valiton to model user
        User::extend(function ($model) {

            // add relaiton center_id
            $model->addBelongsToRelation('center', [Center::class, 'scope' => 'isEnabled']);
            //add validation for center_id
            $model->rules = array_merge($model->rules, [
                'center_id' => 'required|exists:jaber_centersmanagement_centers,id',
            ]);

            $model->addDynamicMethod('getCenterIdOptions', function () use ($model) {
                $user = BackendAuth::getUser();
                $query  = Center::get();
                return Center::getQueryPermision($query);
            });

            $model->addHasManyRelation('centers', [Center::class]);
            $model->bindEvent('model.beforeDelete', function () use ($model) {
                foreach ($model->hasMany as $relation => $details) {
                    if ($model->{$relation}->count() > 0) {
                        // If associated records exist, prevent deletion and throw a validation exception
                        throw new \ValidationException(['name' => trans('jaber.centersmanagement::lang.plugin.message_delete')]);
                    }
                }
            });
        });
    }

    protected function extendFormFields()
    {
        // field center to user form
        Users::extendFormFields(function ($form, $model, $context) {
            if (!$model instanceof User) {
                return;
            }

            $form->addTabFields([
                'center_id' => [
                    'label'   => 'jaber.centersmanagement::lang.plugin.center',
                    'type' => 'dropdown',
                    'span' => 'auto',
                    'context' => ['create', 'update'],
                    'placeholder' => 'jaber.centersmanagement::lang.plugin.select',
                ],
            ]);
            $form->removeField('role');
            $form->removeField('is_superuser');
            $form->removeField('send_invite');
            $form->removeField('groups');
        });
    }

    protected function extendListColumns()
    {
        // add column center on list
        Users::extendListColumns(function ($list, $model) {
            if (!$model instanceof User) {
                return;
            }
            $list->removeColumn('role');
            $list->removeColumn('groups');

            $list->addColumns([
                'center[NameTranslate]' => [
                    'label'   => 'jaber.centersmanagement::lang.plugin.center',
                ],
            ]);
        });
    }

    protected function extendListFilterScopes()
    {
        //add filter on user list
        Users::extendListFilterScopes(function ($filter) {
            // Add custom CSS classes to the Filter widget itself
            $filter->cssClasses = array_merge($filter->cssClasses, ['my', 'array', 'of', 'classes']);

            $filter->addScopes([
                'center' => [
                    'label' => 'jaber.centersmanagement::lang.plugin.center',
                    'modelClass' => Center::class,
                    'conditions' => 'center_id in (:filtered)',
                    'nameFrom' => 'nameTranslate',
                ]
            ]);
            $filter->removeScope('role_id');
        });
    }

    protected function extendUsers()
    {
        Users::extend(function ($controller) {
            $controller->addJs('/plugins/jaber/centersmanagement/assets/js/users_control.js', 'Jaber.CentersManagement');
        });
    }
}
