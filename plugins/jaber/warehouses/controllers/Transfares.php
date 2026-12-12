<?php namespace Jaber\Warehouses\Controllers;

use Jaber\Warehouses\Models\Settings;
use Backend\Classes\Controller;
use BackendMenu;

class Transfares extends Controller
{
    public $implement = [        'Backend\Behaviors\ListController',        'Backend\Behaviors\FormController'    ];
    
    public $listConfig = 'config_list.yaml';
    public $formConfig = 'config_form.yaml';

    public $requiredPermissions = [
        'transfares' 
    ];

    public function __construct()
    {
        parent::__construct();
        BackendMenu::setContext('Jaber.Warehouses', 'warehouses', 'transfares');
    }


    public function onFormToTransfare()
    {     
        $this->addCss('/plugins/jaber/warehouses/assets/css/card.css', 'Jaber.Warehouses');
        $model = $this->formCreateModelObject();
        $query = $model->with(['report_input' , 'report_output'])->where('id' , post('record_id'))->get()->first();
        $this->vars['record'] = $query;
        return $this->makePartial('from_to_transfare');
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

    public function listExtendColumns($list)
    {
        if(!Settings::get('price')){
            $list->removeColumn('price');
        }
    }

    public function formExtendFields($form)
    {
        if(!Settings::get('price')){
            $form->removeField('price');
        }
    }
}
