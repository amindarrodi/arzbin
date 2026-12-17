<?php
declare(strict_types=1);
require __DIR__ . '/../src/layout.php';
$currencies = require __DIR__ . '/../src/currencies.php';
$code = strtoupper(query('from', ''));
if (!isset($currencies[$code]) && $code !== 'IRT') $code = '';
$market = query('market') === 'global' ? 'global' : 'free';
pageStart('ماشین‌حساب ارز', 'converter', true);
pageIntro('ابزار تبدیل', 'ماشین‌حساب ارز', 'مبلغ و ارزها را انتخاب کنید و معادل آن را در بازار آزاد یا با نرخ مرجع جهانی ببینید.', 'calculator');
?>
<div class="row g-3 section-gap align-items-start" id="converter" data-initial-market="<?= e($market) ?>" data-initial-from="<?= e($code) ?>">
    <section class="col-lg-7" aria-labelledby="converter-title"><div class="panel converter-panel full-converter">
        <div class="panel-head section-title"><span class="title-icon"><?= icon('swap') ?></span><div><h2 id="converter-title">تبدیل ارز</h2><p>بازار، مبلغ و ارزهای موردنظر را انتخاب کنید.</p></div></div>
        <div class="market-tools converter-tools"><?php marketSelector(); ?><?php marketStatus(); ?></div>
        <noscript><p class="notice my-3">برای استفاده از ماشین‌حساب، جاوااسکریپت را فعال کنید.</p></noscript>
        <form id="convert-form" novalidate>
            <label class="field-label" for="amount">مبلغ و ارز مبدأ</label>
            <div class="convert-field"><div class="select-wrap"><span class="flag" aria-hidden="true"><img id="from-flag" src="assets/flags/us.svg" alt="" width="34" height="34"></span><select id="from" class="form-select" aria-label="ارز مبدأ"><option value="USD">دلار آمریکا</option></select></div><input class="form-control amount" type="text" id="amount" value="۱" inputmode="decimal" maxlength="25" autocomplete="off" dir="ltr" aria-describedby="amount-error"></div>
            <p id="amount-error" class="amount-error" hidden>مبلغ معتبر و غیرمنفی وارد کنید.</p>
            <div class="swap-line"><span></span><button type="button" class="btn swap-button" id="swap" aria-label="جابه‌جایی ارز مبدأ و مقصد" title="جابه‌جایی ارزها"><?= icon('swap') ?></button><span></span></div>
            <label class="field-label" for="to">ارز مقصد</label>
            <div class="convert-field target-currency"><div class="select-wrap"><span class="flag" aria-hidden="true"><img id="to-flag" src="assets/flags/ir.svg" alt="" width="34" height="34"></span><select id="to" class="form-select" aria-label="ارز مقصد"><option value="IRT">تومان</option></select></div></div>
            <button class="btn convert-button" id="convert" type="submit" disabled><?= icon('swap') ?> تبدیل ارز</button>
            <div class="convert-result" aria-live="polite"><span class="result-label">نتیجه تبدیل</span><div class="result-amount"><output for="from to amount" id="converted-value">—</output><span id="converted-unit">تومان</span></div><p id="conversion-rate">منتظر دریافت نرخ بازار</p></div>
        </form>
        <p class="panel-note"><?= icon('info') ?><span>کارمزد و تفاوت قیمت خرید و فروش صرافی در محاسبه لحاظ نشده است.</span></p>
        <div hidden id="currency-catalog"><?php foreach ($currencies as $itemCode => [$name, $image]): ?><span data-code="<?= e($itemCode) ?>" data-name="<?= e($name) ?>" data-flag="<?= e($image) ?>"></span><?php endforeach; ?></div>
    </div></section>
    <aside class="col-lg-5"><div class="panel guide-panel"><div class="section-title"><span class="title-icon"><?= icon('info') ?></span><div><h2>کدام نرخ را انتخاب کنم؟</h2></div></div><h3>بازار آزاد</h3><p>برای برآورد قیمت به تومان، نرخ‌های بازار آزاد ایران را انتخاب کنید.</p><h3>نرخ جهانی</h3><p>برای مقایسهٔ ارزها بدون تومان، از نرخ مرجع روزانه استفاده کنید.</p><a class="text-btn" id="source-link" href="https://www.tgju.org/currency" target="_blank" rel="noopener noreferrer">شبکه اطلاع‌رسانی طلا و ارز (TGJU)</a></div></aside>
</div>
<?php pageEnd(); ?>
