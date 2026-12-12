<?php

namespace Jaber\Warehouses\Updates;


use Model;
use Seeder;

class SeedTable extends Seeder
{
    public function run()
    {

        
        Model::unguard();
        // $this->call('Jaber\Warehouses\Updates\Seeders\SeedProductCategoriesTable');
        // $this->call('Jaber\Warehouses\Updates\Seeders\SeedProductsTable');
        // $this->call('Jaber\Warehouses\Updates\Seeders\SeedUnitsTable');
        // $this->call('Jaber\Warehouses\Updates\Seeders\SeedSuppliersTable');
        $this->call('Jaber\Warehouses\Updates\Seeders\SeedWarhousesTable');
        // $this->call('Jaber\Warehouses\Updates\Seeders\SeedZonesTable');
        // $this->call('Jaber\Warehouses\Updates\Seeders\SeedCardProductTable');
        // $this->call('Jaber\Warehouses\Updates\Seeders\SeedReportInputTable');
        $this->call('Jaber\Warehouses\Updates\Seeders\UpdateBackendUserPermision');
        $this->call('Jaber\Warehouses\Updates\Seeders\CreateRuleWarhouses');
        
        




    }
}
