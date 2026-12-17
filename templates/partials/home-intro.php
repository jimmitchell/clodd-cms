<?php
/**
 * The site's representative h-card, shown above the feed on page 1 of the home
 * page. Two jobs at once:
 *
 *  1. It tells a first-time visitor who they're reading.
 *  2. It is the h-card that IndieAuth clients, webmention senders, and mf2
 *     parsers look for. `u-url` and `u-uid` both resolve to the home page, which
 *     is what makes it unambiguously *representative* rather than just an h-card
 *     that happens to be on the page. Without it, the h-entry cards below have
 *     no author for a parser to discover.
 *
 * Copy is settings-driven — `home_intro` if set, otherwise the author bio. Renders
 * nothing at all when there is no author name to introduce.
 *
 * Required in scope: $settings, $siteUrl
 * Optional: $helloFit (page 1 of the index passes it; see Builder::greetingFit())
 */

use CMS\Builder;
use CMS\Helpers;

$introName = trim((string) ($settings['author_name'] ?? ''));
$introText = trim((string) ($settings['home_intro'] ?? ''));
if ($introText === '') {
    $introText = trim((string) ($settings['author_bio'] ?? ''));
}

// Buffered so the wrapper — and its margin — disappear entirely when no social
// profiles are configured, rather than leaving an empty gap under the greeting.
ob_start();
$socialNames = true;
include __DIR__ . '/social-links.php';
$introSocial = trim(ob_get_clean());

if ($introName !== ''):
?>
<div class="home-intro h-card">
    <?php /* Two blocks since 1.61.0, so the greeting can be set as a headline
             with the bio beside it, not run on after it. Both stay inside the
             h-card, which is all a parser needs: p-name and p-note are found
             wherever they sit within it. */ ?>
    <?php /* $helloFit is the greeting's measured width (Builder::greetingFit()),
             which theme.css uses to keep it on one line on a phone. Absent —
             a template rendered some other way — the greeting simply wraps.
             No whitespace inside the <p>: under nowrap a leading newline
             would still set as a space and push the line past its fit. */ ?>
    <p class="home-intro__hello"<?php if (!empty($helloFit)): ?> data-fit style="--hello-em: <?= (float) $helloFit['em'] ?>; --hello-n: <?= (int) $helloFit['chars'] ?>"<?php endif; ?>><?= Helpers::e(Builder::GREETING_BEFORE) ?><a class="p-name u-url u-uid" rel="me author"
           href="<?= Helpers::e(rtrim($siteUrl, '/') . '/') ?>"><?= Helpers::e($introName) ?></a><?= Helpers::e(Builder::GREETING_AFTER) ?></p>
    <?php if ($introText !== '' || $introSocial !== ''): ?>
    <div class="home-intro__about">
        <?php if ($introText !== ''): ?>
        <p class="home-intro__note p-note"><?= Helpers::e($introText) ?></p>
        <?php endif; ?>
    <?php /* The same links as the footer, minus the feed — the home page already
             advertises that through <link rel="alternate">. $socialNames writes
             each network's name into the link as text rather than an aria-label;
             theme.css clips it away, so the row shows marks alone while a screen
             reader still hears "Mastodon". They sit inside the h-card so their
             rel="me" is found on the representative h-card, not only down in the
             footer. */ ?>
        <?php if ($introSocial !== ''): ?>
        <div class="home-intro__social"><?= $introSocial ?></div>
        <?php endif; ?>
    </div>
    <?php endif; ?>
</div>
<?php endif; ?>
