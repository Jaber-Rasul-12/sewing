<?php namespace Jaber\Sewing\Models;

use Model;
// use Winter\Storm\Database\Builder;
// use BackendAuth;
/**
 * Model
 */
use \Winter\Storm\Database\Traits\Purgeable;

use Jacob\Logbook\Traits\LogChanges;
class ModelItem extends Model
{
    use \Winter\Storm\Database\Traits\Validation;

        use \Winter\Storm\Database\Traits\Nullable;

        
        use LogChanges;
        use Purgeable;
        
        protected $nullable = ['unit_id'];
        protected $purgeable = ['avilable_quantity'];

  public $logBookModelName = 'jaber.sewing::lang.plugin.modelitems';
  public static function changeLogBookDisplayColumn($column)
  {
    return 'jaber.sewing::lang.model.modelitem.' . $column;
  }
 
    
    



   



    /**
     * @var string The database table used by the model.
     */
    public $table = 'jaber_sewing_model_items';

    /**
     * @var array Validation rules
     */
    public $rules = [
        'model_id'    => 'required|integer|exists:jaber_sewing_models,id',
        'material_id' => 'nullable|integer|exists:jaber_sewing_materials,id',
        'unit_id'     => 'nullable|integer|exists:jaber_sewing_units,id',
        'quantity'    => 'required|numeric',
        // 'unit_price'  => 'required|numeric',
        'total'       => 'nullable|numeric',
    ];

   

       public $belongsTo = [
        'model'    => [\Jaber\Sewing\Models\SewingModel::class,  'key' => 'model_id'],
        'material' => [\Jaber\Sewing\Models\Material::class,     'key' => 'material_id'],
        'unit'     => [\Jaber\Sewing\Models\Unit::class,         'key' => 'unit_id'],
    ];

      public function getDropdownOptions($fieldName, $value, $formData)
  {
    return [];
  }






  public function getUnitIdOptions()
  {
    if ( isset($this->material->id) && !empty($this->material->id)) {
      return Unit::whereHas('materials',function ($query) {
          $query->where('material_id', $this->material->id);
      })->get()->lists('name', 'id');
    } else {
      return [];
    }
  }
  //   public function filterFields($fields, $context = null)
  // {

    
  



  //   if (isset($fields->material) && !empty($fields->material->value) && isset($fields->unit_id) && !empty($fields->unit_id->value)) {
  //       $fields->unit_price->value = Purchase::where('material_id' , $fields->material->value)->where('unit_id' , $fields->unit_id->value)->get()->first()->unit_price;


        
  //   }else{
  //       $fields->unit_price->value = 0;
  //   }

  //   if (isset($fields->unit_price) && !empty($fields->unit_price->value) && isset($fields->quantity) && !empty($fields->quantity->value)) {
  //       $fields->total->value = $fields->unit_price->value * $fields->quantity->value;

        
  //   }else{
  //       $fields->total->value = 0;
  //   }
  // }



}


