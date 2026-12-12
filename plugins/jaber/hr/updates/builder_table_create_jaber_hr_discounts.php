<?php namespace Jaber\Hr\Updates;

use Schema;
use Winter\Storm\Database\Updates\Migration;

class BuilderTableCreateJaberHrDiscounts extends Migration
{
    public function up()
    {
        Schema::create('jaber_hr_discounts', function($table)
        {
            $table->engine = 'InnoDB';
            $table->increments('id')->unsigned();
            $table->string('name')->index('hr_discounts_name');
            $table->text('reason')->nullable();
            $table->double('amount', 10, 0);
            $table->text('notes')->nullable();
            $table->integer('center_id')->unsigned()->index('hr_discounts_center_id');
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();

            $table->foreign('center_id')->references('id')->on('jaber_centersmanagement_centers')->onDelete('cascade')->onUpdate('cascade');
            $table->integer('year_id')->unsigned()->index('hr_discounts_year_id');
            $table->integer('month_id')->unsigned()->index('hr_discounts_month_id');
            $table->foreign('year_id')->references('id')->on('jaber_hr_years')->onDelete('cascade')->onUpdate('cascade');
            $table->foreign('month_id')->references('id')->on('jaber_hr_months')->onDelete('cascade')->onUpdate('cascade');
            $table->integer('user_id')->nullable()->unsigned()->index()->default(null);
            $table->foreign('user_id')
                    ->references('id')
                    ->on('backend_users')
                    ->onDelete('set null')->onUpdate('cascade');
        });
    }
    
    public function down()
    {
        Schema::dropIfExists('jaber_hr_discounts');
    }
}
