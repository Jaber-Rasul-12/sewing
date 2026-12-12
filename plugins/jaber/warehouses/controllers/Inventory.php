<?php namespace Jaber\Warehouses\Controllers;

use Backend\Classes\Controller;
use Jaber\Warehouses\Models\Warehouse;
use Jaber\Warehouses\Models\Zone;
use Jaber\Warehouses\Classes\UnitConversionHelper;
use BackendAuth;
use BackendMenu;
use Illuminate\Pagination\LengthAwarePaginator;

class Inventory extends Controller
{
    const PER_PAGE = 6;

    public function __construct()
    {
        parent::__construct();
         BackendMenu::setContext('Jaber.Warehouses', 'warehouses', 'dashboards');
        $this->addCss('/plugins/jaber/warehouses/assets/css/inventory.css');
        $this->addJs('/plugins/jaber/warehouses/assets/js/inventory.js');
    }

    /* ============================================================
       الصفحة الرئيسية
       ============================================================ */
    public function index()
    {
        $this->pageTitle = 'لوحة المخزون';

        $warehouses = $this->paginateWarehouses();
        $payload    = $this->buildPayload($warehouses);

        $this->vars = array_merge($this->vars, $payload);
        $this->vars['warehouseOptions'] = $this->warehouseOptions();
    }

    /* ============================================================
       AJAX — تغيير المستودع
       ============================================================ */
    public function onSelectWarehouse()
    {
        $warehouseId = (int) post('warehouse_id') ?: null;
        $current = $warehouseId ? Warehouse::find($warehouseId) : null;

        $warehouses = $current
            ? new LengthAwarePaginator(collect([$current]), 1, 1, 1, ['path' => request()->url()])
            : $this->paginateWarehouses();

        $payload = $this->buildPayload($warehouses);

        return [
            '#inv-summary'  => $this->makePartial('summary',   $payload),
            '#inv-products' => $this->makePartial('warehouse', $payload),
            '#inv-pager'    => $this->makePartial('pagination',$payload),
        ];
    }

    /* ============================================================
       AJAX — الترقيم
       ============================================================ */
    public function onPaginate()
    {
        $page = max(1, (int) post('page', 1));
        $warehouses = $this->paginateWarehouses($page);
        $payload = $this->buildPayload($warehouses);

        return [
            '#inv-products' => $this->makePartial('warehouse',  $payload),
            '#inv-pager'    => $this->makePartial('pagination', $payload),
        ];
    }

    /* ============================================================
       AJAX — الطباعة
       ============================================================ */
public function onPrintView()
{
    $warehouseId = (int) post('warehouse_id') ?: null;
    $current = $warehouseId ? Warehouse::find($warehouseId) : null;

    $warehouses = $current
        ? new LengthAwarePaginator(collect([$current]), 1, 1, 1, ['path' => request()->url()])
        : $this->paginateWarehouses(1, PHP_INT_MAX);

    $payload = $this->buildPayload($warehouses);
    $payload['printedAt'] = now()->format('Y-m-d H:i');
    $payload['printedBy'] = optional(BackendAuth::getUser())->login;

    // ✅ أعِد HTML كنص ليُدرج مباشرة
    return [
        '#inv-print' => $this->makePartial('print_view', $payload),
    ];
}

    /* ============================================================
       Helpers
       ============================================================ */

    protected function paginateWarehouses(int $page = 1, int $perPage = null)
    {
        $perPage = $perPage ?? self::PER_PAGE;

        return Warehouse::with([
                'zones',
                'input_details.card_product.product',
                'input_details.card_product.product_category',
                'input_details.card_product.units_card_products.unit',
            ])
            ->orderBy('name')
            ->paginate($perPage, $page);
    }

