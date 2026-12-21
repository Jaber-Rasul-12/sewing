<?php namespace Jaber\Sewing\Models;

use Model;
// use Winter\Storm\Database\Builder;
// use BackendAuth;
/**
 * Model
 */
use Jacob\Logbook\Traits\LogChanges;

class StocksPurchase extends Model
{
    use \Winter\Storm\Database\Traits\Validation;
    
    use LogChanges;

    public $logBookModelName = 'jaber.sewing::lang.plugin.stocks_purchases';

    public  $fillable = ['stock_id', 'material_id', 'unit_id' , 'purchase_id' , 'quantity' , 'unit_price' , 'status' , 'total'];

    public static function changeLogBookDisplayColumn($column)
    {
        return 'jaber.sewing::lang.model.stock_purchase.' . $column;
    }


    /**
     * @var string The database table used by the model.
     */
    public $table = 'jaber_sewing_stocks_purchases';

    /**
     * @var array Validation rules
     */
    public $rules = [
        'stock_id'    => 'required|integer|exists:jaber_sewing_stocks,id',
        'material_id' => 'required|integer|exists:jaber_sewing_materials,id',
        'unit_id'     => 'required|integer|exists:jaber_sewing_units,id',
        'purchase_id' => 'nullable|integer|exists:jaber_sewing_purchases,id',
        'quantity'    => 'required|numeric',
        'unit_price'=>'nullable|numeric',
        'status'      => 'required|boolean',
        'total'       => 'nullable|numeric',
    ];


     /**
     * @var array Relations
     */
    public $belongsTo = [
        'stock' => [
            \Jaber\Sewing\Models\Stock::class,
            'key' => 'stock_id',
        ],
        'material' => [
            \Jaber\Sewing\Models\Material::class,
            'key' => 'material_id',
        ],
        'unit' => [
            \Jaber\Sewing\Models\Unit::class,
            'key' => 'unit_id',
        ],
        'purchase' => [
            \Jaber\Sewing\Models\Purchase::class,
            'key' => 'purchase_id',
        ],
    ];

      public function getUnitIdOptions()
  {
    if ( isset($this->material->id) && !empty($this->material->id)) {
      return Unit::whereHas('materials',function ($query) {
          $query->where('material_id', $this->material->id);
      })->get()->lists('name', 'id');
    } else {
      return [];
    }
  }

//    public function filterFields($fields, $context = null)
//   {

    
  
//     if (isset($fields->material) && !empty($fields->material->value) && isset($fields->unit_id) && !empty($fields->unit_id->value) ) {
//         $fields->purchase_id->options = Purchase::where('material_id' , $fields->material->value)->where('unit_id' , $fields->unit_id->value)->get()->lists('FullQualityName' , 'id');


        
//     }else{
//         $fields->purchase_id->options = [];
//     }


//     if (isset($fields->material) && !empty($fields->material->value) && isset($fields->unit_id) && !empty($fields->unit_id->value) && isset($fields->purchase_id) && !empty($fields->purchase_id->value)) {
//         $fields->unit_price->value = Purchase::where('material_id' , $fields->material->value)->where('unit_id' , $fields->unit_id->value)->get()->first()->unit_price;


        
//     }else{
//         $fields->unit_price->value = 0;
//     }

//     if (isset($fields->unit_price) && !empty($fields->unit_price->value) && isset($fields->quantity) && !empty($fields->quantity->value) ) {
//         $fields->total->value = $fields->unit_price->value * $fields->quantity->value;

        
//     }else{
//         $fields->total->value = 0;
//     }
//   }

public function filterFields($fields, $context = null)
{
    $materialId = $fields->material->value ?? null;
    $unitId     = $fields->unit_id->value  ?? null;
    $purchaseId = $fields->purchase_id->value ?? null;

    // ============================================================
    // 1) قائمة الفواتير المتاحة — فقط التي بها رصيد متبقٍ
    // ============================================================
    if ($materialId && $unitId) {
        $purchases = \Jaber\Sewing\Models\Purchase::where('material_id', $materialId)
            ->where('unit_id', $unitId)
            ->get();

        $options = [];

        foreach ($purchases as $purchase) {
            // حساب المتبقي مع استثناء الكمية المستهلكة من هذا السجل نفسه
            // (مهم عند التعديل حتى لا تختفي فاتورة السجل الحالي)
            $used = \Jaber\Sewing\Models\StocksPurchase::where('purchase_id', $purchase->id)
                ->where('status', 1)
                ->when($this->id, function ($q) {
                    $q->where('id', '!=', $this->id);
                })
                ->sum('quantity');

            $remaining = max(0, (float) $purchase->quantity - (float) $used);

            $isCurrent = $purchaseId && ((int) $purchaseId === (int) $purchase->id);

            // ✅ اعرض الفاتورة فقط إذا كان بها رصيد متبقٍ
            //    أو إن كانت الفاتورة المختارة حاليًا (عند التعديل)
            if ($remaining > 0 || $isCurrent) {
                $options[$purchase->id] = $purchase->full_quality_name;
            }
        }

        $fields->purchase_id->options = $options;
    } else {
        $fields->purchase_id->options = [];
    }

    // ============================================================
    // 2) سعر الوحدة من الفاتورة المختارة فعليًا
    //    (إصلاح: كان يأخذ أول فاتورة تطابق المادة/الوحدة!)
    // ============================================================
    if ($purchaseId) {
        $purchase = \Jaber\Sewing\Models\Purchase::find($purchaseId);
        $fields->unit_price->value = $purchase ? (float) $purchase->unit_price : 0;
    } else {
        $fields->unit_price->value = 0;
    }

    // ============================================================
    // 3) الإجمالي
    // ============================================================
    if (!empty($fields->unit_price->value) && !empty($fields->quantity->value)) {
        $fields->total->value = $fields->unit_price->value * $fields->quantity->value;
    } else {
        $fields->total->value = 0;
    }
}

