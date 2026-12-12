<?php

namespace Jaber\Hr\Models;

use Jaber\CentersManagement\Models\Center;
use Model;
use System\Models\File;

use Winter\Storm\Database\Builder;
use BackendAuth;
use Jacob\Logbook\Traits\LogChanges;

/**
 * Model
 */
class Employee extends Model
{
  use \Winter\Storm\Database\Traits\Validation;


  use LogChanges;
  public $logBookModelName = 'Employee';
      public static function changeLogBookDisplayColumn($column)
  {
      return 'jaber.hr::lang.model.employee.' . $column;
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
        $user = BackendAuth::getUser();

        static::addGlobalScope('scopeEmployee', function (Builder $builder) use ($user) {
            if (isset($user->center_id) && !is_null($user->center_id)) {
                $query = Center::get();
                $centers = Center::getQueryPermision($query, 'scope')->pluck('id')->toArray();
                $builder->whereHas('center', function ($query) use ($user, $centers) {
                  
                    $query = $query->where('status', true);
                    $query = !$user->hasAccess('all_center') && $query->whereIn('id', $centers);
                    return $query;
                });
            }
        });
    }



  /**
   * @var string The database table used by the model.
   */
  public $table = 'jaber_hr_employees';

  /**
   * Validation Rules
   */
  public $rules = [
    'center_id'         => 'required|exists:jaber_centersmanagement_centers,id',
    'code'              => 'required|string|unique:jaber_hr_employees,code',
    'first_name'         => 'required|string|max:255',
    'last_name'         => 'required|string|max:255',
    'mother_name'       => 'required|string|max:255',
    'email'             => 'nullable|email|max:255|unique:jaber_hr_employees,email',
    'date_of_birth'     => 'required|date',
    'date_of_joining'   => 'required|date',
    'date_of_leaving'   => 'nullable|date|after:date_of_joining',
    'gender'            => 'required|in:female,male,other',
    'marital_status'    => 'required|in:single,married,other',
    'address'           => 'required|string',
    'emergency_contacts' => 'required|string',
    'phone' => 'required|string',
    'status'            => 'required|boolean',
    'information' => 'nullable|array',
    'department_id'     => 'required|exists:jaber_hr_departments,id',
    'designation_id'    => 'required|exists:jaber_hr_designations,id',
    'branch_id'         => 'required|exists:jaber_hr_branches,id',
    'work_shift_id'     => 'required|exists:jaber_hr_work_shifts,id',
    'employee_level_id' => 'required|exists:jaber_hr_employee_levels,id',

  ];

  /**
   * Relations
   */
  public $belongsTo = [
    'department'     => ['Jaber\Hr\Models\Department', 'key' => 'department_id'],
    'designation'    => ['Jaber\Hr\Models\Designation', 'key' => 'designation_id'],
    'branch'        => ['Jaber\Hr\Models\Branche', 'key' => 'branch_id'],
    'work_shift'     => ['Jaber\Hr\Models\WorkShift', 'key' => 'work_shift_id'],
    'employee_level' => ['Jaber\Hr\Models\EmployeeLevel', 'key' => 'employee_level_id'],
    'center'        => ['Jaber\CentersManagement\Models\Center', 'key' => 'center_id'],

  ];

  public function getCenterIdOptions(){
    $query = Center::get();
    $query = Center::getQueryPermision($query, 'options');
    return $query;    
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
    'experiences' => ['Jaber\Hr\Models\Experience', 'key' => 'employee_id'],
    'payrolls' => ['Jaber\Hr\Models\Payroll', 'key' => 'employee_id'],
    'vacations'      => ['Jaber\Hr\Models\Vacation', 'key' => 'employee_id'],
    'employee_contract'      => ['Jaber\Hr\Models\EmployeeContract', 'key' => 'employee_id'],
  ];



  

  /**
   * @var array Attach One relationship for file attachment
   */
  public $attachOne = [
    'poster' => File::class,
    'sv_poster' => File::class,

  ];

  public function scopeIsActive($query)
  {
      return $query->where('status', true);
  }

  protected $jsonable = ['information'];
  protected $casts = [
    'information' => 'array',
  ];

  public function getFullQualityNameAttribute(){
    return $this->first_name  . ' ' .  $this->last_name .  '( '.$this->code .' )';
  }


  /**
   * Get the formatted key-value pairs from the 'information' attribute.
   *
   * - Retrieves key-value pairs from the 'information' attribute of the model.
   * - Formats each key-value pair as a string using '::' as a separator.
   * - Joins all formatted pairs into a single string separated by commas.
   *
   * @return string Formatted key-value pairs as a string.
   */
  public function getInformationKeyValueAttribute()
  {
    $informationArray = $this->information;

    // Ensure $informationArray is an array
    if (!is_array($informationArray)) {
      $informationArray = [];
    }

    $keyValuePairs = collect($informationArray)->map(function ($item) {
      return $item['key'] . ' :: ' . $item['value'];
    });

    return $keyValuePairs->implode(', ');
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

  // before the model is saved, when first created.
  // public fucntion beforeCreate(){
  //     
  // }	
  //after the model is saved, when first created.
  public function beforeValidate()
  {
    
    if(empty($this->center_id)){
      $this->center_id = null;
    }else{
      if (empty($this->code)) {
      $randomString = str_random(3);
      $randomNumber = mt_rand(1000000000, 9999999999);

      $this->code = $this->center->code . '-' . $randomString . $randomNumber;
    }
    }
    
  }




  public function getEmployeeLevelIdOptions(){
    if( isset($this->center_id)){
       
        return EmployeeLevel::get()->lists('fullQualityName' , 'id');
    }else{
      return [];
    }
  }






}
