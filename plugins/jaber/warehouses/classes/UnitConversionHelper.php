<?php

namespace Jaber\Warehouses\Classes;

use Jaber\Warehouses\Models\InputDetail;
use Jaber\Warehouses\Models\OutputDetail;
use Jaber\Warehouses\Models\Unit;

class UnitConversionHelper
{
    /**
     * Calculate unit quantities based on the input record and optional output/transfers.
     *
     * @param InputDetail $record
     * @param bool $withOutput
     * @param bool $withTransfare
     * @return array
     */
    public function calculateUnitQuantities(InputDetail $record, $withOutput = false, $zoneId = null)
    {
        if (!isset($record->card_product->units_card_products)) {
            return [];
        }

        // Get base unit info
        $unit_card_products = $record->card_product->units_card_products;
        $base_unit = $this->findBaseUnit($record, $unit_card_products);

        if (!$base_unit) {
            return [];
        }

        // Get unit levels (one, tow, three)
        $unit_one = $this->getUnitByLevel($unit_card_products, 'one');
        $unit_tow = $this->getUnitByLevel($unit_card_products, 'tow');
        $unit_three = $this->getUnitByLevel($unit_card_products, 'three');

        // Calculate unit quantities based on base unit and unit levels
        $unit_quantities = $this->calculateQuantities($record, $base_unit, $unit_one, $unit_tow, $unit_three);

        // Adjust quantities if withOutput is true
        if ($withOutput) {
            if (is_null($zoneId)) {
                $unit_quantities = $this->adjustWithOutput($record, $unit_quantities, $unit_one, $unit_tow, $unit_three, null);
            } else {
                $unit_quantities = $this->adjustWithOutput($record, $unit_quantities, $unit_one, $unit_tow, $unit_three, $zoneId);
            }
        }

        // Return the formatted unit options

        $qu =  $this->formatUnitOptions($unit_quantities, $unit_one, $unit_tow, $unit_three);




        return $qu;
    }

    private function findBaseUnit($record, $unit_card_products)
    {
        foreach ($unit_card_products as $unit_card_product) {
            if ($record->unit_id == $unit_card_product->unit_id) {
                return $unit_card_product;
            }
        }
        return null;
    }

    /**
     * Retrieve unit details by level from the given units card products.
     *
     * This method fetches the unit information (ID, quantity, name, and short name) 
     * based on the specified level ('one', 'tow', 'three', etc.) from the collection 
     * of unit card products.
     *
     * @param \Illuminate\Database\Eloquent\Collection $unit_card_products The collection of unit card products.
     * @param string $level The level of the unit to retrieve (e.g., 'one', 'tow', 'three').
     * @return array|null Returns an associative array of unit details ('unit_id', 'quantity', 'name', 'short_name') if found, or null if not.
     */
    private function getUnitByLevel($unit_card_products, $level)
    {
        $unit = $unit_card_products->where('level', $level)->first();
        if ($unit) {
            return [
                'unit_id' => $unit->unit_id,
                'quantity' => $unit->quantity,
                'name' => $unit->unit->name,
                'short_name' => $unit->unit->short_name,
                'card_product_id' => $unit->card_product_id,
            ];
        }
        return null;
    }
    /**
     * Calculate quantities based on the base unit and the provided unit levels.
     *
     * This method calculates the quantities for unit levels ('one', 'tow', 'three') 
     * based on the base unit and the corresponding quantities in the record.
     * 
     * @param \Jaber\Warehouses\Models\InputDetail $record The input detail record containing the base unit and quantities.
     * @param array $base_unit An associative array representing the base unit (e.g., 'unit_id', 'quantity').
     * @param array|null $unit_one The details of the first unit level, or null if not applicable.
     * @param array|null $unit_tow The details of the second unit level, or null if not applicable.
     * @param array|null $unit_three The details of the third unit level, or null if not applicable.
     * @return array Returns an associative array of calculated quantities for each unit level ('one', 'tow', 'three').
     */
    private function calculateQuantities($record, $base_unit, $unit_one, $unit_tow, $unit_three)
    {
        $quantities = [
            'one' => null,
            'tow' => null,
            'three' => null
        ];

        switch ($base_unit->level) {
            case 'one':
                $quantities['one'] = (float)$record->quantity;
                if ($unit_tow) {
                    $quantities['tow'] = number_format((float)$quantities['one'] / (float)$unit_tow['quantity'], 2);
                }
                if ($unit_three && $quantities['tow']) {
                    $quantities['three'] = number_format((float)$quantities['tow'] / (float)$unit_three['quantity'], 2);
                }
                break;
            case 'tow':
                $quantities['tow'] = (float)$record->quantity;
                if ($unit_one) {
                    $quantities['one'] = number_format((float)$quantities['tow'] * (float)$unit_tow['quantity'], 2);
                }
                if ($unit_three) {
                    $quantities['three'] = number_format((float)$quantities['tow'] / (float)$unit_three['quantity'], 2);
                }
                break;
            case 'three':
                $quantities['three'] = (float)$record->quantity;
                if ($unit_tow) {
                    $quantities['tow'] = number_format((float)$unit_three['quantity'] * (float)$quantities['three'], 2);
                }
                if ($unit_one) {
                    $quantities['one'] = number_format((float)$unit_tow['quantity'] * (float)$quantities['tow'], 2);
                }
                break;
        }

        return $quantities;
    }

