<?php
/**
 * One h-entry card in a post list. Shared by index.php and taxonomy.php so the
 * three post kinds can only ever be styled in one place.
 *
 * Required in scope:
 *   $post      CMS\Post   the post to render
 *   $postHtml  array      note bodies pre-rendered by Builder::renderNoteHtmlMap()
 *   $settings  array
 *   $siteUrl   string
 *
 * Optional:
 *   $isLeadCard bool  true for the one card above the fold on the first page,
 *                     whose photo is the Largest Contentful Paint element
 *
 * The three kinds differ structurally, not decoratively:
 *   aside  — a dark panel, body in full, under a mono label row (date, kind)
 *   photo  — image bleeds to the card edge, caption and date beneath
 *   article— a solid block: label row (date, reading time), then the title,
 *            sized by its length, and the excerpt
 *
 * Articles and photo posts with two or more pictures carry `post-card--wide`,
 * which spans them two columns of the home grid.
 */

use CMS\Helpers;
use CMS\Post;

$cardUrl  = rtrim($siteUrl, '/') . '/' . Post::datePath($post->published_at, $post->slug, $settings['timezone'] ?? '') . '/';
$cardIso  = $post->published_at ? date('Y-m-d\TH:i:s\Z', strtotime($post->published_at)) : '';
/* Set as data in the mono label row, so the date is an ISO date in every
   locale: no locale is passed, which is what keeps formatDate() from swapping
   the pattern for IntlDateFormatter's long form. The timezone still applies. */
$cardDate = $post->published_at
    ? Helpers::formatDate($post->published_at, 'Y-m-d', '', $settings['timezone'] ?? '')
    : '';
$isPhoto  = $post->isPhoto();
$isNote   = $post->isNote();
$isWide   = !$isNote || ($isPhoto && count($post->photos) > 1);

$cardClass = 'post-card h-entry post-card--'
    . ($isPhoto ? 'photo' : ($post->isAside() ? 'note' : 'article'))
    . ($isWide ? ' post-card--wide' : '');
