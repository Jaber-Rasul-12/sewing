<?php

namespace Jaber\Warehouses\Models;

use Model;

/**
 * Model
 */
class UnitsCardProduct extends Model
{
    use \Winter\Storm\Database\Traits\Validation;


    /**
     * @var string The database table used by the model.
     */
    public $table = 'jaber_warehouses_units_card_products';

    public $fillable = ['level', 'quantity', 'unit_id', 'card_product_id'];
    /**
     * @var array Validation rules
     */
    public $rules = [
        'card_product_id' => 'required|exists:jaber_warehouses_card_products,id',
        'unit_id' => 'required|exists:jaber_warehouses_units,id',
        'level' => 'required|in:one,tow,three',
        'quantity' => 'required|numeric|min:0',
        'minimum_risk' => 'nullable|numeric|min:0',
    ];

    public $belongsTo = [
        'card_product' => [CardProduct::class],
        'unit' => [Unit::class],
    ];

    /**
     * @var array Attribute names to encode and decode using JSON.
     */
    public $jsonable = [];

    public function getNameUnitAttribute()
    {
        $this->load('unit');
        return $this->unit->name;
    }

    /**
     * Get dropdown options for the specified field.
     *
     * @param  string  $fieldName
     * @param  mixed  $value
     * @param  array  $formData
     * @return array
     */
    public function getDropdownOptions($fieldName, $value, $formData)
    {
        return [];
    }

    /**
     * Perform actions before deleting 
     *
     * @throws \ValidationException
     */
    public function beforeDelete()
    {
        if ($this->level == 'one') {
            if (self::where('card_product_id', $this->card_product_id)->where('level', 'tow')->orWhere('level', 'three')->exists()) {
                throw new \ValidationException(['unit_id' => trans('jaber.warehouses::lang.models.unitscardproduct.message_last_delete')]);
            }
        } else if ($this->level == 'tow') {
            if (self::where('card_product_id', $this->card_product_id)->where('level', 'three')->exists()) {
                throw new \ValidationException(['unit_id' => trans('jaber.warehouses::lang.models.unitscardproduct.message_last_delete')]);
            }
        }
        if(($this->card_product->input_details->count() > 0) || ($this->card_product->output_details->count() > 0)){
            throw new \ValidationException(['unit_id' => trans('jaber.warehouses::lang.models.unitscardproduct.message_delete')]);
        }
    }
}
