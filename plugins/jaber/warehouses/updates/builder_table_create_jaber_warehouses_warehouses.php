<?php

namespace Jaber\Warehouses\Updates;

use Schema;
use Winter\Storm\Database\Updates\Migration;

class BuilderTableCreatejaberWarehousesWarehouses extends Migration
{
    public function up()
    {
        Schema::create('jaber_warehouses_warehouses', function ($table) {
            $table->engine = 'InnoDB';
            $table->increments('id')->unsigned();
            $table->string('name')->index('index_warehouses_warehouses_name');
            $table->text('address')->nullable();
            $table->text('phone')->nullable();
            $table->boolean('status')->default(false);
            $table->enum('level', ['damaged', 'basic'])->default('basic');
            $table->string('code')->unique()->nullable();
            $table->integer('center_id')->unsigned()->index('index_warehouses_warehouses_center_id');
            $table->unique(['name', 'center_id']);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->foreign('center_id', 'forgin_warehouses_warehouses_center_id')
                ->references('id')
                ->on('jaber_centersmanagement_centers')
                ->onDelete('cascade')->onUpdate('cascade');
        });

        // add center_id to table backend_users 
        Schema::table('backend_users', function ($table) {
            $table->integer('warehouse_id')->nullable()->unsigned()->index('index_backend_users_warehouse_id')->default(null);
            $table->foreign('warehouse_id', 'forgin_backend_users_warehouse_id')
                ->references('id')
                ->on('jaber_warehouses_warehouses')
                ->onDelete('cascade')->onUpdate('cascade');
        });
    }

    public function down()
    {
        if (Schema::hasTable('backend_users')) {
            Schema::table('backend_users', function ($table) {
                $table->dropForeign('forgin_backend_users_warehouse_id');
                $table->dropColumn('warehouse_id');
            });
        }

        Schema::dropIfExists('jaber_warehouses_warehouses');
    }
}
