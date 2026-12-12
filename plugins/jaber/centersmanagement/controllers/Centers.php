<?php

namespace Jaber\CentersManagement\Controllers;

use Jaber\CentersManagement\Models\Center;
use Backend\Classes\Controller;
use BackendMenu;
use Backend;
use BackendAuth;
use Response;
use View;

class Centers extends Controller
{
    public $implement = ['Backend\Behaviors\ListController',        'Backend\Behaviors\FormController',        'Backend\Behaviors\ReorderController', 'Jaber\CentersManagement\Behaviors\HelperController'];

    public $listConfig;
    public $formConfig = 'config_form.yaml';
    public $reorderConfig = 'config_reorder.yaml';

    public $requiredPermissions = [
        'Centers Management Center'
    ];

    public function __construct()
    {
        $user = BackendAuth::getUser();
        if (!$user->hasAccess('all_center')) {
            $this->listConfig = ['config_list_permission.yaml', 'trashed' => 'config_trashed_list.yaml'];
        } else {
            $this->listConfig = ['inbox' => 'config_list.yaml', 'trashed' => 'config_trashed_list.yaml'];
        }
        parent::__construct();
        BackendMenu::setContext('Jaber.CentersManagement', 'CentersManagement', 'Centers');
    }

    public function create()
    {
        if (!$this->user->hasPermission(['create_center'])) {
            return Response::make(View::make('backend::access_denied'), 403);
        } else {
            $this->asExtension('FormController')->create();
        }
    }

    public function update($id, $context = null)
    {
        if (!$this->user->hasPermission(['update_center'])) {
            return Response::make(View::make('backend::access_denied'), 403);
        } else {
            $query = Center::get();
            $query = Center::getQueryPermision($query, 'options');
            if (!array_key_exists($id, $query)) {
                return Response::make(View::make('backend::access_denied'), 403);
            } else {
                $this->asExtension('FormController')->update($id, $context);
            }
        }
    }

    public function trashed()
    {
        if (!$this->user->hasPermission(['show_trashed'])) {
            return Response::make(View::make('backend::access_denied'), 403);
        } else {
            $this->asExtension('ListController')->index();
        }
    }


    /**
     * {@inheritDoc}
     */
    public function listInjectRowClass($record, $definition = null)
    {
        if (!$this->user->hasPermission(['update_center'])) {
            return 'nolink';
        };
        if (!$record->status) {
            return 'safe disabled';
        }
    }

    /**
     * Called after the form fields are defined.
     * @param \Backend\Widgets\Form $host The hosting form widget
     * @param array $fields Array of all defined form field objects (\Backend\Classes\FormField)
     * @return void
     */
    public function formExtendFields($host, $fields)
    {
        
        
        if ($host->context == 'update' && ( is_null($host->model->attributes['parent_id']) || ($this->user->center_id == $host->model->attributes['id']))) {
            $host->removeField('parent_id');
        }
    }



    public function listExtendColumns($list)
    {
        if ((!$this->user->hasPermission(['update_center'])) || ($list->config->alias == 'trashed')) {
            $list->removeColumn('status');
        };
    }



    public function listExtendQuery($query, $definition)
    {
        if ($definition === 'trashed') {
            $query->onlyTrashed();
        }

        Center::getQueryPermision($query, 'scope');
    }
}
