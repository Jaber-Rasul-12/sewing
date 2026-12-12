<?php

namespace Jaber\Warehouses\Updates\Seeders;

use Jaber\Warehouses\Models\CardProduct;
use Jaber\Warehouses\Models\Product;
use Jaber\Warehouses\Models\ProductCategory;
use Jaber\Warehouses\Models\Unit;
use Jaber\Warehouses\Models\Warehouse;
use Seeder;


class SeedCardProductTable extends Seeder
{

    public function run()
    {

        print("\t\t\tProductCategories\n");

        $warehouses = Warehouse::get();
        $product_category_electronics = ProductCategory::where("name", "Electronics")->first()->id;
        $product_laptop = Product::where('name',"Laptop")->first()->id;
        $product_mobile = Product::where('name',"Mobile")->first()->id;
        $units_id1 = Unit::where('name' , 'carat')->first()->id;
        $units_id2 = Unit::where('name' , 'pair')->first()->id;
        foreach ($warehouses as $warehouse) {
            $warehouse1 =  CardProduct::create(
                ['status' => true, 'level' => $warehouse->level, 'warehouse_id' => $warehouse->id, 'product_category_id' =>  $product_category_electronics, 'product_id'=>$product_laptop],
            );
            $warehouse2 =  CardProduct::create(
                 ['status' => true, 'level' => $warehouse->level, 'warehouse_id' => $warehouse->id, 'product_category_id' =>  $product_category_electronics, 'product_id'=>$product_mobile],  
            );

            $warehouse1->units_card_products()->createMany([
                ['unit_id'=>$units_id1 , 'level'=>'one' , 'quantity'=>1 , 'price'=>1],
                ['unit_id'=>$units_id2 , 'level'=>'tow' , 'quantity'=>2,'price'=>2],
            ]);

            $warehouse2->units_card_products()->createMany([
                ['unit_id'=>$units_id1 , 'level'=>'one' , 'quantity'=>1 , 'price' => 1],
                ['unit_id'=>$units_id2 , 'level'=>'tow' , 'quantity'=>2, 'price' => 2],
            ]);
        }
        


    }
}
