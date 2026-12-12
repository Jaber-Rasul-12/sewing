<?php

namespace Jaber\Warehouses\Updates\Seeders;

use Jaber\Warehouses\Models\Unit;
use Seeder;

class SeedUnitsTable extends Seeder
{

    public function run()
    {

        print("\t\t\Units\n");



        Unit::insert([
            ['name'=>'gram', 'short_name'=>'G'],
            ['name'=>'milligram', 'short_name'=>'MG'],
            ['name'=>'pound', 'short_name'=>'LB'],
            ['name'=>'ounce', 'short_name'=>'OZ'],
            ['name'=>'liter', 'short_name'=>'L'],
            ['name'=>'milliliter', 'short_name'=>'ML'],
            ['name'=>'gallon', 'short_name'=>'GAL'],
            ['name'=>'inch', 'short_name'=>'IN'],
            ['name'=>'foot', 'short_name'=>'FT'],
            ['name'=>'centimeter', 'short_name'=>'CM'],
            ['name'=>'yard', 'short_name'=>'YD'],
            ['name'=>'mile', 'short_name'=>'MI'],
            ['name'=>'ton', 'short_name'=>'TON'],
            ['name'=>'barrel', 'short_name'=>'BBL'],
            ['name'=>'square meter', 'short_name'=>'SQM'],
            ['name'=>'square foot', 'short_name'=>'SQFT'],
            ['name'=>'cubic meter', 'short_name'=>'CUM'],
            ['name'=>'cubic foot', 'short_name'=>'CUFT'],
            ['name'=>'dozen', 'short_name'=>'DZ'],
            ['name'=>'pair', 'short_name'=>'PR'],
            ['name'=>'set', 'short_name'=>'SET'],
            ['name'=>'pack', 'short_name'=>'PK'],
            ['name'=>'sheet', 'short_name'=>'SHT'],
            ['name'=>'tablet', 'short_name'=>'TAB'],
            ['name'=>'capsule', 'short_name'=>'CAP'],
            ['name'=>'strip', 'short_name'=>'STR'],
            ['name'=>'bottle', 'short_name'=>'BOTT'],
            ['name'=>'vial', 'short_name'=>'VIAL'],
            ['name'=>'bag', 'short_name'=>'BAG'],
            ['name'=>'pallet', 'short_name'=>'PLT'],
            ['name'=>'roll', 'short_name'=>'RL'],
            ['name'=>'spool', 'short_name'=>'SPL'],
            ['name'=>'tube', 'short_name'=>'TUB'],
            ['name' => 'carat', 'short_name' => 'CT'],
            ['name' => 'grain', 'short_name' => 'GR'],
            ['name' => 'megagram', 'short_name' => 'MT'],
            ['name' => 'hectoliter', 'short_name' => 'HL'],
            ['name' => 'deciliter', 'short_name' => 'DL'],
            ['name' => 'centiliter', 'short_name' => 'CL'],
            ['name' => 'pint', 'short_name' => 'PT'],
            ['name' => 'quart', 'short_name' => 'QT'],
            ['name' => 'bar', 'short_name' => 'BAR'],
            ['name' => 'pascal', 'short_name' => 'PA'],
            ['name' => 'atmosphere', 'short_name' => 'ATM'],
            ['name' => 'newton', 'short_name' => 'N'],
            ['name' => 'joule', 'short_name' => 'J'],
            ['name' => 'watt', 'short_name' => 'W'],
            ['name' => 'volt', 'short_name' => 'V'],
            ['name' => 'ampere', 'short_name' => 'A'],
            ['name' => 'hertz', 'short_name' => 'HZ'],
            ['name' => 'kelvin', 'short_name' => 'K'],
            ['name' => 'mole', 'short_name' => 'MOL'],
            ['name' => 'candela', 'short_name' => 'CD'],
        ]);
    }
}
