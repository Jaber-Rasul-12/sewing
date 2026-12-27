<?php

namespace Jaber\Sewing\Http;

use Illuminate\Routing\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Carbon\Carbon;
use Jaber\Sewing\Models\Order;
use Jaber\Sewing\Models\Purchase;
use Jaber\Sewing\Models\Expense;
use Jaber\Sewing\Models\Paid;
use Jaber\Sewing\Models\Customer;
use Jaber\Sewing\Models\Stock;
use Jaber\Sewing\Models\SewingModel;

class SewingReportApiController extends Controller
{
    /**
     * API Key ثابت خاص بتقرير الخياطة
     */
    protected $apiKey = 'jaber_jindar_12122121';

    /**
     * التحقق من API Key
     */
    private function validateApiKey(Request $request)
    {
        $apiKey = $request->header('X-API-Key') ?? $request->query('api_key');

        if (!$apiKey) {
            return response()->json([
                'success' => false,
                'message' => 'API key is required. Please provide X-API-Key header or api_key parameter.'
            ], 401);
        }

        if ($apiKey !== $this->apiKey) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid API key.'
            ], 401);
        }

        return null;
    }

    /**
     * التقرير الرئيسي للخياطة
     * GET /api/sewing-report?type=monthly&month=2026-01
     * GET /api/sewing-report?type=yearly&year=2026
     * GET /api/sewing-report?type=daily&date=2026-01-15
     * GET /api/sewing-report?type=custom&start_date=...&end_date=...
     * + اختياري: customer_id
     */
    public function report(Request $request)
    {
        $authCheck = $this->validateApiKey($request);
        if ($authCheck) {
            return $authCheck;
        }

        try {
            $validator = Validator::make($request->all(), [
                'type'        => 'nullable|in:all,daily,monthly,yearly,custom',
                'month'       => 'nullable|regex:/^\d{4}-\d{2}$/',
                'year'        => 'nullable|digits:4',
                'date'        => 'nullable|date_format:Y-m-d',
                'start_date'  => 'nullable|date_format:Y-m-d',
                'end_date'    => 'nullable|date_format:Y-m-d',
                'customer_id' => 'nullable|integer',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'errors'  => $validator->errors()
                ], 422);
            }

            $type       = $request->query('type', 'all');
            $customerId = $request->query('customer_id');

            [$start, $end] = $this->resolvePeriod($type, $request);

            // ----- Orders -----
            $ordersQuery = Order::with(['customer', 'paids']);
            if ($type !== 'all') {
                $ordersQuery->whereBetween('created_at', [$start, $end]);
            }

            if ($customerId) {
                $ordersQuery->where('customer_id', $customerId);
            }

            $orders = $ordersQuery->orderBy('created_at', 'desc')->get();

            // Prefetch models
            $orderStockIds = $orders->pluck('stock_id')->filter()->unique()->values();
            $orderStocks = $orderStockIds->isEmpty()
                ? collect()
                : Stock::whereIn('id', $orderStockIds)->get()->keyBy('id');

            $orderModelIds = $orderStocks->pluck('model_id')->filter()->unique()->values();
            $orderSewingModels = $orderModelIds->isEmpty()
                ? collect()
                : SewingModel::whereIn('id', $orderModelIds)->get()->keyBy('id');

            // ----- Purchases -----
            $purchasesQuery = Purchase::with(['material', 'supplier', 'unit']);
            if ($type !== 'all') {
                $purchasesQuery->whereBetween('purchase_date', [$start->toDateString(), $end->toDateString()]);
            }
            $purchases = $purchasesQuery->orderBy('purchase_date', 'desc')->get();

            // ----- Expenses -----
            $expensesQuery = Expense::with(['type_expense']);
            if ($type !== 'all') {
                $expensesQuery->whereBetween('expense_date', [$start->toDateString(), $end->toDateString()]);
            }
            $expenses = $expensesQuery->orderBy('expense_date', 'desc')->get();

            // ----- Payroll -----
            $salariesData = $this->getPayrollData($type, $request);

            // ----- Raw Materials -----
            $stockData = $this->getStockData();

            // ----- Finished Goods -----
            $finishedData = $this->getFinishedGoodsData();

            // ----- Cash on Hand NOW (all-time) -----
            $cashOnHand = $this->getCashOnHandNow();

            // ----- Cash receipts in period -----
            $paidsInPeriodQuery = Paid::with(['order.customer']);
            if ($type !== 'all') {
                $paidsInPeriodQuery->whereBetween('created_at', [$start, $end]);
            }

            if ($customerId) {
                $paidsInPeriodQuery->whereHas('order', function ($q) use ($customerId) {
                    $q->where('customer_id', $customerId);
                });
            }

            $paidsInPeriod = $paidsInPeriodQuery->orderBy('created_at', 'desc')->get();

            $totalCashInPeriod = 0;
            $cashReceiptsDetails = [];

            foreach ($paidsInPeriod as $p) {
                $amount = (float) $p->amount;
                $totalCashInPeriod += $amount;

                $paidDate = '—';
                if ($p->created_at) {
                    try {
                        $paidDate = ($p->created_at instanceof Carbon
                            ? $p->created_at
                            : Carbon::parse($p->created_at))->format('Y-m-d');
                    } catch (\Throwable $e) { $paidDate = '—'; }
                }

                $cashReceiptsDetails[] = [
                    'order_id'   => $p->order_id,
                    'order_name' => $p->order_id ? ('#'.$p->order_id) : '—',
                    'customer'   => $p->order->customer->name ?? '—',
                    'amount'     => number_format($amount, 2),
                    'date'       => $paidDate,
                ];
            }

            // ----- Outstanding debt (all-time) -----
            $allOrdersQuery = Order::with(['paids']);
            if ($customerId) {
                $allOrdersQuery->where('customer_id', $customerId);
            }
            $allOrders = $allOrdersQuery->get();

            $totalOutstandingDebt = 0;
            $ordersWithDebtCount  = 0;

            foreach ($allOrders as $o) {
                $paid = (float) $o->paids->sum('amount');
                $rem  = max(0, (float) $o->selling_price - $paid);
                if ($rem > 0) {
                    $totalOutstandingDebt += $rem;
                    $ordersWithDebtCount++;
                }
            }

            // ----- Financial Projections (all-time) -----
            $projOrderRows = DB::table('jaber_sewing_orders as o')
                ->leftJoin('jaber_sewing_paids as p', 'p.order_id', '=', 'o.id')
                ->select(
                    'o.selling_price',
                    'o.total_price',
                    DB::raw('COALESCE(SUM(p.amount), 0) as total_paid')
                )
                ->groupBy('o.id', 'o.selling_price', 'o.total_price')
                ->get();

            $projTotalInvoiced = 0;
            $projTotalCOGS     = 0;
            $projTotalPaid     = 0;
            $projTotalDebt     = 0;

            foreach ($projOrderRows as $row) {
                $selling = (float) $row->selling_price;
                $cost    = (float) $row->total_price;
                $paid    = (float) $row->total_paid;

                $projTotalInvoiced += $selling;
                $projTotalCOGS     += $cost;
                $projTotalPaid     += $paid;
                $projTotalDebt     += max(0, $selling - $paid);
            }

            // المصاريف والرواتب المتراكمة على مستوى المشروع بالكامل
            $projTotalSalaries = (float) ($cashOnHand['salaries_out'] ?? 0);
            $projTotalExpenses = (float) ($cashOnHand['expenses_out'] ?? 0);

            // الربح المحقق من المبيعات الحالية بعد خصم المصاريف والرواتب
            $projBookedProfit = $projTotalInvoiced
                - $projTotalCOGS
                - $projTotalExpenses
                - $projTotalSalaries;

            // قيمة وتكلفة البضاعة الجاهزة التي لم تُبع بعد
            $projRemainingSelling = (float) $finishedData['total_remaining_selling_value'];
            $projRemainingCost    = (float) $finishedData['total_remaining_cost_value'];
            $projPotentialProfit  = $projRemainingSelling - $projRemainingCost;

            // إجمالي الإيرادات المتوقعة بعد بيع كل المخزون وتحصيل جميع الفواتير
            $projCashAfterCollection = $projTotalPaid + $projTotalDebt;
            $projGrandTotalRevenue   = $projTotalInvoiced + $projRemainingSelling;

            // إجمالي التكاليف: تكلفة المبيعات + تكلفة المخزون المتبقي + المصاريف + الرواتب
            $projGrandTotalCOGS = $projTotalCOGS
                + $projRemainingCost
                + $projTotalExpenses
                + $projTotalSalaries;

            // الربح النهائي المتوقع قبل وبعد حصة رئيس الورشة (25%)
            $projGrandTotalProfit = $projGrandTotalRevenue - $projGrandTotalCOGS;
            $projManagerShareGrandProfit = $projGrandTotalProfit * 0.25;
            $projGrandProfitAfterManager = $projGrandTotalProfit * 0.75;

            $projExpectedCash = $projCashAfterCollection + $projRemainingSelling;

            // ----- Orders aggregation (period) -----
            $totalSales     = 0;
            $totalCosts     = 0;
            $totalPaids     = 0;
            $totalRemaining = 0;

            $ordersDetails = [];
            $paidsDetails  = [];

            foreach ($orders as $order) {
                $sellingPrice = (float) ($order->selling_price ?? 0);
                $costPrice    = (float) ($order->total_price   ?? 0);

                $totalSales += $sellingPrice;
                $totalCosts += $costPrice;

                $orderPaid = 0;
                foreach ($order->paids as $paid) {
                    $orderPaid  += (float) $paid->amount;
                    $totalPaids += (float) $paid->amount;

                    $paidDate = '—';
                    if ($paid->created_at) {
                        try {
                            $paidDate = ($paid->created_at instanceof Carbon
                                ? $paid->created_at
                                : Carbon::parse($paid->created_at))->format('Y-m-d');
                        } catch (\Throwable $e) { $paidDate = '—'; }
                    }

                    $paidsDetails[] = [
                        'order_id'   => $order->id,
                        'order_name' => '#'.$order->id,
                        'customer'   => $order->customer->name ?? '—',
                        'amount'     => number_format((float) $paid->amount, 2),
                        'date'       => $paidDate,
                    ];
                }

                $remaining = max(0, $sellingPrice - $orderPaid);
                $totalRemaining += $remaining;

                $orderDate = '—';
                if ($order->created_at) {
                    try {
                        $orderDate = ($order->created_at instanceof Carbon
                            ? $order->created_at
                            : Carbon::parse($order->created_at))->format('Y-m-d');
                    } catch (\Throwable $e) { $orderDate = '—'; }
                }

                $orderStock  = $orderStocks[$order->stock_id] ?? null;
                $sewingModel = ($orderStock && $orderStock->model_id)
                    ? ($orderSewingModels[$orderStock->model_id] ?? null)
                    : null;
                $modelName = $sewingModel ? $sewingModel->name : '—';

                $ordersDetails[] = [
                    'id'            => $order->id,
                    'name'          => '#'.$order->id,
                    'customer'      => $order->customer->name ?? '—',
                    'model'         => $modelName,
                    'quantity'      => $order->total ?? 0,
                    'selling_price' => number_format($sellingPrice, 2),
                    'cost_price'    => number_format($costPrice, 2),
                    'total_paid'    => number_format($orderPaid, 2),
                    'remaining'     => number_format($remaining, 2),
                    'date'          => $orderDate,
                ];
            }

            // ----- Purchases -----
            $purchasesDetails = [];
            $totalPurchases   = 0;

            foreach ($purchases as $p) {
                $totalPurchases += (float) $p->total_price;

                $purchaseDate = '—';
                if ($p->purchase_date) {
                    try {
                        $purchaseDate = ($p->purchase_date instanceof Carbon
                            ? $p->purchase_date
                            : Carbon::parse($p->purchase_date))->format('Y-m-d');
                    } catch (\Throwable $e) { $purchaseDate = (string) $p->purchase_date; }
                }

                $purchasesDetails[] = [
                    'id'          => $p->id,
                    'material'    => $p->material->name ?? '—',
                    'supplier'    => $p->supplier->name ?? '—',
                    'unit'        => $p->unit->name     ?? '—',
                    'quantity'    => $p->quantity,
                    'unit_price'  => number_format((float) $p->unit_price, 2),
                    'total_price' => number_format((float) $p->total_price, 2),
                    'date'        => $purchaseDate,
                ];
            }

            // ----- Expenses -----
            $expensesDetails = [];
            $totalExpenses   = 0;

            foreach ($expenses as $e) {
                $totalExpenses += (float) $e->amount;

                $expenseDate = '—';
                if ($e->expense_date) {
                    try {
                        $expenseDate = ($e->expense_date instanceof Carbon
                            ? $e->expense_date
                            : Carbon::parse($e->expense_date))->format('Y-m-d');
                    } catch (\Throwable $ex) { $expenseDate = (string) $e->expense_date; }
                }

                $expensesDetails[] = [
                    'id'     => $e->id,
                    'type'   => $e->type_expense->name ?? '—',
                    'amount' => number_format((float) $e->amount, 2),
                    'date'   => $expenseDate,
                    'notes'  => $e->notes ?? '',
                ];
            }

            // ----- Salaries -----
            $totalSalaries = $salariesData['total'];
            $salariesList  = $salariesData['rows'];

            // ----- Cash Flow (period) -----
            $totalCashOut = $totalPurchases + $totalExpenses + $totalSalaries;
            $netCashFlow  = $totalCashInPeriod - $totalCashOut;

            // ----- Profit (period) -----
            $grossProfit  = $totalSales - $totalCosts;
            $netProfit    = $grossProfit - $totalExpenses - $totalSalaries;
            $profitMargin = $totalSales > 0 ? ($netProfit / $totalSales) * 100 : 0;

            $chart = $this->buildChart($orders, $purchases, $expenses, $start, $end);

            return response()->json([
                'success' => true,
                'data' => [
                    'period' => [
                        'type'  => $type,
                        'start' => $start->toDateString(),
                        'end'   => $end->toDateString(),
                    ],
                    'summary' => [
                        // النقد في الورشة
                        'cash_on_hand_now'    => number_format($cashOnHand['cash_on_hand'], 2),
                        'cash_in_all_time'    => number_format($cashOnHand['cash_in'], 2),
                        'cash_out_all_time'   => number_format($cashOnHand['cash_out'], 2),
                        'cash_out_purchases'  => number_format($cashOnHand['purchases_out'], 2),
                        'cash_out_expenses'   => number_format($cashOnHand['expenses_out'], 2),
                        'cash_out_salaries'   => number_format($cashOnHand['salaries_out'], 2),

                        // المبيعات
                        'total_sales'       => number_format($totalSales, 2),
                        'total_costs'       => number_format($totalCosts, 2),
                        'total_paids'       => number_format($totalPaids, 2),
                        'total_remaining'   => number_format($totalRemaining, 2),

                        // المصروفات
                        'total_purchases'   => number_format($totalPurchases, 2),
                        'total_expenses'    => number_format($totalExpenses, 2),
                        'total_salaries'    => number_format($totalSalaries, 2),

                        // النقدية
                        'total_cash_in_period'   => number_format($totalCashInPeriod, 2),
                        'total_cash_out'         => number_format($totalCashOut, 2),
                        'net_cash_flow'          => number_format($netCashFlow, 2),
                        'total_outstanding_debt' => number_format($totalOutstandingDebt, 2),
                        'orders_with_debt_count' => $ordersWithDebtCount,

                        // المواد الخام
                        'total_stock_value' => number_format($stockData['total_value'], 2),
                        'stock_count'       => $stockData['count'],

                        // البضاعة الجاهزة
                        'finished_produced_qty'            => number_format($finishedData['total_produced_qty'], 0),
                        'finished_sold_qty'                => number_format($finishedData['total_sold_qty'], 0),
                        'finished_remaining_qty'           => number_format($finishedData['total_remaining_qty'], 0),
                        'finished_remaining_selling_value' => number_format($finishedData['total_remaining_selling_value'], 2),
                        'finished_remaining_cost_value'    => number_format($finishedData['total_remaining_cost_value'], 2),

                        // الربح
                        'gross_profit'      => number_format($grossProfit, 2),
                        'net_profit'        => number_format($netProfit, 2),
                        'profit_margin'     => number_format($profitMargin, 1),

                        // حصة رئيس الورشة 25%
                        'manager_share_net_profit'   => number_format($netProfit * 0.25, 2),
                        'net_profit_after_manager'   => number_format($netProfit * 0.75, 2),
                        'manager_share_grand_profit' => number_format($projGrandTotalProfit * 0.25, 2),
                        'grand_profit_after_manager' => number_format($projGrandTotalProfit * 0.75, 2),

                        // التوقعات المالية
                        'proj_total_salaries'        => number_format($projTotalSalaries, 2),
                        'proj_total_expenses'        => number_format($projTotalExpenses, 2),
                        'proj_total_invoiced'        => number_format($projTotalInvoiced, 2),
                        'proj_total_cogs'            => number_format($projTotalCOGS, 2),
                        'proj_total_paid'            => number_format($projTotalPaid, 2),
                        'proj_total_debt'            => number_format($projTotalDebt, 2),
                        'proj_booked_profit'         => number_format($projBookedProfit, 2),
                        'proj_remaining_selling'     => number_format($projRemainingSelling, 2),
                        'proj_remaining_cost'        => number_format($projRemainingCost, 2),
                        'proj_potential_profit'      => number_format($projPotentialProfit, 2),
                        'proj_cash_after_collection' => number_format($projCashAfterCollection, 2),
                        'proj_grand_total_revenue'   => number_format($projGrandTotalRevenue, 2),
                        'proj_grand_total_cogs'      => number_format($projGrandTotalCOGS, 2),
                        // الربح النهائي المتوقع بعد بيع المخزون وتحصيل الديون
                        'proj_grand_total_profit'       => number_format($projGrandTotalProfit, 2),
                        'final_expected_profit'         => number_format($projGrandTotalProfit, 2),
                        'manager_share_grand_profit'   => number_format($projManagerShareGrandProfit, 2),
                        'grand_profit_after_manager'   => number_format($projGrandProfitAfterManager, 2),
                        'final_expected_profit_after_manager' => number_format($projGrandProfitAfterManager, 2),
                        'proj_expected_cash'            => number_format($projExpectedCash, 2),

                        // العدادات
                        'orders_count'        => $orders->count(),
                        'purchases_count'     => $purchases->count(),
                        'expenses_count'      => $expenses->count(),
                        'salaries_count'      => count($salariesList),
                        'cash_receipts_count' => $paidsInPeriod->count(),
                    ],
                    'orders'         => $ordersDetails,
                    'paids'          => $paidsDetails,
                    'cash_receipts'  => $cashReceiptsDetails,
                    'purchases'      => $purchasesDetails,
                    'expenses'       => $expensesDetails,
                    'salaries'       => $salariesList,
                    'stock'          => $stockData['rows'],
                    'finished_goods' => $finishedData['rows'],
                    'chart'          => $chart,
                ],
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to generate report: ' . $e->getMessage()
            ], 500);
        }
    }

    // ================================================================
    //  النقد المتوفر الآن (all-time)
    // ================================================================
    protected function getCashOnHandNow()
    {
        $cashIn = (float) DB::table('jaber_sewing_paids')->sum('amount');
        $purchasesOut = (float) DB::table('jaber_sewing_purchases')->sum('total_price');
        $expensesOut = (float) DB::table('jaber_sewing_expenses')->sum('amount');

        $salariesOut = 0.0;
        if (Schema::hasTable('jaber_hr_payrolls')) {
            $salariesOut = (float) DB::table('jaber_hr_payrolls')->sum('net_salary');
        }

        $cashOut = $purchasesOut + $expensesOut + $salariesOut;

        return [
            'cash_in'       => $cashIn,
            'cash_out'      => $cashOut,
            'purchases_out' => $purchasesOut,
            'expenses_out'  => $expensesOut,
            'salaries_out'  => $salariesOut,
            'cash_on_hand'  => $cashIn - $cashOut,
        ];
    }

    // ================================================================
    //  المواد الخام
    // ================================================================
    protected function getStockData()
    {
        $purchases = DB::table('jaber_sewing_purchases')
            ->select(
                'material_id',
                DB::raw('SUM(quantity) as total_qty'),
                DB::raw('SUM(quantity * unit_price) as total_cost')
            )
            ->whereNotNull('material_id')
            ->groupBy('material_id')
            ->get()
            ->keyBy('material_id');

        $units = DB::table('jaber_sewing_purchases as p')
            ->join('jaber_sewing_units as u', 'u.id', '=', 'p.unit_id')
            ->whereNotNull('p.material_id')
            ->whereRaw('p.id = (
                SELECT MAX(id) FROM jaber_sewing_purchases
                WHERE material_id = p.material_id
            )')
            ->select('p.material_id', 'u.name as unit_name')
            ->get()
            ->keyBy('material_id');

        $consumed = DB::table('jaber_sewing_stocks_purchases')
            ->select('material_id', DB::raw('SUM(quantity) as used_qty'))
            ->where('status', 1)
            ->whereNotNull('material_id')
            ->groupBy('material_id')
            ->get()
            ->keyBy('material_id');

        $pending = DB::table('jaber_sewing_stocks_purchases')
            ->select('material_id', DB::raw('SUM(quantity) as pending_qty'))
            ->where('status', 0)
            ->whereNotNull('material_id')
            ->groupBy('material_id')
            ->get()
            ->keyBy('material_id');

        $materialIds = $purchases->keys()
            ->merge($consumed->keys())
            ->merge($pending->keys())
            ->unique()
            ->values();

        if ($materialIds->isEmpty()) {
            return ['rows' => [], 'total_value' => 0, 'count' => 0];
        }

        $materials = \Jaber\Sewing\Models\Material::whereIn('id', $materialIds)
            ->get()
            ->keyBy('id');

        $rows = [];
        $totalValue = 0.0;

        foreach ($materialIds as $matId) {
            $purchasedQty = (float) ($purchases[$matId]->total_qty ?? 0);
            $totalCost    = (float) ($purchases[$matId]->total_cost ?? 0);
            $usedQty      = (float) ($consumed[$matId]->used_qty ?? 0);
            $pendingQty   = (float) ($pending[$matId]->pending_qty ?? 0);

            $remainingQty = $purchasedQty - $usedQty;
            $availableQty = $remainingQty - $pendingQty;

            $avgPrice       = $purchasedQty > 0 ? $totalCost / $purchasedQty : 0;
            $remainingValue = $remainingQty * $avgPrice;

            $totalValue += $remainingValue;

            $mat = $materials[$matId] ?? null;

            $rows[] = [
                'id'              => $matId,
                'material'        => $mat->name ?? ('#'.$matId),
                'unit'            => $units[$matId]->unit_name ?? '—',
                'purchased_qty'   => number_format($purchasedQty, 3),
                'used_qty'        => number_format($usedQty, 3),
                'pending_qty'     => number_format($pendingQty, 3),
                'available_qty'   => number_format($availableQty, 3),
                'remaining_qty'   => number_format($remainingQty, 3),
                'avg_price'       => number_format($avgPrice, 2),
                'remaining_value' => number_format($remainingValue, 2),
            ];
        }

        usort($rows, function ($a, $b) {
            return (float) str_replace(',', '', $b['remaining_value'])
                 - (float) str_replace(',', '', $a['remaining_value']);
        });

        return [
            'rows'        => $rows,
            'total_value' => $totalValue,
            'count'       => count($rows),
        ];
    }

    // ================================================================
    //  البضاعة الجاهزة
    // ================================================================
    protected function getFinishedGoodsData()
    {
        $stocks = Stock::with(['prices', 'orders'])->get();

        $modelIds = $stocks->pluck('model_id')->filter()->unique()->values();
        $sewingModels = $modelIds->isEmpty()
            ? collect()
            : SewingModel::whereIn('id', $modelIds)->get()->keyBy('id');

        $stockIds = $stocks->pluck('id')->values();
        $costsByStock = $stockIds->isEmpty()
            ? collect()
            : DB::table('jaber_sewing_stocks_purchases')
                ->select('stock_id', DB::raw('SUM(total) as total_cost'))
                ->whereIn('stock_id', $stockIds)
                ->where('status', 1)
                ->whereNotNull('purchase_id')
                ->groupBy('stock_id')
                ->get()
                ->keyBy('stock_id');

        $totalProducedQty       = 0;
        $totalSoldQty           = 0;
        $totalRemainingQty      = 0;
        $totalRemainingCost     = 0.0;
        $totalRemainingSelling  = 0.0;
        $totalSoldRevenue       = 0.0;
        $totalCogs              = 0.0;

        $rows = [];

        foreach ($stocks as $stock) {
            $producedQty = (float) ($stock->total ?? 0);

            $soldQty     = (float) $stock->orders->sum('total');
            $soldRevenue = (float) $stock->orders->sum('selling_price');
            $soldCost    = (float) $stock->orders->sum('total_price');

            $remainingQty = max(0, $producedQty - $soldQty);

            $totalStockCost = (float) ($costsByStock[$stock->id]->total_cost ?? 0);
            $costUnitPrice  = $producedQty > 0 ? $totalStockCost / $producedQty : 0;

            if ($costUnitPrice == 0) {
                $legacyUnit = (float) ($stock->unit_price ?? 0);
                if ($legacyUnit == 0 && $producedQty > 0) {
                    $legacyUnit = (float) ($stock->total_price ?? 0) / $producedQty;
                }
                $costUnitPrice = $legacyUnit;
            }

            $activePrice      = $stock->prices->where('status', true)->first();
            $sellingUnitPrice = (float) ($activePrice->selling_unit_price ?? 0);

            $remainingCostValue    = $remainingQty * $costUnitPrice;
            $remainingSellingValue = $remainingQty * $sellingUnitPrice;

            $totalProducedQty      += $producedQty;
            $totalSoldQty          += $soldQty;
            $totalRemainingQty     += $remainingQty;
            $totalRemainingCost    += $remainingCostValue;
            $totalRemainingSelling += $remainingSellingValue;
            $totalSoldRevenue      += $soldRevenue;
            $totalCogs             += $soldCost;

            $sm = $stock->model_id ? ($sewingModels[$stock->model_id] ?? null) : null;
            $modelName = $sm
                ? trim(($sm->name ?? '') . ' - ' . ($sm->code ?? ''), ' -')
                : ('#' . $stock->id);

            $stockDate = '—';
            if ($stock->stock_date) {
                try {
                    $stockDate = ($stock->stock_date instanceof Carbon
                        ? $stock->stock_date
                        : Carbon::parse($stock->stock_date))->format('Y-m-d');
                } catch (\Throwable $e) { $stockDate = (string) $stock->stock_date; }
            }

            $rows[] = [
                'id'                      => $stock->id,
                'model'                   => $modelName,
                'date'                    => $stockDate,
                'produced_qty'            => number_format($producedQty, 0),
                'sold_qty'                => number_format($soldQty, 0),
                'remaining_qty'           => number_format($remainingQty, 0),
                'cost_unit_price'         => number_format($costUnitPrice, 2),
                'selling_unit_price'      => number_format($sellingUnitPrice, 2),
                'sold_revenue'            => number_format($soldRevenue, 2),
                'sold_cost'               => number_format($soldCost, 2),
                'remaining_cost_value'    => number_format($remainingCostValue, 2),
                'remaining_selling_value' => number_format($remainingSellingValue, 2),
            ];
        }

        usort($rows, function ($a, $b) {
            return (float) str_replace(',', '', $b['remaining_selling_value'])
                 - (float) str_replace(',', '', $a['remaining_selling_value']);
        });

        return [
            'rows'                          => $rows,
            'total_produced_qty'            => $totalProducedQty,
            'total_sold_qty'                => $totalSoldQty,
            'total_remaining_qty'           => $totalRemainingQty,
            'total_remaining_cost_value'    => $totalRemainingCost,
            'total_remaining_selling_value' => $totalRemainingSelling,
            'total_sold_revenue'            => $totalSoldRevenue,
            'total_cogs'                    => $totalCogs,
        ];
    }

    // ================================================================
    //  الرواتب
    // ================================================================
    protected function getPayrollData($type, Request $request)
    {
        $result = ['total' => 0, 'rows' => []];

        $payrollTable = 'jaber_hr_payrolls';
        if (!Schema::hasTable($payrollTable)) {
            return $result;
        }

        $query = DB::table($payrollTable);

        if ($type === 'all') {
            // تقرير عام: جميع سجلات الرواتب دون أي قيد زمني.
        } elseif ($type === 'monthly') {
            $month = $request->query('month', date('Y-m'));
            if (strlen($month) !== 7) return $result;

            $year = (int) substr($month, 0, 4);
            $mon  = (int) substr($month, 5, 2);

            $yearRow = Schema::hasTable('jaber_hr_years')
                ? DB::table('jaber_hr_years')->where('name', (string) $year)->first()
                : null;
            if (!$yearRow) return $result;

            $monthRow = Schema::hasTable('jaber_hr_months')
                ? DB::table('jaber_hr_months')
                    ->where('name', (string) $mon)
                    ->where('year_id', $yearRow->id)
                    ->first()
                : null;
            if (!$monthRow) return $result;

            $query->where('year_id', $yearRow->id)
                  ->where('month_id', $monthRow->id);

        } elseif ($type === 'yearly') {
            $year = (int) $request->query('year', date('Y'));
            $yearRow = Schema::hasTable('jaber_hr_years')
                ? DB::table('jaber_hr_years')->where('name', (string) $year)->first()
                : null;
            if (!$yearRow) return $result;
            $query->where('year_id', $yearRow->id);

        } elseif ($type === 'daily') {
            if (Schema::hasColumn($payrollTable, 'created_at')) {
                $d = $request->query('date', date('Y-m-d'));
                $query->whereDate('created_at', $d);
            } else {
                return $result;
            }

        } elseif ($type === 'custom') {
            if (Schema::hasColumn($payrollTable, 'created_at')) {
                $s = $request->query('start_date', date('Y-m-01'));
                $e = $request->query('end_date', date('Y-m-d'));
                $query->whereBetween('created_at', [
                    Carbon::parse($s)->startOfDay(),
                    Carbon::parse($e)->endOfDay(),
                ]);
            } else {
                return $result;
            }

        } else {
            return $result;
        }

        $payrolls = $query->get();

        foreach ($payrolls as $payroll) {
            $net = (float) ($payroll->net_salary ?? 0);
            $result['total'] += $net;

            $employeeName = 'موظف #' . ($payroll->employee_id ?? '—');
            if (!empty($payroll->employee_id) && Schema::hasTable('jaber_hr_employees')) {
                $emp = DB::table('jaber_hr_employees')->where('id', $payroll->employee_id)->first();
                if ($emp) {
                    $employeeName = trim(($emp->first_name ?? '') . ' ' . ($emp->last_name ?? ''));
                    if ($employeeName === '') $employeeName = 'موظف #' . $payroll->employee_id;
                }
            }

            $centerName = '—';
            if (!empty($payroll->center_id) && Schema::hasTable('jaber_centersmanagement_centers')) {
                $center = DB::table('jaber_centersmanagement_centers')
                    ->where('id', $payroll->center_id)->first();
                if ($center) $centerName = $center->name;
            }

            $result['rows'][] = [
                'employee'     => $employeeName,
                'basic_salary' => number_format((float) ($payroll->basic_salary ?? 0), 2),
                'deductions'   => number_format((float) ($payroll->total_deduction ?? 0), 2),
                'rewards'      => number_format((float) ($payroll->total_reward ?? 0), 2),
                'net_salary'   => number_format($net, 2),
                'center'       => $centerName,
            ];
        }

        return $result;
    }

    // ================================================================
    //  تحديد الفترة
    // ================================================================
    protected function resolvePeriod($type, Request $request)
    {
        if ($type === 'all') {
            $dates = collect([
                DB::table('jaber_sewing_orders')->min('created_at'),
                DB::table('jaber_sewing_purchases')->min('purchase_date'),
                DB::table('jaber_sewing_expenses')->min('expense_date'),
            ])->filter();

            $start = $dates->isNotEmpty() ? Carbon::parse($dates->min())->startOfDay() : Carbon::now()->startOfYear();
            return [$start, Carbon::now()->endOfDay()];
        }

        switch ($type) {
            case 'daily':
                $d = $request->query('date', date('Y-m-d'));
                return [Carbon::parse($d)->startOfDay(), Carbon::parse($d)->endOfDay()];

            case 'monthly':
                $m = $request->query('month', date('Y-m'));
                $c = Carbon::parse($m . '-01');
                return [$c->copy()->startOfMonth(), $c->copy()->endOfMonth()];

            case 'yearly':
                $y = $request->query('year', date('Y'));
                $c = Carbon::createFromDate((int) $y, 1, 1);
                return [$c->copy()->startOfYear(), $c->copy()->endOfYear()];

            case 'custom':
            default:
                $s = $request->query('start_date', date('Y-m-01'));
                $e = $request->query('end_date', date('Y-m-d'));
                return [Carbon::parse($s)->startOfDay(), Carbon::parse($e)->endOfDay()];
        }
    }

    // ================================================================
    //  الرسم البياني
    // ================================================================
    protected function buildChart($orders, $purchases, $expenses, $start, $end)
    {
        $days = $start->diffInDays($end);

        $byYear  = $days > 365;
        $byMonth = !$byYear && $days > 62;

        $labels = $sales = $costs = $paids = $purchasesData = $expensesData = [];

        if ($byYear) {
            $cursor   = $start->copy()->startOfYear();
            $lastYear = (int) $end->format('Y');
            while ((int) $cursor->format('Y') <= $lastYear) {
                $key = $cursor->format('Y');
                $labels[$key] = $key;
                $sales[$key] = $costs[$key] = $paids[$key] = $purchasesData[$key] = $expensesData[$key] = 0;
                $cursor->addYear();
            }
            $keyFormat = 'Y';
        } elseif ($byMonth) {
            $cursor = $start->copy()->startOfMonth();
            while ($cursor <= $end) {
                $key = $cursor->format('Y-m');
                $labels[$key] = $cursor->format('M Y');
                $sales[$key] = $costs[$key] = $paids[$key] = $purchasesData[$key] = $expensesData[$key] = 0;
                $cursor->addMonth();
            }
            $keyFormat = 'Y-m';
        } else {
            $cursor = $start->copy();
            while ($cursor <= $end) {
                $key = $cursor->format('Y-m-d');
                $labels[$key] = $cursor->format('d/m');
                $sales[$key] = $costs[$key] = $paids[$key] = $purchasesData[$key] = $expensesData[$key] = 0;
                $cursor->addDay();
            }
            $keyFormat = 'Y-m-d';
        }

        $toKey = function ($date) use ($keyFormat) {
            if (!$date) return null;
            try {
                $c = $date instanceof Carbon ? $date : Carbon::parse($date);
                return $c->format($keyFormat);
            } catch (\Throwable $e) { return null; }
        };

        foreach ($orders as $order) {
            $key = $toKey($order->created_at);
            if (!$key || !isset($sales[$key])) continue;

            $sales[$key] += (float) ($order->selling_price ?? 0);
            $costs[$key] += (float) ($order->total_price   ?? 0);

            foreach ($order->paids as $paid) {
                $k = $toKey($paid->created_at);
                if (!$k || !isset($paids[$k])) continue;
                $paids[$k] += (float) $paid->amount;
            }
        }

        foreach ($purchases as $p) {
            $k = $toKey($p->purchase_date);
            if (!$k || !isset($purchasesData[$k])) continue;
            $purchasesData[$k] += (float) $p->total_price;
        }

        foreach ($expenses as $e) {
            $k = $toKey($e->expense_date);
            if (!$k || !isset($expensesData[$k])) continue;
            $expensesData[$k] += (float) $e->amount;
        }

        return [
            'labels'    => array_values($labels),
            'sales'     => array_values($sales),
            'costs'     => array_values($costs),
            'paids'     => array_values($paids),
            'purchases' => array_values($purchasesData),
            'expenses'  => array_values($expensesData),
        ];
    }
}