<?php namespace Jaber\Sewing\Models;

use Model;
// use Winter\Storm\Database\Builder;
// use BackendAuth;
/**
 * Model
 */
use Jacob\Logbook\Traits\LogChanges;
class Order extends Model
{
    use \Winter\Storm\Database\Traits\Validation;
    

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
        'model_id'     => 'nullable|integer|exists:jaber_sewing_models,id',
        'order_date'   => 'required|date',
        'due_date'     => 'nullable|date|after_or_equal:order_date',
        'status'       => 'required|in:new,in_progress,ready,delivered,cancelled',
        'total'        => 'nullable|numeric|min:0|max:999999999',
        'total_price' =>'nullable|numeric|min:0|max:999999999',
        'selling_price'=>'nullable|numeric|min:0|max:999999999'
    ];


    public function getStatusListsAttribute()
  {
    return trans('jaber.sewing::lang.model.order.' . $this->attributes['status']);
  }
   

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

      public function filterFields($fields, $context = null)
  {

    

    if (isset($fields->model) && !empty($fields->model->value) && isset($fields->total) && !empty($fields->total->value)) {
        $total_price_model = SewingModel::where('id', $fields->model->value)->get()->first()->orderItems->sum('total');
        $fields->total_price->value = $total_price_model * $fields->total->value;

        
    }else{
        $fields->total_price->value = 0;
    }
  }

}
