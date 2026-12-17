<?php namespace Jaber\Sewing\Models;

use Model;
// use Winter\Storm\Database\Builder;
// use BackendAuth;
/**
 * Model
 */
use Jacob\Logbook\Traits\LogChanges;
use Ramsey\Uuid\Guid\Guid;
class Purchase extends Model
{
    use \Winter\Storm\Database\Traits\Validation;
        use LogChanges;
  public $logBookModelName = 'jaber.sewing::lang.plugin.purchases';
  public static function changeLogBookDisplayColumn($column)
  {
    return 'jaber.sewing::lang.model.purchase.' . $column;
  }
   
    /**
     * @var string The database table used by the model.
     */
    public $table = 'jaber_sewing_purchases';

     public $rules = [
        'material_id'   => 'required|integer|exists:jaber_sewing_materials,id',
        'unit_id'       => 'required|integer|exists:jaber_sewing_units,id',
        'supplier_id'   => 'required|integer|exists:jaber_sewing_suppliers,id',
        'purchase_date' => 'required|date|before_or_equal:today',
        'quantity'      => 'required|numeric',
        'unit_price'    => 'required|numeric',
        'total_price'   => 'nullable|numeric',
        'uuid'          => 'nullable|string|max:36|unique:jaber_sewing_purchases,uuid',
    ];

public function getFullQualityNameAttribute()
{
    $this->load('material', 'unit', 'supplier');

    $remaining = $this->remaining_quantity;

    // إذا كانت الفاتورة مستهلكة بالكامل، أظهر ذلك بوضوح
    $remainingLabel = $remaining > 0
        ? 'المتبقي: ' . $remaining
        : 'مستهلكة بالكامل';

    return sprintf(
        '%s - %s - %s - (الكمية: %s) (%s) (%s)',
        $this->material->name ?? '',
        $this->unit->name ?? '',
        $this->supplier->name ?? '',
        $this->quantity,
        $remainingLabel,
        $this->total_price
    );
}

/**
 * الكمية المتبقية من الفاتورة
 * = الكمية الأصلية − مجموع الكميات المستهلكة في StocksPurchase المؤكدة
 */
public function getRemainingQuantityAttribute()
{
    $used = \Jaber\Sewing\Models\StocksPurchase::where('purchase_id', $this->id)
        ->where('status', 1)
        ->sum('quantity');

    return max(0, (float) $this->quantity - (float) $used);
}

      public $belongsTo = [
        'material' => [
            \Jaber\Sewing\Models\Material::class,
            'key' => 'material_id',
        ],
        'unit' => [
            \Jaber\Sewing\Models\Unit::class,
            'key' => 'unit_id',
        ],
        'supplier' => [
            \Jaber\Sewing\Models\Supplier::class,
            'key' => 'supplier_id',
        ],
    ];

    public $attachMany = [
        'photos' => 'System\Models\File'
    ];


     /**
   * Filter and set options for form fields based on certain conditions.
   *
   * @param object $fields   The form fields.
   * @param mixed  $context  Additional context information if needed.
   *
   */
public function filterFields($fields, $context = null)
{
    if (
        (isset($fields->quantity) && !empty($fields->quantity->value)) &&
        (isset($fields->unit_price) && !empty($fields->unit_price->value))
    ) {
        $fields->total_price->value = $fields->quantity->value * $fields->unit_price->value;
    } else {
        $fields->total_price->value = 0;
    }
}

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

    public function beforeValidate()
  {
    if (empty($this->uuid)) {
      $this->uuid = Guid::uuid4()->toString();
    }
  }

  


    /**
     * @var array Relations
     */
    public $hasMany = [
        'model_items' => [
            \Jaber\Sewing\Models\ModelItem::class,
            'key' => 'purchase_id',
        ],
                                'StocksPurchase' => [
            \Jaber\Sewing\Models\StocksPurchase::class,
            'key' => 'purchase_id',
        ],
    ];

    public function beforeSave()
{
    // حماية إضافية + إعادة حساب الإجمالي دائماً
    $this->quantity   = max(0.0001, (float) $this->quantity);
    $this->unit_price = max(0, (float) $this->unit_price);
    $this->total_price = round($this->quantity * $this->unit_price, 2);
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
