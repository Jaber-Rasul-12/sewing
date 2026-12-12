<?php

namespace Jaber\Backendlocalization\Class;

use Lang;
use Request;
use DB;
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
 *  public $implement = ['Winter.Translate.Behaviors.TranslatableModel'];
 *  public $translatable = ['name'];
 * 
 *  use Jaber\Backendlocalization\Class\TranslateBackend;
 *  
 * 
 * 
 * @author Jaber Rasul 
 * @package Jaber
 * 
 */

trait TranslateBackend
{
    /**
     * Summary of __get
     * @param mixed $name
     * @return mixed
     */

     
     public function __get($name)
     {
         if (in_array($name, $this->translatable)) {
 
             $url = Request::url();
             if (strpos($url, 'update') !== false) {
                 return $this->getAttributeTranslated($name, 'en');
             } else {
                 return $this->getAttributeTranslated($name, Lang::getLocale());
             }
         }
         return parent::__get($name);
     }

     public function getNameTranslateAttribute()
     {
         $language = Lang::getLocale();
         $data = DB::table('winter_translate_attributes')->select('attribute_data')
             ->where('locale', $language)
             ->where('model_id', $this->id)->where('model_type', get_class())->get()->first();
             return (isset($data)) ? json_decode($data->attribute_data)->name : $this->attributes['name'];         
     }
}
