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
        'amount'   => 'required|numeric|min:0.01|max:999999999999.99',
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



}
