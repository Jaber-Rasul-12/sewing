<?php namespace Jaber\Hr\Updates;

use Schema;
use Winter\Storm\Database\Updates\Migration;

class BuilderTableCreateJaberHrEmployeeContracts extends Migration
{
    public function up()
    {
        Schema::create('jaber_hr_employee_contracts', function($table)
        {
            $table->engine = 'InnoDB';
            $table->increments('id')->unsigned();

            $table->integer('employee_id')->unsigned()->index('hr_employee_contracts_employee_id');
            $table->integer('employee_level_id')->unsigned()->index('hr_employee_contracts_employee_level_id');

         

            $table->date('start_date');
            $table->date('end_date')->nullable();          // null = عقد مفتوح
            $table->date('probation_end_date')->nullable(); // نهاية فترة التجربة

        
            $table->integer('currency_id')->unsigned()->index('hr_employee_contracts_currency_id');

            $table->text('terms')->nullable();             // شروط العقد
            $table->text('notes')->nullable();
            $table->boolean('status');

            $table->date('termination_date')->nullable();
            $table->text('termination_reason')->nullable();

            $table->integer('center_id')->unsigned()->index('hr_employee_contracts_center_id');

            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();

            $table->foreign('employee_id')->references('id')->on('jaber_hr_employees')
                  ->onDelete('cascade')->onUpdate('cascade');
            $table->foreign('employee_level_id')->references('id')->on('jaber_hr_employee_levels')
                  ->onDelete('cascade')->onUpdate('cascade');
            $table->foreign('currency_id')->references('id')->on('jaber_hr_currencies')
                  ->onDelete('cascade')->onUpdate('cascade');
            $table->foreign('center_id')->references('id')->on('jaber_centersmanagement_centers')
                  ->onDelete('cascade')->onUpdate('cascade');
        });
    }

    public function down()
    {
        Schema::dropIfExists('jaber_hr_employee_contracts');
    }
}