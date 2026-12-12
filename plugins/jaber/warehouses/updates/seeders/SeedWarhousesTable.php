<?php

namespace Jaber\Warehouses\Updates\Seeders;

use Jaber\CentersManagement\Models\Center;
use Jaber\Warehouses\Models\Unit;
use Jaber\Warehouses\Models\Warehouse;
use Seeder;

class SeedWarhousesTable extends Seeder
{

    public function run()
    {

        print("\t\t\Warhouses\n");

       
        $centers = Center::all();

        
        foreach ($centers as $center) {
            Warehouse::insert([
              ['name'=>"warehouse 1-$center->id" , 'level'=>'basic','center_id'=>$center->id , 'code'=>"1-$center->id"],
            //   ['name'=>"warehouse 2-$center->id" , 'level'=>'basic','center_id'=>$center->id, 'code'=>"2-$center->id"],
            //   ['name'=>"warehouse 3-$center->id" , 'level'=>'damaged','center_id'=>$center->id , 'code'=>"3-$center->id"],
            ]);
        }
    }
}
