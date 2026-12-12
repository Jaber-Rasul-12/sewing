<?php

namespace Jaber\Warehouses\Controllers;

use Jaber\Warehouses\Models\CardProduct;
use Jaber\Warehouses\Models\Settings;
use Jaber\Warehouses\Models\Unit;
use Jaber\Warehouses\Models\UnitsCardProduct;
use Backend\Classes\Controller;
use BackendMenu;

class CardProducts extends Controller
{
    public $implement = ['Backend\Behaviors\ListController',        'Backend\Behaviors\FormController', 'Backend\Behaviors\RelationController'];

    public $listConfig = 'config_list.yaml';
    public $formConfig = 'config_form.yaml';
    public $relationConfig = 'relation_config.yaml';
    public $requiredPermissions = [
        'card_products'
    ];

    public function __construct()
    {
        parent::__construct();
        BackendMenu::setContext('Jaber.Warehouses', 'warehouses', 'card_products');
    }

    public function camerascan() {}

    public function onPreviewScanner()
    {
        $this->addCss('/plugins/jaber/warehouses/assets/css/scanner.css', 'Jaber.Warehouses');
        $this->addJs('/plugins/jaber/warehouses/assets/js/html5-qrcode.min.js', 'Jaber.Warehouses');
        // $this->addJs('/plugins/Jaber/warehouses/assets/js/scanner.js', 'Jaber.Warehouses');

        return $this->makePartial('poppinscanner.htm');
    }


    public function formGetRedirectUrl($context = null, $model = null)
    {
        if ($context == 'create') {
            return "jaber/warehouses/cardproducts/update/$model->id#primarytab-jaberwarehouseslangmodelscard-productunit";
        } else {
            return $this->asExtension('FormController')->formGetRedirectUrl($context, $model);
        }
    }

    public function relationExtendViewWidget($widget, $field, $model)
    {
        if (!$model instanceof CardProduct) {
            return;
        }
        $widget->bindEvent('list.extendColumns', function () use ($widget) {
            if (!Settings::get('price')) {
                $widget->removeColumn('price');
            }
        });
    }

    /**
     * Extend the manage widget for relations.
     *
     * @param \Backend\Widgets\Form $widget The form widget instance.
     * @param string $field The field name being processed.
     * @param \Model $model The model instance associated with the form.
     * @return void
     */
    public function relationExtendManageWidget($widget, $field, $cardProducts)
    {
        if ($field == 'units_card_products') {
            $widget->fields['unit_id']['options'] = $this->getUnitsOptions($cardProducts);
            $levelOptions = $this->getLevelOptions($cardProducts);
            $widget->fields['level']['options'] = $levelOptions;
            $arrya_key =  array_key_first($levelOptions);
            $widget->fields['level']['default'] = $levelOptions ? $arrya_key : null;
            if ($arrya_key == 'one') {
                $widget->fields['quantity']['default'] = 1;
                $widget->fields['quantity']['readOnly'] = true;
            }
            if (!Settings::get('price')) {
                $widget->bindEvent('form.extendFields', function () use ($widget) {
                    $widget->removeField('price');
                });
            }
        }
    }


    private function getUnitsOptions($cardProducts)
    {
        if ($cardProducts->units_card_products->isNotEmpty()) {
            if ($cardProducts->units_card_products->count() > 3) {
                return [];
            } else {
                $all_id = $cardProducts->units_card_products->pluck('unit.id')->toArray();
                return Unit::whereNotIn('id', $all_id)->get()->lists('name', 'id');
            }
        } else {
            return Unit::get()->lists('name', 'id');
        }
    }

    private function getLevelOptions($cardProducts)
    {
        if ($cardProducts->units_card_products->isNotEmpty()) {
            if ($cardProducts->units_card_products->count()  == 1) {
                return ['tow' => trans('jaber.warehouses::lang.controllers.card_products.tow')];
            } else if ($cardProducts->units_card_products->count()  == 2) {
                return ['three' => trans('jaber.warehouses::lang.controllers.card_products.three')];
            } else {
                return [];
            }
        } else {
            return ['one' => trans('jaber.warehouses::lang.controllers.card_products.one')];
        }
    }
}
