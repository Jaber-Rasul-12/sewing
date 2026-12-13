<?php namespace Jaber\Sewing\Models;

use Model;
// use Winter\Storm\Database\Builder;
// use BackendAuth;
/**
 * Model
 */
use Jacob\Logbook\Traits\LogChanges;
class TypeExpense extends Model
{
    use \Winter\Storm\Database\Traits\Validation;
    
 
    use LogChanges;
  public $logBookModelName = 'jaber.sewing::lang.plugin.typeexpenses';
  public static function changeLogBookDisplayColumn($column)
  {
    return 'jaber.sewing::lang.model.typeexpense.' . $column;
  }
    
    



   

    /**
     * @var string The database table used by the model.
     */
    public $table = 'jaber_sewing_type_expenses';

    /**
     * @var array Validation rules
     */
   public $rules = [
        'name' => 'required|string|min:2|max:150|unique:jaber_sewing_type_expenses,name',
    ];


    public $hasMany = [
    'expenses' => [
        \Jaber\Sewing\Models\Expense::class,
        'key' => 'type_expense_id',
    ],
];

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
