<?php

namespace Jaber\SupportTranslateLocationWinter\Behaviors;

use System\Classes\ModelBehavior;
use Winter\Location\Models\Country;
use Winter\Location\Models\State;

class SupportTranslateLocation extends ModelBehavior
{

    public function __construct($model)
    {
        parent::__construct($model);
        $this->model = $model;
    }


    public function getCountryIdOptions()
    {
        return Country::isEnabled()->orderBy('is_pinned', 'desc')->orderBy('name', 'asc')->get()->lists('nameTranslate', 'id');
    }

    public function getStateIdOptions()
    {

        return State::whereCountryId($this->model->country_id)->isEnabled()->orderBy('name', 'asc')->get()->lists('nameTranslate', 'id');
    }
}
