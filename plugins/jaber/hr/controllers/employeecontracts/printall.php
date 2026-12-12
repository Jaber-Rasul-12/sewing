<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <title>طباعة العقود</title>
    <link rel="stylesheet" href="<?= Url::asset('/plugins/jaber/hr/controllers/employeecontracts/assets/css/contract.css') ?>">
</head>
<body style="margin:0;padding:0;background:#e9ecef;">

<div class="preview-toolbar no-print" style="max-width:none;border-radius:0;">
    <div><strong>طباعة العقود</strong> <span class="contract-no">العدد: <?= count($contracts) ?></span></div>
    <div class="toolbar-actions">
        <button onclick="window.print()" class="btn btn-primary">طباعة الكل</button>
        <a href="javascript:window.close()" class="btn btn-default">إغلاق</a>
    </div>
</div>

<div style="padding:20px 15px;">
    <?php foreach ($contracts as $contract): ?>
        <div style="background:#fff;border-radius:6px;box-shadow:0 10px 30px rgba(0,0,0,.12);margin-bottom:30px;padding:35px 45px;">
            <?= $this->makePartial('contract_body', ['model' => $contract]) ?>
        </div>
    <?php endforeach ?>
</div>

<style>
@media print {
    .preview-toolbar, .no-print { display: none !important; }
    body { background: #fff !important; }
    div[style*="padding:20px"] { padding: 0 !important; }
    div[style*="margin-bottom:30px"] {
        box-shadow: none !important;
        margin: 0 !important;
        padding: 0 !important;
        border-radius: 0 !important;
        page-break-after: always;
    }
    div[style*="margin-bottom:30px"]:last-child { page-break-after: auto; }
}
</style>

</body>
</html>