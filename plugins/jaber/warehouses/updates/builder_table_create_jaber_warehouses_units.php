<?php namespace Jaber\Warehouses\Updates;

use Schema;
use Winter\Storm\Database\Updates\Migration;

class BuilderTableCreateJaberWarehousesUnits extends Migration
{
    public function up()
    {
        Schema::create('jaber_warehouses_units', function($table)
        {
            $table->engine = 'InnoDB';
            $table->increments('id')->unsigned();
            $table->string('name')->unique()->index('index_warehouses_units_name');
            $table->string('short_name')->unique();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
        });
    }
    
    public function down()
    {
        Schema::dropIfExists('jaber_warehouses_units');
    }
}
