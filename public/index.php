<?php
declare(strict_types=1);
require __DIR__ . '/../src/layout.php';
$currencies = require __DIR__ . '/../src/currencies.php';
$news = require __DIR__ . '/../src/news.php';
pageStart('نرخ ارز و تبدیل آنلاین', 'home', true, 'نرخ ارزهای پرکاربرد در بازار آزاد و جهانی، نمودار تاریخی، تبدیل ارز، صرافی‌های حضوری و اخبار بازار.');
?>
<section class="hero" aria-labelledby="page-title">
    <div class="hero-copy"><p class="hero-tag"><span class="hero-dot"></span> دیدبان بازار ارز</p><h1 id="page-title">نرخ ارز، <em>در یک نگاه</em></h1><p class="hero-description">نرخ ارزهای پرکاربرد را مقایسه کنید و با انتخاب هر ارز، روند قیمت آن را ببینید.</p><a class="btn hero-button" href="#rates">مشاهده نرخ ارزها <?= icon('left') ?></a></div>
    <img class="hero-art" src="assets/hero.svg" width="608" height="285" alt="" fetchpriority="high"><span class="hero-index" dir="ltr" aria-hidden="true"><span></span> ARZBIN / FX DASHBOARD</span>
</section>
<section class="overview" aria-labelledby="overview-title">
    <div class="section-head overview-head"><div class="section-title"><span class="title-icon"><?= icon('trend') ?></span><div><h2 id="overview-title">ارزهای پرطرفدار</h2><p id="overview-caption">آخرین نرخ ثبت‌شده در بازار آزاد ایران</p></div></div><?php marketStatus(); ?></div>
    <div class="row g-3 overview-grid">
    <?php foreach (['USD', 'EUR', 'AED', 'GBP'] as $code): [$name, $image] = $currencies[$code]; ?>
        <div class="col-6 col-xl-3"><a class="rate-card rate-link" data-feature="<?= e($code) ?>" data-detail="<?= e($code) ?>" href="currency.php?code=<?= e($code) ?>">
            <div class="rate-top"><?= flag($image) ?><div><h3><?= e($name) ?></h3><span class="currency-code" dir="ltr"><?= e($code) ?></span></div><span class="change-pill" data-change>—</span></div>
            <div class="rate-bottom"><strong data-price>—</strong><span data-unit>تومان</span></div>
            <div class="range" data-range hidden><div class="range-track" aria-hidden="true"><i></i></div><span>بازهٔ روز</span></div>
        </a></div>
    <?php endforeach; ?>
    </div>
</section>
<noscript><p class="notice my-3">برای دریافت نرخ‌ها جاوااسکریپت را فعال کنید.</p></noscript>
<section class="panel markets-panel section-gap" id="rates" aria-labelledby="rates-title" tabindex="-1">
    <div class="panel-head section-title"><span class="title-icon"><?= icon('chart') ?></span><div><h2 id="rates-title">جدول نرخ ارز</h2><p id="rates-caption">قیمت یک واحد از هر ارز به تومان</p></div></div>
    <div class="market-tools"><?php marketSelector(); ?><div class="market-search"><?= icon('search') ?><label class="visually-hidden" for="currency-search">جست‌وجوی نام یا نماد ارز</label><input class="form-control" type="search" id="currency-search" placeholder="جست‌وجوی ارز…" autocomplete="off"></div></div>
    <div class="table-responsive"><table class="table market-table" id="market-table">
        <caption class="visually-hidden">برای دیدن تاریخچهٔ قیمت، نام ارز یا لینک نمودار را انتخاب کنید.</caption>
        <thead><tr><th scope="col">ارز</th><th scope="col" id="price-heading" aria-sort="none"><button type="button" class="sort-btn" id="price-sort"><span>قیمت (تومان)</span><?= icon('sort') ?></button></th><th scope="col" class="free-only">تغییر روزانه</th><th scope="col" class="free-only daily-col">بازهٔ روز</th><th scope="col">نمودار</th></tr></thead>
        <tbody id="market-rows">
        <?php foreach ($currencies as $code => [$name, $image]): ?>
            <tr data-currency="<?= e($code) ?>" data-name="<?= e($name) ?>">
                <th scope="row"><a class="row-currency" data-detail="<?= e($code) ?>" href="currency.php?code=<?= e($code) ?>"><?= flag($image) ?><span><strong><?= e($name) ?></strong><span class="currency-code" dir="ltr"><?= e($code) ?></span></span></a></th>
                <td class="table-value" data-row-price>—</td><td class="free-only"><span class="change-pill" data-row-change>—</span></td><td class="free-only daily-col"><div class="table-range" data-row-range>—</div></td>
                <td class="row-action"><a class="btn row-convert" data-detail="<?= e($code) ?>" href="currency.php?code=<?= e($code) ?>" aria-label="نمودار <?= e($name) ?>" title="نمودار <?= e($name) ?>"><?= icon('chart') ?></a></td>
            </tr>
        <?php endforeach; ?>
        <tr id="no-rows" hidden><td class="empty-cell" colspan="5">ارزی مطابق جست‌وجوی شما پیدا نشد.</td></tr></tbody>
    </table></div>
    <div class="table-foot"><p>منبع: <a id="source-link" href="https://www.tgju.org/currency" target="_blank" rel="noopener noreferrer">شبکه اطلاع‌رسانی طلا و ارز (TGJU)</a></p><button type="button" id="show-more" class="text-btn" aria-expanded="false" aria-controls="market-rows" hidden><span>نمایش همه ارزها</span><?= icon('down') ?></button></div>
</section>
<section class="section-gap" aria-labelledby="news-title"><div class="section-head"><div class="section-title"><span class="title-icon"><?= icon('news') ?></span><div><h2 id="news-title">اخبار ارز</h2><p>گزیده‌ای از گزارش‌های اقتصادی و سیاست‌های ارزی</p></div></div><a class="text-btn" href="news.php">همه خبرها <?= icon('left') ?></a></div>
    <div class="row g-3"><?php foreach (array_slice($news, 0, 3) as $slug => $item) newsCard($slug, $item); ?></div>
</section>
<?php pageEnd(); ?>
