<?php

namespace Jaber\Hr\Controllers;

use Jaber\CentersManagement\Models\Center;

use Jaber\Hr\Models\Discount;
use Jaber\Hr\Models\Employee;
use Jaber\Hr\Models\Month;
use Jaber\Hr\Models\Payroll;
use Jaber\Hr\Models\Reward;
use Jaber\Hr\Models\Vacation;
use Jaber\Hr\Models\Year;
use Backend\Classes\Controller;
use BackendMenu;
use Flash;
use DB;
use Winter\Storm\Support\Facades\Validator;
use ValidationException;


class Payrolls extends Controller
{
    public $implement = ['Backend\Behaviors\ListController',        'Backend\Behaviors\FormController',  'Backend\Behaviors\ImportExportController'];

    public $listConfig = 'config_list.yaml';
    public $formConfig = 'config_form.yaml';
    public $importExportConfig = 'config_export.yaml';
    public $requiredPermissions = [
        'payrolls'
    ];

    public function __construct()
    {
        parent::__construct();
        BackendMenu::setContext('Jaber.Hr', 'menu_hr', 'payrolls');
        $this->addCss('/plugins/jaber/hr/assets/css/style.css', 'Jaber.Hr');
    }

    public function listInjectRowClass($record, $value)
    {
        $record = Payroll::with(['year', 'month'])->find($record->id);

        if (($record->year->status == false) || ($record->month->status == false)) {
            return 'nolink';
        }
    }

    public function onFilterPayrolls()
    {


        return $this->makePartial('popppayrolls.htm', ['years' => Year::all(), 'centers' => Center::all()]);
    }

    public function onGetMonths()
    {
        $yearId = post('year_id');
        $months = Month::where('year_id', $yearId)->get();

        return [
            '.monthSelect' => $this->makePartial('monthoptions', ['months' => $months]),
        ];
    }

  

    public function onFilters()
    {
        $year_id = post('year_id');
        $month_id = post('month_id');
        $center_id = post('center_id');
     
        $rules = [
            'year_id' => 'required',
            'month_id' => 'required',
            'center_id' => 'required',
  
        ];

        $validator = Validator::make(post(), $rules);
        if ($validator->fails()) {
            throw new ValidationException($validator);
        } else {

            if (Payroll::where('year_id', $year_id)->where('month_id', $month_id)->where('center_id', $center_id)->exists()) {
                Flash::error(trans('jaber.hr::lang.plugin.message_unique'));
            } else {

                $this->createPayrolls($center_id, $month_id,$year_id);
                Flash::success(trans('jaber.hr::lang.plugin.filter_success'));
            }
        }
    }

    public function createPayrolls($center_id, $month_id,  $year_id)
    {
        DB::transaction(function () use ($center_id, $month_id, $year_id) {
            $employees = Employee::where('center_id', $center_id)->where('status', true)->get();

            foreach ($employees as $employee) {
                $employee_id = $employee->id;
                $vacation = Vacation::where('employee_id', $employee_id)->where('year_id', $year_id)->where('month_id', $month_id)->get()->sum('discount_amount') ?? 00;
                $discount = Discount::whereHas('employees', function ($query) use ($employee_id, $month_id, $year_id) {
                    $query->where('id', $employee_id)->where('year_id', $year_id)->where('month_id', $month_id);
                })->get()->sum('amount') + 00;

                $discount = $discount + $vacation;

                $reward = Reward::whereHas('employees', function ($query) use ($employee_id, $month_id, $year_id) {
                    $query->where('id', $employee_id)->where('year_id', $year_id)->where('month_id', $month_id);
                })->get()->sum('amount') ?? 00;

                $basicSalary = $employee->employee_level->amount ?? 0;
                $netSalary = $basicSalary + $reward - $discount;

                $employee->payrolls()->create([
                    'total_deduction' => $discount,
                    'total_reward' => $reward,
                    'basic_salary' => $basicSalary,
                    'net_salary' => $netSalary,
                    'status' => true,
                    'center_id' => $center_id,
                
                    'notes' => 'No notes',
                    'year_id' => $year_id,
                    'month_id' => $month_id,
                ]);
            }
        });
    }
}
