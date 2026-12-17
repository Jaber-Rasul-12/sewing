<?php namespace Jaber\Sewing\Controllers;

use Backend\Classes\Controller;
use BackendMenu;
use Jaber\Sewing\Models\Order;
use Jaber\Sewing\Models\Purchase;
use Jaber\Sewing\Models\Expense;
use Jaber\Sewing\Models\Customer;
use Carbon\Carbon;
use DB;
use Schema;

class Reports extends Controller
{
    public $implement = [];

    public function __construct()
    {
        parent::__construct();
        BackendMenu::setContext('Jaber.Sewing', 'sewing', 'reports');

        $this->addCss('/plugins/jaber/sewing/assets/css/reports.css');
        $this->addJs('/plugins/jaber/sewing/assets/js/reports.js');
        $this->addJs('https://cdnjs.cloudflare.com/ajax/libs/Chart.js/3.9.1/chart.min.js');
    }

    public function index()
    {
        $this->pageTitle = 'تقارير الخياطة';

        $this->vars['customers']    = Customer::orderBy('name')->get();
        $this->vars['today']        = date('Y-m-d');
        $this->vars['firstOfMonth'] = date('Y-m-01');
        $this->vars['currentMonth'] = date('Y-m');
        $this->vars['currentYear']  = date('Y');
    }

    // ================================================================
    //  التقرير الرئيسي
    // ================================================================
    public function onGetReport()
    {
        $type       = post('type', 'monthly');
        $customerId = post('customer_id');

        [$start, $end] = $this->resolvePeriod($type);

        // ----- Orders -----
        $ordersQuery = Order::with(['customer', 'model', 'paids'])
            ->whereBetween('created_at', [$start, $end]);

        if ($customerId) {
            $ordersQuery->where('customer_id', $customerId);
        }

        $orders = $ordersQuery->orderBy('created_at', 'desc')->get();

        // ----- Purchases -----
        $purchases = Purchase::with(['material', 'supplier', 'unit'])
            ->whereBetween('purchase_date', [$start->toDateString(), $end->toDateString()])
            ->orderBy('purchase_date', 'desc')
            ->get();

        // ----- Expenses -----
        $expenses = Expense::with(['type_expense'])
            ->whereBetween('expense_date', [$start->toDateString(), $end->toDateString()])
            ->orderBy('expense_date', 'desc')
            ->get();

        // ----- Payroll (يعمل فقط مع monthly / yearly) -----
        $salariesData = $this->getPayrollData($type);

        // ----- Stock (snapshot — لا يتأثر بفلتر الفترة) -----
        $stockData = $this->getStockData();

        // ============================================================
        //  Orders aggregation
        // ============================================================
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

                // ✅ حماية created_at
                $paidDate = '—';
                if ($paid->created_at) {
                    try {
                        $paidDate = ($paid->created_at instanceof Carbon
                            ? $paid->created_at
                            : Carbon::parse($paid->created_at))->format('Y-m-d');
                    } catch (\Throwable $e) {
                        $paidDate = '—';
                    }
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

            // ✅ حماية created_at
            $orderDate = '—';
            if ($order->created_at) {
                try {
                    $orderDate = ($order->created_at instanceof Carbon
                        ? $order->created_at
                        : Carbon::parse($order->created_at))->format('Y-m-d');
                } catch (\Throwable $e) {
                    $orderDate = '—';
                }
            }

            $ordersDetails[] = [
                'id'            => $order->id,
                'name'          => '#'.$order->id,
                'customer'      => $order->customer->name ?? '—',
                'model'         => $order->model->name    ?? '—',
                'quantity'      => $order->total ?? 0,
                'selling_price' => number_format($sellingPrice, 2),
                'cost_price'    => number_format($costPrice, 2),
                'total_paid'    => number_format($orderPaid, 2),
                'remaining'     => number_format($remaining, 2),
                'date'          => $orderDate,
            ];
        }

        // ============================================================
        //  Purchases
        // ============================================================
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
                } catch (\Throwable $e) {
                    $purchaseDate = (string) $p->purchase_date;
                }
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

