<div id="inv-app">

    <?= $this->makePartial('topbar', ['warehouseOptions' => $warehouseOptions]) ?>

    <div class="inv-body">

        <?= $this->makePartial('sidebar') ?>

        <main class="inv-main">

            <div id="inv-summary">
                <?= $this->makePartial('summary', ['summary' => $summary]) ?>
            </div>

            <div id="inv-products">
                <?= $this->makePartial('warehouse', ['data' => $data]) ?>
            </div>

            <div id="inv-pager">
                <?= $this->makePartial('pagination', ['warehouses' => $warehouses]) ?>
            </div>

        </main>
    </div>

    <div id="inv-print" class="inv-print-area"></div>
</div>