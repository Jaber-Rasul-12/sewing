<?php namespace Jaber\Hr\Controllers;

use Backend\Classes\Controller;
use BackendMenu;

class EmployeeContracts extends Controller
{
    public $implement = [        'Backend\Behaviors\ListController',        'Backend\Behaviors\FormController'    ];
    
    public $listConfig = 'config_list.yaml';
    public $formConfig = 'config_form.yaml';

    public $requiredPermissions = [
        'jaber.hr::lang.plugin.employee_contracts' 
    ];

    public function __construct()
    {
        parent::__construct();
        BackendMenu::setContext('Jaber.Hr', 'menu_hr', 'employee_contracts');
    }

      public function formGetRedirectUrl($context = null, $model = null)
    {
        $url = post('url');
        if (($url == 'create') && !empty($url)) {
            return "jaber/hr/employeecontracts/create";
        } else if (($url == 'preview') && !empty($url)) {
            return "jaber/hr/employeecontracts/$url/$model->id";
        } else {
            if ((post("close") == 1) && !empty(post("close"))) {
                return "jaber/hr/employeecontracts";
            } else {
                return "jaber/hr/employeecontracts/update/$model->id";
            }
        }
    }

    public function preview($id = null)
{
    // $this->addCss('/plugins/jaber/hr/assets/css/contract.css', 'Jaber.Hr');
    // نستخدم preview الافتراضي لعرض الصفحة، لكن القالب سيستدعي partial العقد
    return parent::preview($id);
}

public function printall($id = null)
{
    // $this->addCss('/plugins/jaber/hr/assets/css/contract.css', 'Jaber.Hr');
    $this->pageTitle = 'طباعة العقود';

    $with = [
        'employee.department',
        'employee.designation',
        'employee.branch',
        'employee.work_shift',
        'employee_level',
        'currency',
        'center',
    ];

    if ($id) {
        $contracts = \Jaber\Hr\Models\EmployeeContract::with($with)
            ->where('id', $id)->get();
    } else {
        $contracts = \Jaber\Hr\Models\EmployeeContract::with($with)
            ->where('status', 1)
            ->orderBy('id')
            ->get();
    }

    if ($contracts->isEmpty()) {
        \Flash::error('لا توجد عقود للطباعة.');
        return \Backend::redirect('jaber/hr/employeecontracts');
    }

    $this->vars['contracts'] = $contracts;
}
public function print($id = null)
{

// $this->addCss('/plugins/jaber/hr/assets/css/contract.css', 'Jaber.Hr');
    if (!$id) {
        return \Backend::redirect('jaber/hr/employeecontracts');
    }

    $contract = \Jaber\Hr\Models\EmployeeContract::with([
        'employee.department',
        'employee.designation',
        'employee.branch',
        'employee.work_shift',
        'employee_level',
        'currency',
        'center',
    ])->find($id);

    if (!$contract) {
        \Flash::error('العقد غير موجود.');
        return \Backend::redirect('jaber/hr/employeecontracts');
    }

    $this->vars['contract'] = $contract;
}
}
