<?php namespace Jaber\Sewing\Updates;

use Schema;
use Winter\Storm\Database\Updates\Migration;

class BuilderTableCreateJaberSewingPaids extends Migration
{
    public function up()
    {
        Schema::create('jaber_sewing_paids', function($table)
        {
            $table->engine = 'InnoDB';
            $table->increments('id')->unsigned();
            $table->decimal('amount', 15, 2);
            $table->integer('order_id')->unsigned();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();

            // $table->foreign('order_id')
            //         ->references('id')
            //         ->on('jaber_sewing_orders')
            //         ->onDelete('cascade')->onUpdate('cascade');
        });
    }
    
    public function down()
    {
        Schema::dropIfExists('jaber_sewing_paids');
    }
}
