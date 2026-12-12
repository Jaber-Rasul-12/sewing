<?php

namespace Jaber\Warehouses\Models;

use Jaber\Warehouses\Classes\HelperClass;
use Jaber\Warehouses\Classes\UnitConversionHelper;
use Backend\Models\User;
use Model;
use BackendAuth;
use Winter\Storm\Database\Builder;

/**
 * Model
 */
class Transfare extends Model
{
    use \Winter\Storm\Database\Traits\Validation;

    use \Winter\Storm\Database\Traits\Purgeable;
    protected static function booted()
    {
        static::addGlobalScope('scopeReportInputs', function (Builder $builder) {
            $builder->whereHas('from_warehouse', function ($query) {
                return $query;
            })->orWhereHas('to_warehouse', function ($query) {
                return $query;
            });
        });
    }

    /**
     * @var string The database table used by the model.
     */
    public $table = 'jaber_warehouses_transfares';

    protected $purgeable = ['basic_quantity'];
    public $rules;

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);


        $this->rules = [
            'from_warehouse_id' => 'required|integer|exists:jaber_warehouses_warehouses,id',
            'to_warehouse_id' => 'required|integer|exists:jaber_warehouses_warehouses,id',
            'card_product_id' => 'required|integer|exists:jaber_warehouses_card_products,id',
            'uuid' => 'nullable|uuid',
            'quantity' => 'required|numeric|min:1',
            'from_zone_id' => 'required|integer|exists:jaber_warehouses_zones,id',
            'to_zone_id' => 'required|integer|different:from_zone_id|exists:jaber_warehouses_zones,id',
            'unit_id' => 'required|integer|exists:jaber_warehouses_units,id',
            'user_id' => 'nullable|exists:backend_users,id',
        ];
        if (Settings::get('price')) {
            $this->rules = array_merge($this->rules, ['price' => 'required']);
        }
    }

    public $belongsTo = [
        'user' => [User::class, 'key' => 'user_id'],
        'from_warehouse' => [Warehouse::class, 'key' => 'from_warehouse_id'],
        'to_warehouse' => [Warehouse::class, 'key' => 'to_warehouse_id'],
        'card_product' => [CardProduct::class],
        'unit' => [Unit::class],
        'from_zone' => [Zone::class, 'key' => 'from_zone_id'],
        'to_zone' => [Zone::class, 'key' => 'to_zone_id'],
        'report_input' => [ReportInput::class],
        'report_output' => [ReportOutput::class],
    ];

    /**
     * @var array Attribute names to encode and decode using JSON.
     */
    public $jsonable = [];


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



    public function getFromZonesOptions($scopes = null)
    {
        if (!empty($scopes['from_warehouse']->value)) {
            return Zone::whereIn('warehouse_id', array_keys($scopes['from_warehouse']->value))->get()->lists('name', 'id');
        } else {
            return Zone::get()->lists('name', 'id');
        }
    }

    public function getToZonesOptions($scopes = null)
    {
        if (!empty($scopes['to_warehouse']->value)) {
            return Zone::whereIn('warehouse_id', array_keys($scopes['to_warehouse']->value))->get()->lists('name', 'id');
        } else {
            return Zone::get()->lists('name', 'id');
        }
    }




    /**
     * Filter and set options for form fields based on certain conditions.
     *
     * This method dynamically updates the form field options and visibility based 
     * on specific conditions, such as field values and dependencies. It helps to 
     * ensure that only relevant data is displayed to the user while interacting with the form.
     *
     * @param object $fields   The form fields to be filtered and updated.
     * @param mixed  $context  Additional context information if needed.
     */
    public function filterFields($fields, $context = null)
    {
        if (isset($fields->from_warehouse) && !empty($fields->from_warehouse->value)) {

            $warehouse_id = $fields->from_warehouse->value;
            $fields->from_zone_id->options = Zone::where('warehouse_id', $warehouse_id)->get()->listsNested('name', 'id');

            if (isset($fields->from_zone_id) && !empty($fields->from_zone_id->value)) {

                $fields->card_product_id->options = InputDetail::where('zone_id', $fields->from_zone_id->value)
                    ->distinct('card_product_id')
                    ->get(['id', 'card_product_id'])
                    ->lists('card_product.FullQualityName', 'card_product_id');


                if (isset($fields->card_product_id) && !empty($fields->card_product_id->value)) {

                    $card_product = CardProduct::where('id', $fields->card_product_id->value)->get()->first();

                    $fields->to_warehouse_id->options = Warehouse::whereHas('card_products', function ($query) use ($card_product) {
                        $query->where('product_id', $card_product->product_id)->where('product_category_id', $card_product->product_category_id);
                    })->get()->lists('name', 'id');
                    $fields->unit_id->options = UnitsCardProduct::where('card_product_id', $fields->card_product_id->value)->get()->lists('unit.name', 'unit_id');
                    if ($context == 'create') {
                        if (isset($fields->unit_id) && !empty($fields->unit_id->value)) {
                            $helperClass = new UnitConversionHelper();
                            // $units = $helperClass->calculateProductSums($fields->from_zone_id->value, $fields->unit_id->value, $fields->card_product_id->value);
                            // $fields->basic_quantity->value = isset($units[0]['total_quantity']) ? $units[0]['total_quantity'] : 00;

                            $warehouse = Warehouse::where('id', $fields->from_warehouse->value)->get()->first();
                            $unit = Unit::find($fields->unit_id->value)->name;
                            $basic_quantity = $helperClass->calculateZoneQuantity($warehouse, $fields->from_zone_id->value, $unit, $fields->card_product_id->value);
                            $fields->basic_quantity->value = isset($basic_quantity) ? $basic_quantity : 00;
                        } else {
                            $fields->basic_quantity->value = 00;
                        }
                    }
                    if ((Settings::get('price')) && (isset($fields->quantity) && !empty($fields->quantity->value))) {
                        $price_card_cardproduct = UnitsCardProduct::where('card_product_id', $fields->card_product_id->value)->where('unit_id', $fields->unit_id->value)->get()->first();
                        $fields->price->value = (float)$price_card_cardproduct->price * (float)$fields->quantity->value;
                    }
                }
            }
        } else {
            $fields->basic_quantity->value = 00;
        }

        if ((isset($fields->to_warehouse_id) && !empty($fields->to_warehouse_id->value)) && (isset($fields->from_zone_id) && !empty($fields->from_zone_id->value))) {
            $to_warehouse_id = $fields->to_warehouse_id->value;
            $fields->to_zone_id->options = Zone::whereNot('id', $fields->from_zone_id->value)->where('warehouse_id', $to_warehouse_id)->get()->lists('name', 'id');
        }
    }




    public function beforeCreate()
    {
        if ((float)$this->quantity > (float)$this->getOriginalPurgeValue('basic_quantity')) {
            throw new \ValidationException(['name' => trans('jaber.warehouses::lang.models.transfare.message_delete')]);
        }
    }

    public function beforeSave()
    {
        $this->user_id = isset(BackendAuth::getUser()->id) ? BackendAuth::getUser()->id : null;
    }
}
