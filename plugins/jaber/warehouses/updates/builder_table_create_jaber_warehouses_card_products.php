<?php namespace Jaber\Warehouses\Updates;

use Schema;
use Winter\Storm\Database\Updates\Migration;

class BuilderTableCreateJaberWarehousesCardProducts extends Migration
{
    public function up()
    {
        Schema::create('jaber_warehouses_card_products', function($table)
        {
            $table->engine = 'InnoDB';
            $table->increments('id')->unsigned();
            $table->boolean('status')->default(false);
            $table->integer('warehouse_id')->unsigned()->index('index_warehouses_card_products_warehouse_id');
            $table->enum('level' , ['damaged','basic'])->default('basic');
            $table->text('information')->nullable();
            $table->integer('product_id')->unsigned()->index('index_warehouses_card_products_product_id');
            $table->integer('product_category_id')->unsigned()->index('index_warehouses_card_products_product_category_id');
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->foreign('warehouse_id','forgin_warehouses_card_products_warehouse_id')
                            ->references('id')
                            ->on('jaber_warehouses_warehouses')
                            ->onDelete('cascade')->onUpdate('cascade');
            $table->foreign('product_id','forgin_warehouses_card_products_product_id')
                            ->references('id')
                            ->on('jaber_warehouses_products')
                            ->onDelete('cascade')->onUpdate('cascade');
           $table->foreign('product_category_id','forgin_warehouses_card_products_product_category_id')
                            ->references('id')
                            ->on('jaber_warehouses_product_categories')
                            ->onDelete('cascade')->onUpdate('cascade');
        });
    }
    
    public function down()
    {
        Schema::dropIfExists('jaber_warehouses_card_products');
    }
}
