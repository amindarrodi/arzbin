<?php
declare(strict_types=1);
require __DIR__ . '/../src/layout.php';
$news = require __DIR__ . '/../src/news.php';
pageStart('اخبار ارز', 'news');
pageIntro('اتاق خبر', 'اخبار ارز', 'گزارش‌های منتخب دربارهٔ بازار ارز و سیاست‌های ارزی، با توضیح و پیوند به خبر اصلی.', 'news');
?>
<section class="section-gap" aria-labelledby="news-list-title"><div class="section-head"><div class="section-title"><span class="title-icon"><?= icon('news') ?></span><div><h2 id="news-list-title">گزارش‌های منتخب</h2><p>این فهرست گزیدهٔ تحریریه است و خوراک لحظه‌ای خبر نیست.</p></div></div></div>
    <div class="row g-3"><?php foreach ($news as $slug => $item) newsCard($slug, $item); ?></div>
</section>
<?php pageEnd(); ?>
