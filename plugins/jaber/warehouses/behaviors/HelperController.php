<?php

namespace Jaber\Warehouses\Behaviors;

use Jaber\Warehouses\Models\Warehouse;
use Jaber\Warehouses\Models\Zone;
use Str;
use Backend;
use Backend\Classes\ControllerBehavior;
use BackendAuth;
use Flash;

/**
 * Adds features for working with backend forms. This behavior
 * will inject CRUD actions to the controller -- including create,
 * update and preview -- along with some relevant AJAX handlers.
 *
 * Each action supports a custom context code, allowing fields
 * to be displayed or hidden on a contextual basis, as specified
 * by the form field definitions or some other custom logic.
 *
 * This behavior is implemented in the controller like so:
 *
 *     public $implement = [
 *         \Jaber\Warehouses\Behaviors\HelperController::class,
 *     ];
 *
 *     public $formConfig = 'config_form.yaml';
 *
 * The `$formConfig` property makes reference to the form configuration
 * values as either a YAML file, located in the controller view directory,
 * or directly as a PHP array.
 *
 * @package Jaber\Warehouses
 * @author Jaber Rasul 
 */
class HelperController extends ControllerBehavior
{

    /**
     * @var array Configuration values that must exist when applying the primary config file.
     * - modelClass: Class name for the model
     * - form: Form field definitions
     */
    protected $requiredConfig = ['modelClass', 'form'];


    /**
     * @var \Winter\Storm\Database\Model|\Winter\Storm\Halcyon\Model The initialized model used by the form.
     */
    protected $model;

    /**
     * @var mixed Configuration for this behaviour
     */
    public $formConfig = 'config_form.yaml';

    /**
     * Behavior constructor
     * @param \Backend\Classes\Controller $controller
     */
    public function __construct($controller)
    {
        parent::__construct($controller);

        /*
         * Build configuration
         */
        $this->config = $this->makeConfig($controller->formConfig ?: $this->formConfig, $this->requiredConfig);
        $this->config->modelClass = Str::normalizeClassName($this->config->modelClass);
    }




    /**
     * Activate selected items.
     *
     * This method is triggered when the user performs an "Activate" action on selected items.
     * It receives the list of checked items, retrieves each item from the database, and updates
     * the 'is_active' field to true for each selected item. This method assumes 'is_active' is a 
     * field in the model that represents the activation status. After updating the items, it triggers
     * a list refresh to reflect the changes in the backend list view.
     *
     * @return mixed Returns the result of the list refresh operation.
     */

    public function onActive()
    {
        if (is_null($this->onCheckEmptyRequest())) {
            Flash::error(trans('jaber.warehouses::lang.behaviors.helpercontroller.onactive.message1'));
            return;
        } else {
            $checkedItems = post('checked', []);
            try {
                $model = $this->formCreateModelObject();
                foreach ($checkedItems as $itemId) {
                    $item = $model::find($itemId);
                    if ($item) {
                        $item->update(['status' => true]);
                    }
                }
                Flash::success(trans('jaber.warehouses::lang.behaviors.helpercontroller.onactive.message2'));
                return $this->controller->listRefresh();
            } catch (\Exception $ex) {
                Flash::error(trans('jaber.warehouses::lang.behaviors.helpercontroller.onactive.message3') . ' : ' . $ex->getMessage());
                return $this->controller->handleError($ex);
            }
        }
    }
    /**
     * this is mthod is render model to nested tree and show of onRenderTreeList
     * @return void
     */
    public function onRenderTreeList()
    {
        $this->addCss('/plugins/jaber/warehouses/assets/css/treeView.css', 'Jaber.Warehouses');
        $model = $this->formCreateModelObject();
        $this->vars['nestedTree'] = $model::get()->toNested();
        return ['#Lists' => $this->makePartial('list_tree')];
    }
    public function onUpdateTreeList()
    {
        $this->addCss('/plugins/jaber/warehouses/assets/css/treeView.css', 'Jaber.Warehouses');
        $model = $this->formCreateModelObject();
        $this->vars['nestedTree'] = $model::where('warehouse_id', post('warhousesid'))->get()->toNested();
        return ['#Lists' => $this->makePartial('list_tree')];
    }

    //metho for get information center popp
    public function onPreviewTree()
    {
        $this->addCss('/plugins/jaber/warehouses/assets/css/card.css', 'Jaber.Warehouses');

        // parent::preview(post('id'));
        // $this->controller->asExtension('FormController')->preview(post('id'));
        $zone = Zone::find(post('id'));
        $zone_id = $zone->id;
        $warhouses = Warehouse::whereHas('zones', function ($query) use ($zone_id) {
            $query->where('id', $zone_id);
        })->get();
        $this->vars['warhouses'] = $warhouses;
        $this->vars['zone'] = $zone;

        return $this->makePartial('poppinformation.htm');
    }

    /**
     * Summary of onCheckEmptyRequest
     * @return array|bool
     */
    protected function onCheckEmptyRequest(): array|bool
    {
        $checkedItems[] =  post('checked', []);

        return (!is_array($checkedItems) || empty($checkedItems)) ? true : false;
    }


    /**
     * Creates a new instance of a form model. This logic can be changed
     * by overriding it in the controller.
     * @return \Winter\Storm\Database\Model|\Winter\Storm\Halcyon\Model
     */
    public function formCreateModelObject()
    {
        return $this->createModel();
    }

    /**
     * Internal method used to prepare the form model object.
     *
     * @return \Winter\Storm\Database\Model|\Winter\Storm\Halcyon\Model
     */
    protected function createModel()
    {
        $class = $this->config->modelClass;
        return new $class;
    }
}
