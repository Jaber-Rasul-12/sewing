<?php

namespace Jaber\CentersManagement\Updates;

use Jaber\CentersManagement\Models\Center;
use Winter\Storm\Database\Updates\Migration;
use Model;
use Seeder;

class SeedTable extends Seeder
{
    public function run()
    {

        Model::unguard();
        $this->call('Jaber\CentersManagement\Updates\Seeders\SeedLocationTable');
        $this->call('Jaber\CentersManagement\Updates\Seeders\SeedCenterTable');
        $this->call('Jaber\CentersManagement\Updates\Seeders\SeedBackendUserPermision');
        
    }
}
