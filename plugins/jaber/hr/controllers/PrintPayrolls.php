<?php

namespace Jaber\Hr\Controllers;

use Backend\Classes\Controller;
use BackendAuth;
use Jaber\Hr\Models\Year;
use Jaber\Hr\Models\Month;
use Jaber\Hr\Models\Payroll;
use Jaber\Hr\Models\Employee;
use Jaber\CentersManagement\Models\Center;
use Illuminate\Http\Response;
use DB;
use BackendMenu;

class PrintPayrolls extends Controller
{
    public $implement = [
        'Backend\Behaviors\FormController',
        'Backend\Behaviors\ListController',
    ];

    public $formConfig = 'config_form.yaml';
    public $listConfig = 'config_list.yaml';

    public $requiredPermissions = ['jaber.hr.print_payrolls'];

    public function __construct()
    {
        parent::__construct();
        BackendMenu::setContext('Jaber.Hr', 'menu_hr', 'printpayrolls');
        $this->addCss('/plugins/jaber/hr/assets/css/print_payrolls.css');
    }

    /**
     * صفحة إدخال معايير الطباعة
     */
    public function index()
    {
        $this->pageTitle = 'طباعة كشف الرواتب';

        $years  = Year::orderBy('name', 'desc')->get();
        $months = Month::where('status', true)->orderBy('name')->get();

        $this->vars['years']  = $years;
        $this->vars['months'] = $months;
        $this->vars['centers'] = $this->getAllowedCenters();
    }

  /**
 * توليد تقرير الطباعة (HTML احترافي)
 */
public function print()
{
    $yearId   = (int) post('year_id');
    $monthId  = (int) post('month_id');
    $centerId = post('center_id');

    if (!$yearId || !$monthId) {
        return new Response('يرجى اختيار السنة والشهر', 400, [
            'Content-Type' => 'text/html; charset=utf-8',
        ]);
    }

    $year  = Year::find($yearId);
    $month = Month::find($monthId);

    if (!$year || !$month) {
        return new Response('السنة أو الشهر غير موجود', 404, [
            'Content-Type' => 'text/html; charset=utf-8',
        ]);
    }

    $payrolls = $this->getPayrolls($yearId, $monthId, $centerId);

    $totals = [
        'basic_salary'    => $payrolls->sum('basic_salary'),
        'total_reward'    => $payrolls->sum('total_reward'),
        'total_deduction' => $payrolls->sum('total_deduction'),
        'net_salary'      => $payrolls->sum('net_salary'),
        'count'           => $payrolls->count(),
    ];

    $user   = BackendAuth::getUser();
    $center = $centerId ? Center::find($centerId) : null;

    $html = $this->buildPrintHtml(
        $year,
        $month,
        $center,
        $payrolls,
        $totals,
        $user
    );

    return new Response($html, 200, [
        'Content-Type' => 'text/html; charset=utf-8',
    ]);
}

    /**
     * جلب الرواتب حسب المعايير
     */
    protected function getPayrolls($yearId, $monthId, $centerId = null)
    {
        $query = Payroll::with(['employee', 'employee.center', 'employee.department', 'employee.designation', 'center'])
            ->where('year_id', $yearId)
            ->where('month_id', $monthId)
            ->whereHas('employee', function ($q) {
                $q->where('status', true);
            });

        // فلترة حسب الصلاحيات
        $user = BackendAuth::getUser();
        if ($user && !$user->hasAccess('all_center')) {
            $allowed = Center::getQueryPermision(Center::get(), 'scope')->pluck('id')->toArray();
            $query->whereIn('center_id', $allowed);
        }

        if (!empty($centerId)) {
            $query->where('center_id', $centerId);
        }

        return $query->orderBy('center_id')->orderBy('employee_id')->get();
    }

    /**
     * المراكز المسموحة للمستخدم
     */
    protected function getAllowedCenters()
    {
        $user = BackendAuth::getUser();
        if ($user && !$user->hasAccess('all_center')) {
            return Center::getQueryPermision(Center::get(), 'scope')->get()->pluck('name', 'id');
        }
        return Center::get()->pluck('name', 'id');
    }

