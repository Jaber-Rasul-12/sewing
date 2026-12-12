<?php

namespace Jaber\Backendlocalization\Behaviors;

use Lang;
use Request;
use DB;
use System\Classes\ModelBehavior;

/**
 * 
 * It does this algorithmically by dynamically translating the fields using the winter package winter/wn-translate-plugin
 * 
 * @requires
 * Install Winter Translate 
 * 
 * 1- composer require winter/wn-translate-plugin
 * 2- php artisan winter:up
 * Or 
 * @see https://github.com/wintercms/wn-translate-plugin
 *  
 * 
 * 
 * @use 
 * 
 *  public $implement = ['Winter.Translate.Behaviors.TranslatableModel' , 'Jaber.Backendlocalization.Behaviors.TranslateBackend'];
 *  public $translatable = ['name'];
 *  
 * 
 * 
 * @author Jaber Rasul 
 * @package Jaber
 * 
 */

class TranslateBackend extends ModelBehavior
{
    /**
     * Constructor
     */
    public function __construct($model)
    {
        parent::__construct($model);
        $this->model = $model;
    }
    /**
     * Summary of __get
     * @param mixed $name
     * @return mixed
     */

     
     public function __get($name)
     {
         if (in_array($name, $this->model->translatable)) {
 
             $url = Request::url();
             if (strpos($url, 'update') !== false) {
                 return $this->model->getAttributeTranslated($name, 'en');
             } else {
                 return $this->model->getAttributeTranslated($name, Lang::getLocale());
             }
         }
         return parent::__get($name);
     }

     public function getNameTranslateAttribute()
     {
        
         $language = Lang::getLocale();
         $data = DB::table('winter_translate_attributes')->select('attribute_data')
             ->where('locale', $language)
             ->where('model_id', $this->model->id)->where('model_type', get_class($this->model))->get()->first();
             return (isset($data)) ? json_decode($data->attribute_data)->name : $this->model->attributes['name'];         
     }
}
