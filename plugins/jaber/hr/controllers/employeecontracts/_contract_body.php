<?php
/** @var \Jaber\Hr\Models\EmployeeContract $model */
$employee = $model->employee;
$level    = $model->employee_level;
$currency = $model->currency;
$center   = $model->center;

if (!$employee) {
    echo '<div class="contract-error">لا يوجد موظف مرتبط بهذا العقد.</div>';
    return;
}

$fmtDate = function ($d) {
    if (!$d) return '—';
    if ($d instanceof \DateTimeInterface) return $d->format('Y-m-d');
    try { return \Carbon\Carbon::parse($d)->format('Y-m-d'); }
    catch (\Exception $e) { return (string) $d; }
};

$fmtMoney = function ($v) use ($currency) {
    return number_format((float) $v, 2) . ' ' . ($currency ? $currency->suffix : '');
};

$today      = \Carbon\Carbon::now()->format('Y-m-d');
$contractNo = 'jir-' . str_pad($model->id, 6, '0', STR_PAD_LEFT);
$fullName   = trim($employee->first_name . ' ' . $employee->last_name);
$model->basic_salary = $level->amount;
?>

<div class="contract-page" dir="rtl">

    <header class="contract-header">
        <div class="header-side header-right">
            <div class="company-name"><?= e($center->name ?? 'الشركة') ?></div>
            <div class="company-sub"><?= e($employee->branch->name ?? '') ?></div>
        </div>
        <div class="header-center">
            <div class="logo-circle">
                <img src="<?= e(\Backend\Models\BrandSetting::getFavicon()) ?>" alt="logo">
            </div>
            <h1 class="doc-title">عقد عمل</h1>
        </div>
        <div class="header-side header-left">
            <div class="meta-row"><span>رقم العقد</span><strong><?= $contractNo ?></strong></div>
            <div class="meta-row"><span>تاريخ الإصدار</span><strong><?= $today ?></strong></div>
        </div>
    </header>

    <div class="gold-divider"><span></span></div>

    <section class="parties">
        <div class="party-card">
            <div class="party-label">الطرف الأول</div>
            <div class="party-title">صاحب العمل</div>
            <ul class="party-list">
                <li><span>الجهة</span><strong><?= e($center->name ?? '—') ?></strong></li>
                <li><span>الفرع</span><strong><?= e($employee->branch->name ?? '—') ?></strong></li>
                <li><span>القسم</span><strong><?= e($employee->department->name ?? '—') ?></strong></li>
            </ul>
        </div>
        <div class="party-divider">و</div>
        <div class="party-card">
            <div class="party-label">الطرف الثاني</div>
            <div class="party-title">الموظف</div>
            <ul class="party-list">
                <li><span>الاسم</span><strong><?= e($fullName) ?></strong></li>
                <li><span>الرمز</span><strong><?= e($employee->code) ?></strong></li>
                <li><span>المسمى</span><strong><?= e($employee->designation->name ?? '—') ?></strong></li>
            </ul>
        </div>
    </section>

    <section class="contract-section">
        <h2 class="section-heading"><span>بيانات العقد</span></h2>
        <div class="info-grid">
            <div class="info-item"><span>تاريخ البداية</span><strong><?= $fmtDate($model->start_date) ?></strong></div>
            <div class="info-item"><span>تاريخ النهاية</span><strong><?= $model->end_date ? $fmtDate($model->end_date) : 'مفتوح المدة' ?></strong></div>
            <div class="info-item"><span>نهاية التجربة</span><strong><?= $model->probation_end_date ? $fmtDate($model->probation_end_date) : '—' ?></strong></div>
            <div class="info-item"><span>المستوى الوظيفي</span><strong><?= e($level->name ?? '—') ?></strong></div>
            <div class="info-item highlight"><span>الراتب الأساسي</span><strong><?= $fmtMoney($model->basic_salary) ?></strong></div>
            <div class="info-item"><span>العملة</span><strong><?= e($currency->name ?? '—') ?></strong></div>
        </div>
    </section>

    <section class="contract-section terms">
        <h2 class="section-heading"><span>بنود العقد والشروط</span></h2>

        <article class="clause">
            <div class="clause-num">01</div>
            <div class="clause-body">
                <h3>التمهيد</h3>
                <p>يُعتبر التمهيد أعلاه جزءًا لا يتجزأ من هذا العقد، ويُقر الطرفان بأهليتهما القانونية الكاملة لإبرامه والالتزام ببنوده.</p>
            </div>
        </article>

        <article class="clause">
            <div class="clause-num">02</div>
            <div class="clause-body">
                <h3>مدة العقد</h3>
                <p>يبدأ هذا العقد من تاريخ <strong><?= $fmtDate($model->start_date) ?></strong>
                <?php if ($model->end_date): ?>وينتهي في <strong><?= $fmtDate($model->end_date) ?></strong>،<?php else: ?>ويُعد عقدًا مفتوح المدة،<?php endif ?>
                وتنتهي فترة التجربة في <strong><?= $model->probation_end_date ? $fmtDate($model->probation_end_date) : '—' ?></strong>، ويجوز لأي طرف إنهاؤه خلالها بإشعار كتابي مدته أسبوع.</p>
            </div>
        </article>

        <article class="clause">
            <div class="clause-num">03</div>
            <div class="clause-body">
                <h3>المهام والواجبات</h3>
                <p>يلتزم الطرف الثاني بأداء المهام الموكلة إليه بموجب المسمى الوظيفي <strong><?= e($employee->designation->name ?? '—') ?></strong>
                في قسم <strong><?= e($employee->department->name ?? '—') ?></strong> بأمانة وإخلاص، والالتزام باللوائح الداخلية، وعدم القيام بأي عمل يضر بمصالح الطرف الأول.</p>
            </div>
        </article>

        <article class="clause">
            <div class="clause-num">04</div>
            <div class="clause-body">
                <h3>الراتب والمستحقات</h3>
                <p>يستحق الطرف الثاني راتبًا أساسيًا شهريًا قدره <strong><?= $fmtMoney($model->basic_salary) ?></strong> يُصرف في نهاية كل شهر ميلادي، مع مراعاة ما يلي:</p>
                <ul>
                    <li>لا يستحق الموظف أي راتب أو مكافأة عن الأيام التي لم يعملها فعليًا.</li>
                    <li><strong>في حال ترك الموظف العمل خلال الشهر ولم يُكمل شهره الكامل، لا يُسلَّم له أي راتب عن ذلك الشهر</strong>، ويُعد إخلالًا تعاقديًا، ما لم يوافق الطرف الأول كتابيًا على خلاف ذلك.</li>
                    <li>يُحسب الراتب على أساس أيام العمل الفعلية المعتمدة في كشوف الحضور.</li>
                    <li>يخضع الراتب للخصومات القانونية والضريبية والتأمينية المعمول بها.</li>
                </ul>
            </div>
        </article>

        <article class="clause">
            <div class="clause-num">05</div>
            <div class="clause-body">
                <h3>ساعات العمل والعطل</h3>
                <p>يلتزم الطرف الثاني بساعات العمل المحددة في وردية <strong><?= e($employee->work_shift->name ?? '—') ?></strong>، ويستحق الإجازات السنوية والعطل الرسمية وفق النظام الداخلي. يُعد التغيب دون إذن مسبق مخالفة جسيمة.</p>
            </div>
        </article>

        <article class="clause">
            <div class="clause-num">06</div>
            <div class="clause-body">
                <h3>السرية</h3>
                <p>يلتزم الطرف الثاني بالمحافظة على سرية جميع المعلومات والبيانات والوثائق التي يطلع عليها بحكم عمله، وعدم إفشائها لأي طرف ثالث خلال فترة العقد وبعد انتهائه لمدة <strong>ثلاث (3) سنوات</strong>.</p>
            </div>
        </article>

        <article class="clause">
            <div class="clause-num">07</div>
            <div class="clause-body">
                <h3>عدم المنافسة</h3>
                <p>يلتزم الطرف الثاني بعدم العمل لدى أي جهة منافسة خلال فترة العقد ولمدة <strong>ستة (6) أشهر</strong> بعد انتهائه في الأنشطة ذاتها التي كان يمارسها.</p>
            </div>
        </article>

        <article class="clause">
            <div class="clause-num">08</div>
            <div class="clause-body">
                <h3>الإنهاء</h3>
                <p>يجوز إنهاء هذا العقد في الحالات التالية:</p>
                <ul>
                    <li>باتفاق كتابي بين الطرفين.</li>
                    <li>بانتهاء مدته دون تجديد.</li>
                    <li>بإشعار كتابي من أي طرف مدته <strong>ثلاثون (30) يومًا</strong>.</li>
                    <li>في حال ارتكاب الطرف الثاني مخالفة جسيمة أو إخلالًا ببنود العقد، يحق للطرف الأول إنهاء العقد فورًا دون إشعار أو تعويض.</li>
                    <li>في حال ترك العمل دون إشعار، تُحسب الأيام المتبقية خصمًا من مستحقاته.</li>
                </ul>
            </div>
        </article>

        <article class="clause">
            <div class="clause-num">09</div>
            <div class="clause-body">
                <h3>الإنهاء قبل نهاية الشهر</h3>
                <p>في حال إنهاء العقد أو ترك العمل خلال الشهر قبل إتمامه، <strong>لا يستحق الطرف الثاني أي راتب عن الشهر الذي لم يُكمله</strong>، ويُعد ما قُبض منه سلفة تُسترد، ما لم يتفق الطرفان كتابيًا على غير ذلك.</p>
            </div>
        </article>

        <article class="clause">
            <div class="clause-num">10</div>
            <div class="clause-body">
                <h3>المكافآت والخصومات</h3>
                <p>تخضع المكافآت والخصومات للسياسات المعتمدة، ولا يجوز للطرف الثاني المطالبة بأي مكافأة لم تُعتمد كتابيًا من الإدارة المختصة.</p>
            </div>
        </article>

        <article class="clause">
            <div class="clause-num">11</div>
            <div class="clause-body">
                <h3>تسليم العُهدة</h3>
                <p>يلتزم الطرف الثاني بتسليم جميع العُهد والمستندات والأجهزة العائدة للطرف الأول عند انتهاء العقد، ولا يُعد العقد منتهيًا فعليًا إلا بعد إتمام التسليم والتوقيع على إقرار بذلك.</p>
            </div>
        </article>

        <article class="clause">
            <div class="clause-num">12</div>
            <div class="clause-body">
                <h3>القانون الواجب التطبيق</h3>
                <p>يخضع هذا العقد وتُفسَّر أحكامه وفقًا للقوانين والأنظمة المعمول بها في بلد المقر الرئيسي للطرف الأول.</p>
            </div>
        </article>

        <article class="clause">
            <div class="clause-num">13</div>
            <div class="clause-body">
                <h3>النسخ</h3>
                <p>حُرر هذا العقد من نسختين أصليتين، بيد كل طرف نسخة للعمل بموجبها عند الحاجة.</p>
            </div>
        </article>

        <?php if (!empty($model->terms)): ?>
            <div class="extra-terms">
                <h3>شروط إضافية</h3>
                <div><?= nl2br(e($model->terms)) ?></div>
            </div>
        <?php endif ?>

        <?php if (!empty($model->termination_date)): ?>
            <div class="termination-box">
                <strong>تم إنهاء هذا العقد بتاريخ:</strong> <?= $fmtDate($model->termination_date) ?><br>
                <strong>سبب الإنهاء:</strong> <?= nl2br(e($model->termination_reason)) ?>
            </div>
        <?php endif ?>

        <p class="acknowledgement">
            يُقر الطرفان بأنهما اطّلعا على جميع بنود هذا العقد وفهماها، ووافقا على تنفيذها بكل إرادة حرة،
            ووُقّع في تاريخ <strong><?= $today ?></strong>.
        </p>
    </section>

    <section class="signatures">
        <div class="sig-card">
            <div class="sig-role">الموظف</div>
            <div class="sig-name"><?= e($fullName) ?></div>
            <div class="sig-line"></div>
            <div class="sig-caption">التوقيع</div>
            <div class="sig-date">التاريخ: ____ / ____ / ________</div>
        </div>
        <div class="sig-card">
            <div class="sig-role">المدير</div>
            <div class="sig-name">&nbsp;</div>
            <div class="sig-line"></div>
            <div class="sig-caption">التوقيع</div>
            <div class="sig-date">التاريخ: ____ / ____ / ________</div>
        </div>
        <div class="sig-card">
            <div class="sig-role">المحاسب</div>
            <div class="sig-name">&nbsp;</div>
            <div class="sig-line"></div>
            <div class="sig-caption">التوقيع</div>
            <div class="sig-date">التاريخ: ____ / ____ / ________</div>
        </div>
    </section>

    <footer class="contract-footer">
        <span><?= e($center->name ?? '') ?></span>
        <span>رقم العقد: <?= $contractNo ?></span>
        <span>صفحة <span class="page-num"></span></span>
    </footer>
