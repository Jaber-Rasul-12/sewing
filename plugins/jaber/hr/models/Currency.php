<?php

namespace Jaber\Hr\Models;

use Model;
// use Winter\Storm\Database\Builder;
use BackendAuth;
/**
 * Model
 */
class Currency extends Model
{
    use \Winter\Storm\Database\Traits\Validation;

    use \Winter\Storm\Database\Traits\Revisionable;
    /**
     * Enables model revision tracking.
     *
     * - Uses the `Revisionable` trait from `Winter\Storm\Database\Traits` to track changes to model attributes.
     * - Tracks changes for the `name` attribute, allowing you to view revisions of this field.
     * - Limits the number of revisions stored to a maximum of 5 for this model.
     *
     * @var int
     */
    public $revisionableLimit = 5;

    /**
     * Defines the attributes that are revisionable.
     *
     * - Specifies which attributes should be tracked for revisions.
     * - In this case, the `name` attribute is revisionable.
     *
     * @var array
     */
    protected $revisionable = ['name'];


    /**
     * @var string The database table used by the model.
     */
    public $table = 'jaber_hr_currencies';

    /**
     * Validation rules
     */
    public $rules = [
        'name'   => 'required|string|unique:jaber_hr_currencies,name',
        'contry' => 'required|string|max:255',
        'suffix' => 'required|string|max:10',
        'status' => 'required|boolean',
        'user_id' => 'nullable|exists:backend_users,id',
    ];

    public $morphMany = [
        'revision_history' => ['System\Models\Revision', 'name' => 'revisionable']
    ];

    public $belongsTo = [
        'user' => ['Backend\Models\User', 'key' => 'user_id'],
    ];


    /**
     * Defines a "hasMany" relationship.
     *
     * - Establishes a one-to-many relationship between this model and the `nameClass` model.
     * - The foreign key `key_relation_id` is used to link multiple related records.
     * - This allows retrieving multiple `nameRelation` records associated with this model.
     *
     * @var array
     */
    public $hasMany = [
        'investment_project_items' => ['Jaber\Hr\Models\InvestmentProjectItem', 'key' => 'currency_id'],
        'investment_projects' => ['Jaber\Hr\Models\InvestmentProject', 'key' => 'currency_id'],
        'private_chests' => ['Jaber\Hr\Models\PrivateChest', 'key' => 'currency_id'],
    'employee_contract'      => ['Jaber\Hr\Models\EmployeeContract', 'key' => 'currency_id'],


        
    ];

    public function scopeIsActive($query)
    {
        return $query->where('status', true)->orderBy('name', 'desc');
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
                throw new \ValidationException(['name' => trans('jaber.hr::lang.plugin.message_delete')]);
            }
        }
    }

    public function beforeSave()
  {
      $this->user_id = isset(BackendAuth::getUser()->id) ? BackendAuth::getUser()->id : null;
  }
}
