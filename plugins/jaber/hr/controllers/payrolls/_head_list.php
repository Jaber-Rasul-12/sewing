    <form>
        <div class="form-group text-center">
            <div>
                <label for=""><?= e(trans('jaber.hr::lang.plugin.years')) ?></label>
                <select
                    id="yearSelect"
                    class="custom-select select-no-search"
                    data-request="onGetMonths"
                    data-ajax-delay="300"
                    name="year_id">
                    <option value=""><?= e(trans('jaber.hr::lang.plugin.select')) ?></option>
                    <?php foreach ($years as $year): ?>
                        <option value="<?= $year->id ?>"><?= $year->name ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for=""><?= e(trans('jaber.hr::lang.plugin.months')) ?></label>
                <select
                    class="custom-select select-no-search monthSelect"
                    name="month_id">
                    <option value=""><?= e(trans('jaber.hr::lang.plugin.select')) ?></option>
                </select>
            </div>
        </div>

        <div class="form-group text-center">
            <div>
                <label for=""><?= e(trans('jaber.hr::lang.plugin.centers')) ?></label>
                <select
                    id="centerSelect"
                    class="custom-select select-no-search"
                    
                    data-ajax-delay="300"
                    name="center_id">
                    <option value=""><?= e(trans('jaber.hr::lang.plugin.select')) ?></option>
                    <?php foreach ($centers as $center): ?>
                        <option value="<?= $center->id ?>"><?= $center->nameTranslate ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
           
        </div>



        <!-- Submit Button -->
        <div class="form-group text-center">
            <button type="submit" class="btn btn-primary wn-icon-download" data-request="onFilters" data-stripe-load-indicator><?= e(trans('jaber.hr::lang.plugin.filter_payrolls')) ?></button>
        </div>
    </form>

<style>
    #Filter-listFilter .form-group {
        display: flex;
        justify-content: center;
        align-items: center;
        flex-direction: row;
        gap: 20px;
    }

    #Filter-listFilter .form-group>div {
        flex: 1;
        text-align: center;
    }
</style>