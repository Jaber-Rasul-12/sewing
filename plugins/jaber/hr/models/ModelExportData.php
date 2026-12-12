<?php

namespace Jaber\Hr\Models;

use Jaber\CentersManagement\Models\Center;
use Jaber\Hr\Models\Month;
use Jaber\Hr\Models\Year;


/**
 * Class ModelExportData
 * @author Jaber Rasul
 */
class ModelExportData extends \Backend\Models\ExportModel
{


    use \Winter\Storm\Database\Traits\Validation;
  public $rules = [
    'center_id'         => 'required|exists:jaber_centersmanagement_centers,id',
  
    'year_id'         => 'required|exists:jaber_hr_years,id',
    'month_id'         => 'required|exists:jaber_hr_months,id',
  ];
    public $fillable = ['class_name' ,  'center_id' , 'year_id' , 'month_id'];

    public function exportData($columns, $sessionKey = null)
    {

        try {
            $this->validate();
        } catch (ValidationException $e) {
            throw $e;
        }
        $className = "Jaber\Hr\Models\\" . $this->class_name;
        if (class_exists($className)) {
            $query = call_user_func([$className, 'query']);
            $subscribers = $query->where('center_id' , $this->center_id)->where('year_id' , $this->year_id)->where('month_id' , $this->month_id)->get();

            foreach ($subscribers as $record) {
                $row = [];

                foreach ($columns as $column) {
                    if ($column == 'employee') {
                        $row[$column] = $record->employee->FullQualityName;
                    } else if ($column == 'center') {
                        $row[$column] = $record->center->nameTranslate;
                    }  else if ($column == 'year') {
                        $row[$column] = $record->year->name;
                    } else if ($column == 'month') {
                        $row[$column] = $record->month->name;
                    } else if ($column == 'total') {
                        $row[$column] = $subscribers->sum('net_salary');
                    } else {
                        $row[$column] = $record->$column;
                    }
                }
                yield $row;
            }
        }
    }

    public function getYearIdOptions()
    {
        return Year::lists('name' , 'id');
    }

    public function getCenterIdOptions()
    {
      $query = Center::get();
      $query = Center::getQueryPermision($query, 'options');
      return $query;
    }

    public function getMonthIdOptions()
    {
      if (isset($this->year_id) && !empty($this->year_id)) {
        return Month::where('year_id', $this->year_id)->where('status', true)->get()->lists('name', 'id');
      } else {
        return [];
      }
    }
  


    public function beforeSave()
  {
      $this->user_id = isset(BackendAuth::getUser()->id) ? BackendAuth::getUser()->id : null;
  }
}
