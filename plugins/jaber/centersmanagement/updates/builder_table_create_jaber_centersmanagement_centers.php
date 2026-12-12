<?php namespace Jaber\CentersManagement\Updates;

use Schema;
use Winter\Storm\Database\Updates\Migration;

class BuilderTableCreateJaberCentersManagementCenters extends Migration
{
    public function up()
    {
        Schema::create('jaber_centersmanagement_centers', function($table)
        {
            $table->engine = 'InnoDB';
            $table->increments('id')->unsigned();
            $table->string('name')->unique()->index('index_centersmanagement_centers_name');
            $table->text('code')->unique()->index('index_centersmanagement_centers_code')->nullable();
            $table->string('email')->unique();
            $table->boolean('status')->default(false);
            $table->integer('nest_left')->nullable();
            $table->integer('nest_right')->nullable();
            $table->integer('nest_depth')->nullable();
            $table->string('phone')->nullable();
            $table->string('address')->nullable();
            $table->text('image')->nullable();
            $table->integer('country_id')->nullable()->unsigned();
            $table->integer('state_id')->nullable()->unsigned();
            $table->integer('user_id')->nullable()->unsigned()->index('index_centersmanagement_centers_user_id')->default(null);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->timestamp('deleted_at')->nullable();
            $table->foreign('user_id','forgin_centersmanagement_centers_user_id')
                    ->references('id')
                    ->on('backend_users')
                    ->onDelete('cascade')->onUpdate('cascade');
        });
        

        // add parent_id to table centers
         Schema::table('jaber_centersmanagement_centers', function ($table) {
                $table->integer('parent_id')->nullable()->unsigned()->index('index_centersmanagement_centers_parent_id')->default(null);
                $table->foreign('parent_id','forgin_centersmanagement_centers_parent_id')
                    ->references('id')
                    ->on('jaber_centersmanagement_centers')
                    ->onDelete('cascade')->onUpdate('cascade');
        });

        // add center_id to table backend_users 
        Schema::table('backend_users', function ($table) {
            $table->integer('center_id')->nullable()->unsigned()->index('index_backend_users_center_id')->default(null);
            $table->foreign('center_id','forgin_backend_users_center_id')
                ->references('id')
                ->on('jaber_centersmanagement_centers')
                ->onDelete('cascade')->onUpdate('cascade');
        });
        
    }
    
    public function down()
    {
        Schema::table('backend_users', function ($table) {
            // Drop the foreign key constraint first
            $table->dropForeign('forgin_backend_users_center_id');
            // Optionally, drop the center_id column
            $table->dropColumn('center_id');
        });
        Schema::dropIfExists('jaber_centersmanagement_centers');

      
    }
}
