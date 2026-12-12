<?php namespace Jaber\Hr\Updates;

use Schema;
use Winter\Storm\Database\Updates\Migration;

class BuilderTableCreateJaberHrEmployees extends Migration
{
    public function up()
    {
        Schema::create('jaber_hr_employees', function($table)
        {
            $table->engine = 'InnoDB';
            $table->increments('id')->unsigned();
            $table->text('code')->unique();
            $table->string('first_name');
            $table->string('last_name');
            $table->string('mother_name');
            $table->text('finger_id')->nullable();
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->date('date_of_birth');
            $table->date('date_of_joining');
            $table->date('date_of_leaving')->nullable();
            $table->enum('gender', ['female', 'male', 'other']);
            $table->enum('marital_status', ['single', 'married', 'other']);
            $table->text('address');
            $table->text('emergency_contacts');
            $table->boolean('status');
            $table->text('image')->nullable();
            $table->text('sv')->nullable();
            $table->text('information')->nullable();
            $table->integer('department_id')->unsigned()->index('hr_employees_department_id');
            $table->integer('designation_id')->unsigned()->index('hr_employees_designation_id');
            $table->integer('branch_id')->unsigned()->index('hr_employees_branch_id');
            $table->integer('work_shift_id')->unsigned()->index('hr_employees_work_shift_id');
            $table->integer('employee_level_id')->unsigned()->index('hr_employees_employee_level_id');
            $table->integer('center_id')->unsigned()->index('hr_employees_center_id');
 
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
        
            $table->foreign('department_id')->references('id')->on('jaber_hr_departments')->onDelete('cascade')->onUpdate('cascade');
            $table->foreign('designation_id')->references('id')->on('jaber_hr_designations')->onDelete('cascade')->onUpdate('cascade');
            $table->foreign('branch_id')->references('id')->on('jaber_hr_branches')->onDelete('cascade')->onUpdate('cascade');
            $table->foreign('work_shift_id')->references('id')->on('jaber_hr_work_shifts')->onDelete('cascade')->onUpdate('cascade');
            $table->foreign('center_id')->references('id')->on('jaber_centersmanagement_centers')->onDelete('cascade')->onUpdate('cascade');
            $table->foreign('employee_level_id')->references('id')->on('jaber_hr_employee_levels')->onDelete('cascade')->onUpdate('cascade');
        });
    }
    
    public function down()
    {
        Schema::dropIfExists('jaber_hr_employees');
    }
}
