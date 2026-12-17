<?php namespace Jaber\Sewing\Updates;

use Schema;
use Winter\Storm\Database\Updates\Migration;

class BuilderTableCreateJaberSewingPrices extends Migration
{
    public function up()
    {
        Schema::create('jaber_sewing_prices', function($table)
        {
            $table->engine = 'InnoDB';
            $table->increments('id')->unsigned();
            $table->integer('stock_id')->unsigned();
            $table->bigInteger('selling_unit_price');
            $table->boolean('status');
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->foreign('stock_id')
                    ->references('id')
                    ->on('jaber_sewing_stocks')
                    ->onDelete('cascade')->onUpdate('cascade');
        });
    }
    
    public function down()
    {
        Schema::dropIfExists('jaber_sewing_prices');
    }
}
