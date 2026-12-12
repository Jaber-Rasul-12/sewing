<div id="Filter-listFilter" class="control-filter">
    <form>
        <div class="form-group text-center">
            <div data-control="datepicker" style="width: 30%;display: inline-block;">
                <label for=""><?= e(trans('jaber.warehouses::lang.controllers.reports.from_date')) ?></label>
                <input
                    type="date"
                    class="form-control"
                    placeholder="<?= e(trans('jaber.warehouses::lang.controllers.reports.Select_from_date')) ?>"
                    name="from_date" />

            </div>
            <div data-control="datepicker" style="width: 30%;display: inline-block;">
                <label for=""><?= e(trans('jaber.warehouses::lang.controllers.reports.to_date')) ?></label>
                <input
                    type="date"
                    class="form-control"
                    placeholder="<?= e(trans('jaber.warehouses::lang.controllers.reports.select_to_date')) ?>"
                    name="to_date" />
            </div>
        </div>

        <div class="form-group text-center" id="selectDashboard">
            <div style="width: 100%; display: flex; justify-content: center; align-items: center; flex-direction: column;">
                <label for=""><?= e(trans('jaber.warehouses::lang.controllers.reports.warehouses')) ?></label>
                <select
                    style="width: 30%;"
                    class=" custom-select select-no-search"
                    data-handler="onGetOptions"
                    data-ajax-delay="300"
                    name="warehouse_id">
                </select>
            </div>
        </div>
        <div class="form-group checkboxlist-field text-center">
            <label> <?= e(trans('jaber.warehouses::lang.controllers.reports.checkbox_list')) ?></label>
            <div class="field-checkboxlist">
                <div class="field-checkboxlist-container">
                    <div class="checkbox custom-checkbox" tabindex="0">
                        <input id="checkbox-example1" name="outputs_reports" type="checkbox" checked="checked" aria-checked="true" />
                        <label for="checkbox-example1"> <?= e(trans('jaber.warehouses::lang.controllers.reports.outputs_reports')) ?> </label>
                    </div>
                    <div class="checkbox custom-checkbox" tabindex="0">
                        <input id="checkbox-example2" name="inputs_reports" type="checkbox" checked="checked" aria-checked="true" />
                        <label for="checkbox-example2"><?= e(trans('jaber.warehouses::lang.controllers.reports.inputs_reports')) ?></label>
                    </div>
                </div>
            </div>
        </div>
        <div>

        </div>
        <div class="form-group text-center">
            <button type="submit" class="btn btn-primary wn-icon-download" data-request="onReports" data-stripe-load-indicator><?= e(trans('jaber.warehouses::lang.controllers.reports.filter')) ?></button>
        </div>
    </form>

</div>