<?php

namespace Jaber\SupportTranslateLocationWinter;

use Backend;
use Backend\Models\UserRole;
use System\Classes\PluginBase;
use Winter\Location\Controllers\Locations;
use Winter\Location\Models\Country;
use Winter\Location\Models\State;

/**
 * SupportTranslateLocationWinter Plugin Information File
 */
class Plugin extends PluginBase
{

    public $require = ['winter.translate'];

    /**
     * Returns information about this plugin.
     */
    public function pluginDetails(): array
    {
        return [
            'name'        => 'jaber.supporttranslatelocationwinter::lang.plugin.name',
            'description' => 'jaber.supporttranslatelocationwinter::lang.plugin.description',
            'author'      => 'Jaber',
            'icon'        => 'icon-leaf'
        ];
    }

    /**
     * Register method, called when the plugin is first registered.
     */
    public function register(): void {}

    /**
     * Boot method, called right before the request route.
     */
    public function boot(): void
    {
        Country::extend(function ($model) {
            $model->implement[] = 'Jaber\SupportTranslateLocationWinter\Behaviors\TranslateBackend';
        });
    
        State::extend(function ($model) {
            $model->implement[] = 'Jaber\SupportTranslateLocationWinter\Behaviors\TranslateBackend';
        });
    }
    
}
