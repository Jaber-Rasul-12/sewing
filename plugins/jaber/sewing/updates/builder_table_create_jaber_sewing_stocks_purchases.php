<?php namespace Jaber\Sewing\Updates;

use Schema;
use Winter\Storm\Database\Updates\Migration;

class BuilderTableCreateJaberSewingStocksPurchases extends Migration
{
    public function up()
    {
        Schema::create('jaber_sewing_stocks_purchases', function($table)
        {
            $table->engine = 'InnoDB';
            $table->increments('id')->unsigned();
            $table->integer('stock_id')->unsigned();
            $table->integer('material_id')->unsigned();
            $table->integer('unit_id')->unsigned();
            $table->integer('purchase_id')->nullable()->unsigned();

            
            
            $table->decimal('quantity', 20, 2);
            $table->boolean('status');
            $table->decimal('unit_price', 20, 2)->nullable();
            $table->decimal('total', 20, 2)->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->foreign('material_id')
                    ->references('id')
                    ->on('jaber_sewing_materials')
                    ->onDelete('cascade')->onUpdate('cascade');
            $table->foreign('unit_id')
                    ->references('id')
                    ->on('jaber_sewing_units')
                    ->onDelete('cascade')->onUpdate('cascade');
            $table->foreign('stock_id')
                    ->references('id')
                    ->on('jaber_sewing_stocks')
                    ->onDelete('cascade')->onUpdate('cascade');
            $table->foreign('purchase_id')
                    ->references('id')
                    ->on('jaber_sewing_purchases')
                    ->onDelete('cascade')->onUpdate('cascade');
        });
    }
    
    public function down()
    {
        Schema::dropIfExists('jaber_sewing_stocks_purchases');
    }
}
