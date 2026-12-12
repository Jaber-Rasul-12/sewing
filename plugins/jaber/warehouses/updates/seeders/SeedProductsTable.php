<?php

namespace Jaber\Warehouses\Updates\Seeders;

use Jaber\Warehouses\Models\Product;
use Jaber\Warehouses\Models\ProductCategory;
use Seeder;

class SeedProductsTable extends Seeder
{

    public function run()
    {


        print("\t\t\tProducts\n");

        // Fetch the product category IDs
        $product_category_electronics = ProductCategory::where("name", "Electronics")->first()->id;
        $product_category_mechanics = ProductCategory::where("name", "Mechanics")->first()->id;
        $product_category_kitchen_items = ProductCategory::where("name", "Kitchen Items")->first()->id;
        $product_category_general_tools = ProductCategory::where("name", "General Tools")->first()->id;
        $product_category_furniture = ProductCategory::where("name", "Furniture")->first()->id;
        $product_category_clothing = ProductCategory::where("name", "Clothing")->first()->id;
        $product_category_sports = ProductCategory::where("name", "Sports Equipment")->first()->id;
        $product_category_home_appliances = ProductCategory::where("name", "Home Appliances")->first()->id;

        // Insert products linked to the respective categories
        Product::insert([
            // Electronics
            ['name' => 'Laptop', 'product_category_id' => $product_category_electronics],
            ['name' => 'Mobile', 'product_category_id' => $product_category_electronics],
            ['name' => 'Smart Watch', 'product_category_id' => $product_category_electronics],
            ['name' => 'Television', 'product_category_id' => $product_category_electronics],

            // Mechanics
            ['name' => 'Car', 'product_category_id' => $product_category_mechanics],
            ['name' => 'Bus', 'product_category_id' => $product_category_mechanics],
            ['name' => 'Motorcycle', 'product_category_id' => $product_category_mechanics],
            ['name' => 'Engine Oil', 'product_category_id' => $product_category_mechanics],

            // Kitchen Items
            ['name' => 'Cup', 'product_category_id' => $product_category_kitchen_items],
            ['name' => 'Big Cup', 'product_category_id' => $product_category_kitchen_items],
            ['name' => 'Frying Pan', 'product_category_id' => $product_category_kitchen_items],
            ['name' => 'Knife Set', 'product_category_id' => $product_category_kitchen_items],

            // General Tools
            ['name' => 'Screwdriver', 'product_category_id' => $product_category_general_tools],
            ['name' => 'Hammer', 'product_category_id' => $product_category_general_tools],
            ['name' => 'Wrench', 'product_category_id' => $product_category_general_tools],
            ['name' => 'Measuring Tape', 'product_category_id' => $product_category_general_tools],

            // Furniture
            ['name' => 'Sofa', 'product_category_id' => $product_category_furniture],
            ['name' => 'Dining Table', 'product_category_id' => $product_category_furniture],
            ['name' => 'Chair', 'product_category_id' => $product_category_furniture],
            ['name' => 'Bed', 'product_category_id' => $product_category_furniture],

            // Clothing
            ['name' => 'T-shirt', 'product_category_id' => $product_category_clothing],
            ['name' => 'Jeans', 'product_category_id' => $product_category_clothing],
            ['name' => 'Jacket', 'product_category_id' => $product_category_clothing],
            ['name' => 'Sneakers', 'product_category_id' => $product_category_clothing],

            // Sports Equipment
            ['name' => 'Basketball', 'product_category_id' => $product_category_sports],
            ['name' => 'Football', 'product_category_id' => $product_category_sports],
            ['name' => 'Tennis Racket', 'product_category_id' => $product_category_sports],
            ['name' => 'Dumbbells', 'product_category_id' => $product_category_sports],

            // Home Appliances
            ['name' => 'Refrigerator', 'product_category_id' => $product_category_home_appliances],
            ['name' => 'Washing Machine', 'product_category_id' => $product_category_home_appliances],
            ['name' => 'Microwave Oven', 'product_category_id' => $product_category_home_appliances],
            ['name' => 'Air Conditioner', 'product_category_id' => $product_category_home_appliances],
        ]);
    }
}
