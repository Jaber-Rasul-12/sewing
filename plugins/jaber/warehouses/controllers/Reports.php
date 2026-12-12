<?php

namespace Jaber\Warehouses\Controllers;

use Jaber\Warehouses\Models\ReportInput;
use Jaber\Warehouses\Models\ReportOutput;
use Jaber\Warehouses\Models\Warehouse;
use BackendMenu;
use Backend\Classes\Controller;
use BackendAuth;
use Flash;
use Winter\Storm\Support\Facades\Validator;
use ValidationException;

/**
 * Reports Backend Controller
 */
class Reports extends Controller
{


    public $requiredPermissions = [
        'reports'
    ];

    public function __construct()
    {
        parent::__construct();

        BackendMenu::setContext('Jaber.Warehouses', 'warehouses', 'reports');
        $this->pageTitle = trans('jaber.warehouses::lang.controllers.reports.reports');
    }

    public function index()
    {
        $this->addCss('/plugins/jaber/warehouses/assets/filesignatore/jquery.signaturepad.css', 'Jaber.Warehouses');
        $this->addJs('/plugins/jaber/warehouses/assets/filesignatore/jquery.signaturepad.js', 'Jaber.Warehouses');
        $this->addJs('/plugins/jaber/warehouses/assets/filesignatore/json2.min.js', 'Jaber.Warehouses');
    }

    public function onGetOptions()
    {
        $warehouse = Warehouse::get()->lists('name', 'id');
        return [
            'results' => $warehouse
        ];
    }
    public function onReports()
    {
        $from_date = post('from_date');
        $to_date = post('to_date');
        $outputs_reports = post('outputs_reports');
        $inputs_reports = post('inputs_reports');
        $warehouse_id = post('warehouse_id');
        $rules = [
            'from_date' => 'required|date',
            'to_date' => 'required|date|after_or_equal:from_date',
            'warehouse_id' => 'required',
        ];
        $messages = [
            'from_date.required' => trans('jaber.warehouses::lang.controllers.reports.message1'),
            'to_date.required' => trans('jaber.warehouses::lang.controllers.reports.message2'),
            'to_date.after_or_equal' => trans('jaber.warehouses::lang.controllers.reports.message3'),
            'warehouse_id.required' => trans('jaber.warehouses::lang.controllers.reports.message4'),
        ];
        $validator = Validator::make(post(), $rules, $messages);
        $outputs = null;
        $inputs = null;
        if ($validator->fails()) {
            throw new ValidationException($validator);
        } else {
            if ($inputs_reports) {
                $inputs = ReportInput::where('warehouse_id', $warehouse_id)->whereBetween('created_at', [$from_date, $to_date])->with(['input_details'])->get();
            }
            if ($outputs_reports) {
                $outputs = ReportOutput::where('warehouse_id', $warehouse_id)->whereBetween('created_at', [$from_date, $to_date])->with(['output_details'])->get();
            }
        }
        return [
            '.form-preview' => $this->makePartial('preview', ['inputs' => $inputs, 'outputs' => $outputs , 'from_date'=>$from_date , 'to_date'=>$to_date , 'full_name_user'=>BackendAuth::getUser()->full_name]),
        ];
    }
}
