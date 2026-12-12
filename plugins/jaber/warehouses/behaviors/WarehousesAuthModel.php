<?php

namespace Jaber\Warehouses\Behaviors;

use Jaber\Warehouses\Models\Warehouse;
use System\Classes\ModelBehavior;
// use BackendAuth;
class WarehousesAuthModel extends ModelBehavior
{


    public function __construct($model)
    {
        parent::__construct($model);
        // $this->model = $model;
        // $user =\Backend\Facades\BackendAuth::getUser();
        // dd($user);
    }



}
