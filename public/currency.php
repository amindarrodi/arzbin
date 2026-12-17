<?php
declare(strict_types=1);
require __DIR__ . '/../src/layout.php';
$currencies = require __DIR__ . '/../src/currencies.php';
$code = strtoupper(query('code'));
if (!isset($currencies[$code])) { notFound('home', './'); exit; }
[$name, $image, $key] = $currencies[$code];
$market = query('market') === 'global' ? 'global' : 'free';
pageStart('نرخ و نمودار ' . $name, 'home', true, 'نرخ و نمودار تاریخچهٔ قیمت ' . $name . ' در بازار آزاد و جهانی.', true);
pageIntro('جزئیات ارز · ' . $code, 'نرخ و نمودار ' . $name, 'آخرین نرخ و روند روزانه را ببینید. قیمت‌ها برای یک واحد ارز نمایش داده می‌شوند.', 'chart');
?>
<div class="section-gap" id="currency-detail" data-code="<?= e($code) ?>" data-initial-market="<?= e($market) ?>" data-free-history="<?= e('https://www.tgju.org/profile/' . $key . '/history') ?>">
    <div class="detail-toolbar"><a class="text-btn" href="./?market=<?= e($market) ?>#rates" id="detail-back"><?= icon('left') ?> بازگشت به جدول ارز</a><a class="btn page-button" href="converter.php?from=<?= e($code) ?>&amp;market=<?= e($market) ?>" id="detail-convert"><?= icon('calculator') ?> تبدیل <?= e($name) ?></a></div>
    <section class="panel detail-panel" aria-labelledby="latest-title">
        <div class="detail-heading"><div class="section-title"><?= flag($image) ?><div><h2 id="latest-title">آخرین نرخ <?= e($name) ?></h2><p><bdi><?= e($code) ?></bdi> · قیمت یک واحد</p></div></div><?php marketSelector(); ?></div>
        <div class="detail-quote"><div class="rate-bottom"><strong id="detail-price">—</strong><span id="detail-unit">—</span><span class="change-pill" id="detail-change" hidden>—</span></div><?php marketStatus(); ?></div>
        <p class="source-note">منبع نرخ: <a id="source-link" href="https://www.tgju.org/currency" target="_blank" rel="noopener noreferrer">شبکه اطلاع‌رسانی طلا و ارز (TGJU)</a></p>
    </section>
    <section class="panel detail-panel chart-panel" aria-labelledby="chart-title">
        <div class="detail-heading"><div class="section-title"><span class="title-icon"><?= icon('trend') ?></span><div><h2 id="chart-title">نمودار روند قیمت</h2><p id="chart-caption">قیمت پایانی ثبت‌شده در هر روز معاملاتی</p></div></div>
            <div class="market-selector" role="group" aria-label="بازهٔ نمودار"><button type="button" class="market-tab" data-days="7" aria-pressed="false">۷ روز</button><button type="button" class="market-tab active" data-days="30" aria-pressed="true">۳۰ روز</button><button type="button" class="market-tab" data-days="90" aria-pressed="false">۹۰ روز</button></div></div>
        <p class="chart-message" id="history-status" role="status">در حال دریافت تاریخچه…</p>
        <button class="text-btn" type="button" id="history-retry" hidden>تلاش دوباره <?= icon('refresh') ?></button>
        <div hidden id="chart-body">
            <div class="chart-summary"><p id="chart-readout" class="chart-readout"></p><p id="chart-unit"></p></div>
            <div id="chart-visual" dir="ltr" aria-hidden="true"></div>
            <label class="field-label" for="chart-cursor">مشاهدهٔ قیمت در تاریخ‌های نمودار</label><input class="form-range" type="range" id="chart-cursor" min="0" max="1" value="1" dir="ltr">
            <details><summary class="text-btn">جدول داده‌های نمودار</summary><div class="history-table"><table class="table market-table"><thead><tr><th scope="col">تاریخ</th><th scope="col" id="history-price-heading">قیمت</th></tr></thead><tbody id="history-rows"></tbody></table></div></details>
        </div>
        <p class="source-note">منبع نمودار: <a id="history-source" href="https://www.tgju.org/profile/<?= e($key) ?>/history" target="_blank" rel="noopener noreferrer">آرشیو TGJU</a></p>
    </section>
    <noscript><p class="notice">برای دریافت نرخ و رسم نمودار جاوااسکریپت را فعال کنید.</p></noscript>
</div>
<?php pageEnd(); ?>
