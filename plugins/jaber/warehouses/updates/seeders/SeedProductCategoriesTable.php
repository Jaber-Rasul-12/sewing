<?php

namespace Jaber\Warehouses\Updates\Seeders;

use Jaber\Warehouses\Models\ProductCategory;
use Seeder;


class SeedProductCategoriesTable extends Seeder
{

    public function run()
    {

        print("\t\t\tProductCategories\n");


        ProductCategory::insert([
            ["name" => "Electronics"],
            ["name" => "Mechanics"],
            ["name" => "Kitchen Items"],
            ["name" => "General Tools"],
            ["name" => "Furniture"],
            ["name" => "Clothing"],
            ["name" => "Office Supplies"],
            ["name" => "Sports Equipment"],
            ["name" => "Health & Beauty"],
            ["name" => "Books & Stationery"],
            ["name" => "Automotive"],
            ["name" => "Home Appliances"],
            ["name" => "Toys & Games"],
            ["name" => "Garden & Outdoors"],
            ["name" => "Pet Supplies"],
            ["name" => "Music Instruments"],
            ["name" => "Jewelry & Accessories"],
            ["name" => "Footwear"],
            ["name" => "Bags & Luggage"],
            ["name" => "Baby & Kids"],
            ["name" => "Groceries"],
        ]);
    }
}
