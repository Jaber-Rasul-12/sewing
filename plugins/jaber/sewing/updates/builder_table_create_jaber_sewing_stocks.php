<?php namespace Jaber\Sewing\Updates;

use Schema;
use Winter\Storm\Database\Updates\Migration;

class BuilderTableCreateJaberSewingStocks extends Migration
{
    public function up()
    {
        Schema::create('jaber_sewing_stocks', function($table)
        {
            $table->engine = 'InnoDB';
            $table->increments('id')->unsigned();
           
            // $table->integer('model_id')->unsigned();
            $table->string('name');
            $table->date('stock_date');
          
            $table->decimal('total' , 15, 2);
            // $table->decimal('unit_price' , 15, 2);
            // $table->decimal('total_price' , 15, 2);
            // $table->decimal('selling_price' , 15, 2);

            

            
            
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();

            $table->foreign('model_id')
                    ->references('id')
                    ->on('jaber_sewing_models')
                    ->onDelete('cascade')->onUpdate('cascade');
        });
    }
    
    public function down()
    {
        Schema::dropIfExists('jaber_sewing_stocks');
    }
}
