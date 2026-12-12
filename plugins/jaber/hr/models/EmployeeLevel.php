<?php

namespace Jaber\Hr\Models;

use Model;
// use Winter\Storm\Database\Builder;
use BackendAuth;
/**
 * Model
 */
class EmployeeLevel extends Model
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
  public $table = 'jaber_hr_employee_levels';

  /**
   * @var array Validation rules
   */
  /**
   * Validation Rules
   */
  public $rules = [
    'name'          => 'required|string|max:255|unique:jaber_hr_employee_levels,name',
    'currency_id'   => 'required|exists:jaber_hr_currencies,id',
    'years_of_work' => 'required|integer|min:0',
    'amount'        => 'required|numeric|min:0',
    'notes'         => 'nullable|string',
    'user_id' => 'nullable|exists:backend_users,id',
  ];
  
  /**
   * Relations
   */
  public $belongsTo = [
    'user' => ['Backend\Models\User', 'key' => 'user_id'],
    'currency' => ['Jaber\Hr\Models\Currency', 'key' => 'currency_id'],
  ];

  public $morphMany = [
    'revision_history' => ['System\Models\Revision', 'name' => 'revisionable']
  ];

  public function getFullQualityNameAttribute(){
    return $this->name . '('.$this->amount . ' ' . $this->currency->suffix .')';
  }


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
    'employees' => ['Jaber\Hr\Models\Employee', 'key' => 'employee_level_id'],
    'employee_contract'      => ['Jaber\Hr\Models\EmployeeContract', 'key' => 'employee_level_id'],
  ];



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
              throw new \ValidationException(['name' => trans('jaber.hr::lang.plugin.message_delete')]);
          
          }
      }
  }

}
