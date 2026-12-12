<?php

namespace Jaber\Warehouses\Updates\Seeders;

use Jaber\CentersManagement\Models\Center;
use Jaber\Warehouses\Models\Warehouse;
use Jaber\Warehouses\Models\Zone;
use Seeder;

class SeedZonesTable extends Seeder
{

    public function run()
    {

        print("\t\t\Zones\n");
        $warehouses = Warehouse::get();
        
        
        foreach ($warehouses as $warehouse) {
            Zone::insert([['name' => "Building-$warehouse->name", 'description' => 'not des', 'warehouse_id' => $warehouse->id , 'icons'=>'icon-building']]);
            $parent = Zone::where('warehouse_id', $warehouse->id)->first();
            Zone::insert([
                ['name' => "floor2-$warehouse->name", 'description' => 'not des', 'warehouse_id' => $warehouse->id, 'parent_id' => $parent->id , 'icons'=>'icon-house-flood-water'],
                ['name' => "floor3-$warehouse->name", 'description' => 'not des', 'warehouse_id' => $warehouse->id, 'parent_id' => $parent->id , 'icons'=>'icon-house-flood-water'],
                ['name' => "floor4-$warehouse->name", 'description' => 'not des', 'warehouse_id' => $warehouse->id, 'parent_id' => $parent->id , 'icons'=>'icon-house-flood-water'],
            ]);
        }
    }
}