</div>

<style>
/* ============================================================
   Screen — التصميم ثلاثي الأبعاد (كما هو)
   ============================================================ */
:root {
    --ink: #1f2d3d; --ink-soft: #3a5068;
    --gold-1: #fff8e0; --gold-2: #f7e7b4; --gold-3: #d4af37; --gold-4: #b8860b; --gold-5: #6b4e00;
    --muted: #7a7a7a; --line: #e5e0d0; --line-soft: #ece6d6; --bg-soft: #fdfcf8;
    --shadow-sm: 0 1px 2px rgba(31,45,61,.04), 0 2px 4px rgba(31,45,61,.04);
    --shadow-md: 0 2px 4px rgba(31,45,61,.04), 0 8px 20px rgba(31,45,61,.06);
    --shadow-lg: 0 4px 8px rgba(31,45,61,.05), 0 16px 32px rgba(31,45,61,.08);
    --inset-top: inset 0 1px 0 rgba(255,255,255,.9);
}

.contract-page {
    font-family: "Segoe UI","Tahoma","Arial",sans-serif;
    color: #2b2b2b; font-size: 12.5px; line-height: 1.75;
    max-width: 850px; margin: 0 auto; padding: 42px 45px 35px;
    direction: rtl; position: relative;
    background:
        radial-gradient(circle at 100% 0%, rgba(212,175,55,.07) 0%, transparent 42%),
        radial-gradient(circle at 0% 100%, rgba(31,45,61,.04) 0%, transparent 42%),
        linear-gradient(135deg, #ffffff 0%, #fefdfa 100%);
    border-radius: 18px;
    border: 1px solid rgba(212,175,55,.18);
    box-shadow: var(--shadow-lg), var(--inset-top);
    overflow: hidden;
}
.contract-page::before {
    content: ""; position: absolute; top: 0; left: 0; right: 0; height: 5px;
    background: linear-gradient(90deg,#1f2d3d 0%,#b8860b 20%,#d4af37 50%,#b8860b 80%,#1f2d3d 100%);
    box-shadow: 0 2px 8px rgba(212,175,55,.35); z-index: 2;
}
.contract-error {
    padding: 20px; background: #fdecea; color: #a93226;
    border: 1px solid #e74c3c; border-radius: 10px; text-align: center; box-shadow: var(--shadow-md);
}

.contract-header {
    display: grid; grid-template-columns: 1fr auto 1fr; align-items: center; gap: 20px;
    padding: 22px 26px; border-radius: 14px;
    background:
        linear-gradient(135deg, rgba(212,175,55,.05) 0%, rgba(255,255,255,0) 55%),
        linear-gradient(135deg, #fdfcf8 0%, #ffffff 100%);
    border: 1px solid rgba(212,175,55,.22);
    box-shadow: var(--shadow-md), var(--inset-top); position: relative;
}
.header-right { text-align: right; }
.header-left  { text-align: left; }
.company-name { font-size: 15px; font-weight: 800; color: var(--ink); letter-spacing: .3px; }
.company-sub  { font-size: 11px; color: var(--muted); margin-top: 3px; }
.header-center { text-align: center; }

.logo-circle {
    width: 100px; height: 100px; margin: 0 auto 10px; border-radius: 50%; position: relative;
    display: flex; align-items: center; justify-content: center;
    background: radial-gradient(circle at 30% 30%, var(--gold-1) 0%, var(--gold-2) 35%, var(--gold-3) 70%, var(--gold-4) 100%);
    box-shadow:
        inset 0 2px 4px rgba(255,255,255,.85),
        inset 0 -3px 6px rgba(139,90,0,.3),
        0 6px 16px rgba(184,134,11,.32),
        0 14px 32px rgba(184,134,11,.15);
    overflow: hidden;
}
.logo-circle::after {
    content: ""; position: absolute; inset: 5px; border-radius: 50%;
    border: 2px solid rgba(255,255,255,.45); pointer-events: none; z-index: 2;
}
.logo-circle img { width: 100%; height: 100%; object-fit: cover; border-radius: 50%; position: relative; z-index: 1; }

.doc-title {
    font-size: 26px; margin: 0; color: var(--ink); letter-spacing: 4px; font-weight: 900;
    text-shadow: 0 1px 0 rgba(255,255,255,1), 0 2px 4px rgba(31,45,61,.08);
}
.meta-row { display: flex; justify-content: space-between; gap: 12px; font-size: 11px; padding: 4px 0; border-bottom: 1px dashed rgba(212,175,55,.35); }
.meta-row:last-child { border-bottom: none; }
.meta-row span { color: var(--muted); }
.meta-row strong { color: var(--ink); }

.gold-divider { display: flex; align-items: center; gap: 14px; margin: 22px 0 26px; }
.gold-divider::before, .gold-divider::after {
    content: ""; flex: 1; height: 2px; border-radius: 2px;
    background: linear-gradient(90deg, transparent 0%, var(--gold-3) 40%, var(--gold-4) 60%, transparent 100%);
    box-shadow: 0 1px 2px rgba(212,175,55,.3);
}
.gold-divider span {
    display: block; width: 12px; height: 12px; transform: rotate(45deg); flex-shrink: 0;
    background: radial-gradient(circle at 30% 30%, var(--gold-1) 0%, var(--gold-3) 60%, var(--gold-4) 100%);
    box-shadow: inset 0 1px 1px rgba(255,255,255,.9), 0 2px 6px rgba(184,134,11,.45);
}

.parties { display: grid; grid-template-columns: 1fr auto 1fr; gap: 14px; align-items: stretch; margin-bottom: 24px; perspective: 1200px; }
.party-card {
    border: 1px solid rgba(212,175,55,.25); border-radius: 12px; padding: 16px 18px;
    background:
        linear-gradient(135deg, rgba(255,255,255,0) 0%, rgba(212,175,55,.03) 100%),
        linear-gradient(145deg, #ffffff 0%, #fdfcf8 100%);
    box-shadow: var(--shadow-md), var(--inset-top);
    transition: transform .35s cubic-bezier(.2,.8,.2,1), box-shadow .35s ease;
}
.party-card:hover {
    transform: translateY(-4px) rotateX(2deg);
    box-shadow: 0 4px 8px rgba(31,45,61,.05), 0 16px 36px rgba(31,45,61,.10), 0 24px 48px rgba(212,175,55,.08), var(--inset-top);
}
.party-label {
    display: inline-block; font-size: 10px;
    background: linear-gradient(135deg, var(--ink) 0%, var(--ink-soft) 100%);
    color: #fff; padding: 3px 12px; border-radius: 20px; letter-spacing: 1px; font-weight: 600;
    box-shadow: inset 0 1px 0 rgba(255,255,255,.2), 0 2px 6px rgba(31,45,61,.3);
}
.party-title { font-size: 14px; font-weight: 800; color: var(--gold-4); margin: 8px 0 12px; text-shadow: 0 1px 0 rgba(255,255,255,1); }
.party-list { list-style: none; padding: 0; margin: 0; }
.party-list li { display: flex; justify-content: space-between; font-size: 11.5px; padding: 5px 0; border-bottom: 1px dotted rgba(229,224,208,.7); }
.party-list li:last-child { border-bottom: none; }
.party-list span { color: var(--muted); }
.party-list strong { color: var(--ink); font-weight: 700; }

.party-divider {
    align-self: center; width: 40px; height: 40px; border-radius: 50%;
    background: radial-gradient(circle at 30% 30%, #3a5068 0%, #1f2d3d 55%, #0f1720 100%);
    color: #fff; display: flex; align-items: center; justify-content: center;
    font-weight: 800; font-size: 14px; flex-shrink: 0;
    box-shadow: inset 0 2px 4px rgba(255,255,255,.18), inset 0 -3px 5px rgba(0,0,0,.45), 0 4px 10px rgba(31,45,61,.35), 0 8px 22px rgba(31,45,61,.15);
    text-shadow: 0 1px 2px rgba(0,0,0,.5);
}

.section-heading {
    font-size: 13.5px; color: var(--ink); font-weight: 800;
    margin: 26px 0 14px; padding: 8px 16px 8px 14px; position: relative;
    border-radius: 6px 0 6px 0;
    background: linear-gradient(135deg, rgba(212,175,55,.10) 0%, rgba(212,175,55,.02) 100%);
    box-shadow: inset 0 1px 0 rgba(255,255,255,.8), 0 2px 6px rgba(31,45,61,.04);
}
.section-heading::before {
    content: ""; position: absolute; right: -1px; top: 3px; bottom: 3px; width: 4px; border-radius: 3px;
    background: linear-gradient(180deg, var(--gold-2) 0%, var(--gold-3) 50%, var(--gold-4) 100%);
    box-shadow: 0 1px 4px rgba(184,134,11,.45);
}

.info-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; }
.info-item {
    background: linear-gradient(145deg, #ffffff 0%, #faf9f4 100%);
    border: 1px solid rgba(229,224,208,.9); border-radius: 10px; padding: 12px 14px;
    display: flex; flex-direction: column; gap: 3px;
    box-shadow: var(--shadow-sm), var(--inset-top);
    transition: transform .25s ease, box-shadow .25s ease;
}
.info-item:hover { transform: translateY(-2px); box-shadow: 0 4px 10px rgba(31,45,61,.07), 0 10px 24px rgba(31,45,61,.05), var(--inset-top); }
.info-item span { font-size: 10.5px; color: var(--muted); }
.info-item strong { font-size: 12.5px; color: var(--ink); font-weight: 700; }
.info-item.highlight {
    background: radial-gradient(circle at 20% 20%, rgba(255,255,255,.95), transparent 55%), linear-gradient(135deg, var(--gold-1) 0%, #fdf1c4 100%);
    border: 1px solid rgba(212,175,55,.55);
    box-shadow: inset 0 1px 0 rgba(255,255,255,.9), 0 4px 12px rgba(212,175,55,.22), 0 10px 26px rgba(212,175,55,.12);
}
.info-item.highlight strong { color: var(--gold-5); font-size: 14.5px; text-shadow: 0 1px 0 rgba(255,255,255,.9); }

.terms .clause {
    display: grid; grid-template-columns: 46px 1fr; gap: 16px; padding: 14px 4px;
    border-bottom: 1px dashed var(--line-soft); border-radius: 6px;
    transition: background .25s ease;
}
.terms .clause:hover { background: linear-gradient(90deg, rgba(212,175,55,.03) 0%, transparent 100%); }
.terms .clause:last-of-type { border-bottom: none; }
.clause-num {
    width: 44px; height: 44px; border-radius: 50%;
    background: radial-gradient(circle at 30% 30%, var(--gold-1) 0%, var(--gold-2) 35%, var(--gold-3) 72%, var(--gold-4) 100%);
    color: var(--gold-5); font-weight: 900; font-size: 13px;
    display: flex; align-items: center; justify-content: center; flex-shrink: 0;
    box-shadow: inset 0 2px 3px rgba(255,255,255,.85), inset 0 -2px 4px rgba(139,90,0,.35), 0 3px 8px rgba(184,134,11,.35), 0 8px 20px rgba(184,134,11,.15);
    text-shadow: 0 1px 0 rgba(255,255,255,.6);
}
.clause-body h3 { font-size: 12.5px; color: var(--ink); margin: 0 0 5px; font-weight: 800; }
.clause-body p { margin: 0 0 6px; text-align: justify; font-size: 12px; color: #3a3a3a; }
.clause-body ul { margin: 4px 18px 0 0; padding: 0; font-size: 11.8px; color: #3a3a3a; }
.clause-body ul li { margin-bottom: 5px; text-align: justify; }
.clause-body strong { color: var(--gold-5); }

.extra-terms {
    margin-top: 16px; padding: 14px 18px; font-size: 12px;
    background: linear-gradient(135deg, rgba(212,175,55,.04) 0%, rgba(255,255,255,0) 100%), var(--bg-soft);
    border: 1px dashed rgba(212,175,55,.6); border-radius: 10px; box-shadow: var(--shadow-sm);
}
.extra-terms h3 { margin: 0 0 8px; color: var(--gold-4); font-size: 12.5px; font-weight: 800; }

.termination-box {
    margin-top: 16px; padding: 14px 18px;
    background: linear-gradient(135deg, #fdf2f0 0%, #fbe7e3 100%);
    border-right: 4px solid #c0392b; border-radius: 8px; color: #7b241c; font-size: 12px;
    box-shadow: inset 0 1px 0 rgba(255,255,255,.7), 0 2px 8px rgba(192,57,43,.12);
}

.acknowledgement {
    margin-top: 20px; padding: 14px 18px; border-radius: 10px; font-size: 12px; text-align: justify;
    color: #5a4500; border: 1px solid rgba(212,175,55,.4);
    background: radial-gradient(circle at 15% 15%, rgba(255,255,255,.9), transparent 45%), linear-gradient(135deg, var(--gold-1) 0%, #fdf1c4 100%);
    box-shadow: inset 0 1px 0 rgba(255,255,255,.9), inset 0 -1px 0 rgba(184,134,11,.12), 0 3px 10px rgba(184,134,11,.15);
}

.signatures { display: grid; grid-template-columns: repeat(3, 1fr); gap: 14px; margin-top: 30px; }
.sig-card {
    border: 1px solid rgba(212,175,55,.22); border-radius: 12px; padding: 16px; text-align: center;
    background: linear-gradient(145deg, #ffffff 0%, #faf9f4 100%);
    box-shadow: var(--shadow-md), var(--inset-top);
    transition: transform .3s cubic-bezier(.2,.8,.2,1), box-shadow .3s ease;
}
.sig-card:hover { transform: translateY(-3px); box-shadow: 0 4px 10px rgba(31,45,61,.06), 0 14px 30px rgba(31,45,61,.09), var(--inset-top); }
.sig-role {
    display: inline-block; font-size: 10.5px;
    background: linear-gradient(135deg, var(--ink) 0%, var(--ink-soft) 100%);
    color: #fff; padding: 3px 14px; border-radius: 20px; letter-spacing: 1px; font-weight: 600;
    box-shadow: inset 0 1px 0 rgba(255,255,255,.2), 0 2px 6px rgba(31,45,61,.28);
}
.sig-name { font-size: 12px; color: var(--ink); margin: 10px 0 26px; min-height: 16px; font-weight: 600; }
.sig-line {
    height: 2px; margin: 0 10px 6px; border-radius: 2px;
    background: linear-gradient(90deg, transparent 0%, var(--gold-4) 20%, var(--gold-3) 50%, var(--gold-4) 80%, transparent 100%);
}
.sig-caption { font-size: 10px; color: var(--muted); margin-bottom: 8px; }
.sig-date { font-size: 10.5px; color: #3a3a3a; }

.contract-footer {
    display: flex; justify-content: space-between; font-size: 10px; color: #9a9a9a;
    border-top: 1px solid var(--line-soft); margin-top: 28px; padding-top: 10px;
}

.contract-preview-container { padding: 20px; background: linear-gradient(135deg, #eef2f7 0%, #e4eaf2 100%); min-height: 80vh; }
.preview-toolbar {
    max-width: 1100px; margin: 0 auto 20px; display: flex; justify-content: space-between; align-items: center;
    background: #fff; padding: 12px 25px; border-radius: 10px;
    box-shadow: 0 2px 4px rgba(0,0,0,.05), 0 8px 24px rgba(0,0,0,.08);
}
.contract-no { margin-right: 20px; color: #7f8c8d; font-size: 14px; }
.toolbar-actions { display: flex; gap: 8px; }
.toolbar-actions .btn { padding: 8px 20px; border-radius: 6px; border: none; cursor: pointer; font-size: 14px; text-decoration: none; }
.toolbar-actions .btn-primary { background: #2980b9; color: #fff; }
.toolbar-actions .btn-success { background: #27ae60; color: #fff; }
.toolbar-actions .btn-default { background: #ecf0f1; color: #2c3e50; }
.contract-wrapper { max-width: 1100px; margin: 0 auto; position: relative; }
.contract-content {
    background: #fff; border-radius: 12px; padding: 30px; position: relative; z-index: 1;
    box-shadow: 0 4px 16px rgba(0,0,0,.08), 0 20px 60px rgba(0,0,0,.06);
}


/* ============================================================
   Print — ضغط كامل لصفحة A4 واحدة مع الحفاظ على التصميم 3D
   ============================================================ */
/* ============================================================
   Print — خط أكبر + صفحة واحدة + التصميم 3D محفوظ
   ============================================================ */
@media print {

    /* 1) إخفاء عناصر الواجهة */
    #layout-mainmenu, #layout-sidenav, #layout-topmenu, .layout-topmenu,
    .sidemenu, .control-breadcrumb, .breadcrumb, footer,
    .hint-field, .preview-toolbar, .no-print, .flash-message,
    .control-toolbar, .list-toolbar {
        display: none !important;
    }

    /* 2) هوامش صفحة ضيقة */
    @page { size: A4; margin: 4mm 5mm; }
    html, body {
        margin: 0 !important; padding: 0 !important;
        background: #fff !important;
        height: auto !important; min-height: 0 !important;
    }

    /* 3) إجبار طباعة الخلفيات والظلال */
    .contract-preview-container,
    .contract-wrapper,
    .contract-content,
    .contract-page,
    .contract-page *,
    .contract-page *::before,
    .contract-page *::after {
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
        color-adjust: exact !important;
        transition: none !important;
        animation: none !important;
    }

    /* 4) منع hover */
    .party-card:hover, .info-item:hover, .sig-card:hover, .terms .clause:hover {
        transform: none !important;
    }

    /* 5) إعادة تعيين الحاويات الوسيطة */
    .contract-preview-container {
        padding: 0 !important; margin: 0 !important;
        background: #fff !important; min-height: 0 !important;
    }
    .contract-wrapper { margin-top: 0 !important; padding: 0 !important; max-width: none !important; }
    .contract-content {
        margin: 0 !important; padding: 0 !important;
        background: transparent !important;
        box-shadow: none !important; border-radius: 0 !important;
    }

    /* 6) ===== العقد — خط أكبر + ضغط ذكي ===== */
    .contract-page {
        margin: 0 !important;
        padding: 4mm 4.5mm 3.5mm !important;
        max-width: 100% !important;
        width: 100% !important;
        font-size: 8.5px !important;         /* ⬆ من 7.5 */
        line-height: 1.35 !important;        /* ⬆ من 1.3 */
        border-radius: 4px !important;
        border: 1px solid rgba(212,175,55,.35) !important;
        box-shadow:
            inset 0 1px 0 rgba(255,255,255,.9),
            0 0 0 1px rgba(212,175,55,.10),
            0 1px 4px rgba(31,45,61,.05) !important;
        overflow: hidden !important;
    }
    .contract-page::before {
        display: block !important;
        height: 3px !important;
        box-shadow: 0 1px 3px rgba(212,175,55,.3) !important;
    }

    /* 7) الترويسة */
    .contract-header {
        padding: 6px 10px !important;
        gap: 6px !important;
        border-radius: 5px !important;
        box-shadow: 0 1px 3px rgba(31,45,61,.05), inset 0 1px 0 rgba(255,255,255,.9) !important;
    }
    .logo-circle {
        width: 45px !important; height: 45px !important;
        margin-bottom: 2px !important;
        box-shadow:
            inset 0 1px 2px rgba(255,255,255,.85),
            inset 0 -1px 3px rgba(139,90,0,.3),
            0 1px 4px rgba(184,134,11,.25) !important;
    }
    .logo-circle::after { inset: 2px !important; border-width: 1px !important; }
    .doc-title { font-size: 14px !important; letter-spacing: 1.5px !important; }
    .company-name { font-size: 12px !important; }
    .company-sub { font-size: 10px !important; margin-top: 1px !important; }
    .meta-row { font-size: 10px !important; padding: 1.5px 0 !important; }

    /* 8) الفاصل الذهبي */
    .gold-divider { margin: 5px 0 6px !important; gap: 6px !important; }
    .gold-divider::before, .gold-divider::after { height: 1px !important; }
    .gold-divider span {
        width: 7px !important; height: 7px !important;
        box-shadow: inset 0 1px 1px rgba(255,255,255,.9), 0 1px 2px rgba(184,134,11,.4) !important;
    }

    /* 9) الأطراف */
    .parties { gap: 5px !important; margin-bottom: 6px !important; }
    .party-card {
        padding: 5px 7px !important;
        border-radius: 5px !important;
        box-shadow: 0 1px 3px rgba(31,45,61,.05), inset 0 1px 0 rgba(255,255,255,.9) !important;
    }
    .party-label {
        font-size: 6.5px !important; padding: 1.5px 6px !important;
        box-shadow: inset 0 1px 0 rgba(255,255,255,.2), 0 1px 2px rgba(31,45,61,.22) !important;
    }
    .party-title { font-size: 8.5px !important; margin: 2px 0 4px !important; }
    .party-list li { font-size: 7.5px !important; padding: 1.5px 0 !important; }
    .party-divider {
        width: 20px !important; height: 20px !important; font-size: 8px !important;
        box-shadow:
            inset 0 1px 2px rgba(255,255,255,.18),
            inset 0 -1px 2px rgba(0,0,0,.4),
            0 1px 3px rgba(31,45,61,.28) !important;
    }

    /* 10) العناوين */
    .section-heading {
        font-size: 9.5px !important;
        margin: 6px 0 4px !important;
        padding: 3px 8px !important;
        border-radius: 3px 0 3px 0 !important;
        box-shadow: inset 0 1px 0 rgba(255,255,255,.8), 0 1px 2px rgba(31,45,61,.04) !important;
    }
    .section-heading::before {
        width: 2px !important; top: 1px !important; bottom: 1px !important;
        box-shadow: 0 1px 2px rgba(184,134,11,.35) !important;
    }

    /* 11) شبكة المعلومات */
    .info-grid { gap: 4px !important; }
    .info-item {
        padding: 4px 6px !important;
        border-radius: 4px !important;
        gap: 1px !important;
        box-shadow: 0 1px 2px rgba(31,45,61,.04), inset 0 1px 0 rgba(255,255,255,.9) !important;
    }
    .info-item span { font-size: 7px !important; }
    .info-item strong { font-size: 8.5px !important; }
    .info-item.highlight {
        box-shadow:
            inset 0 1px 0 rgba(255,255,255,.9),
            0 1px 4px rgba(212,175,55,.22) !important;
    }
    .info-item.highlight strong { font-size: 10px !important; }

    /* 12) البنود */
    .terms .clause {
        grid-template-columns: 20px 1fr !important;
        gap: 5px !important;
        padding: 3px 0 !important;
        border-bottom: 1px dashed #ece6d6 !important;
    }
    .clause-num {
        width: 20px !important; height: 20px !important; font-size: 7.5px !important;
        box-shadow:
            inset 0 1px 1px rgba(255,255,255,.85),
            inset 0 -1px 1px rgba(139,90,0,.35),
            0 1px 2px rgba(184,134,11,.28) !important;
    }
    .clause-body h3 { font-size: 8.5px !important; margin: 0 0 1.5px !important; }
    .clause-body p {
        font-size: 7.5px !important;
        line-height: 1.35 !important;
        margin: 0 0 2px !important;
        text-align: justify !important;
    }
    .clause-body ul {
        font-size: 7.5px !important;
        line-height: 1.35 !important;
        margin: 1px 10px 0 0 !important;
        padding: 0 !important;
    }
    .clause-body ul li { margin-bottom: 1px !important; }

    /* 13) الشروط الإضافية / الإنهاء / الإقرار */
    .extra-terms {
        padding: 4px 7px !important; margin-top: 4px !important;
        font-size: 7.5px !important; border-radius: 4px !important;
        box-shadow: 0 1px 2px rgba(31,45,61,.04) !important;
    }
    .extra-terms h3 { font-size: 8.5px !important; margin-bottom: 2px !important; }

    .termination-box {
        padding: 4px 7px !important; margin-top: 4px !important;
        font-size: 7.5px !important; border-radius: 4px !important;
        box-shadow: inset 0 1px 0 rgba(255,255,255,.7), 0 1px 2px rgba(192,57,43,.12) !important;
    }

    .acknowledgement {
        padding: 4px 7px !important; margin-top: 5px !important;
        font-size: 7.5px !important; border-radius: 4px !important;
        box-shadow:
            inset 0 1px 0 rgba(255,255,255,.9),
            0 1px 3px rgba(184,134,11,.15) !important;
    }

    /* 14) التوقيعات — مساحة توقيع مريحة بدون فيضان */
    .signatures {
        gap: 6px !important;
        margin-top: 12px !important;      /* ⬇ من 50px */
        margin-bottom: 8px !important;    /* ⬇ من 50px */
    }
    .sig-card {
        padding: 8px 10px !important;
        border-radius: 6px !important;
        box-shadow: 0 1px 3px rgba(31,45,61,.05), inset 0 1px 0 rgba(255,255,255,.9) !important;
    }
    .sig-role {
        font-size: 7px !important;
        padding: 4px 12px !important;     /* ⬇ من 10px 16px */
        margin-bottom: 6px !important;
        box-shadow: inset 0 1px 0 rgba(255,255,255,.2), 0 1px 2px rgba(31,45,61,.22) !important;
    }
    .sig-name {
        font-size: 8.5px !important;
        margin: 4px 0 12px !important;    /* مساحة للتوقيع اليدوي */
        min-height: 10px !important;
    }
    .sig-line {
        height: 1.5px !important;
        margin: 0 4px 4px !important;
    }
    .sig-caption { font-size: 8px !important; margin-bottom: 4px !important; }
    .sig-date { font-size: 8px !important; }

    /* 15) التذييل */
    .contract-footer {
        margin-top: 5px !important; padding-top: 3px !important;
        font-size: 6.5px !important;
    }

    /* 16) منع كسر العناصر */
    .signatures, .parties, .info-grid,
    .extra-terms, .termination-box, .acknowledgement {
        page-break-inside: avoid !important;
    }
}
</style>