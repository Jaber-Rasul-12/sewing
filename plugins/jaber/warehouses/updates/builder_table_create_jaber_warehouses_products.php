<?php namespace Jaber\Warehouses\Updates;

use Schema;
use Winter\Storm\Database\Updates\Migration;

class BuilderTableCreateJaberWarehousesProducts extends Migration
{
    public function up()
    {
        Schema::create('jaber_warehouses_products', function($table)
        {
            $table->engine = 'InnoDB';
            $table->increments('id')->unsigned();
            $table->string('name')->unique()->index('index_warehouses_products_name');
            $table->integer('product_category_id')->unsigned()->index('index_warehouses_products_product_category_id');
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->foreign('product_category_id' , 'forgin_warehouses_products_product_category_id')->references('id')->on('jaber_warehouses_product_categories')->onDelete('cascade')->onUpdate('cascade');
    
        });
    }
    
    public function down()
    {
        Schema::dropIfExists('jaber_warehouses_products');
    }
}
