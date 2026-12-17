<?php
declare(strict_types=1);

function e(string $text): string { return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function icon(string $name, string $class = ''): string {
    return '<svg aria-hidden="true" class="icon ' . e($class) . '"><use href="assets/icons.svg#' . e($name) . '"/></svg>';
}
function flag(string $name): string {
    return '<span class="flag" aria-hidden="true"><img src="assets/flags/' . e($name) . '.svg" alt="" width="34" height="34"></span>';
}
function query(string $key, string $default = ''): string {
    $value = $_GET[$key] ?? $default;
    return is_string($value) ? $value : $default;
}
function pageStart(string $title, string $active, bool $refresh = false, string $description = 'ارزبین؛ دیدبان فارسی بازار ارز', bool $history = false): void { ?>
<!doctype html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="<?= e($description) ?>">
    <meta name="theme-color" content="#f7f7fc">
    <title><?= e($title) ?> | ارزبین</title>
    <link rel="icon" href="assets/favicon.svg" type="image/svg+xml">
    <link rel="preload" href="assets/vendor/Vazirmatn.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="assets/vendor/bootstrap.rtl.min.css">
    <link rel="stylesheet" href="assets/site.css">
    <?php if ($history): ?><script src="assets/history.js" defer></script><?php endif; ?>
    <script src="assets/app.js" defer></script>
</head>
<body id="top">
<a class="skip-link" href="#main-content">پرش به محتوای اصلی</a>
<header class="topbar"><div class="site-wrap masthead">
    <a class="brand" href="./" aria-label="ارزبین، صفحه اول"><span class="brand-mark"><?= icon('logo') ?></span><span>ارز<span class="brand-accent">بین</span><small>دیدبان نرخ ارز</small></span></a>
    <nav aria-label="منوی اصلی" id="main-nav">
        <?php foreach (['home' => ['./', 'chart', 'بازار ارز'], 'converter' => ['converter.php', 'calculator', 'ماشین‌حساب'], 'exchanges' => ['exchanges.php', 'pin', 'صرافی‌های حضوری'], 'news' => ['news.php', 'news', 'اخبار']] as $key => [$url, $image, $label]): ?>
            <a class="nav-item<?= $active === $key ? ' current' : '' ?>" href="<?= e($url) ?>"<?= $active === $key ? ' aria-current="' . (in_array($title, ['نرخ ارز و تبدیل آنلاین', 'ماشین‌حساب ارز', 'صرافی‌های حضوری', 'اخبار ارز'], true) ? 'page' : 'true') . '"' : '' ?>><?= icon($image) ?> <?= e($label) ?></a>
        <?php endforeach; ?>
    </nav>
    <div class="mast-actions">
        <?php if ($refresh): ?><button type="button" class="btn btn-refresh" id="refresh" aria-label="به‌روزرسانی نرخ‌ها"><?= icon('refresh') ?><span>به‌روزرسانی</span></button><?php endif; ?>
        <button type="button" class="btn btn-menu" id="menu" aria-controls="main-nav" aria-expanded="false" aria-label="نمایش منو"><?= icon('menu') ?></button>
    </div>
    <noscript><style>@media(max-width:767.98px){.masthead{flex-wrap:wrap;padding-block:.5rem}.masthead nav{display:flex;position:static;flex-direction:row;flex-wrap:wrap;box-shadow:none;padding:0;border:0;order:2;width:100%}.btn-menu{display:none}}</style></noscript>
</div></header>
<main class="site-wrap main-wrap" id="main-content" tabindex="-1">
<?php }

function pageEnd(): void { ?>
</main>
<footer class="footer"><div class="site-wrap footer-inner"><a class="brand" href="./"><span class="brand-mark"><?= icon('logo') ?></span><span>ارز<span class="brand-accent">بین</span></span></a><p>نرخ‌ها اطلاع‌رسانی‌اند و ممکن است با قیمت خرید و فروش صرافی تفاوت داشته باشند.</p><a class="top-link" href="#top">بازگشت به بالا <?= icon('up') ?></a></div></footer>
</body></html>
<?php }

function pageIntro(string $kicker, string $title, string $subtitle, string $image): void { ?>
<section class="hero sub-hero" aria-labelledby="page-title">
    <div><p class="hero-tag"><span class="hero-dot"></span> <?= e($kicker) ?></p><h1 id="page-title"><?= e($title) ?></h1><p class="hero-description"><?= e($subtitle) ?></p></div>
    <span class="hero-emblem"><?= icon($image) ?></span>
</section>
<?php }

function marketSelector(): void { ?>
<div class="market-selector" role="group" aria-label="منبع نرخ"><button type="button" data-market="free" class="market-tab active" aria-pressed="true">بازار آزاد</button><button type="button" data-market="global" class="market-tab" aria-pressed="false">نرخ جهانی</button></div>
<?php }

function marketStatus(): void { ?>
<div class="status-line" id="data-status" data-tone="pending" role="status"><span class="status-dot"></span><span id="status-text">دریافت نرخ‌ها…</span><span class="status-divider" id="time-divider" hidden></span><span id="source-time" class="status-time" hidden><?= icon('clock') ?><span></span></span></div>
<?php }

function notFound(string $active, string $returnUrl): void {
    http_response_code(404);
    pageStart('صفحه پیدا نشد', $active);
    pageIntro('خطای ۴۰۴', 'صفحه پیدا نشد', 'نشانی را بررسی کنید یا به فهرست برگردید.', 'info'); ?>
    <a class="btn page-button section-gap" href="<?= e($returnUrl) ?>">بازگشت به فهرست <?= icon('left') ?></a>
    <?php pageEnd();
}

function newsCard(string $slug, array $item): void { ?>
<div class="col-md-6 col-xl-4"><article class="panel news-card"><div class="news-card-art <?= e($item['theme']) ?>"><?= icon($item['icon']) ?><span><?= e($item['category']) ?></span></div><div class="news-card-body">
    <p class="news-meta"><span><?= e($item['publisher']) ?></span><time datetime="<?= e($item['iso']) ?>"><?= e($item['date']) ?></time></p>
    <h3><a href="article.php?id=<?= e($slug) ?>"><?= e($item['title']) ?></a></h3><p class="news-summary"><?= e($item['summary']) ?></p>
    <a class="text-btn news-more" href="article.php?id=<?= e($slug) ?>" aria-label="ادامه مطلب: <?= e($item['title']) ?>">ادامه مطلب <?= icon('left') ?></a>
</div></article></div>
<?php }
