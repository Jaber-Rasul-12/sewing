<?php

namespace Jaber\Warehouses\Updates;

use Schema;
use Winter\Storm\Database\Updates\Migration;

class BuilderTableCreateJaberWarehousesUnitsCardProducts extends Migration
{
    public function up()
    {
        Schema::create('jaber_warehouses_units_card_products', function ($table) {
            $table->engine = 'InnoDB';
            $table->increments('id')->unsigned();
            $table->integer('card_product_id')->unsigned();
            $table->integer('unit_id')->unsigned();
            $table->enum('level', ['one', 'tow', 'three'])->default('one');
            $table->double('quantity', 10, 0)->default(0);
            $table->double('price', 10, 0)->default(0);
            $table->double('minimum_risk',10,0)->nullable()->default(null);
            $table->foreign('card_product_id', 'forgin_warehouses_units_card_products_card_product_id')->references('id')->on('jaber_warehouses_card_products')->onDelete('cascade')->onUpdate('cascade');
            $table->foreign('unit_id', 'forgin_warehouses_units_card_products_unit_id')->references('id')->on('jaber_warehouses_units')->onDelete('cascade')->onUpdate('cascade');

            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
        });
    }

    public function down()
    {
        Schema::dropIfExists('jaber_warehouses_units_card_products');
    }
}
