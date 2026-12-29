<?php
/**
 * One h-entry in a post list: the date in the left margin, the post beside it.
 * Shared by index.php and taxonomy.php so the three post kinds can only ever be
 * styled in one place. The search page builds the same markup in script.
 *
 * Required in scope:
 *   $post      CMS\Post   the post to render
 *   $postHtml  array      note bodies pre-rendered by Builder::renderNoteHtmlMap()
 *   $settings  array
 *   $siteUrl   string
 *
 * Optional:
 *   $isLeadEntry bool  true for the one entry above the fold on the first page,
 *                      whose photo is the Largest Contentful Paint element
 *
 * The three kinds:
 *   aside  — the body in full
 *   photo  — the pictures, uncropped, with the caption beneath
 *   article— the title, the excerpt and a link on to the rest
 */

use CMS\Helpers;
use CMS\Post;

$entryTz   = $settings['timezone'] ?? '';
$entryUrl  = rtrim($siteUrl, '/') . '/' . Post::datePath($post->published_at, $post->slug, $entryTz) . '/';
$entryIso  = $post->published_at ? date('Y-m-d\TH:i:s\Z', strtotime($post->published_at)) : '';
/* "Dec 14", with the year on anything from another one. No locale is passed,
   which is what keeps formatDate() from swapping the pattern for
   IntlDateFormatter's long form. A page is only as current as its last build,
   so the year goes out as data-year too and theme.js adds it to a date whose
   page has not been rebuilt since New Year. */
$entryYear = $post->published_at ? Helpers::formatDate($post->published_at, 'Y', '', $entryTz) : '';
$entryDate = $post->published_at
    ? Helpers::formatDate(
        $post->published_at,
        $entryYear === Helpers::formatDate(gmdate('Y-m-d\TH:i:s\Z'), 'Y', '', $entryTz) ? 'M j' : 'M j, Y',
        '',
        $entryTz
    )
    : '';
