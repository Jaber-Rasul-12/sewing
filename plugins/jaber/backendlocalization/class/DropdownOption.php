<?php 
namespace Jaber\Backendlocalization\Class;
use Lang;
use Cache;
use Config;
class DropdownOption{

    public static function getJaberOptions(){
        $localeOptions = [
            'ar'    => [Lang::get('system::lang.locale.ar'),    'flag-sa'],
            'en'    => [Lang::get('system::lang.locale.en'),    'flag-us'],
            'ku'    => [Lang::get('jaber.backendlocalization::lang.plugin.kurdish'),    'flag-ir'],
        ];

        $locales = Config::get('app.localeOptions', $localeOptions);

        // Sort locales alphabetically
        asort($locales);

        return $locales;
    }
}