<?php

namespace Jaber\SupportTranslateLocationWinter\Behaviors;

use Lang;
use Request;
use DB;
use Winter\Storm\Extension\ExtensionBase;

/**
 * TranslateBackend Behavior
 * 
 * This behavior allows dynamic translation of model fields using the Winter Translate plugin.
 * 
 * @requires winter/wn-translate-plugin
 * 
 * Usage:
 * 
 * In the model:
 * 
 * public $implement = ['Jaber.Backendlocalization.Behaviors.TranslateBackend'];
 * public $translatable = ['name'];
 * 
 * @package Jaber
 * @author JaberRasul 
 */
class TranslateBackend extends ExtensionBase
{
    /**
     * @var object The model instance using this behavior
     */
    protected $model;

    /**
     * Constructor to initialize the model with behavior.
     * 
     * @param \Winter\Storm\Database\Model $model
     */
    public function __construct($model)
    {
        $this->model = $model;
    }

    public function getNameAttribute()
    {
        $url = Request::url();
        $locale = (strpos($url, 'update') !== false) ? 'en' : Lang::getLocale();
        return $this->model->getAttributeTranslated('name', $locale);
    }

    /**
     * Get the translated 'name' attribute.
     *
     * @return string
     */
    public function getNameTranslateAttribute()
    {
        $language = Lang::getLocale();
        $data = DB::table('winter_translate_attributes')
            ->select('attribute_data')
            ->where('locale', $language)
            ->where('model_id', $this->model->id)
            ->where('model_type', get_class($this->model))
            ->first();

        return $data ? json_decode($data->attribute_data)->name : $this->model->attributes['name'];
    }
}
