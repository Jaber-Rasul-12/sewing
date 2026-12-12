<?php

namespace Jaber\Warehouses\Listwidgets;

use Backend\Classes\ListColumn;
use Model;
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
class QrCodeList
{
    private static $defaultFieldConfig = [
        'style' => 'square',
        'backgroundColor' => [255, 255, 255],
        'color' => '',
        'size' => 150,
        'url' => '',
        'modelName' => '',
        'nameRelation'=>null,
        'ModelRealtion'=>null,

    ];

    private $name;
    private $value;
    private $column;
    private $record;
    private $config;

    /**
     * Render the QR code as HTML
     * 
     * @param            $value
     * @param ListColumn $column
     * @param Model      $record
     *
     * @return string HTML
     */
    public static function render($value, ListColumn $column, $record)
    {
        $field = new self($value, $column, $record);

        $config = $field->getConfig();
        $field->config = $config;
        $qrCodes = $field->qrCode();
        // HTML for rendering the QR code in a list
        return $qrCodes;
    }

    /**
     * Generate QR code based on configuration
     */
    public function qrCode()
    {
        $name = 'warehouses';
        $author = 'jaber';
        $this->config['url'] = Backend::url();
        if(is_null($this->config['nameRelation']) && is_null($this->config['ModelRealtion'])){
            $this->config['modelName'] = strtolower($this->config['modelName']);
            $pop_url = "/$author/$name/" . str_plural($this->config['modelName']) . "/update/" . $this->record->id . "" . "";
            $this->config['url'] = is_null($this->config['modelName']) ? $this->config['url'] : str_finish($this->config['url'], $pop_url);
            // Use configuration parameters from the $this->config array
            return QrCodeS::size($this->config['size'])
                ->style($this->config['style'])
                ->backgroundColor($this->config['backgroundColor'][0], $this->config['backgroundColor'][1], $this->config['backgroundColor'][2])
                ->generate($this->config['url']);
        }else{
           $object = new $this->config['modelName'];
           $recordFind = $object->find($this->record->id)->{$this->config['nameRelation']}->id;
           $this->config['ModelRealtion'] = strtolower($this->config['ModelRealtion']);
           $pop_url = "/$author/$name/" . str_plural($this->config['ModelRealtion']) . "/update/" . $recordFind  . "#" . $this->record->id;
           $this->config['url'] = is_null($this->config['ModelRealtion']) ? $this->config['url'] : str_finish($this->config['url'], $pop_url);
           return QrCodeS::size($this->config['size'])
           ->style($this->config['style'])
           ->backgroundColor($this->config['backgroundColor'][0], $this->config['backgroundColor'][1], $this->config['backgroundColor'][2])
           ->generate($this->config['url']);
        }
       
    }

    /**
     * Constructor
     *
     * @param            $value
     * @param ListColumn $column
     * @param Model      $record
     */
    public function __construct($value, ListColumn $column, $record)
    {
        $this->name = $column->columnName;
        $this->value = $value;
        $this->column = $column;
        $this->record = $record;
        $this->config = array_merge(self::$defaultFieldConfig, $column->config); // Merge default config with column config
    }

    /**
     * Get configuration value
     *
     * @param string|null $config
     * @return mixed
     */
    private function getConfig($config = null)
    {
        return data_get($this->config, $config);
    }
}