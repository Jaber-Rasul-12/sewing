<?php

namespace Jaber\Warehouses\Models;

use Backend\Models\User;
use Model;
use BackendAuth;
use Winter\Storm\Database\Builder;

/**
 * Model
 */
class ReportInput extends Model
{
    use \Winter\Storm\Database\Traits\Validation;

 

    protected static function booted()
    {
        if (BackendAuth::check()) {
            static::addGlobalScope('scopeReportInputs', function (Builder $builder) {
                $builder->whereHas('warehouse', function ($query) {
                    return $query;
                });
            });
        }
    }
 
    public $fillable = ['status'];
    /**
     * @var string The database table used by the model.
     */
    public $table = 'jaber_warehouses_report_inputs';

    /**
     * @var array Validation rules
     */
    public $rules = [
        'name'         => 'required|string|max:255',
        'uuid'         => 'nullable|uuid',
        'level'        => 'required|in:damaged,basic',
        'warehouse_id' => 'required|exists:jaber_warehouses_warehouses,id',
        'user_id' => 'nullable|exists:backend_users,id',
        'status' => 'nullable|boolean',
    ];
    



    /**
     * @var array Attribute names to encode and decode using JSON.
     */
    public $jsonable = [];

    public $belongsTo = [
        'user' => [User::class, 'key' => 'user_id'],
        'warehouse' => [Warehouse::class, 'key' => 'warehouse_id', 'scope' => 'isBasic'],
    ];
    
    public $hasMany = [
        'input_details' => [InputDetail::class],
        'transfares' => [Transfare::class],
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

        if ($context == 'update') {
            $fields->warehouse_id->disabled =  true;
        }

        if (isset($fields->level) && !empty($fields->level->value)) {
            $fields->warehouse_id->options = Warehouse::where('level', $fields->level->value)
                ->get()->lists('name', 'id');
        }
    }

    public function beforeSave()
    {
        $this->user_id = isset(BackendAuth::getUser()->id) ? BackendAuth::getUser()->id : null;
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
                throw new \ValidationException(['name' => trans('jaber.warehouses::lang.models.reportinput.message_delete')]);
            }
        }

        if (!$this->status) {
            throw new \ValidationException(['name' => trans('jaber.warehouses::lang.models.reportinput.message_status_delete')]);
        }
    }

    public function updateInputDetailsStatus($staus)
    {
        $this->input_details()->update(['status' => $staus]);
    }

    public function beforeUpdate()
    {
        if (isset($this->status) && !is_null($this->status)) {
            $this->updateInputDetailsStatus($this->status);
        }
    }
}
