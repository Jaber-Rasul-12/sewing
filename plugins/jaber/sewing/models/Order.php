<?php namespace Jaber\Sewing\Models;

use Model;
// use Winter\Storm\Database\Builder;
// use BackendAuth;
/**
 * Model
 */
use \Winter\Storm\Database\Traits\Purgeable;
use Jacob\Logbook\Traits\LogChanges;
class Order extends Model
{
    use \Winter\Storm\Database\Traits\Validation;

    use Purgeable;
    protected $purgeable = ['avilable_quantity' ];
    

        use LogChanges;
  public $logBookModelName = 'jaber.sewing::lang.plugin.orders';
  public static function changeLogBookDisplayColumn($column)
  {
    return 'jaber.sewing::lang.model.order.' . $column;
  }
    







    /**
     * @var string The database table used by the model.
     */
    public $table = 'jaber_sewing_orders';

    /**
     * @var array Validation rules
     */
    public $rules = [
        'customer_id'  => 'required|integer|exists:jaber_sewing_customers,id',
        'model_id'     => 'required|integer|exists:jaber_sewing_models,id',
        'order_date'   => 'required|date',
        'due_date'     => 'nullable|date|after_or_equal:order_date',
        
        'total'        => 'nullable|numeric',
        'total_price' =>'nullable|numeric',
        'selling_price'=>'nullable|numeric'
    ];



   

  public $belongsTo = [
        'customer' => [
            \Jaber\Sewing\Models\Customer::class,
            'key' => 'customer_id',
        ],
        'model' => [
            \Jaber\Sewing\Models\SewingModel::class,
            'key' => 'model_id',
        ],
    ];

    public $hasMany = [
        'paids' => [
            \Jaber\Sewing\Models\Paid::class,
            'key' => 'order_id',
        ],
    ];

            /**
     * المدفوعات = مجموع amount لكل paids
     */
    public function getTotalPaidAttribute()
    {
        return  $this->paids()->sum('amount');
    }

        public function getRemainingAmountAttribute()
    {
        if (!$this->selling_price) {
            return 0;
        }
        return max(0,  $this->selling_price - $this->total_paid);
    }
/* -------------------- Backend filterFields -------------------- */

/* -------------------- Backend filterFields -------------------- */

public function filterFields($fields, $context = null)
{
    $modelId = $fields->model->value ?? null;
    $qty     = (float) ($fields->total->value ?? 0);

    // حساب التكلفة الإجمالية
    if ($modelId && $qty > 0 && $model = SewingModel::find($modelId)) {
        $unitCost = (float) $model->orderItems()->sum('total');
        $fields->total_price->value = round($unitCost * $qty, 2);
    } else {
        $fields->total_price->value = 0;
    }

    // الكمية المتاحة للموديل المختار
    $fields->avilable_quantity->value = $modelId
        ? $this->getAvailableQtyForModel((int) $modelId)
        : 0;
}


/* -------------------- Validation -------------------- */

public function beforeValidate()
{
    $this->validatePurchasedStock();
}

protected function validatePurchasedStock()
{
    if (!$this->model_id || !$this->total || (float) $this->total <= 0) {
        return;
    }

    $bomPerMaterial = OrderItem::where('model_id', $this->model_id)
        ->whereNotNull('material_id')
        ->groupBy('material_id')
        ->select('material_id', \Db::raw('SUM(quantity) as qty_per_piece'))
        ->pluck('qty_per_piece', 'material_id');

    if ($bomPerMaterial->isEmpty()) {
        return;
    }

    $orderQty = (float) $this->total;
    $errors   = [];

    foreach ($bomPerMaterial as $materialId => $qtyPerPiece) {
        $required  = (float) $qtyPerPiece * $orderQty;
        $available = $this->getMaterialAvailableQty($materialId);

        if ($required > $available + 1e-6) {
            $materialName = optional(Material::find($materialId))->name
                ?: "#{$materialId}";

            $errors[] = sprintf(
                'المادة (%s) غير كافية — مطلوب: %s / متوفر: %s',
                $materialName,
                round($required, 3),
                round($available, 3)
            );
        }
    }

    if (!empty($errors)) {
        throw new \ValidationException(['total' => $errors]);
    }
}

/* -------------------- Helpers -------------------- */

protected function getMaterialAvailableQty($materialId)
{
    $purchased = (float) Purchase::where('material_id', $materialId)->sum('quantity');
    $consumed  = 0.0;

    $bomPerModel = OrderItem::where('material_id', $materialId)
        ->groupBy('model_id')
        ->select('model_id', \Db::raw('SUM(quantity) as qty_per_piece'))
        ->pluck('qty_per_piece', 'model_id');

    foreach ($bomPerModel as $modelId => $qtyPerPiece) {
        $otherOrdersQty = (float) self::where('model_id', $modelId)
            ->where('id', '!=', (int) $this->id)
            ->where('total', '>', 0)
            ->sum('total');

        $consumed += (float) $qtyPerPiece * $otherOrdersQty;
    }

    return $purchased - $consumed;
}

public function getAvailableQtyForModel($modelId)
{
    $bomPerMaterial = OrderItem::where('model_id', $modelId)
        ->whereNotNull('material_id')
        ->groupBy('material_id')
        ->select('material_id', \Db::raw('SUM(quantity) as qty_per_piece'))
        ->pluck('qty_per_piece', 'material_id');

    if ($bomPerMaterial->isEmpty()) {
        return 0;
    }

    $minPieces = null;

    foreach ($bomPerMaterial as $materialId => $qtyPerPiece) {
        $qtyPerPiece = (float) $qtyPerPiece;
        if ($qtyPerPiece <= 0) {
            continue;
        }

        $available = $this->getMaterialAvailableQty($materialId);
        $pieces    = max(0, (int) floor($available / $qtyPerPiece));

        if ($minPieces === null || $pieces < $minPieces) {
            $minPieces = $pieces;
        }
    }

    return $minPieces ?? 0;
}

                            /**
     * Perform actions before deleting 
     *
     * @throws \ValidationException
     */
    public function beforeDelete()
    {
        foreach ($this->hasMany as $relation => $details) {
            if ($this->{$relation}->count() > 0) {
                throw new \ValidationException(['name' => trans('jaber.sewing::lang.plugin.message_delete')]);
            }
        }
    }
}
