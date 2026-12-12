<?php

namespace Jaber\Hr\Models;

use Jaber\CentersManagement\Models\Center;
use Jaber\Hr\Models\Month;
use Model;
use Winter\Storm\Database\Builder;
use BackendAuth;
use Jacob\Logbook\Traits\LogChanges;
/**
 * Model
 */
class Vacation extends Model
{
  use \Winter\Storm\Database\Traits\Validation;


  use LogChanges;
  public $logBookModelName = 'Vacation';
  public static function changeLogBookDisplayColumn($column)
  {
    return 'jaber.hr::lang.model.vacation.' . $column;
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
            static::addGlobalScope('scopeVacation', function (Builder $builder) {
                $builder->whereHas('employee', function ($query) {
                    return $query;
                });
            });
        }
    }


  /**
   * @var string The database table used by the model.
   */
  public $table = 'jaber_hr_vacations';

  /**
   * Validation Rules
   */
  public $rules = [
    'number_of_day'    => 'required|integer|min:1',
    'discount_amount'  => 'required|numeric|min:0',
    'employee_id'      => 'required|exists:jaber_hr_employees,id',
    'type_vacation_id' => 'required|exists:jaber_hr_type_vacations,id',
    'notes'            => 'nullable|string',
    'year_id'         => 'required|exists:jaber_hr_years,id',
    'month_id'         => 'required|exists:jaber_hr_months,id',
   
    'center_id'         => 'required|exists:jaber_centersmanagement_centers,id',
  ];

  /**
   * Relations
   */
  public $belongsTo = [

    'employee'      => ['Jaber\Hr\Models\Employee', 'key' => 'employee_id', 'scope' => 'isActive'],
    'type_vacation'  => ['Jaber\Hr\Models\TypeVacation', 'key' => 'type_vacation_id'],
    'year'        => ['Jaber\Hr\Models\Year', 'key' => 'year_id'],
    'month'        => ['Jaber\Hr\Models\Month', 'key' => 'month_id'],
   
    'center'        => ['Jaber\CentersManagement\Models\Center', 'key' => 'center_id'],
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


  public function getEmployeeIdOptions()
  {
    if (isset($this->center_id) && !empty($this->center_id)) {
      return Employee::where('center_id', $this->center_id)->where('status' , true)->get()->lists('FullQualityName', 'id');
    } else {
      return [];
    }
  }

}
