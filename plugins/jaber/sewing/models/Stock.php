<?php namespace Jaber\Sewing\Models;

use Model;
// use Winter\Storm\Database\Builder;
// use BackendAuth;
/**
 * Model
 */
use Jacob\Logbook\Traits\LogChanges;

        use \Winter\Storm\Database\Traits\Purgeable;
class Stock extends Model
{
    use \Winter\Storm\Database\Traits\Validation;


    

        use LogChanges;

    use Purgeable;
  protected $purgeable = ['selling_unit_price'];
  public $logBookModelName = 'jaber.sewing::lang.plugin.stocks';
  public static function changeLogBookDisplayColumn($column)
  {
    return 'jaber.sewing::lang.model.stock.' . $column;
  }
    







    /**
     * @var string The database table used by the model.
     */
    public $table = 'jaber_sewing_stocks';

    /**
     * @var array Validation rules
     */
    public $rules = [
        
        'model_id'     => 'required|integer|exists:jaber_sewing_models,id',
        'stock_date'   => 'required|date',
        'unit_price' => 'nullable|numeric',
        'total'        => 'nullable|numeric',
        'total_price' =>'nullable|numeric',
    ];



   

  public $belongsTo = [

        'model' => [
            \Jaber\Sewing\Models\SewingModel::class,
            'key' => 'model_id',
        ],
    ];

    
    public $hasMany = [
        'orders' => [
            \Jaber\Sewing\Models\Order::class,
            'key' => 'stock_id',
        ],
                'prices' => [
            \Jaber\Sewing\Models\Price::class,
            'key' => 'stock_id',
        ],
        'StocksPurchase' => [
            \Jaber\Sewing\Models\StocksPurchase::class,
            'key' => 'stock_id',
        ],

    ];
/**
 * اسم كامل وصفي للمخزون:
 *   [اسم النموذج] — [تاريخ التخزين] — الكمية: [total] — المتبقي: [remaining]
 */
public function getFullNameAttribute()
{
    $parts = [];

    // 1) اسم النموذج (SewingModel) — مع تسلسل احتياطي آمن
    if ($this->model) {
        $modelName = $this->model->full_name
            ?? $this->model->name
            ?? null;

        if ($modelName !== null && $modelName !== '') {
            $parts[] = $modelName;
        }
    }

    // 2) تاريخ التخزين (يتعامل مع Carbon أو نص)
    if ($this->stock_date) {
        $date = $this->stock_date instanceof \Carbon\Carbon
            ? $this->stock_date->format('Y-m-d')
            : (string) $this->stock_date;

        if ($date !== '') {
            $parts[] = $date;
        }
    }

    // 3) الكمية الإجمالية
    if ($this->total !== null && $this->total !== '') {
        $parts[] = 'الكمية: ' . $this->total;
    }

    // 4) الكمية المتبقية (تُحسب من الطلبات)
    $remaining = $this->remaining_quantity;
    if ($remaining !== null) {
        $parts[] = 'المتبقي: ' . $remaining;
    }
 
    if ($this->model->model_items()->sum('total') !== null) {
    $parts[] = 'سعر القطعة: ' . $this->model->model_items()->sum('total');
}

   if ($this->prices()->where('status' , true)->first()->selling_unit_price !== null) {
    $parts[] = 'سعر البيع: ' . $this->prices()->where('status' , true)->first()->selling_unit_price  ;
}

 
    if ($this->selling_price !== null) {
        $parts[] = 'سعر البيع: ' . $this->selling_price;
    }


    
    // 5) احتياطي إذا لم يتوفر أي جزء
    if (empty($parts)) {
        return 'مخزون #' . $this->id;
    }

    return implode(' — ', $parts);
}


