<?php namespace Jaber\Hr\Updates;

use Schema;
use Winter\Storm\Database\Updates\Migration;

class BuilderTableCreateJaberHrTypeVacations extends Migration
{
    public function up()
    {
        Schema::create('jaber_hr_type_vacations', function($table)
        {
            $table->engine = 'InnoDB';
            $table->increments('id')->unsigned();
            $table->string('name')->unique()->index('hr_type_vacations_name');
            $table->text('notes')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->integer('user_id')->nullable()->unsigned()->index()->default(null);
            $table->foreign('user_id')
                    ->references('id')
                    ->on('backend_users')
                    ->onDelete('set null')->onUpdate('cascade');
        });
    }
    
    public function down()
    {
        Schema::dropIfExists('jaber_hr_type_vacations');
    }
}
