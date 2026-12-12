<?php

namespace Jaber\Warehouses\Updates;

use Schema;
use Winter\Storm\Database\Updates\Migration;

class BuilderTableCreateJaberWarehousesTransfares extends Migration
{
    public function up()
    {
        Schema::create('jaber_warehouses_transfares', function ($table) {
            $table->engine = 'InnoDB';
            $table->increments('id')->unsigned();
            $table->integer('from_warehouse_id')->unsigned()->index('index_warehouses_transfares_from_warehouse_id');
            $table->integer('to_warehouse_id')->unsigned()->index('index_warehouses_transfares_to_warehouse_id');
            $table->integer('card_product_id')->unsigned()->index('index_warehouses_transfares_card_product_id');
            $table->uuid('uuid')->nullable();
            $table->double('quantity', 10, 0)->default(0);
            $table->double('price', 10, 0)->default(0);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->integer('report_input_id')->nullable()->unsigned()->index('index_warehouses_transfares_report_input_id');
            $table->integer('report_output_id')->nullable()->unsigned()->index('index_warehouses_transfares_report_output_id');
            $table->integer('from_zone_id')->unsigned()->index('index_warehouses_transfares_from_zone_id');
            $table->integer('to_zone_id')->unsigned()->index('index_warehouses_transfares_to_zone_id');
            $table->integer('user_id')->nullable()->unsigned()->index('index_warehouses_transfares_user_id')->default(null);
            $table->foreign('user_id','forgin_warehouses_transfares_user_id')
                    ->references('id')
                    ->on('backend_users')
                    ->onDelete('set null')->onUpdate('cascade');
            $table->foreign('report_input_id', 'forgin_warehouses_transfares_report_input_id')
                ->references('id')
                ->on('jaber_warehouses_report_inputs')
                ->onDelete('cascade')->onUpdate('cascade');
            $table->foreign('report_output_id', 'forgin_warehouses_transfares_report_output_id')
                ->references('id')
                ->on('jaber_warehouses_report_outputs')
                ->onDelete('cascade')->onUpdate('cascade');
            $table->integer('unit_id')->unsigned()->index('index_warehouses_transfares_unit_id');
            $table->foreign('unit_id', 'forgin_warehouses_transfares_unit_id')
                ->references('id')
                ->on('jaber_warehouses_units')
                ->onDelete('cascade')->onUpdate('cascade');
            $table->foreign('from_warehouse_id', 'forgin_warehouses_transfares_from_warehouse_id')
                ->references('id')
                ->on('jaber_warehouses_warehouses')
                ->onDelete('cascade')->onUpdate('cascade');
            $table->foreign('to_warehouse_id', 'forgin_warehouses_transfares_to_warehouse_id')
                ->references('id')
                ->on('jaber_warehouses_warehouses')
                ->onDelete('cascade')->onUpdate('cascade');
            $table->foreign('card_product_id', 'forgin_warehouses_transfares_card_product_id')
                ->references('id')
                ->on('jaber_warehouses_card_products')
                ->onDelete('cascade')->onUpdate('cascade');

            $table->foreign('from_zone_id', 'forgin_warehouses_transfares_from_zone_id')
                ->references('id')
                ->on('jaber_warehouses_zones')
                ->onDelete('cascade')->onUpdate('cascade');
            $table->foreign('to_zone_id', 'forgin_warehouses_transfares_to_zone_id')
                ->references('id')
                ->on('jaber_warehouses_zones')
                ->onDelete('cascade')->onUpdate('cascade');
        });
    }

    public function down()
    {
        Schema::dropIfExists('jaber_warehouses_transfares');
    }
}
