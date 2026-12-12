<?php

namespace Jaber\CentersManagement\Classes;

use Exception;
use System\Classes\PluginManager;

class SideMenuCounterService
{
    /**
     * Dynamically handle static method calls to count records.
     * 
     * @param string $method Method name.
     * @param array $args Arguments passed to the method.
     * @return int Count of records.
     * @throws Exception If the method is undefined.
     */
    public static function __callStatic($method, $args)
    {
        // Map method names to their respective models
        $methods = [
            'getCenterMenuCount' => '\Jaber\CentersManagement\Models\Center',
            'getCountryMenuCount' => '\Winter\Location\Models\Country',
            'getWarehouseMenuCount' => '\Jaber\Warehouses\Models\Warehouse',
        ];

        $pluginManager = PluginManager::instance();

        if ($pluginManager->hasPlugin('jaber.warehouses')) {
            $methods += [
                'getProductCategoryMenuCount' => '\Jaber\Warehouses\Models\ProductCategory',
                'getProductMenuCount' => '\Jaber\Warehouses\Models\Product',
                'getUnitMenuCount'=>'\Jaber\Warehouses\Models\Unit',
                'getSupplierMenuCount'=>'\Jaber\Warehouses\Models\Supplier',
                'getZoneMenuCount'=>'\Jaber\Warehouses\Models\Zone',
                'getCardProductMenuCount'=>'\Jaber\Warehouses\Models\CardProduct',
                'getReportInputMenuCount'=>'\Jaber\Warehouses\Models\ReportInput',
                'getReportOutputMenuCount'=>'\Jaber\Warehouses\Models\ReportOutput',
                'getTransfareMenuCount'=>'\Jaber\Warehouses\Models\Transfare',
            ];
        }

        // Check if the method exists in the mapping
        if (!array_key_exists($method, $methods)) {
            throw new Exception("Undefined method: " . $method);
        }

        // Call the count method with the appropriate model
        return self::getMenuCount($methods[$method]);
    }

    /**
     * Get the count of records for the given model.
     * 
     * @param string $modelName Fully qualified model name.
     * @return int Count of records.
     */
    protected static function getMenuCount(string $modelName): int
    {
        // Ensure the model exists and can be used
        if (!class_exists($modelName)) {
            throw new Exception("Model does not exist: " . $modelName);
        }

        return $modelName::count();
    }
}
