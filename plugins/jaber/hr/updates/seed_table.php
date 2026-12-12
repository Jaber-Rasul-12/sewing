<?php

namespace Jaber\Hr\Updates;

use Jaber\CentersManagement\Models\Center;
use Winter\Storm\Database\Updates\Migration;
use Model;
use Seeder;

class SeedTable extends Seeder
{
    public function run()
    {

        Model::unguard();
        $this->call('Jaber\Hr\Updates\Seeders\CreateRuleHr');

        
        
    }
}