$isPhoto   = $post->isPhoto();
$isNote    = $post->isNote();
$typeIcons = $typeIcons ?? require __DIR__ . '/post-type-icons.php';
$entryKind = $isPhoto ? 'photo' : ($post->isAside() ? 'note' : 'article');
?>
<article class="entry h-entry entry--<?= $entryKind ?>">

    <?php /* A note has no title, so its date is the permalink a parser reads.
             An article's title is, and the date only links there as well. */ ?>
    <?php if ($entryDate !== ''): ?>
    <a class="entry__date<?= $isNote ? ' u-url' : '' ?>" href="<?= Helpers::e($entryUrl) ?>"><?= $typeIcons[$post->micropubType()] ?? '' ?><time class="dt-published" datetime="<?= $entryIso ?>" data-year="<?= $entryYear ?>"><?= $entryDate ?></time></a>
    <?php endif; ?>

    <div class="entry__main">

        <?php if (!empty($post->contexts)): ?>
        <div class="entry__contexts"><?= Post::contextsHtml($post->contexts, $post->rsvp) ?></div>
        <?php endif; ?>

        <?php if ($isNote && !empty($post->photos)): ?>
        <?php
            /* The same uncropped rows as the post's own page: a row shares one
               height and each picture takes width by its shape. One link around
               the set, named by the pictures' own alt text where there is any. */
            $photoList   = array_values($post->photos);
            $photoRatios = array_map(
                static fn (array $photo): ?float => CMS\ImageTag::aspectRatio($mediaDir, $photo['url']),
                $photoList
            );
            $hasAlt = array_filter($photoList, static fn (array $photo): bool => trim((string) $photo['alt']) !== '') !== [];
        ?>
        <a class="entry__photos" href="<?= Helpers::e($entryUrl) ?>" data-count="<?= count($photoList) ?>"<?= $hasAlt ? '' : ' aria-label="Photos from ' . Helpers::e($entryDate) . '"' ?>>
            <?php foreach (CMS\ImageTag::photoRows($photoRatios) as $photoRow): ?>
            <?php $rowWidth = array_sum(array_map(static fn (int $i): float => $photoRatios[$i] ?? 1.0, $photoRow)); ?>
            <span class="entry__photo-row">
                <?php foreach ($photoRow as $photoIndex): ?>
                <?php
                    $photo = $photoList[$photoIndex];
                    $ratio = $photoRatios[$photoIndex];
                    $share = $rowWidth > 0 ? ($ratio ?? 1.0) / $rowWidth : 1.0;
                    /* ImageTag lazy-loads everything by default, which is right
                       for a feed you scroll — except for the one image already on
                       screen. The lead entry's first photo is the Largest
                       Contentful Paint element, so it asks to be fetched early. */
                    $imgAttrs = [
                        'class' => 'u-photo',
                        'sizes' => '(max-width: 45rem) ' . (int) ceil(100 * $share) . 'vw, ' . (int) ceil(630 * $share) . 'px',
                    ];
                    if (!empty($isLeadEntry) && $photoIndex === 0) {
                        $imgAttrs['loading']       = 'eager';
                        $imgAttrs['fetchpriority'] = 'high';
                        $imgAttrs['decoding']      = 'sync';
                    }
                ?>
                <span class="entry__photo"<?= $ratio !== null ? ' style="--ar: ' . $ratio . '"' : '' ?>><?= CMS\ImageTag::render($mediaDir, $photo['url'], $photo['alt'], $imgAttrs) ?></span>
                <?php endforeach; ?>
            </span>
            <?php endforeach; ?>
        </a>
        <?php endif; ?>

        <?php if ($post->isAside() && !empty($post->media)): ?>
        <?php /* A titled post's entry shows its excerpt and leaves the players to
                 the post itself. */ ?>
        <div class="entry__media"><?= Post::mediaHtml($post->media) ?></div>
        <?php endif; ?>

        <?php if ($isNote): ?>
        <?php $noteBody = $postHtml[$post->id] ?? ''; ?>
        <?php if (trim($noteBody) !== ''): ?>
        <div class="entry__body prose e-content"><?= $noteBody ?></div>
        <?php endif; ?>

        <?php else: ?>
        <?php if ($post->title !== ''): ?>
        <h2 class="entry__title">
            <a href="<?= Helpers::e($entryUrl) ?>" class="u-url p-name"><?= Helpers::e($post->title) ?></a>
        </h2>
        <?php endif; ?>

        <?php /* The featured image first, the attached photo rows as the fallback
                 for posts written before the field existed. Safe to derive from
                 the body here — a titled post's entry shows its excerpt, never
                 its body, so nothing can be drawn twice. The mf2 class follows
                 where the picture came from: u-featured for the lead image,
                 u-photo only for a real photo property. */ ?>
        <?php
            $entryFeatured = $post->effectiveFeaturedImage();
            $entryPhoto    = $entryFeatured ?? $post->photos[0] ?? null;
        ?>
        <?php if ($entryPhoto !== null): ?>
        <figure class="entry__thumb">
            <?= CMS\ImageTag::render($mediaDir, $entryPhoto['url'], $entryPhoto['alt'], [
                'class' => $entryFeatured !== null ? 'u-featured' : 'u-photo',
                /* The column's full width: the stylesheet caps the height and
                   crops, it does not shrink the picture. */
                'sizes' => '(max-width: 45rem) 100vw, 630px',
            ]) ?>
        </figure>
        <?php endif; ?>

        <?php $entryExcerpt = $post->effectiveExcerpt(); ?>
        <?php if ($entryExcerpt !== null): ?>
        <p class="entry__excerpt p-summary"><?= Helpers::e($entryExcerpt) ?></p>
        <?php endif; ?>
        <p class="entry__more"><a href="<?= Helpers::e($entryUrl) ?>" aria-label="Keep reading: <?= Helpers::e($post->title) ?>">Keep reading</a></p>
        <?php endif; ?>

    </div>
</article>
