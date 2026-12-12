<?php namespace Jaber\Hr\Updates;

use Schema;
use Winter\Storm\Database\Updates\Migration;

class BuilderTableCreateJaberHrEmployeeLevels extends Migration
{
    public function up()
    {
        Schema::create('jaber_hr_employee_levels', function($table)
        {
            $table->engine = 'InnoDB';
            $table->increments('id')->unsigned();
            $table->string('name')->unique()->index('hr_employee_levels_name');
            $table->integer('currency_id')->unsigned()->index('hr_employee_levels_currency_id');
            $table->integer('years_of_work');
            $table->double('amount', 10, 0);
            $table->text('notes');
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
             $table->foreign('currency_id' , 'forigen_hr_employee_levels_currency_id')->references('id')->on('jaber_hr_currencies')->onDelete('cascade')->onUpdate('cascade');
             $table->integer('user_id')->nullable()->unsigned()->index()->default(null);
            $table->foreign('user_id')
                    ->references('id')
                    ->on('backend_users')
                    ->onDelete('set null')->onUpdate('cascade');
        });
    }
    
    public function down()
    {
        Schema::dropIfExists('jaber_hr_employee_levels');
    }
}
