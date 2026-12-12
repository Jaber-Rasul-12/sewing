<?php

namespace Jaber\Warehouses\Models;

use Jaber\CentersManagement\Models\Center;
use Model;
use Winter\Storm\Database\Builder;
use BackendAuth;

/**
 * Model
 */
class CardProduct extends Model
{
    use \Winter\Storm\Database\Traits\Validation;
    use \Winter\Storm\Database\Traits\Purgeable;



    protected static function booted()
    {
        $user = BackendAuth::getUser();

        static::addGlobalScope('cardProductScope', function (Builder $builder) use ($user) {
            $builder->with('units_card_products');
            if (isset($user->center_id) && !is_null($user->center_id)) {
                $builder->whereHas('warehouse', function ($query) {
                    return $query;
                });
            }
        });
    }
    /**
     * @var string The database table used by the model.
     */
    public $table = 'jaber_warehouses_card_products';
    protected $purgeable = ['focuse_units', 'QrCode'];
    public $fillable = [
        'status',
        'level',
        'warehouse_id',
        'product_category_id',
        'product_id'
    ];


    /**
     * @var array Validation rules
     */
    public $rules = [
        'status' => 'boolean',
        'warehouse_id' => 'required|exists:jaber_warehouses_warehouses,id',
        'level' => 'required|in:damaged,basic',
        'product_id' => 'required|exists:jaber_warehouses_products,id',
        'product_category_id' => 'required|exists:jaber_warehouses_product_categories,id',
        'focuse_units' => 'nullable',

    ];


    public $belongsTo = [
        'warehouse' => [Warehouse::class],
        'product' => [Product::class],
        'product_category' => [ProductCategory::class],
    ];
    
  

    public $hasMany = [
        'units_card_products' => [UnitsCardProduct::class],
        'input_details' => [InputDetail::class],
        'output_details' => [OutputDetail::class],
    ];
    /**
     * @var array Attribute names to encode and decode using JSON.
     */
    protected $jsonable = ['information'];
    protected $casts = [
        'information' => 'array',
    ];


    public function getWarhousesOptions($scopes = null)
    {
        if (!empty($scopes['level']->value)) {
            return Warehouse::whereIn('level', array_keys($scopes['level']->value))->get()->lists('name', 'id');
        } else {
            return Warehouse::get()->lists('name', 'id');
        }
    }

    public function getProductCategoriesOptions()
    {
        return ProductCategory::get()->lists('name', 'id');
    }
    public function getProductsOptions($scopes = null)
    {
        if (!empty($scopes['product_category']->value)) {
            return Product::whereIn('product_category_id', array_keys($scopes['product_category']->value))->get()->lists('name', 'id');
        } else {
            return Product::get()->lists('name', 'id');
        }
    }
    public function getFullQualityNameAttribute()
    {

        $units = null;
        if (isset($this->units_card_products) && !empty($this->units_card_products)) {
            foreach ($this->units_card_products as $unit_card_product) {
                $units =  $units . "(" . $unit_card_product->unit->name . ")(" . $unit_card_product->quantity . ")";
            }
        }
        return $this->product->name  . "(" . $this->product_category->name . ")" . $units;
    }

    /**
     * Get the formatted key-value pairs from the 'information' attribute.
     *
     * This method retrieves key-value pairs from the 'information' attribute
     * of the model and formats them as a string with ': ' separator.
     *
     * @return string
     */
    public function getInformationKeyValueAttribute()
    {
        $informationArray = $this->information;

        // Make sure $informationArray is an array
        if (!is_array($informationArray)) {
            $informationArray = [];
        }

        $keyValuePairs = collect($informationArray)->map(function ($item) {
            return $item['key'] . ' :: ' . $item['value'];
        });

        return $keyValuePairs->implode(', ');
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


    // public function calculateProductSums($zone_id, $unit_id, $card_product_id)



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
        // Check if the 'level' field is set and has a value
        // Update the 'warehouse_id' field options based on the selected 'level'
        if (isset($fields->level) && !empty($fields->level->value)) {
            $fields->warehouse_id->options = Warehouse::where('level', $fields->level->value)
                ->get()->lists('name', 'id');
        }

        // Check if 'product_category' is set and has a value
        // Update the 'product_id' field options based on the selected 'product_category'
        if (isset($fields->product_category) && !empty($fields->product_category->value)) {
            $fields->product_id->options = Product::where('product_category_id', $fields->product_category->value)
                ->get()->lists('name', 'id');
        }
    }

    public function beforeUpdate()
    {

        if ($this->units_card_products->count() == 0) {
            throw new \ValidationException(['focuse_units' => trans('jaber.warehouses::lang.models.card_product.message_error_add_units')]);
        }
    }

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
                throw new \ValidationException(['name' => trans('jaber.warehouses::lang.models.card_product.message_delete')]);
            }
        }
    }
}
