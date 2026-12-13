<?php namespace Jaber\Sewing\Models;

use Model;
// use Winter\Storm\Database\Builder;
// use BackendAuth;
/**
 * Model
 */
use Jacob\Logbook\Traits\LogChanges;
class Paid extends Model
{
    use \Winter\Storm\Database\Traits\Validation;
    
            use LogChanges;
  public $logBookModelName = 'jaber.sewing::lang.plugin.paids';
  public static function changeLogBookDisplayColumn($column)
  {
    return 'jaber.sewing::lang.model.paid.' . $column;
  }


    /**
     * @var string The database table used by the model.
     */
    public $table = 'jaber_sewing_paids';

        /**
     * @var array Validation rules for model attributes.
     */
    public $rules = [
        'amount'   => 'required|numeric',
        'order_id' => 'required|integer|exists:jaber_sewing_orders,id',
    ];

      /**
     * @var array Relations
     */
    public $belongsTo = [
        'order' => [
            \Jaber\Sewing\Models\Order::class,
            'key' => 'order_id',
        ],
    ];

    
    public function beforeSave()
{
    $this->amount = max(0, (float) $this->amount);

    $order = $this->order;
    if (!$order) return;

    // مجموع المدفوعات الحالي (باستثناء هذه الدفعة إن كانت تعديلاً)
    $existing = (float) $order->paids()
        ->when($this->exists, fn($q) => $q->where('id', '!=', $this->id))
        ->sum('amount');

    $newTotal = $existing + $this->amount;

    if ($newTotal > (float) $order->selling_price) {
        throw new \ValidationException([
            'amount' => sprintf(
                'قيمة الدفعة تتجاوز المتبقي على الطلب. المتبقي الحالي: %s',
                max(0, $order->selling_price - $existing)
            ),
        ]);
    }
}

}
