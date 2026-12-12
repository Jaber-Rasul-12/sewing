<?php namespace Jaber\Sewing\Controllers;

use Backend\Classes\Controller;
use BackendMenu;
use Jaber\Sewing\Models\SewingModel;

class Orders extends Controller
{
    public $implement = [        'Backend\Behaviors\ListController',        'Backend\Behaviors\FormController'  , \Backend\Behaviors\RelationController::class  ];
    
    public $listConfig = 'config_list.yaml';
    public $formConfig = 'config_form.yaml';

    public $relationConfig = 'relation_config.yaml';
   

    public $requiredPermissions = [
        'orders' 
    ];

    public function __construct()
    {
        parent::__construct();
        BackendMenu::setContext('Jaber.Sewing', 'sewing', 'orders');
    }
                 public function formGetRedirectUrl($context = null, $model = null)
    {
        $url = post('url');


        if (($url == 'create') && !empty($url)) {
            return "jaber/sewing/orders/create";
        }else if (($url == 'preview') && !empty($url)) {
            return "jaber/sewing/orders/$url/$model->id";
        }else {
            if ((post("close") == 1) && !empty(post("close"))) {
                return "jaber/sewing/orders";
            } else {
                return "jaber/sewing/orders/update/$model->id";
            }
        }
    }

    public function relationExtendRefreshResults($field)
    {


        if ($field == 'paids') {
            $model = $this->formGetModel();
            $model->reloadRelations('paids');

            $totalPaid = $model->total_paid;
            $remaining = $model->remaining_amount;

            $paidHtml = "<span style='color: black;'>" . "المدفوعات" . " : </span>"
                . $totalPaid;

            $remainingHtml = "<span style='color: black;'>" . "المتبقي" . " : </span>"
                . $remaining;

            return [
                '#budget_amount_spent'     => $paidHtml,
                '#budget_amount_remaining' => $remainingHtml,
            ];
        }

        return [];
    }

   
}
