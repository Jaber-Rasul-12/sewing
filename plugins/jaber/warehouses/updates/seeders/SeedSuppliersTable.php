<?php

namespace Jaber\Warehouses\Updates\Seeders;

use Jaber\Warehouses\Models\Supplier;
use Jaber\Warehouses\Models\Unit;
use Seeder;

class SeedSuppliersTable extends Seeder
{

    public function run()
    {

        print("\t\t\Suppliers\n");



        Supplier::insert([
            ['name'=>'Jaber Rasul','phone'=>'0934240928','email'=>'jaber@gmail.com','country_id'=>1,'state_id'=>1],
            ['name'=>'Ahmad','phone'=>'0934240234','email'=>'ahmad@gmail.com','country_id'=>1,'state_id'=>1],
            ['name'=>'Mohammad','phone'=>'0934240444','email'=>'mohammad@gmail.com','country_id'=>1,'state_id'=>1],
            ['name'=>'Rasul','phone'=>'0934240555','email'=>'rasul@gmail.com','country_id'=>1,'state_id'=>1],
            ['name'=>'Roni','phone'=>'0934240956','email'=>'roni@gmail.com','country_id'=>1,'state_id'=>1],
        ]);
    }
}
