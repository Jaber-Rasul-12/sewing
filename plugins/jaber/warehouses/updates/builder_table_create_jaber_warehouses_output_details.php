<?php

namespace Jaber\Warehouses\Updates;

use Schema;
use Winter\Storm\Database\Updates\Migration;

class BuilderTableCreateJaberWarehousesOutputDetails extends Migration
{
    public function up()
    {
        Schema::create('jaber_warehouses_output_details', function ($table) {
            $table->engine = 'InnoDB';
            $table->increments('id')->unsigned();
            $table->integer('warehouse_id')->unsigned()->index('index_warehouses_output_details_warehouse_id');
            $table->integer('report_output_id')->nullable()->unsigned()->index('index_warehouses_output_details_report_output_id');
            $table->integer('card_product_id')->unsigned()->index('index_warehouses_output_details_card_product_id');
            $table->integer('unit_id')->unsigned()->index('index_warehouses_output_details_unit_id');
            $table->double('quantity', 10, 0);
            $table->double('price', 10, 0)->default(0);
            $table->boolean('status')->default(true);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->integer('zone_id')->unsigned()->index('index_warehouses_output_details_zone_id');
            $table->integer('user_id')->nullable()->unsigned()->index('index_warehouses_output_details_user_id')->default(null);
            $table->foreign('user_id','forgin_warehouses_output_details_user_id')
                    ->references('id')
                    ->on('backend_users')
                    ->onDelete('set null')->onUpdate('cascade');
            $table->foreign('zone_id', 'forgin_warehouses_output_details_zone_id')
                ->references('id')
                ->on('jaber_warehouses_zones')
                ->onDelete('cascade')->onUpdate('cascade');

            $table->foreign('warehouse_id', 'forgin_warehouses_output_details_warehouse_id')
                ->references('id')
                ->on('jaber_warehouses_warehouses')
                ->onDelete('cascade')->onUpdate('cascade');
            $table->foreign('unit_id', 'forgin_warehouses_output_details_unit_id')
                ->references('id')
                ->on('jaber_warehouses_units')
                ->onDelete('cascade')->onUpdate('cascade');
            $table->foreign('report_output_id', 'forgin_warehouses_output_details_report_output_id')
                ->references('id')
                ->on('jaber_warehouses_report_outputs')
                ->onDelete('cascade')->onUpdate('cascade');
            $table->foreign('card_product_id', 'forgin_warehouses_output_details_card_product_id')
                ->references('id')
                ->on('jaber_warehouses_card_products')
                ->onDelete('cascade')->onUpdate('cascade');
        });
    }

    public function down()
    {
        Schema::dropIfExists('jaber_warehouses_output_details');
    }
}
