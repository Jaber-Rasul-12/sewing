<?php

namespace Jaber\Warehouses\Models;

use Model;
use System\Models\File;
/**
 * Model
 */
class Supplier extends Model
{
    use \Winter\Storm\Database\Traits\Validation;

    
  



    public $implement = ['Winter.Location.Behaviors.LocationModel'];




    public $hasMany = [
        
        'input_details' => [InputDetail::class],
    ];

    /**
     * @var string The database table used by the model.
     */
    public $table = 'jaber_warehouses_suppliers';

    /**
     * @var array Validation rules
     */
    public $rules = [
        'name'      => 'required|string|max:150',
        'phone'     => 'nullable|string|max:20',
        'email'     => 'nullable|email|unique:jaber_warehouses_suppliers,email',
        'country_id' => 'nullable|integer|exists:winter_location_countries,id',
        'state_id'  => 'nullable|integer|exists:winter_location_states,id',
        'address'   => 'nullable|string|max:255',
        'image'     => 'nullable|string',
    ];

    /**
     * @var array Attribute names to encode and decode using JSON.
     */
    public $jsonable = [];

    /**
     * @var array Attach One relationship for file attachment
     */
    public $attachOne = [
        'poster' => File::class,
    ];
}
