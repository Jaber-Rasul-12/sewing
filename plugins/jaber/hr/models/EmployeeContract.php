<?php namespace Jaber\Hr\Models;

use Model;
// use Winter\Storm\Database\Builder;
// use BackendAuth;
/**
 * Model
 */

  use Jacob\Logbook\Traits\LogChanges;
class EmployeeContract extends Model
{
    use \Winter\Storm\Database\Traits\Validation;
    

        use LogChanges;
    public $logBookModelName = 'jaber.hr::lang.plugin.employeecontracts';
  public static function changeLogBookDisplayColumn($column)
  {
    return 'jaber.hr::lang.model.employeecontract.' . $column;
  }




    /**
     * @var string The database table used by the model.
     */
    public $table = 'jaber_hr_employee_contracts';

       /*
     * Validation
     */
    public $rules = [
        'employee_id'        => 'required|exists:jaber_hr_employees,id',
        'employee_level_id'  => 'required|exists:jaber_hr_employee_levels,id',
        'start_date'         => 'required|date',
        'end_date'           => 'nullable|date|after:start_date',
        'probation_end_date' => 'nullable|date|after:start_date|before_or_equal:end_date',
        'currency_id'        => 'required|exists:jaber_hr_currencies,id',
        'terms'              => 'nullable|string',
        'notes'              => 'nullable|string',
        'status'             => 'required|boolean',
        'termination_date'   => 'nullable|date|after_or_equal:start_date',
        'termination_reason' => 'nullable|string|required_if:termination_date,not_null',
        'center_id'          => 'required|exists:jaber_centersmanagement_centers,id',
    ];

      public $belongsTo = [
        'employee'      => [\Jaber\Hr\Models\Employee::class, 'key' => 'employee_id'],
        'employee_level' => [\Jaber\Hr\Models\EmployeeLevel::class, 'key' => 'employee_level_id'],
        'currency'      => [\Jaber\Hr\Models\Currency::class, 'key' => 'currency_id'],
        'center'        => [\Jaber\CentersManagement\Models\Center::class, 'key' => 'center_id'],
    ];




        public function getEmployeeLevelIdOptions()
    {
      if ( isset($this->employee) && !empty($this->employee->id)) {
                $id = $this->employee->id;
                $employee = Employee::find($id);
                if ($employee) {
                    return EmployeeLevel::whereHas('employees', function ($query) use ($employee) {
                        $query->where('id', $employee->id);
                    })->get()->lists('FullQualityName', 'id');
                } else {
                    return [];
                }
      } else {
        return [];
      }
    }


  public function getCurrencyIdOptions()
  {
    if ( isset($this->employee_level_id) && !empty($this->employee_level_id->value) && isset($this->employee) && !empty($this->employee->value)) {
      $employeeLevel = EmployeeLevel::find($this->employee_level_id->value);
      if ($employeeLevel) {
        return Currency::where('id', $employeeLevel->currency_id)->get()->lists('name', 'id');
      } else {
        return [];
      }
    } else {
      return Currency::lists('name', 'id');
    }
  }

}
