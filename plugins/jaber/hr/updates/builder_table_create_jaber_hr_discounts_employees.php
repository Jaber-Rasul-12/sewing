<?php namespace Jaber\Hr\Updates;

use Schema;
use Winter\Storm\Database\Updates\Migration;

class BuilderTableCreateJaberHrDiscountsEmployees extends Migration
{
    public function up()
    {
        Schema::create('jaber_hr_discounts_employees', function($table)
        {
            $table->engine = 'InnoDB';
            $table->integer('employee_id')->unsigned();
            $table->integer('discount_id')->unsigned();
            $table->primary(['employee_id','discount_id']);
            $table->foreign('employee_id')->references('id')->on('jaber_hr_employees')->onDelete('cascade')->onUpdate('cascade');
            $table->foreign('discount_id')->references('id')->on('jaber_hr_discounts')->onDelete('cascade')->onUpdate('cascade');
        });
    }
    
    public function down()
    {
        Schema::dropIfExists('jaber_hr_discounts_employees');
    }
}
