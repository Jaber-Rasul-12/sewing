<?php

namespace Jaber\Hr\Models;

use Jaber\CentersManagement\Models\Center;
use Model;
// use Winter\Storm\Database\Builder;
use BackendAuth;
use DB;
use jaber\Hr\Classes\HrReconciliation;

/**
 * Model
 */
class Month extends Model
{
  use \Winter\Storm\Database\Traits\Validation;




  /**
   * @var string The database table used by the model.
   */
  public $table = 'jaber_hr_months';

  public $rules = [
    'name' => 'required|in:1,2,3,4,5,6,7,8,9,10,11,12',
    'year_id' => 'required|exists:jaber_hr_years,id',
    'status'      => 'required|boolean',
    'user_id' => 'nullable|exists:backend_users,id',
  ];

  public $belongsTo = [
    'user' => ['Backend\Models\User', 'key' => 'user_id'],

    'year' => ['Jaber\Hr\Models\Year', 'scope' => 'isActive']
  ];


  public $hasMany = [
    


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
        throw new \ValidationException(['name' => trans('jaber.hr::lang.plugin.message_delete')]);
      }
    }
  }
  // before the model is saved, when first created.
  public function beforeCreate()
  {
    $this->checkUniqueNameYear();
    if ($this->status) {
      $this->statusMonth();
    }
  }



  public function beforeUpdate()
  {
    if (($this->original['year_id'] != $this->year_id) || ($this->original['name'] != $this->name)) {
      $this->checkUniqueNameYear();
    }
    if (($this->original['status'] == false) && ($this->status == true)) {
      $this->statusMonth();
     
    } else if (($this->original['status'] == true) && ($this->status == false)) {
     
    }
  }

  protected function checkUniqueNameYear()
  {
    $exists = self::where('year_id', $this->year_id)
      ->where('name', $this->name)
      ->exists();

    if ($exists) {
      throw new \ValidationException(['name' => trans('jaber.hr::lang.plugin.message_unique')]);
    }
  }

  protected function statusMonth()
  {
    $exists = self::where('status', true)
      ->exists();

    if ($exists) {
      throw new \ValidationException(['status' => trans('jaber.hr::lang.plugin.error_status_save')]);
    }
  }

  public function beforeSave()
  {
    $this->user_id = isset(BackendAuth::getUser()->id) ? BackendAuth::getUser()->id : null;
  }
}
