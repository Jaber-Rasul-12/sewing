<?php

namespace Jaber\Warehouses\Models;

use Model;

/**
 * Model
 */
class ProductCategory extends Model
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
    public $table = 'jaber_warehouses_product_categories';

    /**
     * @var array Validation rules
     */
    public $rules = [
        'name' => 'required|unique:jaber_warehouses_product_categories,name|max:100',
    ];

    public $morphMany = [
       
        'revision_history' => ['System\Models\Revision', 'name' => 'revisionable']
    ];

    public $hasMany = [
        'products' => [Product::class, 'count' => true],
        'card_products' => [CardProduct::class],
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
                throw new \ValidationException(['name' => trans('jaber.centersmanagement::lang.models.productcategory.message_delete')]);
            }
        }
    }

    
}
