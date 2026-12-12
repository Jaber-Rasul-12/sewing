<?php namespace Jaber\Hr\Controllers;

use Backend\Classes\Controller;
use BackendMenu;

class Departments extends Controller
{
    public $implement = [        'Backend\Behaviors\ListController',        'Backend\Behaviors\FormController'    ];
    
    public $listConfig = 'config_list.yaml';
    public $formConfig = 'config_form.yaml';

    public $requiredPermissions = [
        'departments' 
    ];

    public function __construct()
    {
        parent::__construct();
        BackendMenu::setContext('Jaber.Hr', 'setting_hr' , 'departments');
    }
}
