<?php

namespace Jaber\Warehouses\Controllers;

use Jaber\Warehouses\Models\InputDetail;
use Jaber\Warehouses\Models\ReportOutput;
use Jaber\Warehouses\Models\Settings;
use Jaber\Warehouses\Models\Warehouse;
use Jaber\Warehouses\Models\Zone;
use Backend\Classes\Controller;
use BackendMenu;
use Flash;
use Response;
use Validator;
use Redirect;
use Backend;

class ReportOutputs extends Controller
{
    public $implement = ['Backend\Behaviors\ListController',        'Backend\Behaviors\FormController', 'Backend\Behaviors\RelationController'];

    public $listConfig = 'config_list.yaml';
    public $formConfig = 'config_form.yaml';
    public $relationConfig = 'relation_config.yaml';
    public $requiredPermissions = [
        'report_outputs'
    ];

    public function __construct()
    {
        parent::__construct();
        BackendMenu::setContext('Jaber.Warehouses', 'warehouses', 'report_outputs');
    }


    public function update($id, $context = null)
    {

        if (!$this->user->hasPermission(['reportoutput_permision_status'])) {
            $model = $this->formCreateModelObject();
            $record = $model->find($id);
            if (!$record->status) {
                return Redirect::to(Backend::url() . "/jaber/warehouses/reportoutputs/preview/$record->id");
            }
        }
        return $this->asExtension('FormController')->update($id, $context);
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
        $this->addCss('/plugins/jaber/warehouses/assets/filesignatore/jquery.signaturepad.css', 'Jaber.Warehouses');
        $this->addJs('/plugins/jaber/warehouses/assets/filesignatore/jquery.signaturepad.js', 'Jaber.Warehouses');
        $this->addJs('/plugins/jaber/warehouses/assets/filesignatore/json2.min.js', 'Jaber.Warehouses');
        return $this->asExtension('FormController')->preview($id, $context);
    }

    public function formGetRedirectUrl($context = null, $model = null)
    {
        if ($context == 'update') {
            $url = post('url');
            if (isset($url) && $url == 'preview') {
                return "jaber/warehouses/reportoutputs/$url/$model->id";
            } else {
                if ($url == 'closeinput') {
                    $model->update(['status' => false]);
                    $model->updateOutputDetailsStatus(false);
                }
                return "jaber/warehouses/reportoutputs/";
            }
        }
        return $this->asExtension('FormController')->formGetRedirectUrl($context, $model);
    }

    public function relationExtendViewWidget($widget, $field, $model)
    {
        if (!$model instanceof ReportOutput) {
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
    public function relationExtendManageWidget($widget, $field, $reportoutputs)
    {

        if ($field == 'output_details') {
            $widget->fields['warehouse_id']['options'] = $this->getOptions($reportoutputs->warehouse_id, 'warhouse');
            $widget->fields['warehouse_id']['default'] = $reportoutputs->warehouse_id;
            $widget->fields['zone_id']['options'] = $this->getOptions($reportoutputs->warehouse_id, 'zone');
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
        }
    }

    public function onGetInputData()
    {
        $data = post();
        $rules = [
            'input_details_id' => 'required||exists:jaber_warehouses_input_details,id',
        ];
        $validation = Validator::make($data, $rules);
        if ($validation->fails()) {
            throw new \ValidationException($validation);
        }
        $input_detail = InputDetail::where('id', post('input_details_id'))->get()->first();
        return response()->json(['zone_id' => $input_detail->zone_id, 'card_product_id' => $input_detail->card_product_id]);
    }
}
