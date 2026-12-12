<?php

namespace Jaber\CentersManagement\Updates\Seeders;

use Seeder;
use Jaber\CentersManagement\Models\Center;
use Winter\Location\Models\Country;

class SeedLocationTable extends Seeder
{

    public function run()
    {

        print("\t\t\tCountry Northeastern Syria\n");

        

         Country::insert([
            ['is_enabled' => 1, 'code' => 'SY', 'name' => 'سوريا']
        ]);
        $NES = Country::whereCode('SY')->first();
        print("\t\t\tCity Syria\n");
        $NES->states()->createMany([
            ['name' => 'القامشلي', 'code' => 'QSH'],
        ]);
    }
}
