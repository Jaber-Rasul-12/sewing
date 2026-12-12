<?php

namespace Jaber\Hr\Updates;

use Schema;
use Winter\Storm\Database\Updates\Migration;

class BuilderTableCreateJaberHrExperiences extends Migration
{
    public function up()
    {
        Schema::create('jaber_hr_experiences', function ($table) {
            $table->engine = 'InnoDB';
            $table->increments('id')->unsigned();
            $table->string('organization_name');
            $table->integer('employee_id')->unsigned()->index('hr_experiences_employee_id');
            $table->string('designation');
            $table->date('from_date');
            $table->date('to_date');
            $table->string('skill');
            $table->string('responsibility');
            $table->text('notes')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->foreign('employee_id')->references('id')->on('jaber_hr_employees')->onDelete('cascade')->onUpdate('cascade');
        });
    }

    public function down()
    {
        Schema::dropIfExists('jaber_hr_experiences');
    }
}
