<?php

namespace Jaber\Warehouses\Models;

use Model;

/**
 * Model
 */
class Unit extends Model
{
    use \Winter\Storm\Database\Traits\Validation;

  
    use \Winter\Storm\Database\Traits\Revisionable;
   /**
     * @var int Maximum number of revision records to keep.
     */
    public $revisionableLimit = 5;

    protected $revisionable = ['name'];



    /**
     * @var string The database table used by the model.
     */
    public $table = 'jaber_warehouses_units';

    /**
     * @var array Validation rules
     */
    public $rules = [
        'name' => 'required|unique:jaber_warehouses_units,name|max:100',
        'short_name' => 'required|unique:jaber_warehouses_units,short_name|max:10',
    ];

    public $morphMany = [
        'revision_history' => ['System\Models\Revision', 'name' => 'revisionable']
    ];



    /**
     * @var array Attribute names to encode and decode using JSON.
     */
    public $jsonable = [];



    public $hasMany = [
        'units_card_products' => [UnitsCardProduct::class],
        'input_details' => [InputDetail::class],
        'output_details' => [OutputDetail::class],
        'transfares'=>[Transfare::class],
    ];

     /**
     * Perform actions before deleting 
     *
     * @throws \ValidationException
     */
    public function beforeDelete()
    {
        // Check if there are associated records in any of the hasMany relationships
        foreach ($this->hasMany as $relation => $details) {
            if ($this->{$relation}->count() > 0) {
                // If associated records exist, prevent deletion and throw a validation exception
                throw new \ValidationException(['name' => trans('jaber.warehouses::lang.models.unit.message_delete')]);
            }
        }
    }

    
}
