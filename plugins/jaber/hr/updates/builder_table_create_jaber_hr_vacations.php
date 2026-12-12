<?php namespace Jaber\Hr\Updates;

use Schema;
use Winter\Storm\Database\Updates\Migration;

class BuilderTableCreateJaberHrVacations extends Migration
{
    public function up()
    {
        Schema::create('jaber_hr_vacations', function($table)
        {
            $table->engine = 'InnoDB';
            $table->increments('id')->unsigned();
            $table->integer('number_of_day');
            $table->double('discount_amount', 10, 0);
            $table->integer('employee_id')->unsigned()->index('hr_vacations_employee_id');
            $table->integer('type_vacation_id')->unsigned()->index('hr_vacations_type_vacation_id');
            $table->text('notes')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->foreign('employee_id')->references('id')->on('jaber_hr_employees')->onDelete('cascade')->onUpdate('cascade');
            $table->foreign('type_vacation_id')->references('id')->on('jaber_hr_type_vacations')->onDelete('cascade')->onUpdate('cascade');
            
            $table->integer('center_id')->unsigned()->index('hr_vacations_center_id');
           
            $table->foreign('center_id')->references('id')->on('jaber_centersmanagement_centers')->onDelete('cascade')->onUpdate('cascade');
            $table->integer('year_id')->unsigned()->index('hr_vacations_year_id');
            $table->integer('month_id')->unsigned()->index('hr_vacations_month_id');
            $table->foreign('year_id')->references('id')->on('jaber_hr_years')->onDelete('cascade')->onUpdate('cascade');
            $table->foreign('month_id')->references('id')->on('jaber_hr_months')->onDelete('cascade')->onUpdate('cascade');
        });
    }
    
    public function down()
    {
        Schema::dropIfExists('jaber_hr_vacations');
    }
}
