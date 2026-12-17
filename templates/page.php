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
    <header class="post__header">
        <h1 class="post__title"><?= htmlspecialchars($page->title, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></h1>
    </header>

    <div class="post__content prose">
        <?= $html ?>
    </div>

    <?php if ($hasIndex): ?>
    <nav class="post__aside page__index" aria-labelledby="page-index-label">
        <div class="post__aside-group">
            <p class="post__aside-label" id="page-index-label">On this page</p>
            <ul class="page__index-list">
                <?php foreach ($headings as $heading): ?>
                <li><a href="#<?= Helpers::e(rawurlencode($heading['id'])) ?>"><?= Helpers::e($heading['text']) ?></a></li>
                <?php endforeach; ?>
            </ul>
        </div>
    </nav>
    <?php endif; ?>
</section>
<?php
$bodyContent = ob_get_clean();

echo $render('base.php', compact(
    'pageTitle', 'description', 'canonical', 'ogType', 'bodyContent',
    'settings', 'navPages', 'siteUrl', 'render', 'criticalCss', 'headerAvatar'
));
