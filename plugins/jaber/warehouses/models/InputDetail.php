<?php

namespace Jaber\Warehouses\Models;


use Backend\Models\User;
use Model;
use BackendAuth;
use Illuminate\Support\Str;
/**
 * Model
 */
class InputDetail extends Model
{
    use \Winter\Storm\Database\Traits\Validation;



    /**
     * @var string The database table used by the model.
     */
    public $table = 'jaber_warehouses_input_details';

    public $fillable = ['status'];

    public $rules;

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);


        $this->rules = [
            'card_product_id' => 'required|exists:jaber_warehouses_card_products,id',
            'unit_id'         => 'required|exists:jaber_warehouses_units,id',
            'quantity'        => 'required|numeric|min:0',
            'zone_id'         => 'required|exists:jaber_warehouses_zones,id',
            'warehouse_id'    => 'required|exists:jaber_warehouses_warehouses,id',
            'report_input_id' => 'required|exists:jaber_warehouses_report_inputs,id',
            'supplier_id' => 'required|exists:jaber_warehouses_suppliers,id',
            'user_id' => 'nullable|exists:backend_users,id',
            'status' => 'nullable|boolean',
            
        ];
        if (Settings::get('price') && BackendAuth::check()) {
            $this->rules = array_merge($this->rules, ['price' => 'required']);
        }
    }
    // Define relationships if necessary
    public $belongsTo = [
        'user' => [User::class, 'key' => 'user_id'],
        'warehouse'    => [Warehouse::class],
        'report_input' => [ReportInput::class],
        'card_product' => [CardProduct::class],
        'unit'         => [unit::class],
        'zone'         => [Zone::class],
        'supplier' => [Supplier::class],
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
        

        if($context == 'create'){
 
        }
        if (isset($fields->card_product_id) && !empty($fields->card_product_id->value)) {
            $option_units = UnitsCardProduct::where('card_product_id', $fields->card_product_id->value)->get()->lists('unit.name', 'unit_id');
            $fields->unit_id->options = $option_units;
            if (empty($option_units)) {
                $fields->unit_id->comment = '<p class="flash-message static error">' . trans("jaber.warehouses::lang.models.inputdetail.please_add_units_on_cardProduct") . '</p>';
            } else {
                $fields->unit_id->comment = trans('jaber.warehouses::lang.models.inputdetail.comment_unit');
            }
            if ((Settings::get('price')) && (isset($fields->quantity) && !empty($fields->quantity->value)) && (isset($fields->unit_id) && !empty($fields->unit_id->value))) {
                $price_card_cardproduct = UnitsCardProduct::where('card_product_id', $fields->card_product_id->value)->where('unit_id', $fields->unit_id->value)->get()->first();
                $fields->price->value = (float)$price_card_cardproduct->price * (float)$fields->quantity->value;
            }
        }
    }

    public function beforeSave()
    {
        

        $this->status = $this->report_input->status;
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
            throw new \ValidationException(['name' => trans('jaber.warehouses::lang.models.inputdetail.message_status_delete')]);
        }
    }
}
