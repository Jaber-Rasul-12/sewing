<?php namespace Jaber\Sewing\Models;

use Model;
use Jacob\Logbook\Traits\LogChanges;

/**
 * Model
 */
class Order extends Model
{
    use \Winter\Storm\Database\Traits\Validation;
    use LogChanges;

    public $logBookModelName = 'jaber.sewing::lang.plugin.orders';

    public static function changeLogBookDisplayColumn($column)
    {
        return 'jaber.sewing::lang.model.order.' . $column;
    }

    /**
     * @var string The database table used by the model.
     */
    public $table = 'jaber_sewing_orders';

    /**
     * @var array Validation rules
     */
    public $rules = [
        'customer_id'   => 'required|integer|exists:jaber_sewing_customers,id',
        'stock_id'      => 'required|integer|exists:jaber_sewing_stocks,id',
        'due_date'      => 'nullable|date|after_or_equal:stock_date',
        'total'         => 'required|numeric|min:0',
        'total_price'   => 'required|numeric|min:0',
        'selling_price' => 'required|numeric|min:0',
    ];

    /**
     * @var array Relations
     * ملاحظة: لم يعد هناك علاقة model — الموديل مضمَّن في Stock نفسه.
     */
    public $belongsTo = [
        'customer' => [
            \Jaber\Sewing\Models\Customer::class,
            'key' => 'customer_id',
        ],
    ];

    public $hasMany = [
        'paids' => [
            \Jaber\Sewing\Models\Paid::class,
            'key' => 'order_id',
        ],
    ];

    /* ============================================================
     |  المدفوعات والمتبقي
     ============================================================ */

    /**
     * المدفوعات = مجموع amount لكل paids
     */
    public function getTotalPaidAttribute()
    {
        return $this->paids()->sum('amount');
    }

    public function getRemainingAmountAttribute()
    {
        if (!$this->selling_price) {
            return 0;
        }
        return max(0, $this->selling_price - $this->total_paid);
    }

    /* ============================================================
     |  filterFields — حساب total_price و selling_price من Stock
     ============================================================ */

    public function filterFields($fields, $context = null)
    {
        if (
            isset($fields->total->value) && !empty($fields->total->value) &&
            isset($fields->stock_id->value) && !empty($fields->stock_id->value)
        ) {
            $stock = Stock::with(['prices'])->find($fields->stock_id->value);

            if ($stock) {
                $unitCost = (float) $stock->unit_cost; // accessor من StocksPurchase
                $activePrice = $stock->prices()->where('status', true)->first();
                $sellingUnit = $activePrice ? (float) $activePrice->selling_unit_price : 0.0;

                $fields->total_price->value   = $unitCost * (float) $fields->total->value;
                $fields->selling_price->value = $sellingUnit * (float) $fields->total->value;
            } else {
                $fields->total_price->value   = 0;
                $fields->selling_price->value = 0;
            }
        } else {
            $fields->total_price->value   = 0;
            $fields->selling_price->value = 0;
        }
    }

    /* ============================================================
     |  Stock ID options — عرض كل المخزونات المتاحة
     |  (تمت إزالة الاعتماد على model_id)
     ============================================================ */

    public function getStockIdOptions()
    {
        // جلب كل المخزونات (بدون تصفية بنموذج)
        $stocks = \Jaber\Sewing\Models\Stock::orderBy('id', 'desc')->get();

        $options = [];
        foreach ($stocks as $stock) {
            // الكمية المستهلكة من هذا المخزون في الطلبات الأخرى (باستثناء الطلب الحالي إن كان تعديلًا)
            $used = \Jaber\Sewing\Models\Order::where('stock_id', $stock->id)
                ->when($this->id, function ($q) {
                    $q->where('id', '!=', $this->id); // استثناء الطلب الحالي عند التعديل
                })
                ->sum('total');

            $remaining = (float) $stock->total - (float) $used;

            // عرض المخزون فقط إذا كانت الكمية المتبقية أكبر من صفر
            if ($remaining > 0) {
                $label = sprintf(
                    '%s — متبقي: %s',
                    $stock->full_name, // accessor في Stock (يتضمن اسم الموديل + الكود + التاريخ + الكلفة ...)
                    $remaining
                );
                $options[$stock->id] = $label;
            }
        }

        return $options;
    }

    /* ============================================================
     |  التحقق قبل الحفظ — لا تتجاوز الكمية المتوفرة في المخزون
     ============================================================ */

    public function beforeValidate()
    {
        // إذا لم يكن stock_id أو total محددين، لا حاجة للتحقق
        if (!$this->stock_id || !$this->total) {
            return;
        }

        $stock = \Jaber\Sewing\Models\Stock::find($this->stock_id);
        if (!$stock) {
            return;
        }

        // حساب الكمية المستهلكة من هذا المخزون في الطلبات الأخرى (باستثناء الطلب الحالي)
        $used = \Jaber\Sewing\Models\Order::where('stock_id', $this->stock_id)
            ->when($this->id, function ($q) {
                $q->where('id', '!=', $this->id);
            })
            ->sum('total');

        $remaining = (float) $stock->total - (float) $used;

        if ((float) $this->total > $remaining) {
            // إضافة خطأ تحقق مرتبط بحقل total
            $this->errors()->add(
                'total',
                sprintf(
                    'الكمية المطلوبة (%s) أكبر من الكمية المتبقية في المخزون (%s).',
                    $this->total,
                    $remaining
                )
            );
        }
    }

    /* ============================================================
     |  قبل الحذف — منع الحذف إن وُجدت مدفوعات
     ============================================================ */

    /**
     * Perform actions before deleting
     *
     * @throws \ValidationException
     */
    public function beforeDelete()
    {
        foreach ($this->hasMany as $relation => $details) {
            if ($this->{$relation}->count() > 0) {
                throw new \ValidationException([
                    'name' => trans('jaber.sewing::lang.plugin.message_delete'),
                ]);
            }
        }
    }
}