<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <title>طباعة العقد - CT-<?= str_pad($contract->id, 6, '0', STR_PAD_LEFT) ?></title>
    <link rel="stylesheet" href="<?= Url::asset('/plugins/jaber/hr/controllers/employeecontracts/assets/css/contract.css') ?>">
    <style>
        html, body {
            margin: 0;
            padding: 0;
            background: #fff;
        }
        .print-container {
            padding: 15px;
        }
        @media print {
            .print-container { padding: 0; }
            .no-print { display: none !important; }
        }
        .auto-print-bar {
            position: fixed;
            top: 10px; left: 10px;
            z-index: 9999;
            display: flex; gap: 8px;
        }
        .auto-print-bar button,
        .auto-print-bar a {
            padding: 8px 16px;
            border-radius: 6px;
            border: none;
            cursor: pointer;
            font-size: 13px;
            text-decoration: none;
        }
        .auto-print-bar button { background: #d4af37; color: #1f2d3d; font-weight: 700; }
        .auto-print-bar a      { background: #1f2d3d; color: #fff; }
    </style>
</head>
<body>

<div class="auto-print-bar no-print">
    <button onclick="window.print()">طباعة</button>
    <a href="javascript:window.close()">إغلاق</a>
</div>

<div class="print-container">
    <?= $this->makePartial('contract_body', ['model' => $contract]) ?>
</div>

<script>
    // تشغيل الطباعة تلقائيًا بعد تحميل الصفحة
    window.addEventListener('load', function () {
        setTimeout(function () { window.print(); }, 300);
    });
</script>

</body>
</html>