        // ============================================================
        //  Expenses
        // ============================================================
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
                } catch (\Throwable $ex) {
                    $expenseDate = (string) $e->expense_date;
                }
            }

            $expensesDetails[] = [
                'id'     => $e->id,
                'type'   => $e->type_expense->name ?? '—',
                'amount' => number_format((float) $e->amount, 2),
                'date'   => $expenseDate,
                'notes'  => $e->notes ?? '',
            ];
        }

        // ============================================================
        //  Salaries
        // ============================================================
        $totalSalaries = $salariesData['total'];
        $salariesList  = $salariesData['rows'];

        // ============================================================
        //  Profit
        // ============================================================
        $grossProfit  = $totalSales - $totalCosts;
        $netProfit    = $grossProfit - $totalExpenses - $totalSalaries;
        $profitMargin = $totalSales > 0 ? ($netProfit / $totalSales) * 100 : 0;

        $chart = $this->buildChart($orders, $purchases, $expenses, $start, $end);

        return [
            'success' => true,
            'data'    => [
                'period' => [
                    'type'  => $type,
                    'start' => $start->toDateString(),
                    'end'   => $end->toDateString(),
                ],
                'summary' => [
                    'total_sales'       => number_format($totalSales, 2),
                    'total_costs'       => number_format($totalCosts, 2),
                    'total_paids'       => number_format($totalPaids, 2),
                    'total_remaining'   => number_format($totalRemaining, 2),
                    'total_purchases'   => number_format($totalPurchases, 2),
                    'total_expenses'    => number_format($totalExpenses, 2),
                    'total_salaries'    => number_format($totalSalaries, 2),
                    'gross_profit'      => number_format($grossProfit, 2),
                    'net_profit'        => number_format($netProfit, 2),
                    'profit_margin'     => number_format($profitMargin, 1),
                    'orders_count'      => $orders->count(),
                    'purchases_count'   => $purchases->count(),
                    'expenses_count'    => $expenses->count(),
                    'salaries_count'    => count($salariesList),
                    'total_stock_value' => number_format($stockData['total_value'], 2),
                    'stock_count'       => $stockData['count'],
                ],
                'orders'    => $ordersDetails,
                'paids'     => $paidsDetails,
                'purchases' => $purchasesDetails,
                'expenses'  => $expensesDetails,
                'salaries'  => $salariesList,
                'stock'     => $stockData['rows'],
                'chart'     => $chart,
            ],
        ];
    }

    // ================================================================
    //  المخزون المتبقي (snapshot - لا يتأثر بفلتر الفترة)
    // ================================================================
    protected function getStockData()
    {
        // 1) المشتريات مجمّعة حسب المادة (كمية + تكلفة)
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

        // 2) آخر وحدة مستخدمة لكل مادة (للعرض فقط)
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

        // 3) المستهلك من كل الطلبات (BOM × كمية الطلب)
        $consumed = DB::table('jaber_sewing_model_items as oi')
            ->join('jaber_sewing_orders as o', 'o.model_id', '=', 'oi.model_id')
            ->whereNotNull('oi.material_id')
            ->where('o.total', '>', 0)
            ->select('oi.material_id', DB::raw('SUM(oi.quantity * o.total) as used_qty'))
            ->groupBy('oi.material_id')
            ->get()
            ->keyBy('material_id');

        $materialIds = $purchases->keys()
            ->merge($consumed->keys())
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
            $remainingQty = $purchasedQty - $usedQty;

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
    //  الرواتب (يعمل فقط مع monthly / yearly)
    // ================================================================
    protected function getPayrollData($type)
    {
        $result = ['total' => 0, 'rows' => []];

        if (!in_array($type, ['monthly', 'yearly'])) {
            return $result;
        }

        $payrollTable = 'jaber_hr_payrolls';
        if (!Schema::hasTable($payrollTable)) {
            return $result;
        }

        $query = DB::table($payrollTable);

        if ($type === 'monthly') {
            $month = post('month', date('Y-m'));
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
        } else {
            $year = (int) post('year', date('Y'));
            $yearRow = Schema::hasTable('jaber_hr_years')
                ? DB::table('jaber_hr_years')->where('name', (string) $year)->first()
                : null;
            if (!$yearRow) return $result;
            $query->where('year_id', $yearRow->id);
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
    protected function resolvePeriod($type)
    {
        switch ($type) {
            case 'daily':
                $d = post('date', date('Y-m-d'));
                return [Carbon::parse($d)->startOfDay(), Carbon::parse($d)->endOfDay()];

            case 'monthly':
                $m = post('month', date('Y-m'));
                $c = Carbon::parse($m . '-01');
                return [$c->copy()->startOfMonth(), $c->copy()->endOfMonth()];

            case 'yearly':
                $y = post('year', date('Y'));
                $c = Carbon::createFromDate((int) $y, 1, 1);
                return [$c->copy()->startOfYear(), $c->copy()->endOfYear()];

            case 'custom':
            default:
                $s = post('start_date', date('Y-m-01'));
                $e = post('end_date', date('Y-m-d'));
                return [Carbon::parse($s)->startOfDay(), Carbon::parse($e)->endOfDay()];
        }
    }

    // ================================================================
    //  الرسم البياني (تجميع ذكي: يومي/شهري/سنوي)
    // ================================================================
    protected function buildChart($orders, $purchases, $expenses, $start, $end)
    {
        // ✅ تحديد وضع التجميع حسب طول الفترة
        $days = $start->diffInDays($end);

        $byYear  = $days > 365;
        $byMonth = !$byYear && $days > 62;

        $labels = $sales = $costs = $paids = $purchasesData = $expensesData = [];

        if ($byYear) {
            // تجميع سنوي
            $cursor   = $start->copy()->startOfYear();
            $lastYear = (int) $end->format('Y');

            while ((int) $cursor->format('Y') <= $lastYear) {
                $key = $cursor->format('Y');
                $labels[$key]        = $key;
                $sales[$key]         = 0;
                $costs[$key]         = 0;
                $paids[$key]         = 0;
                $purchasesData[$key] = 0;
                $expensesData[$key]  = 0;
                $cursor->addYear();
            }
            $keyFormat = 'Y';

        } elseif ($byMonth) {
            // تجميع شهري
            $cursor = $start->copy()->startOfMonth();
            while ($cursor <= $end) {
                $key = $cursor->format('Y-m');
                $labels[$key]        = $cursor->format('M Y');
                $sales[$key]         = 0;
                $costs[$key]         = 0;
                $paids[$key]         = 0;
                $purchasesData[$key] = 0;
                $expensesData[$key]  = 0;
                $cursor->addMonth();
            }
            $keyFormat = 'Y-m';

        } else {
            // تجميع يومي
            $cursor = $start->copy();
            while ($cursor <= $end) {
                $key = $cursor->format('Y-m-d');
                $labels[$key]        = $cursor->format('d/m');
                $sales[$key]         = 0;
                $costs[$key]         = 0;
                $paids[$key]         = 0;
                $purchasesData[$key] = 0;
                $expensesData[$key]  = 0;
                $cursor->addDay();
            }
            $keyFormat = 'Y-m-d';
        }

        // ✅ دالة مساعدة: تحويل أي تاريخ إلى key آمن
        $toKey = function ($date) use ($keyFormat) {
            if (!$date) return null;
            try {
                $c = $date instanceof Carbon ? $date : Carbon::parse($date);
                return $c->format($keyFormat);
            } catch (\Throwable $e) {
                return null;
            }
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