    /**
     * بناء HTML احترافي للطباعة
     */
    protected function buildPrintHtml($year, $month, $center, $payrolls, $totals, $user)
    {
        $siteName    = 'شركة jir';
        $centerName  = $center ? $center->name : 'جميع المراكز';
        $monthName   = $this->getMonthName($month->name);
        $printDate   = date('Y-m-d H:i');
        $userName    = $user ? ($user->first_name . ' ' . $user->last_name) : 'مستخدم';

        // بناء صفوف الجدول
        $rows = '';
        $i = 0;
        $currentCenter = null;
        $centerSubtotal = [
            'basic_salary' => 0, 'total_reward' => 0, 'total_deduction' => 0, 'net_salary' => 0,
        ];

        foreach ($payrolls as $p) {
            $i++;
            $emp = $p->employee;
            if (!$emp) continue;

            // عند تغيير المركز، اطبع مجموع المركز السابق
            if ($currentCenter !== null && $currentCenter !== $p->center_id) {
                $rows .= $this->renderSubtotalRow($currentCenter, $centerSubtotal);
                $centerSubtotal = ['basic_salary' => 0, 'total_reward' => 0, 'total_deduction' => 0, 'net_salary' => 0];
            }

            $currentCenter = $p->center_id;
            $centerNameRow = $p->center ? $p->center->name : '—';

            $centerSubtotal['basic_salary']    += $p->basic_salary;
            $centerSubtotal['total_reward']    += $p->total_reward;
            $centerSubtotal['total_deduction'] += $p->total_deduction;
            $centerSubtotal['net_salary']      += $p->net_salary;

            $rows .= '
            <tr>
                <td class="text-center">' . $i . '</td>
                <td>' . e($emp->code) . '</td>
                <td>' . e($emp->first_name . ' ' . $emp->last_name) . '</td>
                <td>' . e($emp->department ? $emp->department->name : '—') . '</td>
                <td>' . e($emp->designation ? $emp->designation->name : '—') . '</td>
                <td>' . e($centerNameRow) . '</td>
                <td class="text-left num">' . number_format($p->basic_salary, 2) . '</td>
                <td class="text-left num text-success">' . number_format($p->total_reward, 2) . '</td>
                <td class="text-left num text-danger">' . number_format($p->total_deduction, 2) . '</td>
                <td class="text-left num fw-bold">' . number_format($p->net_salary, 2) . '</td>
            </tr>';
        }

        // مجموع آخر مركز
        if ($currentCenter !== null) {
            $rows .= $this->renderSubtotalRow($currentCenter, $centerSubtotal);
        }

        if ($i === 0) {
            $rows = '<tr><td colspan="10" class="text-center empty">لا توجد رواتب لهذا الشهر</td></tr>';
        }

        return $this->wrapHtmlLayout([
            'siteName'    => $siteName,
            'centerName'  => $centerName,
            'monthName'   => $monthName,
            'yearName'    => $year->name,
            'printDate'   => $printDate,
            'userName'    => $userName,
            'rows'        => $rows,
            'totals'      => $totals,
            'count'       => $i,
        ]);
    }

    /**
     * صف مجموع المركز
     */
    protected function renderSubtotalRow($centerId, $sub)
    {
        $center = Center::find($centerId);
        $name   = $center ? $center->name : '—';
        return '
        <tr class="subtotal-row">
            <td colspan="6" class="text-left">مجموع مركز: ' . e($name) . '</td>
            <td class="text-left num">' . number_format($sub['basic_salary'], 2) . '</td>
            <td class="text-left num">' . number_format($sub['total_reward'], 2) . '</td>
            <td class="text-left num">' . number_format($sub['total_deduction'], 2) . '</td>
            <td class="text-left num">' . number_format($sub['net_salary'], 2) . '</td>
        </tr>';
    }

