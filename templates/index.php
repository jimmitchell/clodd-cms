<?php
/**
 * Post listing / pagination template.
 * Variables: $posts (Post[]), $currentPage, $totalPages, $totalPosts,
 *            $settings, $navPages, $siteUrl, $render
 */

$siteTitle   = $settings['site_title']       ?? 'My CMS';
$description = $settings['site_description'] ?? '';
$suffix      = $currentPage > 1 ? ' — Page ' . $currentPage : '';
$pageTitle   = $siteTitle . $suffix;
$canonical   = rtrim($siteUrl, '/') . ($currentPage === 1 ? '/' : '/page/' . $currentPage . '/');
$ogType      = 'website';
$isHomepage  = ($currentPage === 1);

ob_start();
?>
<div class="post-list">
<?php if ($isHomepage): ?>
<?php include __DIR__ . '/partials/home-intro.php'; ?>
<?php endif; ?>

<?php /* The intro heads the list but is not a post, so the h-feed is a wrapper
         of its own around the entries alone. */ ?>
<div class="post-list__feed h-feed">
    <data class="p-name" value="<?= htmlspecialchars($siteTitle, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"></data>
    <?php if (empty($posts)): ?>
    <p class="post-list__empty">Nothing published yet. Check back soon.</p>
    <?php else: ?>

    <?php foreach ($posts as $entryIndex => $post): ?>
    <?php /* Only the first entry of page 1 is reliably above the fold; page 2
             onwards is reached by scrolling, so nothing there is the LCP. */ ?>
    <?php $isLeadEntry = ($entryIndex === 0 && $currentPage === 1); ?>
    <?php include __DIR__ . '/partials/post-entry.php'; ?>
    <?php endforeach; ?>

    <?php endif; ?>
</div>
</div>

<?php $pageBase = rtrim($siteUrl, '/'); ?>
<?php include __DIR__ . '/partials/pagination.php'; ?>
<?php
$bodyContent = ob_get_clean();

echo $render('base.php', compact(
    'pageTitle', 'description', 'canonical', 'ogType', 'bodyContent',
    'settings', 'navPages', 'siteUrl', 'render', 'isHomepage', 'criticalCss', 'headerAvatar'
));
