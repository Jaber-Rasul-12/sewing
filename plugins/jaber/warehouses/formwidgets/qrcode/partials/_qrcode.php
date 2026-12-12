<?php if($this->checkPopp){?>
<div class="container text-center">
    <div class="row">
        <div class="col-md-2">
            <p class="mb-0"><?= e(trans("jaber.warehouses::lang.formwidgets.qrcode.$style")) ?></p>
            <a href="" id="container"><?php echo  $qrCodes['QrCode'] ?></a>
            <button id="download" class="mt-1 btn btn-info text-light" onclick="downloadSVG()"><?= e(trans("jaber.warehouses::lang.formwidgets.qrcode.download_svg"))?></button>
        </div>

    </div>
</div>
<?php }else{ ?>
    <div class="container text-center">
    <div class="row">
        <div class="col-md-2">
            <p class="mb-0"><?= e(trans("jaber.warehouses::lang.formwidgets.qrcode.$style")) ?></p>
            <a href="" id="container<?php echo $this->model->id?>"><?php echo  $qrCodes['QrCode'] ?></a>
            <button id="download" class="mt-1 btn btn-info text-light" onclick="downloadSVGPopp(<?php echo $this->model->id ?>)"><?= e(trans("jaber.warehouses::lang.formwidgets.qrcode.download_svg"))?></button>
        </div>

    </div>
</div>
<?php }?>