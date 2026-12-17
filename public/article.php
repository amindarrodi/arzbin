<?php
declare(strict_types=1);
require __DIR__ . '/../src/layout.php';
$news = require __DIR__ . '/../src/news.php';
$id = query('id');
$item = $news[$id] ?? null;
if (!$item) { notFound('news', 'news.php'); exit; }
pageStart($item['title'], 'news', false, $item['summary']);
pageIntro($item['category'], $item['title'], $item['summary'], $item['icon']);
?>
<div class="section-gap article-wrap">
    <a class="text-btn back-link" href="news.php"><?= icon('left') ?> بازگشت به اخبار</a>
    <article class="panel article-panel" aria-labelledby="page-title">
        <p class="news-meta"><span><?= e($item['publisher']) ?></span><time datetime="<?= e($item['iso']) ?>"><?= e($item['date']) ?></time><span class="article-label">بازنویسی و توضیح ارزبین</span></p>
        <?php foreach ($item['sections'] as $heading => $body): ?><section><h2><?= e($heading) ?></h2><p><?= e($body) ?></p></section><?php endforeach; ?>
        <a class="btn page-button" href="<?= e($item['url']) ?>" target="_blank" rel="noopener noreferrer">خواندن خبر اصلی در <?= e($item['publisher']) ?> <?= icon('up-right') ?></a>
    </article>
</div>
<?php pageEnd(); ?>
