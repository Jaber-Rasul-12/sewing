<?php namespace Jaber\Sewing\Models;

use Model;
// use Winter\Storm\Database\Builder;
// use BackendAuth;
/**
 * Model
 */
use Jacob\Logbook\Traits\LogChanges;
class Customer extends Model
{
    use \Winter\Storm\Database\Traits\Validation;
    
        use LogChanges;
  public $logBookModelName = 'jaber.sewing::lang.plugin.customers';
  public static function changeLogBookDisplayColumn($column)
  {
    return 'jaber.sewing::lang.model.customer.' . $column;
  }


    /**
     * @var string The database table used by the model.
     */
    public $table = 'jaber_sewing_customers';

    /**
     * @var array Validation rules
     */
    public $rules = [
        'name'    => 'required|string|min:3|max:150',
        'phone'   => 'required|string|min:7|max:30|unique:jaber_sewing_customers,phone',
        'address' => 'nullable|string|max:255',
        'notes'   => 'nullable|string|max:1000',
    ];

//         public $hasMany = [
//     'orders' => [
//         \Jaber\Sewing\Models\Order::class,
//         'key' => 'customer_id',
//     ],
// ];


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
