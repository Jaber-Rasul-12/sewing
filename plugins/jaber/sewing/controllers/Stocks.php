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



    /**
 * يُستدعى تلقائيًا بعد أي عملية على علاقة (إضافة/تعديل/حذف سجل في RelationController).
 * نستخدمه لتحديث التكلفة الإجمالية وتكلفة الوحدة مباشرةً في الصفحة.
 */
public function relationExtendRefreshResults($field)
{
    if ($field == 'StocksPurchase') {
        $model = $this->formGetModel();

        if (!$model || !$model->exists) {
            return ['#result' => 'Error: Model not found!'];
        }

        $model->reloadRelations('StocksPurchase');

        return $this->buildCostRefreshResults($model);
    }
}

/**
 * بناء استجابة تحديث العناصر (يُستخدم من relationExtendRefreshResults
 * ومن formExtendRefreshResults إن أردت).
 */
protected function buildCostRefreshResults($model)
{
    $totalCost  = (float) $model->total_cost;
    $unitCost   = (float) $model->unit_cost;
    $isComplete = (bool)  $model->is_cost_complete;

    // HTML صندوق التكلفة الإجمالية
    $totalCostHtml =
        '<span class="price-label">التكلفة الإجمالية :</span>'
        . '<span class="price-value ' . ($totalCost > 0 ? '' : 'price-empty') . '">'
        . number_format($totalCost, 2)
        . '</span>';

    // HTML صندوق تكلفة القطعة الواحدة
    $unitCostHtml =
        '<span class="price-label">تكلفة القطعة الواحدة :</span>'
        . '<span class="price-value ' . ($unitCost > 0 ? '' : 'price-empty') . '">'
        . number_format($unitCost, 2)
        . '</span>';

    // رسالة التحذير (تظهر فقط إن لم تكتمل التسعيرة)
    $warningHtml = '';
    if (!$isComplete) {
        $warningHtml =
            '<div class="cost-warning">'
            . '⚠️ لم يتم تسعير جميع عناصر المخزون بعد. التكلفة المعروضة مؤقتة '
            . '(تعتمد فقط على سجلات المشتريات المؤكدة).'
            . '</div>';
    }

    return [
        '#budget_amount'    => $totalCostHtml,
        '#unit_cost_amount' => $unitCostHtml,
        '#cost_warning'     => $warningHtml,
    ];
}

   
}