     /**
     * التحقق الإضافي قبل الحفظ
     */
    // public function beforeValidate()
    // {
    //     // منع تكرار نفس (stock_id + material_id + unit_id) داخل نفس purchase_id
    //     if ($this->stock_id && $this->material_id && $this->unit_id) {
    //         $duplicate = self::where('stock_id', $this->stock_id)
    //             ->where('material_id', $this->material_id)
    //             ->where('unit_id', $this->unit_id)
    //             ->when($this->purchase_id, function ($q) {
    //                 $q->where('purchase_id', $this->purchase_id);
    //             })
    //             ->when($this->id, function ($q) {
    //                 $q->where('id', '!=', $this->id);
    //             })
    //             ->exists();

    //         if ($duplicate) {
    //           throw new \ValidationException(['material_id' => 'هذا المادة/الوحدة مضافة مسبقًا لنفس المخزون ونفس عملية الشراء.']);
   
    //         }
    //     }
    // }

    public function beforeValidate()
{
    // 1) منع التكرار (كما هو موجود لديك)
    if ($this->stock_id && $this->material_id && $this->unit_id) {
        $duplicate = self::where('stock_id', $this->stock_id)
            ->where('material_id', $this->material_id)
            ->where('unit_id', $this->unit_id)
            ->when($this->purchase_id, function ($q) {
                $q->where('purchase_id', $this->purchase_id);
            })
            ->when($this->id, function ($q) {
                $q->where('id', '!=', $this->id);
            })
            ->exists();

        if ($duplicate) {
            throw new \ValidationException([
                'material_id' => 'هذا المادة/الوحدة مضافة مسبقًا لنفس المخزون ونفس عملية الشراء.'
            ]);
        }
    }

    // 2) ✅ عند تأكيد العملية (status = 1) يجب اختيار فاتورة وسعر
    if ((int) $this->status === 1) {
        $errors = [];

        if (empty($this->purchase_id)) {
            $errors['purchase_id'] = 'يجب اختيار فاتورة الشراء عند تأكيد العملية.';
        }

        if (empty($this->unit_price) || (float) $this->unit_price <= 0) {
            $errors['unit_price'] = 'يجب أن يكون سعر الوحدة أكبر من صفر عند التأكيد.';
        }

        if (!empty($errors)) {
            throw new \ValidationException($errors);
        }

        // التحقق من أن الكمية لا تتجاوز المتبقي من الفاتورة
        $purchase = \Jaber\Sewing\Models\Purchase::find($this->purchase_id);
        if ($purchase) {
            $usedQty = self::where('purchase_id', $this->purchase_id)
                ->where('status', 1)
                ->when($this->id, fn($q) => $q->where('id', '!=', $this->id))
                ->sum('quantity');

            $purchaseQty = (float) ($purchase->quantity ?? 0);
            $remaining   = $purchaseQty - (float) $usedQty;

            if ((float) $this->quantity > $remaining) {
                throw new \ValidationException([
                    'quantity' => sprintf(
                        'الكمية المطلوبة (%s) تتجاوز المتبقي من الفاتورة (%s).',
                        $this->quantity,
                        $remaining
                    ),
                ]);
            }
        }
    }
}

    


}
