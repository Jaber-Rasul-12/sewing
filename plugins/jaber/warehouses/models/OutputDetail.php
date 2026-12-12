<?php

namespace Jaber\Warehouses\Models;

use Jaber\Warehouses\Classes\UnitConversionHelper;
use Backend\Models\User;
use Model;
use BackendAuth;

/**
 * Model
 */
class OutputDetail extends Model
{
    use \Winter\Storm\Database\Traits\Validation;
    use \Winter\Storm\Database\Traits\Purgeable;


    /**
     * @var string The database table used by the model.
     */
    public $table = 'jaber_warehouses_output_details';

    public $belongsTo = [
        'warehouse'    => [Warehouse::class, 'scope' => 'isBasic'],
        'report_output' => [ReportOutput::class],
        'unit'         => [unit::class],
        'card_product' => [CardProduct::class],
        'zone' => [Zone::class],
        'user' => [User::class, 'key' => 'user_id'],
    ];

    protected $purgeable = ['basic_quantity'];
    /**
     * @var array Validation rules
     */
    public $rules;

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);


        $this->rules = [
            'user_id' => 'nullable|exists:backend_users,id',
            'card_product_id' => 'required|exists:jaber_warehouses_card_products,id',
            'unit_id'         => 'required|exists:jaber_warehouses_units,id',
            'quantity'        => 'required|numeric|min:0',
            'warehouse_id'    => 'required|exists:jaber_warehouses_warehouses,id',
            'report_output_id' => 'required|exists:jaber_warehouses_report_outputs,id',
            'zone_id' => 'required|integer|exists:jaber_warehouses_zones,id',
            'status' => 'nullable|boolean',
        ];
        if (Settings::get('price')) {
            $this->rules = array_merge($this->rules, ['price' => 'required']);
        }
    }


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

        if (isset($fields->zone_id) && !empty($fields->zone_id->value)) {
            $fields->card_product_id->options = InputDetail::where('zone_id', $fields->zone_id->value)
                ->distinct('card_product_id')
                ->get(['id', 'card_product_id'])
                ->lists('card_product.FullQualityName', 'card_product_id');

            if ((isset($fields->unit_id) && !empty($fields->unit_id->value)) && (isset($fields->card_product_id) && !empty($fields->card_product_id->value))) {
                $helperClass = new UnitConversionHelper();

                if ($fields->card_product_id->value) {
                    // $cardProductId = $fields->card_product_id->value;
                    // $units = $helperClass->calculateProductSums($fields->zone_id->value, $fields->unit_id->value, $cardProductId);
                    // $fields->basic_quantity->value = isset($units[0]['total_quantity']) ? abs($units[0]['total_quantity']) : 00;
                    $warehouse = Warehouse::where('id' , $fields->warehouse_id->value)->get()->first();
                    $unit = Unit::find($fields->unit_id->value)->name;
                    $basic_quantity = $helperClass->calculateZoneQuantity($warehouse , $fields->zone_id->value , $unit , $fields->card_product_id->value);
                    $fields->basic_quantity->value = isset($basic_quantity) ? $basic_quantity : 00;
                } else {
                    $fields->basic_quantity->value = 00;
                }

                if ((Settings::get('price')) && (isset($fields->quantity) && !empty($fields->quantity->value))) {
                    $price_card_cardproduct = UnitsCardProduct::where('card_product_id', $fields->card_product_id->value)->where('unit_id', $fields->unit_id->value)->get()->first();
                    $fields->price->value = (float)$price_card_cardproduct->price * (float)$fields->quantity->value;
                }
            } else {
                $fields->basic_quantity->value = 00;
            }
        }


        if (isset($fields->card_product_id) && !empty($fields->card_product_id->value)) {
            $fields->unit_id->options = UnitsCardProduct::where('card_product_id', $fields->card_product_id->value)->get()->lists('unit.name', 'unit_id');
        }
    }

    public function beforeCreate()
    {
        if ((float)$this->quantity > (float)$this->getOriginalPurgeValue('basic_quantity')) {
            throw new \ValidationException(['name' => trans('jaber.warehouses::lang.models.outputdetail.message_delete')]);
        }
    }

    public function beforeSave()
    {
        $this->status = $this->report_output->status;
        $this->user_id = isset(BackendAuth::getUser()->id) ? BackendAuth::getUser()->id : null;
    }


    /**
     * Perform actions before deleting 
     *
     * @throws \ValidationException
     */
    public function beforeDelete()
    {
        if (!$this->status) {
            throw new \ValidationException(['name' => trans('jaber.warehouses::lang.models.outputdetail.message_status_delete')]);
        }
    }
}
