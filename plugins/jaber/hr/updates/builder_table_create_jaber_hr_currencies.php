<?php namespace Jaber\Hr\Updates;

use Schema;
use Winter\Storm\Database\Updates\Migration;

class BuilderTableCreateJaberHrCurrencies extends Migration
{
    public function up()
    {
        Schema::create('jaber_hr_currencies', function($table)
        {
            $table->engine = 'InnoDB';
            $table->increments('id')->unsigned();
            $table->string('name')->unique()->index('hr_currencies_name');
            $table->string('contry');
            $table->string('suffix');
            $table->boolean('status')->default(1);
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
        Schema::dropIfExists('jaber_hr_currencies');
    }
}