    /**
     * يبني كل البيانات + يحسب كميات كل منطقة على حدة.
     */
    protected function buildPayload($warehouses): array
    {
        $summary = ['warehouses' => $warehouses->total(), 'products' => 0, 'units' => 0, 'low' => 0];
        $data = [];

        foreach ($warehouses as $warehouse) {
            /* ------ تجميع بيانات المنتجات لكل مستودع ------ */
            $productsByZone = $this->computeProductsByZone($warehouse);

            foreach ($productsByZone as $zoneData) {
                foreach ($zoneData['products'] as $p) {
                    $summary['products']++;
                    $summary['units'] += count($p['units']);
                    foreach ($p['units'] as $u) {
                        if (!empty($u['is_danger'])) $summary['low']++;
                    }
                }
            }

            $data[] = [
                'warehouse'       => $warehouse,
                'productsByZone'  => $productsByZone,
            ];
        }

        return [
            'warehouses' => $warehouses,
            'data'       => $data,
            'summary'    => $summary,
        ];
    }

    /**
     * يحسب كميات المنتجات داخل كل منطقة على حدة.
     * يعيد مصفوفة: [ zoneId => ['zone' => Zone, 'products' => [...]] ]
     * ويضيف مفتاح 'no_zone' للمنتجات التي لا تنتمي لأي منطقة.
     */
    protected function computeProductsByZone(Warehouse $warehouse): array
    {
        $helper = new UnitConversionHelper();
        $zonesMap = [];

        /* نبدأ بكل مناطق المستودع (حتى الفارغة) */
        foreach ($warehouse->zones as $zone) {
            $zonesMap[$zone->id] = [
                'zone'     => $zone,
                'products' => [],
            ];
        }

        /* تجميع تفاصيل الإدخال حسب المنطقة */
        $grouped = [];
        foreach ($warehouse->input_details as $detail) {
            $zoneId = $detail->zone_id ?: 'no_zone';
            $grouped[$zoneId][] = $detail;
        }

        /* لكل منطقة، نحسب منتجاتها */
        foreach ($grouped as $zoneId => $details) {
            $productSums = [];
            foreach ($details as $detail) {
                $cp = $detail->card_product;
                if (!$cp) continue;
                $id = $cp->id;

                if (!isset($productSums[$id])) {
                    $productSums[$id] = ['card_product' => $cp, 'units' => []];
                    $units = $helper->calculateUnitQuantities($detail, true, null);
                } else {
                    $units = $helper->calculateUnitQuantities($detail, false, null);
                }

                foreach ($units as $unit) {
                    $name = $unit['name'];
                    if (!isset($productSums[$id]['units'][$name])) {
                        $productSums[$id]['units'][$name] = [
                            'name'       => $name,
                            'short_name' => $unit['short_name'],
                            'quantity'   => 0,
                        ];
                    }
                    $productSums[$id]['units'][$name]['quantity'] += (float) $unit['quantity'];
                }
            }

            /* الحد الأدنى */
            foreach ($productSums as &$p) {
                foreach ($p['units'] as &$u) {
                    $u['minimum_risk'] = null;
                    foreach ($p['card_product']->units_card_products as $ucp) {
                        if ($ucp->unit && $ucp->unit->name === $u['name']) {
                            $u['minimum_risk'] = $ucp->minimum_risk;
                        }
                    }
                    $u['is_danger'] = $u['minimum_risk'] !== null
                        && (float) $u['minimum_risk'] > (float) $u['quantity'];
                }
                unset($u);
            }
            unset($p);

            if ($zoneId === 'no_zone') {
                $zonesMap['no_zone'] = [
                    'zone'     => null,
                    'products' => array_values($productSums),
                ];
            } else if (isset($zonesMap[$zoneId])) {
                $zonesMap[$zoneId]['products'] = array_values($productSums);
            }
        }

        return $zonesMap;
    }

    protected function warehouseOptions(): array
    {
        return Warehouse::orderBy('name')->get(['id', 'name', 'level'])
            ->map(fn($w) => ['id' => $w->id, 'name' => $w->name, 'level' => $w->level])
            ->all();
    }
}