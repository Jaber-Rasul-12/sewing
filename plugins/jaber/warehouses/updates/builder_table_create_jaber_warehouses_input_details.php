<?php namespace Jaber\Warehouses\Updates;

use Schema;
use Winter\Storm\Database\Updates\Migration;

class BuilderTableCreateJaberWarehousesInputDetails extends Migration
{
    public function up()
    {
        Schema::create('jaber_warehouses_input_details', function($table)
        {
            $table->engine = 'InnoDB';
            $table->increments('id')->unsigned();
            $table->integer('card_product_id')->unsigned()->index('index_warehouses_input_details_card_product_id');
            $table->integer('unit_id')->unsigned()->index('index_warehouses_input_details_unit_id');
            $table->integer('supplier_id')->nullable()->unsigned()->index('index_warehouses_input_details_supplier_id');
            $table->double('quantity', 10, 0);
            $table->boolean('status')->nullable()->default(TRUE);
            $table->double('price', 10, 0)->default(0);
            $table->integer('zone_id')->unsigned()->index('index_warehouses_input_details_zone_id');
            $table->timestamp('created_at')->nullable();
            
            $table->timestamp('updated_at')->nullable();
            $table->integer('warehouse_id')->unsigned()->index('index_warehouses_input_details_warehouse_id');
            $table->integer('report_input_id')->nullable()->unsigned()->index('index_warehouses_input_details_report_input_id');
            $table->integer('user_id')->nullable()->unsigned()->index('index_warehouses_input_details_user_id')->default(NULL);

          
            $table->foreign('user_id','forgin_warehouses_input_details_user_id')
                    ->references('id')
                    ->on('backend_users')
                    ->onDelete('set null')->onUpdate('cascade');
            
            $table->foreign('supplier_id','forgin_warehouses_input_details_supplier_id')
                                    ->references('id')
                                    ->on('jaber_warehouses_suppliers')
                                    ->onDelete('cascade')->onUpdate('cascade');
            $table->foreign('warehouse_id','forgin_warehouses_input_details_warehouse_id')
                                    ->references('id')
                                    ->on('jaber_warehouses_warehouses')
                                    ->onDelete('cascade')->onUpdate('cascade');
                                    
         
         $table->foreign('report_input_id','forgin_warehouses_input_details_report_input_id')
                                    ->references('id')
                                    ->on('jaber_warehouses_report_inputs')
                                    ->onDelete('cascade')->onUpdate('cascade');
                                    
        $table->foreign('card_product_id','forgin_warehouses_input_details_card_product_id')
                                    ->references('id')
                                    ->on('jaber_warehouses_card_products')
                                    ->onDelete('cascade')->onUpdate('cascade');
                                    
        $table->foreign('unit_id','forgin_warehouses_input_details_unit_id')
                                    ->references('id')
                                    ->on('jaber_warehouses_units')
                                    ->onDelete('cascade')->onUpdate('cascade');
                                    
        $table->foreign('zone_id','forgin_warehouses_input_details_zone_id')
                                    ->references('id')
                                    ->on('jaber_warehouses_zones')
                                    ->onDelete('cascade')->onUpdate('cascade');
        });
    }
    
    public function down()
    {
        Schema::dropIfExists('jaber_warehouses_input_details');
    }
}
