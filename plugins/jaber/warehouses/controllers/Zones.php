<?php

namespace Jaber\Warehouses\Controllers;

use Jaber\Warehouses\Models\Warehouse;
use Backend\Classes\Controller;
use BackendMenu;

class Zones extends Controller
{
    public $implement = ['Backend\Behaviors\ListController',        'Backend\Behaviors\FormController',        'Backend\Behaviors\ReorderController', 'Jaber\Warehouses\Behaviors\HelperController'];

    public $listConfig = 'config_list.yaml';
    public $formConfig = 'config_form.yaml';
    public $reorderConfig = 'config_reorder.yaml';

    public $requiredPermissions = [
        'zones'
    ];

    public function __construct()
    {
        parent::__construct();
        BackendMenu::setContext('Jaber.Warehouses', 'warehouses', 'zones');
    }

    public function onGetOptions()
    {
        $warehouse = Warehouse::get()->lists('name', 'id');
        return [
            'results' => $warehouse
        ];
    }

    /**
     * Called after the form fields are defined.
     * @param \Backend\Widgets\Form $host The hosting form widget
     * @param array $fields Array of all defined form field objects (\Backend\Classes\FormField)
     * @return void
     */
    public function formExtendFields($host, $fields)
    {
        // dd($host);
        if ($host->context == 'update' && is_null($host->model->attributes['parent_id'])) {
            $host->removeField('parent');
        }
    }
}
