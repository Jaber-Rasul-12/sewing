<?php namespace Jaber\Warehouses\Updates;

use Schema;
use Winter\Storm\Database\Updates\Migration;

class BuilderTableCreateJaberWarehousesReportInputs extends Migration
{
    public function up()
    {
        Schema::create('jaber_warehouses_report_inputs', function($table)
        {
            $table->engine = 'InnoDB';
            $table->increments('id')->unsigned();
            $table->string('name')->index('index_warehouses_report_inputs_name');
            $table->uuid('uuid')->nullable();
            $table->enum('level', ['damaged', 'basic'])->default('basic');
            $table->timestamp('created_at')->nullable();
            $table->boolean('status')->default(true);
            $table->timestamp('updated_at')->nullable();
            $table->integer('warehouse_id')->index('index_warehouses_report_inputs_warehouse_id')->unsigned();
            $table->integer('user_id')->nullable()->unsigned()->index('index_warehouses_report_inputs_user_id')->default(null);
            $table->foreign('user_id','forgin_warehouses_report_inputs_user_id')
                    ->references('id')
                    ->on('backend_users')
                    ->onDelete('set null')->onUpdate('cascade');
            $table->foreign('warehouse_id','forgin_warehouses_report_inputs_warehouse_id')
                                ->references('id')
                                ->on('jaber_warehouses_warehouses')
                                ->onDelete('cascade')->onUpdate('cascade');
        });
    }
    
    public function down()
    {
        Schema::dropIfExists('jaber_warehouses_report_inputs');
    }
}
