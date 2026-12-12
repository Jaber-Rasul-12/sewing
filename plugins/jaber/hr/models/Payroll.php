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
class Payroll extends Model
{
  use \Winter\Storm\Database\Traits\Validation;

  use LogChanges;
  public $logBookModelName = 'Payroll';
  public static function changeLogBookDisplayColumn($column)
  {

    return 'jaber.hr::lang.model.payroll.' . $column;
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
      static::addGlobalScope('scopePayroll', function (Builder $builder) {
        $builder->whereHas('employee', function ($query) {
          return $query;
        });
      });
    }
  }


  /**
   * @var string The database table used by the model.
   */
  public $table = 'jaber_hr_payrolls';

  public $fillable = ['total_deduction', 'total_reward', 'basic_salary', 'net_salary', 'status', 'center_id','notes', 'year_id', 'month_id'];

  /**
   * Validation Rules
   */
  public $rules = [
    'total_deduction' => 'required|numeric|min:0',
    'net_salary'     => 'required|numeric|min:0',
    'status'         => 'boolean',
    'notes'          => 'nullable|string',
    'employee_id'    => 'required|exists:jaber_hr_employees,id',
    'total_reward'   => 'required|numeric|min:0',
   
    'basic_salary'   => 'required|numeric|min:0',
    'center_id'         => 'required|exists:jaber_centersmanagement_centers,id',
    'year_id'         => 'required|exists:jaber_hr_years,id',
    'month_id'         => 'required|exists:jaber_hr_months,id',
  ];

  /**
   * Relations
   */
  public $belongsTo = [
    'employee' => ['Jaber\Hr\Models\Employee', 'key' => 'employee_id'],
    
    'center'        => ['Jaber\CentersManagement\Models\Center', 'key' => 'center_id'],
    'year'        => ['Jaber\Hr\Models\Year', 'key' => 'year_id'],
    'month'        => ['Jaber\Hr\Models\Month', 'key' => 'month_id'],
  ];


  public function scopeFilterByCodeEmployee($query, $value)
  {
    $query->whereHas('employee', function ($employee) use ($value) {
      $employee->where('code', 'LIKE', "%$value%");
    });
  }
  public function getCenterIdOptions()
  {
    $query = Center::get();
    $query = Center::getQueryPermision($query, 'options');
    return $query;
  }

  public function getMonthIdOptions()
  {
    if (isset($this->year)) {
      return Month::where('year_id', $this->year->id)->where('status', true)->get()->lists('name', 'id');
    } else {
      return [];
    }
  }


  public function getEmployeeIdOptions()
  {
    if ( isset($this->center_id)) {
      return Employee::where('status', true)->get()->lists('FullQualityName', 'id');
    } else {
      return [];
    }
  }




  public function getMonthOptions($scopes = null)
  {
    if (!empty($scopes['year']->value)) {
      return Month::whereIn('year_id', array_keys($scopes['year']->value))->get()->lists('name', 'id');
    } else {
      return [];
    }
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
    if ((isset($fields->employee_id) && !empty($fields->employee_id->value)) && (isset($fields->month_id) && !empty($fields->month_id->value)) && (isset($fields->year) && !empty($fields->year->value))) {
      $employee = Employee::where('id', $fields->employee_id->value)->get()->first();
      $employee_id = $employee->id;
      $month_id = $fields->month_id->value;
      $year_id = $fields->year->value;

      $fields->basic_salary->value = $employee->employee_level->amount;
      $vacation = Vacation::where('employee_id', $employee_id)->where('year_id', $year_id)->where('month_id', $month_id)->get()->sum('discount_amount') ?? 00;
      $fields->total_deduction->value = Discount::whereHas('employees', function ($query) use ($employee_id, $month_id, $year_id) {
        $query->where('id', $employee_id)->where('year_id', $year_id)->where('month_id', $month_id);
      })->get()->sum('amount') + $vacation;

      $fields->total_reward->value = Reward::whereHas('employees', function ($query) use ($employee_id, $month_id, $year_id) {
        $query->where('id', $employee_id)->where('year_id', $year_id)->where('month_id', $month_id);
      })->get()->sum('amount') ?? 00;


      $fields->net_salary->value = ($fields->basic_salary->value + $fields->total_reward->value) -  $fields->total_deduction->value;
    } else {
      $fields->basic_salary->value = 00;
      $fields->total_deduction->value = 00;
      $fields->total_reward->value = 00;
      $fields->net_salary->value = 00;
    }
  }




  // before the model is saved, when first created.
  public function beforeCreate()
  {
    $this->checkUniqueNameYear();
  }

  public function beforeUpdate()
  {
    if (($this->original['employee_id'] != $this->employee_id) && ($this->original['month_id'] != $this->month_id) && ($this->original['year_id'] != $this->year_id) && ($this->original['center_id'] != $this->center_id) ) {
      $this->checkUniqueNameYear();
    }
  }

  protected function checkUniqueNameYear()
  {
    $exists = self::where('employee_id', $this->employee_id)
      ->where('month_id', $this->month_id)
      ->where('year_id', $this->year_id)
      ->where('center_id', $this->center_id)

      ->exists();

    if ($exists) {
      throw new \ValidationException(['name' => trans('jaber.hr::lang.plugin.message_unique')]);
    }
  }

  public function beforeDelete()
  {

    if (($this->status) || ($this->month->status == false))
      throw new \ValidationException(['status' => trans('jaber.hr::lang.plugin.message_payroll_delete')]);
  }
}