    /**
     * غلاف HTML مع التصميم الاحترافي
     */
    protected function wrapHtmlLayout($data)
    {
        return '<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="UTF-8">
<title>كشف رواتب - ' . e($data['monthName']) . ' ' . e($data['yearName']) . '</title>
<style>
    @import url("https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&display=swap");
    * { margin: 0; padding: 0; box-sizing: border-box; }
    body {
        font-family: "Cairo", "Segoe UI", Tahoma, sans-serif;
        background: #f4f6fb;
        color: #1f2a44;
        padding: 24px;
        font-size: 13px;
    }
    .report-card {
        max-width: 1200px;
        margin: 0 auto;
        background: #fff;
        border-radius: 16px;
        overflow: hidden;
        box-shadow: 0 10px 40px rgba(31, 42, 68, .12);
    }
    /* رأس التقرير */
    .report-header {
        background: linear-gradient(135deg, #1e3a8a 0%, #3b82f6 60%, #60a5fa 100%);
        color: #fff;
        padding: 28px 32px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 20px;
    }
    .report-header .brand { display: flex; align-items: center; gap: 16px; }
    .report-header .logo {
        width: 56px; height: 56px;
        background: rgba(255,255,255,.18);
        border-radius: 14px;
        display: flex; align-items: center; justify-content: center;
        font-size: 26px; font-weight: 800;
        border: 2px solid rgba(255,255,255,.35);
    }
    .report-header h1 { font-size: 22px; font-weight: 800; letter-spacing: .5px; }
    .report-header .subtitle { font-size: 13px; opacity: .9; margin-top: 4px; }
    .report-header .meta { text-align: left; font-size: 12px; opacity: .95; line-height: 1.9; }

    /* شريط المعلومات */
    .info-bar {
        display: flex; flex-wrap: wrap; gap: 0;
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
    }
    .info-bar .info-item {
        flex: 1 1 200px;
        padding: 14px 20px;
        border-left: 1px solid #e2e8f0;
    }
    .info-bar .info-item:last-child { border-left: none; }
    .info-bar .label { font-size: 11px; color: #64748b; font-weight: 600; margin-bottom: 4px; }
    .info-bar .value { font-size: 14px; font-weight: 700; color: #1e293b; }

    /* الجدول */
    .table-wrap { padding: 20px 24px; overflow-x: auto; }
    table.report-table {
        width: 100%; border-collapse: collapse; font-size: 12.5px;
    }
    table.report-table thead th {
        background: #1e3a8a; color: #fff;
        padding: 12px 10px; font-weight: 700; font-size: 12px;
        text-align: center; white-space: nowrap;
    }
    table.report-table tbody td {
        padding: 10px; border-bottom: 1px solid #eef2f7;
    }
    table.report-table tbody tr:nth-child(even) { background: #fafbfe; }
    table.report-table tbody tr:hover { background: #eff6ff; }
    .text-center { text-align: center; }
    .text-left { text-align: left; }
    .num { font-variant-numeric: tabular-nums; font-weight: 600; }
    .text-success { color: #059669; }
    .text-danger { color: #dc2626; }
    .fw-bold { font-weight: 800; color: #1e3a8a; }
    .subtotal-row td {
        background: #eef2ff !important;
        font-weight: 800; color: #1e3a8a;
        border-top: 2px solid #c7d2fe;
        border-bottom: 2px solid #c7d2fe;
    }
    .empty { padding: 40px; color: #94a3b8; font-size: 14px; }

    /* بطاقات المجاميع */
    .totals-grid {
        display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
        gap: 14px; padding: 20px 24px 28px;
    }
    .total-card {
        border-radius: 12px; padding: 16px 18px;
        background: #f8fafc; border: 1px solid #e2e8f0;
        position: relative; overflow: hidden;
    }
    .total-card::before {
        content: ""; position: absolute; top: 0; right: 0; left: 0; height: 4px;
    }
    .total-card.basic::before { background: #3b82f6; }
    .total-card.reward::before { background: #10b981; }
    .total-card.deduction::before { background: #ef4444; }
    .total-card.net::before { background: #8b5cf6; }
    .total-card.count::before { background: #f59e0b; }
    .total-card .t-label { font-size: 12px; color: #64748b; font-weight: 600; margin-bottom: 8px; }
    .total-card .t-value { font-size: 20px; font-weight: 800; color: #1e293b; font-variant-numeric: tabular-nums; }
    .total-card.net .t-value { color: #7c3aed; }
    .total-card.reward .t-value { color: #059669; }
    .total-card.deduction .t-value { color: #dc2626; }

    /* التذييل */
    .report-footer {
        padding: 18px 24px;
        background: #f8fafc; border-top: 1px solid #e2e8f0;
        display: flex; justify-content: space-between; align-items: center;
        font-size: 12px; color: #64748b;
    }
    .signatures {
        display: flex; gap: 60px; padding: 30px 24px; justify-content: space-around;
        border-top: 1px dashed #cbd5e1;
    }
    .signatures .sig { text-align: center; min-width: 160px; }
    .signatures .sig .line { border-top: 1.5px solid #94a3b8; margin-bottom: 8px; padding-top: 8px; }
    .signatures .sig .title { font-weight: 700; color: #334155; font-size: 13px; }

    /* شريط الأدوات */
    .toolbar {
        max-width: 1200px; margin: 0 auto 18px;
        display: flex; gap: 10px; justify-content: flex-end;
    }
    .btn {
        padding: 10px 20px; border: none; border-radius: 10px;
        font-family: inherit; font-weight: 700; font-size: 13px;
        cursor: pointer; display: inline-flex; align-items: center; gap: 8px;
        transition: all .2s;
    }
    .btn-print { background: #1e3a8a; color: #fff; }
    .btn-print:hover { background: #1e40af; transform: translateY(-1px); }
    .btn-back { background: #e2e8f0; color: #334155; }
    .btn-back:hover { background: #cbd5e1; }

    /* الطباعة */
    @media print {
        @page { size: A4 landscape; margin: 10mm; }
        body { background: #fff; padding: 0; font-size: 10.5px; }
        .report-card { box-shadow: none; border-radius: 0; max-width: 100%; }
        .toolbar { display: none !important; }
        .report-header { padding: 16px 20px; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .report-header h1 { font-size: 18px; }
        .table-wrap { padding: 10px; overflow: visible; }
        table.report-table { font-size: 9.5px; }
        table.report-table thead th { padding: 7px 5px; font-size: 9px; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        table.report-table tbody td { padding: 5px; }
        .subtotal-row td { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .totals-grid { padding: 12px 16px; gap: 8px; }
        .total-card { padding: 10px; }
        .total-card .t-value { font-size: 15px; }
        .signatures { padding: 20px; }
        .report-footer { padding: 10px 16px; }
        tr { page-break-inside: avoid; }
    }
</style>
</head>
<body>

<div class="toolbar">
    <button class="btn btn-back" onclick="window.close()">✕ إغلاق</button>
    <button class="btn btn-print" onclick="window.print()">🖨️ طباعة التقرير</button>
</div>

<div class="report-card">
    <!-- رأس التقرير -->
    <div class="report-header">
        <div class="brand">
            <div class="logo">' . e(mb_substr($data['siteName'], 0, 1)) . '</div>
            <div>
                <h1>' . e($data['siteName']) . '</h1>
                <div class="subtitle">كشف رواتب الموظفين</div>
            </div>
        </div>
        <div class="meta">
            <div>تاريخ الطباعة: ' . e($data['printDate']) . '</div>
            <div>بواسطة: ' . e($data['userName']) . '</div>
        </div>
    </div>

    <!-- شريط المعلومات -->
    <div class="info-bar">
        <div class="info-item">
            <div class="label">السنة</div>
            <div class="value">' . e($data['yearName']) . '</div>
        </div>
        <div class="info-item">
            <div class="label">الشهر</div>
            <div class="value">' . e($data['monthName']) . '</div>
        </div>
        <div class="info-item">
            <div class="label">المركز</div>
            <div class="value">' . e($data['centerName']) . '</div>
        </div>
        <div class="info-item">
            <div class="label">عدد الموظفين</div>
            <div class="value">' . e($data['count']) . '</div>
        </div>
    </div>

    <!-- الجدول -->
    <div class="table-wrap">
        <table class="report-table">
            <thead>
                <tr>
                    <th style="width:40px">#</th>
                    <th>الكود</th>
                    <th>اسم الموظف</th>
                    <th>القسم</th>
                    <th>المسمى الوظيفي</th>
                    <th>المركز</th>
                    <th>الراتب الأساسي</th>
                    <th>المكافآت</th>
                    <th>الخصومات</th>
                    <th>صافي الراتب</th>
                </tr>
            </thead>
            <tbody>
                ' . $data['rows'] . '
            </tbody>
        </table>
    </div>

    <!-- بطاقات المجاميع -->
    <div class="totals-grid">
        <div class="total-card count">
            <div class="t-label">عدد الموظفين</div>
            <div class="t-value">' . number_format($data['totals']['count']) . '</div>
        </div>
        <div class="total-card basic">
            <div class="t-label">مجموع الرواتب الأساسية</div>
            <div class="t-value">' . number_format($data['totals']['basic_salary'], 2) . '</div>
        </div>
        <div class="total-card reward">
            <div class="t-label">مجموع المكافآت</div>
            <div class="t-value">' . number_format($data['totals']['total_reward'], 2) . '</div>
        </div>
        <div class="total-card deduction">
            <div class="t-label">مجموع الخصومات</div>
            <div class="t-value">' . number_format($data['totals']['total_deduction'], 2) . '</div>
        </div>
        <div class="total-card net">
            <div class="t-label">إجمالي صافي الرواتب</div>
            <div class="t-value">' . number_format($data['totals']['net_salary'], 2) . '</div>
        </div>
    </div>

    <!-- التوقيعات -->
    <div class="signatures">
        <div class="sig"><div class="line"></div><div class="title">المحاسب</div></div>
        <div class="sig"><div class="line"></div><div class="title">مدير الموارد البشرية</div></div>
        <div class="sig"><div class="line"></div><div class="title">المدير العام</div></div>
    </div>

    <!-- التذييل -->
    <div class="report-footer">
        <div>' . e($data['siteName']) . ' — نظام إدارة الموارد البشرية</div>
        <div>تم إنشاء التقرير آلياً في ' . e($data['printDate']) . '</div>
    </div>
</div>

<script>
    // فتح نافذة الطباعة تلقائياً (اختياري)
    // window.onload = function(){ setTimeout(function(){ window.print(); }, 600); };
</script>
</body>
</html>';
    }

    /**
     * تحويل رقم الشهر إلى اسم عربي
     */
    protected function getMonthName($num)
    {
        $months = [
            '1'  => 'يناير',  '2'  => 'فبراير', '3'  => 'مارس',
            '4'  => 'أبريل',  '5'  => 'مايو',   '6'  => 'يونيو',
            '7'  => 'يوليو',  '8'  => 'أغسطس',  '9'  => 'سبتمبر',
            '10' => 'أكتوبر', '11' => 'نوفمبر', '12' => 'ديسمبر',
        ];
        return $months[(string)$num] ?? $num;
    }
}