    public function filterFields($fields, $context = null)
{

    if(isset($fields->total->value) && !empty($fields->total->value) && isset($fields->model->value) && !empty($fields->model->value)) {
        $model = SewingModel::find($fields->model->value);
        $fields->total_price->value  = (float) $model->model_items()->sum('total') * (float) $fields->total->value;
    } else {
        $fields->total_price->value = 0;
    }

        if(isset($fields->model->value) && !empty($fields->model->value)) {
        $model = SewingModel::find($fields->model->value);
        $fields->unit_price->value  = (float) $model->model_items()->sum('total') ;
    } else {
        $fields->unit_price->value = 0;
    }


}


        public function beforeCreate()
    {
        if(empty($this->getOriginalPurgeValue('selling_unit_price'))){
            throw new \ValidationException(['selling_unit_price' => trans('jaber.sewing::lang.plugin.selling_unit_price_require')]);;
        }
    }
        public function afterCreate()
    {
        $this->prices()->create([
            'selling_unit_price' => $this->getOriginalPurgeValue('selling_unit_price'),
            'status' => 1
        ]);
         $this->createStocksPurchasesFromModel();
    }

    /**
 * إنشاء سجلات StocksPurchase لكل عنصر في النموذج (model_items).
 * الكمية المطلوبة لكل عنصر = كمية العنصر في النموذج × الكمية الإجمالية للمخزون.
 * تُنشأ السجلات بحالة pending (status = 0) وبدون فاتورة (purchase_id = null)
 * ليقوم المستخدم لاحقًا باختيار الفاتورة وسعر الوحدة.
 */
protected function createStocksPurchasesFromModel()
{
    if (empty($this->model_id) || empty($this->total)) {
        return;
    }

    $model = \Jaber\Sewing\Models\SewingModel::with('model_items')->find($this->model_id);
    if (!$model) {
        return;
    }

    // جلب سجلات StocksPurchase الحالية لتجنب التكرار
    $existingKeys = \Jaber\Sewing\Models\StocksPurchase::where('stock_id', $this->id)
        ->get()
        ->map(fn($r) => $r->material_id . '|' . $r->unit_id)
        ->toArray();

    foreach ($model->model_items as $item) {
        // تخطي العناصر التي لا تحتوي على مادة أو وحدة
        if (empty($item->material_id) || empty($item->unit_id)) {
            continue;
        }

        $key = $item->material_id . '|' . $item->unit_id;
        if (in_array($key, $existingKeys)) {
            continue; // موجود مسبقًا
        }

        // الكمية المطلوبة = كمية العنصر × كمية المخزون الإجمالية
        $neededQuantity = (float) $item->quantity * (float) $this->total;

        // تخطي إن كانت الكمية صفرًا
        if ($neededQuantity <= 0) {
            continue;
        }

        \Jaber\Sewing\Models\StocksPurchase::create([
            'stock_id'    => $this->id,
            'material_id' => $item->material_id,
            'unit_id'     => $item->unit_id,
            'purchase_id' => null,   // سيُختار لاحقًا
            'quantity'    => $neededQuantity,
            'unit_price'  => 0,      // سيُحدَّث لاحقًا
            'status'      => 0,      // 0 = pending (بانتظار اختيار الفاتورة)
            'total'       => 0,
        ]);

        $existingKeys[] = $key;
    }
}




            /**
     * المدفوعات = مجموع amount لكل paids
     */
    // public function getTotalPaidAttribute()
    // {
    //     return  $this->paids()->sum('amount');
    // }

    //     public function getRemainingAmountAttribute()
    // {
    //     if (!$this->selling_price) {
    //         return 0;
    //     }
    //     return max(0,  $this->selling_price - $this->total_paid);
    // }




                            /**
     * Perform actions before deleting 
     *
     * @throws \ValidationException
     */
    // public function beforeDelete()
    // {
    //     foreach ($this->hasMany as $relation => $details) {
    //         if ($this->{$relation}->count() > 0) {
    //             throw new \ValidationException(['name' => trans('jaber.sewing::lang.plugin.message_delete')]);
    //         }
    //     }
    // }
}
