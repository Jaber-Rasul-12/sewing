<?php

namespace Jaber\Warehouses\Models;

use Model;
use Winter\Storm\Database\Builder;
use BackendAuth;

/**
 * Model
 */
class Zone extends Model
{
    use \Winter\Storm\Database\Traits\Validation;
    use \Winter\Storm\Database\Traits\NestedTree;



    use \Winter\Storm\Database\Traits\Revisionable;
   /**
     * @var int Maximum number of revision records to keep.
     */
    public $revisionableLimit = 5;

    protected $revisionable = ['name'];



    protected static function booted()
    {
        $user = BackendAuth::getUser();
        static::addGlobalScope('ancient', function (Builder $builder) use ($user) {
            if (isset($user->center_id) && !is_null($user->center_id)) {
                $builder->whereHas('warehouse', function ($query) use ($user) {
                    $query->whereHas('center', function ($query) use ($user) {
                       
                        $query = !$user->hasAccess('all_center') && $query->where('id', $user->center_id);
                        return $query;
                    });
                });
            }
        });
    }
    /**
     * @var string The database table used by the model.
     */
    public $table = 'jaber_warehouses_zones';


    public $fillable = ['name', 'description', 'parent_id', 'warehouse_id', 'icons'];
    /**
     * @var array Validation rules
     */
    public $rules = [
        'name' => 'required',
        'warehouse_id' => 'required|exists:jaber_warehouses_warehouses,id',
        'parent_id' => 'nullable|exists:jaber_warehouses_zones,id',
        'icons' => 'required|in:icon-house-user,icon-building,icon-warehouse,icon-house-flood-water,icon-person-booth,icon-table',
    ];

    /**
     * @var array Attribute names to encode and decode using JSON.
     */
    public $jsonable = [];

    public $morphMany = [
        'revision_history' => ['System\Models\Revision', 'name' => 'revisionable']
    ];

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

        public function getParentIdOptions()
    {
        if(isset($this->warehouse) && !empty($this->warehouse->id)){
            return self::where('warehouse_id' ,  $this->warehouse->id)->get()->listsNested('name', 'id');
        }else{
            return [];
        }
    }

    


    public $belongsTo = [
        'parent' => self::class,
        'warehouse' => Warehouse::class,
    ];

    public $hasMany = [
        'children' => [self::class],
        'input_details' => [InputDetail::class],
        'from_transfares'=>[Transfare::class , 'key'=>'from_zone_id'],
        'to_transfares'=>[Transfare::class , 'key'=>'to_zone_id'],
        'output_details'=>[OutputDetail::class],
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
                throw new \ValidationException(['name' => trans('jaber.warehouses::lang.models.zone.message_delete')]);
            }
        }
    }

    public function beforeSave(){
        if(empty($this->parent_id)){
            $this->parent_id = null;
        }
    }
}
