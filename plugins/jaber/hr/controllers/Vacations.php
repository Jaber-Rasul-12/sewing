<?php namespace Jaber\Hr\Controllers;

use Jaber\Hr\Models\Vacation;
use Backend\Classes\Controller;
use BackendMenu;

class Vacations extends Controller
{
    public $implement = [        'Backend\Behaviors\ListController',        'Backend\Behaviors\FormController'    ];
    
    public $listConfig = 'config_list.yaml';
    public $formConfig = 'config_form.yaml';

    public $requiredPermissions = [
        'vacations' 
    ];

    public function __construct()
    {
        parent::__construct();
        BackendMenu::setContext('Jaber.Hr', 'menu_hr', 'vacations');
    }

    public function listInjectRowClass($record, $value)
    {
        $record = Vacation::with(['year', 'month'])->find($record->id);
        if (($record->year->status == false) || ($record->month->status == false)) {
            return 'nolink';
        }
    }
}
