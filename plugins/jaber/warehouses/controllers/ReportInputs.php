<?php

namespace Jaber\Warehouses\Controllers;

use Jaber\Warehouses\Models\CardProduct;
use Jaber\Warehouses\Models\ReportInput;
use Jaber\Warehouses\Models\Settings;
use Jaber\Warehouses\Models\Warehouse;
use Jaber\Warehouses\Models\Zone;
use Backend\Classes\Controller;
use BackendMenu;
use Flash;
use Redirect;
use Backend;

class ReportInputs extends Controller
{
    public $implement = ['Backend\Behaviors\ListController',        'Backend\Behaviors\FormController', 'Backend\Behaviors\RelationController'];

    public $listConfig = 'config_list.yaml';
    public $formConfig = 'config_form.yaml';
    public $relationConfig = 'relation_config.yaml';
    public $requiredPermissions = [
        'report_inputs'
    ];

    public function __construct()
    {

        parent::__construct();
        BackendMenu::setContext('Jaber.Warehouses', 'warehouses', 'report_inputs');
    }

    public function formGetRedirectUrl($context = null, $model = null)
    {
        if ($context == 'update') {
            $url = post('url');
            if (isset($url) && $url == 'preview') {
                return "jaber/warehouses/reportinputs/$url/$model->id";
            } else {
                if ($url == 'closeinput') {
                    // $model = $this->formCreateModelObject();
                    $model->update(['status' => false]);
                    $model->updateInputDetailsStatus(false);
                }
                return "jaber/warehouses/reportinputs/";
            }
        }
        return $this->asExtension('FormController')->formGetRedirectUrl($context, $model);
    }

    /**
     * {@inheritDoc}
     */
    public function listInjectRowClass($record, $definition = null)
    {
        if (!$record->status) {
            return 'safe disabled';
        }
    }

    public function preview($id, $context = null)
    {
        $this->addCss('/plugins/jaber/warehouses/assets/css/checkQrCodeUrl.css', 'Jaber.Warehouses');
        $this->addJs('/plugins/jaber/warehouses/assets/js/checkQrcodeUrl.js', 'Jaber.Warehouses');
        $this->addCss('/plugins/jaber/warehouses/assets/filesignatore/jquery.signaturepad.css', 'Jaber.Warehouses');
        $this->addJs('/plugins/jaber/warehouses/assets/filesignatore/jquery.signaturepad.js', 'Jaber.Warehouses');
        $this->addJs('/plugins/jaber/warehouses/assets/filesignatore/json2.min.js', 'Jaber.Warehouses');
        return $this->asExtension('FormController')->preview($id, $context);
    }

    public function update($id, $context = null)
    {

        if (!$this->user->hasPermission(['reportinput_permision_status'])) {
            $model = $this->formCreateModelObject();
            $record = $model->find($id);
            if (!$record->status) {
                return Redirect::to(Backend::url() . "/jaber/warehouses/reportinputs/preview/$record->id");
            }
        }

        return $this->asExtension('FormController')->update($id, $context);
    }


    public function onPreviewScanner()
    {
        $this->addCss('/plugins/jaber/warehouses/assets/css/scanner.css', 'Jaber.Warehouses');
        $this->addJs('/plugins/jaber/warehouses/assets/js/html5-qrcode.min.js', 'Jaber.Warehouses');
        // $this->addJs('/plugins/jaber/warehouses/assets/js/scanner.js', 'jaber.Warehouses');

        return $this->makePartial('poppinscanner.htm');
    }
    public function relationExtendViewWidget($widget, $field, $model)
    {
        if (!$model instanceof ReportInput) {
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
    public function relationExtendManageWidget($widget, $field, $reportinputs)
    {
        if ($field == 'input_details') {
            $widget->fields['warehouse_id']['options'] = $this->getOptions($reportinputs->warehouse_id, 'warhouse');
            $widget->fields['warehouse_id']['default'] = $reportinputs->warehouse_id;
            $widget->fields['zone_id']['options'] = $this->getOptions($reportinputs->warehouse_id, 'zone');
            $widget->fields['card_product_id']['options'] = $this->getOptions($reportinputs->warehouse_id, 'card_product');
            if (!Settings::get('price')) {
                $widget->bindEvent('form.extendFields', function () use ($widget) {
                    $widget->removeField('price');
                });
            }
        }
    }
    private function getOptions($warehouse_id, string $name): array
    {
        if ($name == 'warhouse') {
            return Warehouse::where('id', $warehouse_id)->get()->lists('name', 'id');
        } else if ($name == 'zone') {
            return Zone::where('warehouse_id', $warehouse_id)->get()->listsNested('name', 'id');
        } else if ($name == 'card_product') {
            return CardProduct::where('warehouse_id', $warehouse_id)->get()->lists('FullQualityName', 'id');
        }
    }
}
