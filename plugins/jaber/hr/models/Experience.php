<?php

namespace Jaber\Hr\Models;

use Model;
use Winter\Storm\Database\Builder;
use BackendAuth;
use Jacob\Logbook\Traits\LogChanges;

/**
 * Model
 */
class Experience extends Model
{
  use \Winter\Storm\Database\Traits\Validation;

  use LogChanges;
  public $logBookModelName = 'Experience';
  public static function changeLogBookDisplayColumn($column)
  {
    return 'jaber.hr::lang.model.experience.' . $column;
  }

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
      static::addGlobalScope('scopeExperience', function (Builder $builder) {
        $builder->whereHas('employee', function ($query) {
          return $query;
        });
      });
    }
  }
  /**
   * @var string The database table used by the model.
   */
  public $table = 'jaber_hr_experiences';

  /**
   * Validation Rules
   */
  public $rules = [
    'organization_name' => 'required|string|max:255',
    'employee_id'       => 'required|exists:jaber_hr_employees,id',
    'designation'       => 'required|string|max:255',
    'from_date'         => 'required|date',
    'to_date'           => 'required|date|after_or_equal:from_date',
    'skill'            => 'required|string|max:255',
    'responsibility'   => 'required|string|max:255',
    'notes'            => 'nullable|string',
  ];

  /**
   * Relations
   */
  public $belongsTo = [
    'employee' => ['Jaber\Hr\Models\Employee', 'key' => 'employee_id'],
  ];


}