    /**
     * Adjust quantities based on the output details.
     *
     * This method adjusts the calculated quantities for the specified unit levels 
     * ('one', 'tow', 'three') based on the output details associated with the given record.
     * It subtracts the output quantities from the current calculated quantities.
     *
     * @param \Jaber\Warehouses\Models\InputDetail $record The input detail record containing the base unit and quantities.
     * @param array $quantities The calculated quantities for each unit level ('one', 'tow', 'three').
     * @param array|null $unit_one The details of the first unit level, or null if not applicable.
     * @param array|null $unit_tow The details of the second unit level, or null if not applicable.
     * @param array|null $unit_three The details of the third unit level, or null if not applicable.
     * @return array Returns the adjusted quantities after considering the output details.
     */
    private function adjustWithOutput($record, $quantities, $unit_one, $unit_tow, $unit_three, $zone_id = null)
    {
        $output_detail = null;
        if (is_null($zone_id)) {
            $output_details = OutputDetail::where('card_product_id', $record->card_product_id)->get();
        } else {
            $output_details = OutputDetail::where('card_product_id', $record->card_product_id)->where('zone_id', $zone_id)->get();
        }

        foreach ($output_details as $output_detail) {
            if ($output_detail->unit_id == $unit_one['unit_id']) {
                $quantities['one'] -= (float)$output_detail->quantity;
                if ($unit_tow) {
                    $quantities['tow'] = number_format((float)$quantities['one'] / (float)$unit_tow['quantity'], 2);
                }
                if ($unit_three) {
                    $quantities['three'] = number_format((float)$quantities['tow'] / (float)$unit_three['quantity'], 2);
                }
            } elseif ($output_detail->unit_id == $unit_tow['unit_id']) {
                $quantities['tow'] -= (float)$output_detail->quantity;
                if ($unit_one) {
                    $quantities['one'] = number_format((float)$quantities['tow'] * (float)$unit_tow['quantity'], 2);
                }
                if ($unit_three) {
                    $quantities['three'] = number_format((float)$quantities['tow'] / (float)$unit_three['quantity'], 2);
                }
            } elseif ($output_detail->unit_id == $unit_three['unit_id']) {
                $quantities['three'] -= (float)$output_detail->quantity;
                if ($unit_tow) {
                    $quantities['tow'] = number_format((float)$unit_three['quantity'] * (float)$quantities['three'], 2);
                }
                if ($unit_one) {
                    $quantities['one'] = number_format((float)$unit_tow['quantity'] * (float)$quantities['tow'], 2);
                }
            }
        }

        return $quantities;
    }

