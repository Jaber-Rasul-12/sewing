<?php namespace Jaber\Sewing\Controllers;

use Backend\Classes\Controller;
use BackendMenu;

class SewingModels extends Controller
{
    public $implement = [        'Backend\Behaviors\ListController',        'Backend\Behaviors\FormController'  , \Backend\Behaviors\RelationController::class,   ];
    
    public $listConfig = 'config_list.yaml';
    public $formConfig = 'config_form.yaml';
     public $relationConfig = 'relation_config.yaml';

    public $requiredPermissions = [
        'sewing_models' 
    ];

    public function __construct()
    {
        parent::__construct();
        BackendMenu::setContext('Jaber.Sewing', 'sewing', 'sewing_models');
    }
                     public function formGetRedirectUrl($context = null, $model = null)
    {
        $url = post('url');


        if (($url == 'create') && !empty($url)) {
            return "jaber/sewing/sewingmodels/create";
        }else if (($url == 'preview') && !empty($url)) {
            return "jaber/sewing/sewingmodels/$url/$model->id";
        }else {
            if ((post("close") == 1) && !empty(post("close"))) {
                return "jaber/sewing/sewingmodels";
            } else {
                return "jaber/sewing/sewingmodels/update/$model->id";
            }
        }
    }

     public function relationExtendRefreshResults($field)
    {

        if (($field == 'model_items') ) {
            $model = $this->formGetModel();
            if (!$model || ($model->type == 'SewingModel' && !$model->exists)) {
                return ['#result' => 'Error: Model not found!'];
            }
            $model->reloadRelations('model_items');

            $total = $model->model_items->sum('total');

            $result =  "<span style='color: black;'>" . trans('jaber.sewing::lang.plugin.total_price') . " :  </span>" . $total . ' ' . ' $ ';

            return [
                '#budget_amount_spent' => $result
            ];
        }
    }
}
