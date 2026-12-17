<?php
declare(strict_types=1);
require __DIR__ . '/../src/layout.php';
$directory = require __DIR__ . '/../src/exchanges.php';
$cities = ['tehran' => 'تهران', 'mashhad' => 'مشهد', 'isfahan' => 'اصفهان'];
$city = query('city');
if (!isset($cities[$city])) $city = '';
$items = $city === '' ? $directory : array_filter($directory, static fn(array $item): bool => $item['city'] === $city);
$cityLabel = $cities[$city] ?? 'همهٔ شهرها';

pageStart('صرافی‌های حضوری', 'exchanges', false, 'فهرست منتخب صرافی‌های حضوری با فیلتر شهر، نشانی، شمارهٔ تماس و پیوند مسیریابی.');
pageIntro('راهنمای مراجعه', 'صرافی‌های حضوری', 'شهرتان را انتخاب کنید و نشانی، تلفن و وب‌سایت صرافی‌ها را ببینید.', 'pin');
?>
<section class="section-gap" aria-labelledby="directory-title">
    <div class="panel directory-filter">
        <div class="section-title"><span class="title-icon"><?= icon('search') ?></span><div><h2 id="directory-title">جست‌وجو بر اساس شهر</h2><p>فهرست منتخب؛ شامل همهٔ صرافی‌های هر شهر نیست.</p></div></div>
        <form method="get" action="exchanges.php" class="directory-form" aria-label="فیلتر صرافی‌ها">
            <div><label for="city" class="field-label">شهر</label><select class="form-select" id="city" name="city">
                <option value="">همهٔ شهرها</option>
                <?php foreach ($cities as $value => $label): ?><option value="<?= e($value) ?>"<?= $value === $city ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
            </select></div>
            <button class="btn page-button" type="submit">نمایش صرافی‌ها</button>
            <?php if ($city !== ''): ?><a class="text-btn" href="exchanges.php">حذف فیلتر</a><?php endif; ?>
        </form>
    </div>
    <div class="notice directory-notice" aria-label="اطلاعیهٔ اعتبار مجوز">
        <?= icon('shield') ?><p>نشانی و تلفن از وب‌سایت صرافی‌ها گرفته شده است. این فهرست تأیید اعتبار پروانه یا توصیه به معامله نیست. پیش از مراجعه، تلفنی هماهنگ کنید و اعتبار مجوز را از <a href="https://www.cbi.ir/" target="_blank" rel="noopener noreferrer">بانک مرکزی</a> یا با شناسهٔ یکتای پروانه در <a href="https://qr.mojavez.ir/" target="_blank" rel="noopener noreferrer">بانک کسب‌وکار ایران</a> بررسی کنید.</p>
    </div>
</section>
<section class="section-gap" aria-labelledby="results-title">
    <div class="section-head"><div class="section-title"><span class="title-icon"><?= icon('bank') ?></span><div><h2 id="results-title">صرافی‌ها · <?= e($cityLabel) ?></h2><p><?= e(strtr((string) count($items), ['0'=>'۰', '1'=>'۱', '2'=>'۲', '3'=>'۳', '4'=>'۴', '5'=>'۵', '6'=>'۶', '7'=>'۷', '8'=>'۸', '9'=>'۹'])) ?> مورد در این فهرست</p></div></div></div>
    <?php if (!$items): ?><p class="notice">برای این شهر هنوز اطلاعات تماسی ثبت نشده است.</p><?php endif; ?>
    <div class="row g-3">
        <?php foreach ($items as $item):
            $cityName = $cities[$item['city']];
            $mapQuery = $item['name'] . '، ' . $cityName . '، ' . $item['address'];
            $map = 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($mapQuery);
        ?>
        <div class="col-md-6 col-xl-4"><article class="exchange-card <?= e($item['theme']) ?>">
            <div class="exchange-heading"><span class="exchange-icon"><?= icon('bank') ?></span><h3><?= e($item['name']) ?></h3><span class="area-tag"><?= e($cityName) ?></span></div>
            <p class="exchange-address"><?= icon('pin') ?><span><?= e($item['address']) ?></span></p>
            <p class="exchange-address phone-row"><?= icon('phone') ?><a href="tel:<?= e($item['phone']) ?>" aria-label="تماس با <?= e($item['name']) ?>"><bdi dir="ltr"><?= e($item['display']) ?></bdi></a></p>
            <div class="exchange-actions">
                <a class="map-link" href="<?= e($map) ?>" target="_blank" rel="noopener noreferrer" aria-label="جست‌وجوی <?= e($item['name']) ?> روی نقشه"><?= icon('pin') ?> جست‌وجو روی نقشه</a>
                <a class="official-link" href="<?= e($item['website']) ?>" target="_blank" rel="noopener noreferrer" aria-label="منبع اطلاعات تماس <?= e($item['name']) ?>">وب‌سایت صرافی <?= icon('up-right') ?></a>
            </div>
        </article></div>
        <?php endforeach; ?>
    </div>
</section>
<?php pageEnd(); ?>
