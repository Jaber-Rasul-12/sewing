<?php namespace Jaber\Hr\Updates;

use Schema;
use Winter\Storm\Database\Updates\Migration;

class BuilderTableCreateJaberHrPayrolls extends Migration
{
    public function up()
    {
        Schema::create('jaber_hr_payrolls', function($table)
        {
            $table->engine = 'InnoDB';
            $table->increments('id')->unsigned();
            $table->double('total_deduction', 25, 2);
            $table->double('net_salary', 25, 2);
            $table->boolean('status')->default(false);
            $table->text('notes')->nullable();
            $table->integer('employee_id')->unsigned()->index('hr_payrolls_employee_id');
            $table->double('total_reward', 25, 2);
            $table->integer('center_id')->unsigned()->index('hr_payrolls_center_id');
        
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->double('basic_salary', 25, 2);
            $table->foreign('employee_id')->references('id')->on('jaber_hr_employees')->onDelete('cascade')->onUpdate('cascade');
           
            $table->foreign('center_id')->references('id')->on('jaber_centersmanagement_centers')->onDelete('cascade')->onUpdate('cascade');
            $table->integer('year_id')->unsigned()->index('hr_payrolls_year_id');
            $table->integer('month_id')->unsigned()->index('hr_payrolls_month_id');
            $table->foreign('year_id')->references('id')->on('jaber_hr_years')->onDelete('cascade')->onUpdate('cascade');
            $table->foreign('month_id')->references('id')->on('jaber_hr_months')->onDelete('cascade')->onUpdate('cascade');
            $table->unique(['employee_id','month_id', 'year_id', 'center_id']);
        });
    }
    
    public function down()
    {
        Schema::dropIfExists('jaber_hr_payrolls');
    }
}
