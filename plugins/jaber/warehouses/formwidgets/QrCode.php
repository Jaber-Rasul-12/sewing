<?php

namespace Jaber\Warehouses\FormWidgets;

use Backend\Classes\FormWidgetBase;
use SimpleSoftwareIO\QrCode\Facades\QrCode as QrCodeS;
use Backend;


/**
 * QrCode Form Widget
 *  composer require simplesoftwareio/simple-qrcode
 * style = dot | square | round
 * backgroundColor = [red , green , blue |$alpha=null]
 * size = size px
 * color = [red , green , blue |$alpha=null]
 * modelName = null
 */
class QrCode extends FormWidgetBase
{
    /**
     * @inheritDoc
     */
    protected $defaultAlias = 'jaber_warehouses_qr_code';

    public $style = 'square';
    public $backgroundColor = [255, 255, 255];
    public $color = [255, 255, 255];
    public $size = 150;

    public $url = '';

    public $modelName = null;

    public $nameRelation = null;
    public $ModelRealtion = null;
    /**
     * @inheritDoc
     */
    public function init()
    {
        $this->fillFromConfig([
            'style',
            'backgroundColor',
            'color',
            'size',
            'url',
            'modelName',
            'nameRelation',
            'ModelRealtion',
        ]);

        $name = 'warehouses';
        $author = 'jaber';


        $this->url = Backend::url();
        if (is_null($this->nameRelation) && is_null($this->ModelRealtion)) {
            $this->checkPopp = false;
            $this->modelName = strtolower($this->modelName);
            $pop_url = "/$author/$name/" . str_plural($this->modelName) . "/preview/" . $this->model->id . "" . "";
            $this->url = is_null($this->modelName) ? $this->url : str_finish($this->url, $pop_url);
        } else {
            $this->checkPopp = true;
            $object = new $this->modelName;
            $recordFind = $object->find($this->model->id)->{$this->nameRelation}->id;
            $this->ModelRealtion = strtolower($this->ModelRealtion);
            $pop_url = "/$author/$name/" . str_plural($this->ModelRealtion) . "/preview/" . $recordFind  . "#" . $this->model->id;
            $this->url = is_null($this->ModelRealtion) ? $this->url : str_finish($this->url, $pop_url);
        }
    }

    /**
     * @inheritDoc
     */
    public function render()
    {


        $this->prepareVars();
        return $this->makePartial('qrcode');
    }

    /**
     * Prepares the form widget view data
     */
    public function prepareVars()
    {
        $this->vars['name'] = $this->formField->getName();
        $this->vars['value'] = $this->getLoadValue();
        $this->vars['model'] = $this->model;
        $this->vars['qrCodes'] = $this->qrCode();
        $this->vars['style'] = $this->style;
    }

    public function qrCode()
    {
        $qrCodes = [];
        $qrCodes['QrCode'] = QrCodeS::size($this->size)
            ->style($this->style)
            ->backgroundColor($this->backgroundColor[0], $this->backgroundColor[1], $this->backgroundColor[2])
            ->generate($this->url);
        return $qrCodes;
    }

    /**
     * @inheritDoc
     */
    public function loadAssets()
    {
        $this->addCss('css/qrcode.css', 'Jaber.Warehouses');
        $this->addJs('js/qrcode.js', 'Jaber.Warehouses');
    }

    /**
     * @inheritDoc
     */
    public function getSaveValue($value)
    {
        return \Backend\Classes\FormField::NO_SAVE_DATA;
    }
}
