<?php

namespace Jaber\Warehouses\Models;

use Jaber\Warehouses\Classes\UnitConversionHelper;
use Backend\Models\User;
use Model;
use BackendAuth;
use Winter\Storm\Database\Builder;

/**
 * Model
 */
class ReportOutput extends Model
{
    use \Winter\Storm\Database\Traits\Validation;

    protected static function booted()
    {
        static::addGlobalScope('scopeReportOutputs', function (Builder $builder) {
            $builder->whereHas('warehouse', function ($query) {
                return $query;
            });
        });
    }

    public $fillable = ['status'];


    /**
     * @var string The database table used by the model.
     */
    public $table = 'jaber_warehouses_report_outputs';

    /**
     * @var array Validation rules
     */
    public $rules = [
        'name'         => 'required|string|max:255',
        'level'        => 'required|in:damaged,basic',
        'uuid'         => 'nullable|uuid',
        'warehouse_id' => 'required|exists:jaber_warehouses_warehouses,id',
        'user_id' => 'nullable|exists:backend_users,id',
        'status' => 'nullable|boolean',
    ];

    /**
     * @var array Attribute names to encode and decode using JSON.
     */
    public $jsonable = [];

    public $belongsTo = [
        'warehouse' => [Warehouse::class],
        'user' => [User::class, 'key' => 'user_id'],
    ];

    public $hasMany = [
        'output_details' => [OutputDetail::class],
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
            $fields->level->disabled = true;
        }
        // Check if the 'level' field is set and has a value
        // Update the 'warehouse_id' field options based on the selected 'level'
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
                throw new \ValidationException(['name' => trans('jaber.warehouses::lang.models.reportoutput.message_delete')]);
            }
        }
        if (!$this->status) {
            throw new \ValidationException(['name' => trans('jaber.warehouses::lang.models.reportoutput.message_status_delete')]);
        }
    }

    public function updateOutputDetailsStatus($staus)
    {
        $this->output_details()->update(['status' => $staus]);
    }

    public function beforeUpdate()
    {
        if (isset($this->status) && !is_null($this->status)) {
            $this->updateOutputDetailsStatus($this->status);
        }
    }
}
