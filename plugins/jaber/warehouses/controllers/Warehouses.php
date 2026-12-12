<?php namespace Jaber\Warehouses\Controllers;

use Backend\Classes\Controller;
use BackendMenu;

class Warehouses extends Controller
{
    public $implement = [        'Backend\Behaviors\ListController',        'Backend\Behaviors\FormController',        'Backend\Behaviors\ReorderController'    ];
    
    public $listConfig = 'config_list.yaml';
    public $formConfig = 'config_form.yaml';
    public $reorderConfig = 'config_reorder.yaml';

    public $requiredPermissions = [
        'warehouses_warehouses' 
    ];

    public function __construct()
    {
        parent::__construct();
        BackendMenu::setContext('Jaber.Warehouses', 'warehouses' , 'warehouses');
        $this->addCss('/plugins/jaber/warehouses/assets/css/style.css' , 'Jaber.Warehouses');

    }
}