?>
<article class="<?= $cardClass ?>"<?= $isNote ? '' : ' data-title-size="' . $post->titleSize() . '"' ?>>

    <?php if ($isPhoto && !empty($post->photos)): ?>
    <?php /* The photo is the post: it leads, full-bleed to the card's edge. */ ?>
    <div class="post-card__gallery" data-count="<?= count($post->photos) ?>">
        <?php foreach ($post->photos as $i => $photo): ?>
        <?php
            /* ImageTag lazy-loads everything by default, which is right for a
               feed you scroll — except for the one image that is already on
               screen. Telling the browser to defer the Largest Contentful
               Paint element is the opposite of what it needs, so the lead
               card's first photo opts out and asks to be fetched early. */
            $imgAttrs = [
                'class' => 'u-photo',
                // Full-bleed to the card edge. A wide card is two columns of the
                // 1180px grid, a single photo one; one column below 640px.
                'sizes' => $isWide ? '(max-width: 60rem) 100vw, 780px' : '(max-width: 40rem) 100vw, (max-width: 60rem) 50vw, 380px',
            ];
            if (!empty($isLeadCard) && $i === 0) {
                $imgAttrs['loading']       = 'eager';
                $imgAttrs['fetchpriority'] = 'high';
                $imgAttrs['decoding']      = 'sync';
            }
        ?>
        <?= CMS\ImageTag::render($mediaDir, $photo['url'], $photo['alt'], $imgAttrs) ?>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <div class="post-card__inner">

        <?php if (!$isNote): ?>
        <?php /* The article's label row: when, and how far there is to go. The
                 title below is the permalink, so the date here is plain. */ ?>
        <div class="post-card__label">
            <?php if ($cardDate !== ''): ?>
            <time class="dt-published" datetime="<?= $cardIso ?>"><?= $cardDate ?></time>
            <?php endif; ?>
            <span class="post-card__readtime"><?= Helpers::readingTime($post->content) ?> min read</span>
        </div>
        <?php elseif (!$isPhoto && $cardDate !== ''): ?>
        <?php /* Notes have no title, so the date carries the permalink, and the
                 kind sits opposite it. On a photo post the date moves below the
                 picture instead — see the matching block at the end of this card. */ ?>
        <div class="post-card__label">
            <time class="post-card__date dt-published" datetime="<?= $cardIso ?>">
                <a class="u-url" href="<?= Helpers::e($cardUrl) ?>"><?= $cardDate ?></a>
            </time>
            <span class="post-card__kind"><?= Helpers::e($post->micropubType()) ?></span>
        </div>
        <?php endif; ?>

        <?php if (!empty($post->contexts)): ?>
        <div class="post-card__contexts"><?= Post::contextsHtml($post->contexts, $post->rsvp) ?></div>
        <?php endif; ?>

        <?php if ($post->isAside() && !empty($post->photos)): ?>
        <?php /* An aside that happens to carry images keeps them inside the padding. */ ?>
        <div class="post-card__photos">
            <?php foreach ($post->photos as $photo): ?>
            <figure class="post-card__photo">
                <?= CMS\ImageTag::render($mediaDir, $photo['url'], $photo['alt'], [
                    'class' => 'u-photo',
                    'sizes' => '(max-width: 44rem) 100vw, 44rem',
                ]) ?>
            </figure>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <?php if ($post->isAside() && !empty($post->media)): ?>
        <?php /* So is its video or audio. A titled post's card shows its excerpt
                 and leaves the players to the post itself. */ ?>
        <div class="post-card__media"><?= Post::mediaHtml($post->media) ?></div>
        <?php endif; ?>

        <?php /* The featured image first, the attached photo rows as the fallback
                 for posts written before the field existed. Safe to derive from
                 the body here — a titled post's card shows its excerpt, never
                 its body, so nothing can be drawn twice. */ ?>
        <?php
            $cardFeatured = $post->effectiveFeaturedImage();
            $cardPhoto    = $isNote ? null : ($cardFeatured ?? $post->photos[0] ?? null);
        ?>
        <?php if ($cardPhoto !== null): ?>
        <?php /* A titled post's image illustrates rather than leads: thumbnail.
                 The mf2 class follows where the picture came from — u-featured
                 for the lead image, u-photo only for a real photo property. */ ?>
        <figure class="post-card__photo post-card__photo--thumb">
            <?= CMS\ImageTag::render($mediaDir, $cardPhoto['url'], $cardPhoto['alt'], [
                'class' => $cardFeatured !== null ? 'u-featured' : 'u-photo',
                /* The slot is the card's full width — .post-card__photo--thumb
                   caps the *height* at 240px and crops, it does not shrink the
                   picture. `sizes` said 160px, which was only ever harmless
                   because almost no titled post had a card image to draw: until
                   featured images, this needed a Micropub photo row. Now that
                   every illustrated article hits it, describe the real slot, or
                   the browser picks a candidate for a box eight times too small
                   and the card looks soft on a retina screen.

                   An article card is two columns of the 1180px grid, about
                   780px, less its padding both sides. */
                'sizes' => '(max-width: 60rem) 100vw, 710px',
            ]) ?>
        </figure>
        <?php endif; ?>

        <?php if ($isNote): ?>
        <?php $noteBody = $postHtml[$post->id] ?? ''; ?>
        <?php if (trim($noteBody) !== ''): ?>
        <div class="post-card__body prose e-content"><?= $noteBody ?></div>
        <?php endif; ?>

        <?php /* A photo post's picture must be the first thing on the card. When
                 it comes from attached u-photo rows the gallery above handles
                 that, but an image written inline in the body sits after
                 whatever precedes it — so on photo posts the date goes last in
                 both cases, reading as a credit line under the picture. */ ?>
        <?php if ($isPhoto && $cardDate !== ''): ?>
        <div class="post-card__label post-card__label--after">
            <time class="post-card__date dt-published" datetime="<?= $cardIso ?>">
                <a class="u-url" href="<?= Helpers::e($cardUrl) ?>"><?= $cardDate ?></a>
            </time>
        </div>
        <?php endif; ?>

        <?php else: ?>
        <?php /* The title sits low in the block, with the excerpt under it, so
                 a long one grows upward into the empty space rather than
                 pushing the excerpt out of the card. */ ?>
        <?php if ($post->title !== ''): ?>
        <h2 class="post-card__title">
            <a href="<?= Helpers::e($cardUrl) ?>" class="u-url p-name"><?= Helpers::e($post->title) ?></a>
        </h2>
        <?php endif; ?>
        <?php $cardExcerpt = $post->effectiveExcerpt(); ?>
        <?php if ($cardExcerpt !== null): ?>
        <p class="post-card__excerpt p-summary"><?= Helpers::e(strip_tags($cardExcerpt)) ?></p>
        <?php endif; ?>
        <?php endif; ?>

    </div>
</article>
