<?php namespace Jaber\Sewing\Controllers;

use Backend\Classes\Controller;
use BackendMenu;
use Jaber\Sewing\Models\SewingModel;

class Stocks extends Controller
{
    public $implement = [        'Backend\Behaviors\ListController',        'Backend\Behaviors\FormController'  , \Backend\Behaviors\RelationController::class  ];
    
    public $listConfig = 'config_list.yaml';
    public $formConfig = 'config_form.yaml';

    public $relationConfig = 'relation_config.yaml';
   

    public $requiredPermissions = [
        'stocks' 
    ];

    public function __construct()
    {
        parent::__construct();
        BackendMenu::setContext('Jaber.Sewing', 'sewing', 'stocks');
    }
                 public function formGetRedirectUrl($context = null, $model = null)
    {
        $url = post('url');


        if (($url == 'create') && !empty($url)) {
            return "jaber/sewing/stocks/create";
        }else if (($url == 'preview') && !empty($url)) {
            return "jaber/sewing/stocks/$url/$model->id";
        }else {
            if ((post("close") == 1) && !empty(post("close"))) {
                return "jaber/sewing/stocks";
            } else {
                return "jaber/sewing/stocks/update/$model->id";
            }
        }
    }



   
}
