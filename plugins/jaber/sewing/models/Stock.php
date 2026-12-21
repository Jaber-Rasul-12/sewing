<?php namespace Jaber\Sewing\Models;

use Model;
use Jacob\Logbook\Traits\LogChanges;

/**
 * Model
 */
class Stock extends Model
{
    use \Winter\Storm\Database\Traits\Validation;
    use LogChanges;
    use \Winter\Storm\Database\Traits\Purgeable;

    protected $purgeable = ['selling_unit_price'];

    public $logBookModelName = 'jaber.sewing::lang.plugin.stocks';

    public static function changeLogBookDisplayColumn($column)
    {
        return 'jaber.sewing::lang.model.stock.' . $column;
    }

    /**
     * @var string The database table used by the model.
     */
    public $table = 'jaber_sewing_stocks';

    /**
     * @var array Validation rules
     */
    public $rules = [
        'name'       => 'required',
        'stock_date' => 'required|date',
        'total'      => 'nullable|numeric',
    ];

    public $hasMany = [
        'orders' => [
            \Jaber\Sewing\Models\Order::class,
            'key' => 'stock_id',
        ],
        'prices' => [
            \Jaber\Sewing\Models\Price::class,
            'key' => 'stock_id',
        ],
        'StocksPurchase' => [
            \Jaber\Sewing\Models\StocksPurchase::class,
            'key' => 'stock_id',
        ],
    ];

    /* ============================================================
     |  الكلفة (Cost) — تُحسب من StocksPurchase وليس من model_items
     ============================================================ */

    /**
     * إجمالي كلفة المخزون = مجموع total من سجلات StocksPurchase
     * المؤكدة فقط (status = 1) والتي لها فاتورة شراء وسعر وحدة فعلي.
     */
    public function getTotalCostAttribute()
    {
        if (!$this->exists) {
            return 0.0;
        }

        return (float) $this->StocksPurchase()
            ->where('status', 1)
            ->whereNotNull('purchase_id')
            ->sum('total');
    }

    /**
     * كلفة الوحدة الواحدة من المخزون
     *   الكلفة الإجمالية ÷ إجمالي الكمية المخزَّنة
     */
    public function getUnitCostAttribute()
    {
        $totalQty = (float) ($this->total ?? 0);
        if ($totalQty <= 0) {
            return 0.0;
        }

        return $this->total_cost / $totalQty;
    }

    /**
     * هل تم تسعير كل عناصر المخزون (اكتملت المشتريات)؟
     */
    public function getIsCostCompleteAttribute()
    {
        if (!$this->exists) {
            return false;
        }

        return !$this->StocksPurchase()
            ->where(function ($q) {
                $q->where('status', 0)
                  ->orWhereNull('purchase_id')
                  ->orWhere('total', '<=', 0);
            })
            ->exists();
    }

    /* ============================================================
     |  الاسم الكامل الوصفي للمخزون
     ============================================================ */

    /**
     * اسم كامل وصفي للمخزون:
     *   [التاريخ] — الكمية: [total] — المتبقي: [remaining]
     *   — الكلفة: [total_cost] — كلفة الوحدة: [unit_cost] — سعر البيع: [...]
     */
    public function getFullNameAttribute()
    {
        $parts = [];

        // 1) تاريخ التخزين
        if ($this->stock_date) {
            $date = $this->stock_date instanceof \Carbon\Carbon
                ? $this->stock_date->format('Y-m-d')
                : (string) $this->stock_date;

            if ($date !== '') {
                $parts[] = $date;
            }
        }

        // 2) الكمية الإجمالية
        if ($this->total !== null && $this->total !== '') {
            $parts[] = 'الكمية: ' . $this->total;
        }

        // 3) الكمية المتبقية (تُحسب من الطلبات)
        $remaining = $this->remaining_quantity;
        if ($remaining !== null) {
            $parts[] = 'المتبقي: ' . $remaining;
        }

        // 4) الكلفة من StocksPurchase (بدلاً من model_items)
        if ($this->total_cost > 0) {
            $parts[] = 'الكلفة: ' . number_format($this->total_cost, 2);
            $parts[] = 'كلفة الوحدة: ' . number_format($this->unit_cost, 2);
        } else {
            $parts[] = 'الكلفة: غير محددة';
        }

        // 5) سعر البيع من Price النشط
        $activePrice = $this->prices()->where('status', true)->first();
        if ($activePrice && $activePrice->selling_unit_price !== null) {
            $parts[] = 'سعر البيع: ' . $activePrice->selling_unit_price;
        }

        // احتياطي إذا لم يتوفر أي جزء
        if (empty($parts)) {
            return 'مخزون #' . $this->id;
        }

        return implode(' — ', $parts);
    }

    /* ============================================================
     |  filterFields
     ============================================================ */


    /* ============================================================
     |  أحداث النموذج (Events)
     ============================================================ */

    public function beforeCreate()
    {
        if (empty($this->getOriginalPurgeValue('selling_unit_price'))) {
            throw new \ValidationException([
                'selling_unit_price' => trans('jaber.sewing::lang.plugin.selling_unit_price_require'),
            ]);
        }
    }

    public function afterCreate()
    {
        $this->prices()->create([
            'selling_unit_price' => $this->getOriginalPurgeValue('selling_unit_price'),
            'status'             => 1,
        ]);

        // $this->createStocksPurchasesFromModel();
    }

    
}