<?php namespace Jaber\Warehouses\Controllers;

use Backend\Classes\Controller;
use BackendMenu;

class Suppliers extends Controller
{
    public $implement = [        'Backend\Behaviors\ListController',        'Backend\Behaviors\FormController'    ];
    
    public $listConfig = 'config_list.yaml';
    public $formConfig = 'config_form.yaml';

    public $requiredPermissions = [
        'suppliers' 
    ];

    public function __construct()
    {
        parent::__construct();
        BackendMenu::setContext('Jaber.Warehouses', 'setting_warehouses', 'suppliers');
    }
}
