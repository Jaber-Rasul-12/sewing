<?php namespace Jaber\Sewing\Models;

use Model;
// use Winter\Storm\Database\Builder;
// use BackendAuth;
/**
 * Model
 */
use Jacob\Logbook\Traits\LogChanges;
class Price extends Model
{
    use \Winter\Storm\Database\Traits\Validation;
           use LogChanges;
    public $logBookModelName = 'jaber.sewing::lang.plugin.prices';
  public static function changeLogBookDisplayColumn($column)
  {
    return 'jaber.sewing::lang.model.price.' . $column;
  }



   public  $fillable = ['stock_id', 'selling_unit_price', 'status'];

    /**
     * @var string The database table used by the model.
     */
    public $table = 'jaber_sewing_prices';

    /**
     * @var array Validation rules
     */
    public $rules = [
        // ✅ المفتاح الأجنبي: موجود فعلاً في جدول inputs
        'stock_id' => 'required|integer|exists:jaber_sewing_stocks,id',
        'selling_unit_price' =>'required|numeric',

        // ✅ الحالة: boolean (0 أو 1)
        'status' => 'required|boolean',
    ];
  

        public $belongsTo = [
        'stock' => [\Jaber\Sewing\Models\Stock::class, 'key' => 'stock_id'],
    ];


      public function beforeCreate()
    {
        if ($this->status) {
            $this->checkUniqueNameYear();
        }
    }

    public function beforeUpdate()
    {
        $originalValues = $this->getOriginal();
        if (($originalValues['status'] == false) && ($this->status == true)) {
            $this->checkUniqueNameYear();
        }
    }

    protected function checkUniqueNameYear()
    {
        $exists = self::where('stock_id', $this->stock_id)
            ->where('status', true)
            ->exists();

        if ($exists) {
            throw new \ValidationException(['status' => trans('jaber.sewing::lang.plugin.error_status_save')]);
        }
    }
}
