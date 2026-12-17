<?php namespace Jaber\Sewing\Updates;

use Schema;
use Winter\Storm\Database\Updates\Migration;

class BuilderTableCreateJaberSewingModelItems extends Migration
{
    public function up()
    {
        Schema::create('jaber_sewing_model_items', function($table)
        {
            $table->engine = 'InnoDB';
            $table->increments('id')->unsigned();
            $table->integer('model_id')->unsigned();
            $table->integer('material_id')->unsigned();
            $table->integer('unit_id')->unsigned()->nullable();
            $table->decimal('quantity', 15, 2);
            // $table->decimal('unit_price', 15, 2);
            $table->decimal('total', 15, 2);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->foreign('model_id')
                    ->references('id')
                    ->on('jaber_sewing_models')
                    ->onDelete('cascade')->onUpdate('cascade');
            $table->foreign('material_id')
                    ->references('id')
                    ->on('jaber_sewing_materials')
                    ->onDelete('cascade')->onUpdate('cascade');
            $table->foreign('unit_id')
                    ->references('id')
                    ->on('jaber_sewing_units')
                    ->onDelete('cascade')->onUpdate('cascade');

        });
    }
    
    public function down()
    {
        Schema::dropIfExists('jaber_sewing_model_items');
    }
}
