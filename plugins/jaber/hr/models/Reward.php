<?php

namespace Jaber\Hr\Models;

use Jaber\CentersManagement\Models\Center;
use Jaber\Hr\Models\Month;
use Model;
use Winter\Storm\Database\Builder;
use BackendAuth;
/**
 * Model
 */
class Reward extends Model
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
   * Booted model event handler.
   *
   * This method is executed when the model is initialized. It applies a global 
   * scope named 'nameScope' to modify queries based on specific conditions. 
   * The scope can be used to filter or modify queries dynamically depending 
   * on the authenticated backend user.
   *
   * @return void
   */
  protected static function booted()
    {
        if (BackendAuth::check()) {
            static::addGlobalScope('scopeReward', function (Builder $builder) {
                $builder->whereHas('employees', function ($query) {
                    return $query;
                });
            });
        }
    }



  /**
   * @var string The database table used by the model.
   */
  public $table = 'jaber_hr_rewards';

  /**
   * Validation Rules
   */
  public $rules = [
    'name'       => 'required|string|max:255',
    'reason'     => 'nullable|string',
    'amount'     => 'required|numeric|min:0',
  
    'center_id'         => 'required|exists:jaber_centersmanagement_centers,id',
    'year_id'         => 'required|exists:jaber_hr_years,id',
    'month_id'         => 'required|exists:jaber_hr_months,id',
    'user_id' => 'nullable|exists:backend_users,id',
  ];

  /**
   * Relations
   */
  public $belongsTo = [
    'user' => ['Backend\Models\User', 'key' => 'user_id'],

    'center'        => ['Jaber\CentersManagement\Models\Center', 'key' => 'center_id'],
    'year'        => ['Jaber\Hr\Models\Year', 'key' => 'year_id'],
    'month'        => ['Jaber\Hr\Models\Month', 'key' => 'month_id'],
  ];

  public $morphMany = [
    'revision_history' => ['System\Models\Revision', 'name' => 'revisionable']
  ];

  
  
  public $belongsToMany = [
    'employees' => [
      'Jaber\Hr\Models\Employee',
      'table' => 'jaber_hr_rewards_employees',
      'order' => 'first_name',
    ],
  ];
  public function getCenterIdOptions(){
    $query = Center::get();
    $query = Center::getQueryPermision($query, 'options');
    return $query;    
}


  public function getMonthIdOptions()
  {
    if (isset($this->year)) {
      return Month::where('year_id', $this->year->id)->where('status' , true)->get()->lists('name', 'id');
    } else {
      return [];
    }
  }


  public function getEmployeesOptions()
  {
    if (isset($this->center_id) && !empty($this->center_id)) {
      return Employee::where('center_id', $this->center_id)->where('status' , true)->get()->lists('FullQualityName', 'id');
    } else {
      return [];
    }
  }

  public function beforeSave()
  {
      $this->user_id = isset(BackendAuth::getUser()->id) ? BackendAuth::getUser()->id : null;
  }
  
}
