<?php namespace Jaber\Sewing\Models;

use Model;
// use Winter\Storm\Database\Builder;
// use BackendAuth;
/**
 * Model
 */
use Jacob\Logbook\Traits\LogChanges;
class SewingModel extends Model
{
    use \Winter\Storm\Database\Traits\Validation;
    
    
    
        use LogChanges;
  public $logBookModelName = 'jaber.sewing::lang.plugin.models';
  public static function changeLogBookDisplayColumn($column)
  {
    return 'jaber.sewing::lang.model.sewingmodel.' . $column;
  }



   



    /**
     * @var string The database table used by the model.
     */
    public $table = 'jaber_sewing_models';

    /**
     * @var array Validation rules
     */
   public $rules = [
        'name'          => 'required|string|min:2|max:150',
        'code'          => 'required|string|min:2|max:40|unique:jaber_sewing_models,code',
        'category_id'   => 'required|integer|exists:jaber_sewing_categories,id',
        'description'   => 'nullable|string|max:1000',
        'is_active'     => 'boolean',
    ];

     /**
     * @var array Relations
     */
    public $belongsTo = [
        'category' => [
            \Jaber\Sewing\Models\Category::class,
            'key' => 'category_id',
        ],
    ];

    public $hasMany = [

            'orders' => [
        \Jaber\Sewing\Models\Order::class,
        'key' => 'model_id',
    ],
        'model_items' => [
            \Jaber\Sewing\Models\ModelItem::class,
            'key' => 'model_id',
        ],
    ];



            public $attachMany = [
        'photos' => 'System\Models\File'
    ];

    public function getFullNameAttribute()
{
    $name = trim((string) $this->name);
    $code = trim((string) $this->code);

    $fullName = $code !== ''
        ? sprintf('%s (%s)', $name, $code)
        : $name;

    // Optional: include the category name if it's loaded.
    if ($this->category && !empty($this->category->name)) {
        $fullName .= ' — ' . $this->category->name;
    }

    return $fullName;
}

         public function getTotalPriceAttribute()
     {
     
         return $this->model_items->sum('total');
     }


                            /**
     * Perform actions before deleting 
     *
     * @throws \ValidationException
     */
    public function beforeDelete()
    {
        foreach ($this->hasMany as $relation => $details) {
            if ($this->{$relation}->count() > 0) {
                throw new \ValidationException(['name' => trans('jaber.sewing::lang.plugin.message_delete')]);
            }
        }
    }



}
