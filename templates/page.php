<?php
/**
 * Static page template.
 * Variables: $page (Page), $html (rendered Markdown), $headings (its h2s, from
 * HeadingAnchors), $settings, $navPages, $siteUrl, $render
 */

use CMS\Helpers;

$siteTitle   = $settings['site_title'] ?? 'My CMS';
$pageTitle   = $page->title . ' — ' . $siteTitle;
$description = Helpers::truncate($html, 160);
$canonical   = rtrim($siteUrl, '/') . '/' . rawurlencode($page->slug) . '/';
$ogType      = 'website';

// An index of the page's sections, in the column an article uses for its terms
// and reply links. One heading is not an index, so it takes two.
$headings = $headings ?? [];
$hasIndex = count($headings) >= 2;

ob_start();
?>
<section class="page<?= $hasIndex ? ' page--indexed' : '' ?>">
    <?php /* The block an article opens on (post.php), without its meta row: a
             page is reference, so who, when and how long are not worth a line. */ ?>
    <header class="post__header" data-title-size="<?= CMS\Post::titleSizeFor($page->title) ?>">
        <p class="post__kind">page</p>
        <h1 class="post__title"><?= Helpers::e($page->title) ?></h1>
    </header>

    <?php /* Ahead of the text, where a narrow window shows it: one closed row that
             opens in place. A wide window lists it in the column beside the text
             instead, always open. The checkbox and label are the disclosure the
             webmention form uses (post.php), for the same reasons. */ ?>
    <?php if ($hasIndex): ?>
    <nav class="post__aside page__index" aria-labelledby="page-index-label">
        <div class="post__aside-group">
            <input type="checkbox" id="page-index-toggle" class="page__index-checkbox" autocomplete="off">
            <label class="post__aside-label page__index-toggle" id="page-index-label" for="page-index-toggle">On this page</label>
            <ul class="page__index-list">
                <?php foreach ($headings as $heading): ?>
                <li><a href="#<?= Helpers::e(rawurlencode($heading['id'])) ?>"><?= Helpers::e($heading['text']) ?></a></li>
                <?php endforeach; ?>
            </ul>
        </div>
    </nav>
    <?php endif; ?>

    <div class="post__content prose">
        <?= $html ?>
    </div>
</section>
<?php
$bodyContent = ob_get_clean();

echo $render('base.php', compact(
    'pageTitle', 'description', 'canonical', 'ogType', 'bodyContent',
    'settings', 'navPages', 'siteUrl', 'render', 'criticalCss', 'headerAvatar'
));
