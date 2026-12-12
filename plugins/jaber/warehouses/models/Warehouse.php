<?php

namespace Jaber\Warehouses\Models;

use Jaber\CentersManagement\Models\Center;
use Backend\Facades\BackendAuth;
use Backend\Models\User;
use Model;
use Winter\Storm\Database\Builder;

/**
 * Model
 */
class Warehouse extends Model
{
    use \Winter\Storm\Database\Traits\Validation;
    use \Winter\Storm\Database\Traits\Sortable;

    use \Winter\Storm\Database\Traits\Revisionable;
   /**
     * @var int Maximum number of revision records to keep.
     */
    public $revisionableLimit = 5;

    protected $revisionable = ['name'];



    /**
     * The "booted" method of the model.
     *
     * @return void
     */
    protected static function booted()
    {
        $user = BackendAuth::getUser();

        static::addGlobalScope('scopeWarhouses', function (Builder $builder) use ($user) {
            if (isset($user->center_id) && !is_null($user->center_id)) {
                $query = Center::get();
                $centers = Center::getQueryPermision($query, 'scope')->pluck('id')->toArray();
                $builder->whereHas('center', function ($query) use ($user, $centers) {
                 
                    $query = $query->where('status', true);
                    $query = !$user->hasAccess('all_center') && $query->whereIn('id', $centers);
                    return $query;
                });
                if (!$user->hasAccess('all_warehouses')) {
                    $builder->where('id', $user->warehouse_id);
                }
            }
        });
    }

    public $fillable = ['name', 'level', 'center_id', 'code', 'status'];
    const SORT_ORDER = 'id';

    /**
     * @var string The database table used by the model.
     */
    public $table = 'jaber_warehouses_warehouses';

    /**
     * @var array Validation rules
     */
    public $rules = [
        'name' => 'required|string|max:150|unique:jaber_warehouses_warehouses,name',
        'address' => 'nullable|string',
        'phone' => 'nullable|string',
        'status' => 'boolean',
        'center_id' => 'required|exists:jaber_centersmanagement_centers,id',
        'level' => 'required|in:damaged,basic',
    ];
    /**
     * @var array Attribute names to encode and decode using JSON.
     */
    public $jsonable = [];

    public $belongsTo = [
        'center' => [Center::class, 'softDelete' => false ],
    ];

    public $hasMany = [
        'zones' => [Zone::class],
        'card_products' => [CardProduct::class, 'count' => true],
        'input_details' => [InputDetail::class],
        'output_details' => [OutputDetail::class],
        'from_transfares' => [Transfare::class, 'key' => 'from_warehouse_id'],
        'to_transfares' => [Transfare::class, 'key' => 'to_warehouse_id'],
        'users' => [User::class, 'softDelete' => true],
    ];

    public function getCenterIdOptions(){
        $query = Center::get();
        $query = Center::getQueryPermision($query, 'options');
        return $query;    
    }

    

    public function scopePermisionWarehouses($query)
    {
        $user = BackendAuth::getUser();
        $centers = Center::getQueryPermision($query, 'scope')->pluck('id')->toArray();
        $query->whereHas('center', function ($query) use ($user, $centers) {

            $query = !$user->hasAccess('all_center') && $query->whereIn('id', $centers);
            return $query;
        });
        if (!$user->hasAccess('all_warehouses')) {
            $query->where('id', $user->warehouse_id);
        }
    }


    public $morphMany = [
       
        'revision_history' => ['System\Models\Revision', 'name' => 'revisionable']
    ];


    public function getFullQualityNameAttribute()
    {
        return $this->name . " ( $this->level )";
    }

    public function scopeIsBasic($query)
    {
        $query->where('level', 'basic');
    }



    /**
     * Hook into the model's creation event to automatically generate a unique code
     * before the record is created.
     *
     * @return void
     */
    public function beforeCreate()
    {
        // Generate the unique code and assign it to the 'code' attribute.
        $this->code = $this->generateUniqueCode($this);
    }

    /**
     * Hook into the model's update event to regenerate a unique code
     * before the record is updated.
     *
     * @return void
     */
    public function beforeUpdate()
    {
        // Regenerate the unique code and assign it to the 'code' attribute.
        $this->code = $this->center->code . '-' . $this->id;
        
    }

    /**
     * Generates a unique code for a center using its country, state, and an incremented ID.
     *
     * This method constructs the code in the format: {country_code}-{state_code}-{incremented_id}--{warehouse_id}.
     * It retrieves the last record in the table to determine the next available ID, and pads the ID
     * with leading zeros to ensure it is always 3 digits long (e.g., "001", "002").
     *
     * @param self $record The current record being created or updated.
     * @return string The generated unique code.
     */
    protected function generateUniqueCode($record)
    {
        // Check if the record already exists by checking its ID.
        // If it exists, use the record itself; otherwise, fetch the last record from the database.
        $lastRecord = $record->id ? $record : self::orderBy('id', 'desc')->first();

        // Get the last record's ID. If no records exist, start from 0.
        $lastId = $lastRecord ? ++$lastRecord->id : 0;

        // Generate the code in the format: {country_code}-{state_code}-{incremented_id}-{warehouse_id}.
        // The ID is padded with zeros to be at least 3 digits long.
        return $record->center->code . '-' . $lastId;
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
            if ($relation != 'zones') {
                if ($this->{$relation}->count() > 0) {
                    // If associated records exist, prevent deletion and throw a validation exception
                    throw new \ValidationException(['name' => trans('jaber.warehouses::lang.models.warehouse.message_delete')]);
                }
            } 
        }
    }
}
