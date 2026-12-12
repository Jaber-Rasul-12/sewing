<?php namespace Jaber\Warehouses\Models;

use Model;

/**
 * Model
 */
class Product extends Model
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
    public $table = 'jaber_warehouses_products';

    public $fillable = ['name','product_category_id'];

    /**
     * @var array Validation rules
     */
    public $rules = [
        'name' => 'required|unique:jaber_warehouses_products,name|max:100',
        'product_category_id' => 'required|exists:jaber_warehouses_product_categories,id',
    ];

    public $belongsTo = [
        'product_category' => [ProductCategory::class],
    ];

    public $hasMany =[
        'card_products'=>[CardProduct::class],
    ];

    public $morphMany = [
       
        'revision_history' => ['System\Models\Revision', 'name' => 'revisionable']
    ];
    
    /**
     * @var array Attribute names to encode and decode using JSON.
     */
    public $jsonable = [];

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
                throw new \ValidationException(['name' => trans('jaber.warehouses::lang.models.product.message_delete')]);
            }
        }
    }
}
