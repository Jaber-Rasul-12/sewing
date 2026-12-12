<?php

namespace Jaber\Warehouses\Updates;

use Schema;
use Winter\Storm\Database\Updates\Migration;

class BuilderTableCreateJaberWarehousesZones extends Migration
{
    public function up()
    {
        Schema::create('jaber_warehouses_zones', function ($table) {
            $table->engine = 'InnoDB';
            $table->increments('id')->unsigned();
            $table->string('name')->index('index_warehouses_zones_name');
            $table->text('description')->nullable();
            $table->integer('parent_id')->unsigned()->nullable()->index('index_warehouses_zones_parent_id');
            $table->integer('warehouse_id')->unsigned()->index('index_warehouses_zones_warehouse_id');
            $table->enum('icons' , ['icon-house-user','icon-building', 'icon-warehouse' , 'icon-house-flood-water' , 'icon-person-booth' , 'icon-table'])->default('icon-building');
            $table->integer('nest_left')->nullable();
            $table->integer('nest_right')->nullable();
            $table->integer('nest_depth')->nullable();
            $table->foreign('warehouse_id', 'forgin_warehouses_zones_warehouse_id')
                ->references('id')
                ->on('jaber_warehouses_warehouses')
                ->onDelete('cascade')->onUpdate('cascade');
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
        });
        Schema::table('jaber_warehouses_zones', function ($table) {
            $table->foreign('parent_id', 'forgin_warehouses_zones_parent_id')
                ->references('id')
                ->on('jaber_warehouses_zones')
                ->onDelete('cascade');
        });
    }

    public function down()
    {
        Schema::dropIfExists('jaber_warehouses_zones');
    }
}
