<?php namespace Jaber\Hr\Controllers;

use Jaber\Hr\Models\Discount;
use Backend\Classes\Controller;
use BackendMenu;

class Discounts extends Controller
{
    public $implement = [        'Backend\Behaviors\ListController',        'Backend\Behaviors\FormController'    ];
    
    public $listConfig = 'config_list.yaml';
    public $formConfig = 'config_form.yaml';

    public $requiredPermissions = [
        'discounts' 
    ];

    public function __construct()
    {
        parent::__construct();
        BackendMenu::setContext('Jaber.Hr', 'menu_hr', 'discounts');
    }

    public function listInjectRowClass($record, $value)
    {
        $record = Discount::with(['year', 'month'])->find($record->id);
        if (($record->year->status == false) || ($record->month->status == false)) {
            return 'nolink';
        }
    }
}
