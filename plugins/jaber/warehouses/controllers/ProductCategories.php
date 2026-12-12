<?php

namespace Jaber\Warehouses\Controllers;

use Backend\Classes\Controller;
use BackendMenu;

class ProductCategories extends Controller
{
    public $implement = ['Backend\Behaviors\ListController',        'Backend\Behaviors\FormController'];

    public $listConfig = 'config_list.yaml';
    public $formConfig = 'config_form.yaml';

    public $requiredPermissions = [
        'product_categories'
    ];

    public function __construct()
    {
        parent::__construct();
        BackendMenu::setContext('Jaber.Warehouses', 'setting_warehouses', 'product_categories');
        $this->addCss('/plugins/jaber/warehouses/assets/css/style.css' , 'Jaber.Warehouses');
    }
}
