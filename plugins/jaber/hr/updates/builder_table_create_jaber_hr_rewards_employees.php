<?php namespace Jaber\Hr\Updates;

use Schema;
use Winter\Storm\Database\Updates\Migration;

class BuilderTableCreateJaberHrRewardsEmployees extends Migration
{
    public function up()
    {
        Schema::create('jaber_hr_rewards_employees', function($table)
        {
            $table->engine = 'InnoDB';
            $table->integer('employee_id')->unsigned();
            $table->integer('reward_id')->unsigned();
            $table->primary(['employee_id','reward_id']);
            $table->foreign('employee_id')->references('id')->on('jaber_hr_employees')->onDelete('cascade')->onUpdate('cascade');
            $table->foreign('reward_id')->references('id')->on('jaber_hr_rewards')->onDelete('cascade')->onUpdate('cascade');
        });
    }
    
    public function down()
    {
        Schema::dropIfExists('jaber_hr_rewards_employees');
    }
}
