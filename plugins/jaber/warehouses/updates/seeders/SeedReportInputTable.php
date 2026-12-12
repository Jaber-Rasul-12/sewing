<?php

namespace Jaber\Warehouses\Updates\Seeders;

use Jaber\Warehouses\Models\CardProduct;
use Jaber\Warehouses\Models\Product;
use Jaber\Warehouses\Models\ProductCategory;
use Jaber\Warehouses\Models\ReportInput;
use Jaber\Warehouses\Models\Unit;
use Jaber\Warehouses\Models\UnitsCardProduct;
use Jaber\Warehouses\Models\Warehouse;
use Jaber\Warehouses\Models\Zone;
use Seeder;


class SeedReportInputTable extends Seeder
{

    public function run()
    {

        print("\t\t\Report Input\n");
        $warehouses = Warehouse::get();
        foreach ($warehouses as $warehouse) {
            $report_input1 = ReportInput::create(['name' => "$warehouse->name $warehouse->id" , "status"=>true , 'level'=>$warehouse->level, 'warehouse_id'=>$warehouse->id]);
        print("\t\t\Report Input1\n");
            
            $zone_id = Zone::where('warehouse_id' , $warehouse->id)->get()->first()->id;
            $card_products = CardProduct::where('warehouse_id' , $warehouse->id)->get();
            foreach ($card_products as $card_product) {
                $unit_id = UnitsCardProduct::where('card_product_id' , $card_product->id)->get()->first()->unit_id;
        print("\t\t\Report Input2\n");
                
                $report_input1->input_details()->createMany([
                    ['warehouse_id'=>$warehouse->id , "status"=>true,  'zone_id' => $zone_id , 'card_product_id'=>$card_product->id , 'unit_id'=>$unit_id, 'quantity'=>22 , 'supplier_id'=>1],
                ]);
        print("\t\t\Report Input3\n");

            }   
        }
    }
}