    /**
     * Format unit options based on calculated quantities and unit details.
     *
     * This method formats the unit options for display, creating an array of unit 
     * names, short names, and formatted quantities for each level ('one', 'tow', 'three') 
     * based on the provided quantities and unit details.
     *
     * @param array $quantities The calculated quantities for each unit level ('one', 'tow', 'three').
     * @param array|null $unit_one The details of the first unit level, or null if not applicable.
     * @param array|null $unit_tow The details of the second unit level, or null if not applicable.
     * @param array|null $unit_three The details of the third unit level, or null if not applicable.
     * @return array Returns an array of formatted unit options including 'name', 'short_name', and 'quantity' for each unit level.
     */
    private function formatUnitOptions($quantities, $unit_one, $unit_tow, $unit_three)
    {
        $unit_option = [];

        if (isset($quantities['one']) && !empty($quantities['one'])) {
            $unit_option[0] = [
                'name' => $unit_one['name'],
                'short_name' => $unit_one['short_name'],
                'quantity' => number_format((float)$quantities['one'], 2)
            ];
        }
        if (isset($quantities['tow']) && !empty($quantities['tow'])) {
            $unit_option[1] = [
                'name' => $unit_tow['name'],
                'short_name' => $unit_tow['short_name'],
                'quantity' => number_format((float)$quantities['tow'], 2)
            ];
        }
        if (isset($quantities['three']) && !empty($quantities['three'])) {
            $unit_option[2] = [
                'name' => $unit_three['name'],
                'short_name' => $unit_three['short_name'],
                'quantity' => number_format((float)$quantities['three'], 2)
            ];
        }

        return $unit_option;
    }

    /**
     * Collect product quantities by card_product and specified unit for a given zone.
     * 
     * @param int $zoneId - The ID of the zone.
     * @param int $unitId - The ID of the unit to filter by.
     * @param int $cardProductId - The ID of the card product to filter by.
     * 
     * @return array $productSums - Summarized quantities for the specified product.
     */

    public function calculateProductSums($zoneId, $unitId, $cardProductId): array
    {

        $productSums = [];


        $inputDetails = InputDetail::where('zone_id', $zoneId)
            ->where('card_product_id', $cardProductId)
            ->get();

        $unitName = Unit::find($unitId)->name;

        $arraycheck = [];
        foreach ($inputDetails as $input_detail) {

            $units = [];

            if (isset($arraycheck[$input_detail->card_product_id][$input_detail->zone_id])) {
                $units = $this->calculateUnitQuantities($input_detail,  false, $zoneId);
            } else {
                $units = $this->calculateUnitQuantities($input_detail,  true, $zoneId);
            }




            foreach ($units as $unit) {
                if (isset($unit['name']) && $unit['name'] == $unitName) {
                    if (!isset($productSums[$zoneId])) {
                        $productSums[$zoneId] = [
                            'zone_id' => $zoneId,
                            'card_product' => $input_detail->card_product,
                            'name' => $unit['name'],
                            'total_quantity' => 0
                        ];
                    }
                    $productSums[$zoneId]['total_quantity'] += (float)$unit['quantity'];
                }
            }
        }


        $finalProductSums = [];
        foreach ($productSums as $zoneData) {
            $fullQualityName = $zoneData['card_product']->getFullQualityNameAttribute();
            $finalProductSums[] = [
                'card_product_id' => $cardProductId,
                'full_name' => $fullQualityName,
                'zone_id' => $zoneData['zone_id'],
                'name' => $zoneData['name'],
                'total_quantity' => $zoneData['total_quantity']
            ];
        }
        return $finalProductSums;
    }




    public function calculateZoneQuantity($warhouse, $zone_id, $unit_name, $card_product_id)
    {
        $productSums = [];
        foreach ($warhouse->input_details as $input_detail) {
            if ($input_detail->zone_id == $zone_id) {

                $cardProductId = $input_detail->card_product->id;
                $units = null;
                if ($cardProductId == $card_product_id) {
                    if (!isset($productSums[$cardProductId])) {
                        $productSums[$cardProductId] = [
                            'card_product' => $input_detail->card_product,
                            'units' => []
                        ];
                        $units = $this->calculateUnitQuantities($input_detail, true, $zone_id);
                    } else {
                        $units = $this->calculateUnitQuantities($input_detail,  false, $zone_id);
                    }
                    foreach ($units as $unit) {
                        if (!isset($productSums[$cardProductId]['units'][$unit['name']])) {
                            $productSums[$cardProductId]['units'][$unit['name']] = [
                                'name' => $unit['name'],
                                'short_name' => $unit['short_name'],
                                'quantity' => 0
                            ];
                        }
                        $productSums[$cardProductId]['units'][$unit['name']]['quantity'] += (float)$unit['quantity'];
                    }
                }
            }
        }
        $units = null;
        foreach ($productSums as $productSum) {
            if (isset($productSum['units'][$unit_name]['quantity'])) {
                $units =  number_format($productSum['units'][$unit_name]['quantity'], 2);
            }
        }
        return $units;
    }
}
