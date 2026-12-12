<?php namespace Jaber\Hr\Controllers;

use Backend\Classes\Controller;
use BackendMenu;

class TypVacations extends Controller
{
    public $implement = [        'Backend\Behaviors\ListController',        'Backend\Behaviors\FormController'    ];
    
    public $listConfig = 'config_list.yaml';
    public $formConfig = 'config_form.yaml';

    public $requiredPermissions = [
        'type_vacations' 
    ];

    public function __construct()
    {
        parent::__construct();
        BackendMenu::setContext('Jaber.Hr', 'setting_hr', 'type_vacations');
    }
}
