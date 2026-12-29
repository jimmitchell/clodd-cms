<?php

declare(strict_types=1);

namespace CMS\Tests;

use CMS\Builder;
use CMS\Database;
use CMS\OgImage;
use CMS\Post;

/**
 * Teardown of a post's generated output.
 *
 * A published post writes two files into its own directory — index.html and
 * the og.png from OgImageGenerator::forPost(). Unpublishing used to remove only the first,
 * so the image was orphaned and its directory survived forever (removeFile()
 * prunes an empty directory, and og.png kept it non-empty). These tests pin
 * the invariant that matters: nothing generated for a post outlives it.
 */
final class BuilderOutputTest extends TempSiteTestCase
{
    private Builder $builder;

    protected function setUp(): void
    {
        parent::setUp();
        $this->builder = new Builder($this->config, $this->db);
    }


    // ── The regression ────────────────────────────────────────────────────────

    public function testUnpublishingRemovesTheOgImageAndPrunesTheDirectory(): void
    {
        $post = $this->makePublishedPost('leaving');
        $dir  = $this->root . '/output/posts/2026/07/29/leaving';
        $this->seedOutput($dir);

        $post->status = 'draft';
        $this->builder->buildPost($post);

        $this->assertDirectoryDoesNotExist($dir, 'unpublishing must leave nothing behind');
    }

    public function testSoftDeleteRemovesTheOgImageAndPrunesTheDirectory(): void
    {
        $post = $this->makePublishedPost('deleted');
        $dir  = $this->root . '/output/posts/2026/07/29/deleted';
        $this->seedOutput($dir);

        // A soft-deleted post stays 'published' — deleted_at is the signal.
        $post->deleted_at = '2026-07-30 09:00:00';
        $this->builder->buildPost($post);

        $this->assertDirectoryDoesNotExist($dir);
    }

    /**
     * The directory is only pruned once it is genuinely empty, so an og.png
     * left by an older build must not block cleanup of a later one.
     */
    public function testAnOrphanedOgImageFromAnEarlierBuildIsStillCollected(): void
    {
        $post = $this->makePublishedPost('orphan');
        $dir  = $this->root . '/output/posts/2026/07/29/orphan';
        mkdir($dir, 0775, true);
        file_put_contents($dir . '/og.png', 'PNG');   // no index.html

        $post->status = 'draft';
        $this->builder->buildPost($post);

        $this->assertDirectoryDoesNotExist($dir);
    }

    // ── removePostOutput as a unit ────────────────────────────────────────────

    public function testRemovePostOutputClearsBothGeneratedFiles(): void
    {
        $dir = $this->root . '/output/posts/2026/07/29/direct';
        $this->seedOutput($dir);

        $this->builder->removePostOutput($dir);

        $this->assertFileDoesNotExist($dir . '/index.html');
        $this->assertFileDoesNotExist($dir . '/og.png');
        $this->assertDirectoryDoesNotExist($dir);
    }

    public function testRemovePostOutputLeavesUnrelatedSiblingsAlone(): void
    {
        $dir = $this->root . '/output/posts/2026/07/29/keeps-extras';
        $this->seedOutput($dir);
        file_put_contents($dir . '/notes.txt', 'hand-placed');

        $this->builder->removePostOutput($dir);

        $this->assertFileExists($dir . '/notes.txt');
        $this->assertDirectoryExists($dir, 'a non-empty directory must survive');
    }

    /**
     * removePostOutput() is public and takes a path, so the containment guard
     * inside removeFile() is the thing standing between a caller-supplied
     * directory and the rest of the filesystem.
     */
    public function testRemovePostOutputRefusesToEscapeTheOutputRoot(): void
    {
        $outside = $this->root . '/outside';
        mkdir($outside, 0775, true);
        file_put_contents($outside . '/index.html', 'not ours');
        file_put_contents($outside . '/og.png', 'not ours');

        $this->builder->removePostOutput($this->root . '/output/posts/../../outside');

        $this->assertFileExists($outside . '/index.html');
        $this->assertFileExists($outside . '/og.png');
    }

    // ── Moving a post: the directory it vacates ───────────────────────────────

    public function testPostOutputDirIsNullWithoutAPublicationDate(): void
    {
        $this->assertNull($this->builder->postOutputDir(null, 'some-slug'));
        $this->assertNull($this->builder->postOutputDir('2026-07-29 12:00:00', ''));
    }

    public function testRenamingAPublishedPostClearsTheOldDirectory(): void
    {
        $post   = $this->makePublishedPost('before');
        $oldDir = $this->builder->postOutputDir($post->published_at, $post->slug);
        $this->seedOutput($oldDir);

        $post->slug = 'after';
        $this->builder->removeVacatedPostOutput($oldDir, $post);

        $this->assertDirectoryDoesNotExist($oldDir, 'the old URL must stop serving');
    }

    public function testChangingThePublicationDateClearsTheOldDirectory(): void
    {
        $post   = $this->makePublishedPost('moved');
        $oldDir = $this->builder->postOutputDir($post->published_at, $post->slug);
        $this->seedOutput($oldDir);

        $post->published_at = '2026-08-15 12:00:00';
        $this->builder->removeVacatedPostOutput($oldDir, $post);

        $this->assertDirectoryDoesNotExist($oldDir);
    }

    /**
     * buildPost() derives the directory to clean from the post's *current*
     * values, so an unpublish that also renames would otherwise clean a path
     * that was never written and leave the live one behind.
     */
    public function testUnpublishingAndRenamingInOneSaveStillClearsTheOldDirectory(): void
    {
        $post   = $this->makePublishedPost('both-at-once');
        $oldDir = $this->builder->postOutputDir($post->published_at, $post->slug);
        $this->seedOutput($oldDir);

        $post->slug   = 'renamed';
        $post->status = 'draft';
        $this->builder->removeVacatedPostOutput($oldDir, $post);

        $this->assertDirectoryDoesNotExist($oldDir);
    }

    /**
     * Re-scheduling a post that is already live is an unpublish in disguise:
     * the date moves into the future *and* the post leaves the site. The
     * directory it vacates has to go, and the future-dated one it now points
     * at must not be written — publishing it early is the failure mode.
     */
    public function testReSchedulingALivePostTakesItOffTheSite(): void
    {
        $post   = $this->makePublishedPost('back-in-the-oven');
        $oldDir = $this->builder->postOutputDir($post->published_at, $post->slug);
        $this->seedOutput($oldDir);

        $post->published_at = '2027-01-01 09:00:00';
        $post->status       = 'scheduled';
        $newDir             = $this->builder->postOutputDir($post->published_at, $post->slug);

        $this->builder->removeVacatedPostOutput($oldDir, $post);
        $this->builder->buildPost($post);

        $this->assertDirectoryDoesNotExist($oldDir, 'the live URL must stop serving');
        $this->assertDirectoryDoesNotExist($newDir, 'a scheduled post must not be written');
    }

    public function testAPostThatHasNotMovedKeepsItsOutput(): void
    {
        $post   = $this->makePublishedPost('staying');
        $oldDir = $this->builder->postOutputDir($post->published_at, $post->slug);
        $this->seedOutput($oldDir);

        // Saved with no change to slug or date — an edit to the body alone.
        $this->builder->removeVacatedPostOutput($oldDir, $post);

        $this->assertFileExists($oldDir . '/index.html', 'an unmoved post must not lose its output');
        $this->assertFileExists($oldDir . '/og.png');
    }

    /**
     * A create path has no previous location and must not attempt a removal at
     * all. Asserting on the filesystem alone would not catch a regression here:
     * removeFile()'s containment check quietly absorbs a bad path, so the only
     * evidence would be spurious "Refusing to delete" lines in the error log on
     * every new post. Spy on the call instead.
     */
    public function testANewPostAttemptsNoRemovalAtAll(): void
    {
        $spy = new class($this->config, $this->db) extends \CMS\Builder {
            /** @var list<string> */
            public array $removed = [];

            public function removePostOutput(string $dir): void
            {
                $this->removed[] = $dir;
            }
        };

        $post = $this->makePublishedPost('brand-new');
        $spy->removeVacatedPostOutput(null, $post);

        $this->assertSame([], $spy->removed);
    }

    // ── The build-skip guard ──────────────────────────────────────────────────

    /**
     * The write is skipped when the rendered hash matches the stored one, so a
     * post whose file has gone missing since that hash was recorded must not be
     * left unwritten. Unpublishing removes the file but not the hash, and the
     * publish date is pre-filled in the editor, so re-publishing unchanged
     * renders byte-identical HTML — the post would be listed everywhere with no
     * page behind it.
     */
    public function testRePublishingUnchangedContentWritesTheFileBackOut(): void
    {
        $this->writeTemplate('post.php', '<h1><?= $post->title ?></h1>');

        $post = $this->makePublishedPost('round-trip');
        $dir  = $this->builder->postOutputDir($post->published_at, $post->slug);

        $this->builder->buildPost($post);
        $this->assertFileExists($dir . '/index.html', 'precondition: the first build writes');
        $this->assertNotNull($post->content_hash, 'precondition: the hash is recorded');

        $post->status = 'draft';
        $this->builder->buildPost($post);
        $this->assertFileDoesNotExist($dir . '/index.html', 'precondition: unpublishing removes it');

        // Same content, same date — the render is byte-identical to the stored hash.
        $post->status = 'published';
        $this->builder->buildPost($post);

        $this->assertFileExists($dir . '/index.html', 'a missing file must be rebuilt');
    }

    // ── The modified date ─────────────────────────────────────────────────────

    /**
     * Every save path builds from the object it just saved, not a fresh read,
     * so save() has to leave the new updated_at on the object. It used to write
     * it only to the row, and each edit's page carried the previous edit's time
     * as its dateModified.
     */
    public function testAnEditedPostIsBuiltWithTheTimeOfThatEdit(): void
    {
        $this->writeTemplate('post.php', '<time><?= $post->updated_at ?></time>');

        $post = $this->makePublishedPost('edited');
        $this->db->update('posts', ['updated_at' => '2026-01-01 00:00:00'], 'id = :id', ['id' => $post->id]);

        $post = Post::findById($this->db, (int) $post->id);
        $post->content = 'edited';
        $post->save();
        $this->builder->buildPost($post);

        $stored = $this->db->selectOne('SELECT updated_at FROM posts WHERE id = ?', [$post->id])['updated_at'];
        $this->assertNotSame('2026-01-01 00:00:00', $stored, 'precondition: the save moved the row');

        $dir = $this->builder->postOutputDir($post->published_at, $post->slug);
        $this->assertStringContainsString(
            '<time>' . $stored . '</time>',
            (string) file_get_contents($dir . '/index.html'),
            'the page must carry the time of the edit that built it'
        );
    }

    public function testRePublishingAnUnchangedPageWritesTheFileBackOut(): void
    {
        $this->writeTemplate('page.php', '<h1><?= $page->title ?></h1>');

        $page = new \CMS\Page($this->db);
        $page->title   = 'About';
        $page->slug    = 'about';
        $page->content = 'x';
        $page->status  = 'published';
        $page->save();

        $path = $this->root . '/output/pages/about/index.html';

        $this->builder->buildPage($page);
        $this->assertFileExists($path, 'precondition: the first build writes');

        $page->status = 'draft';
        $this->builder->buildPage($page);
        $this->assertFileDoesNotExist($path, 'precondition: unpublishing removes it');

        $page->status = 'published';
        $this->builder->buildPage($page);

        $this->assertFileExists($path, 'a missing file must be rebuilt');
    }

    // ── Neighbor rebuilds must not drop relational data ────────────────────────

    /**
     * findPrev()/findNext() intentionally skip hydrating photos/categories/
     * tags/contexts — they're normally only used for a nav link's title and
     * slug. But every publish path also rebuilds whichever neighbor they
     * return, to keep that neighbor's own nav links current. If buildPost()
     * trusted the under-hydrated object, that rebuild would silently strip
     * the neighbor's photo from its own page. See Post::ensureHydrated().
     */
    public function testAPhotoPostKeepsItsImageWhenABuildIsTriggeredByALaterPost(): void
    {
        $this->writeTemplate('post.php', <<<'PHP'
<h1><?= $post->title ?></h1>
<?php foreach ($post->photos as $photo): ?><img src="<?= $photo['url'] ?>">
<?php endforeach; ?>
PHP);

        $photoPost = $this->makePublishedPost('photo-post');
        $photoPost->savePhotos([['url' => '/media/a.jpg', 'alt' => 'A']]);
        $this->builder->buildPost($photoPost);

        $dir = $this->builder->postOutputDir($photoPost->published_at, $photoPost->slug);
        $this->assertStringContainsString(
            '/media/a.jpg',
            file_get_contents($dir . '/index.html'),
            'precondition: the photo post is built with its image'
        );

        // Publish a later, unrelated post — this is what every real publish
        // path does: build the new post, then rebuild its findPrev() neighbor
        // (the photo post) to refresh its nav links.
        $notePost = new Post($this->db);
        $notePost->title        = 'A note';
        $notePost->slug         = 'note-post';
        $notePost->content      = 'x';
        $notePost->status       = 'published';
        $notePost->published_at = '2026-07-30 12:00:00';
        $notePost->save();
        $this->builder->buildPost($notePost);

        $prev = Post::findPrev($this->db, $notePost);
        $this->assertNotNull($prev, 'precondition: the photo post is findPrev()\'s neighbor');
        $this->builder->buildPost($prev);

        $this->assertStringContainsString(
            '/media/a.jpg',
            file_get_contents($dir . '/index.html'),
            'the photo post must keep its image after a rebuild triggered by a different post'
        );
    }

    // ── Tinylytics ────────────────────────────────────────────────────────────

    /**
     * The current embed is one shared script keyed by data-site. Kudos and
     * events are dashboard settings now, so nothing local may reach the tag —
     * and the legacy /embed/ tag must be gone, because running both would
     * count every page view twice.
     */
    public function testTinylyticsUsesTheSharedScriptKeyedBySite(): void
    {
        $this->db->upsertSetting('tinylytics_code', 'abc123');
        $this->db->upsertSetting('tinylytics_kudos_emoji', '👏');
        $this->config['paths']['templates'] = dirname(__DIR__) . '/templates';
        $builder = new Builder($this->config, $this->db);

        $post = $this->makePublishedPost('tinylytics-embed');
        $post->mastodon_url = 'https://mastodon.example/@me/1';
        $post->save();
        $builder->buildPost($post);

        $html = file_get_contents($builder->postOutputDir($post->published_at, $post->slug) . '/index.html');
        $this->assertStringContainsString(
            '<script defer src="https://tinylytics.app/js/script.js" data-site="abc123"></script>',
            $html
        );
        $this->assertStringNotContainsString('tinylytics.app/embed/', $html);
        $this->assertStringContainsString('class="tinylytics_kudos"', $html);
        $this->assertStringContainsString('data-tinylytics-event="syndication.open" data-tinylytics-event-value="mastodon"', $html);
    }

    public function testTinylyticsIsAbsentWithoutASiteId(): void
    {
        $this->config['paths']['templates'] = dirname(__DIR__) . '/templates';
        $builder = new Builder($this->config, $this->db);

        $post = $this->makePublishedPost('tinylytics-off');
        $builder->buildPost($post);

        $html = file_get_contents($builder->postOutputDir($post->published_at, $post->slug) . '/index.html');
        $this->assertStringNotContainsString('tinylytics.app/js/script.js', $html);
        $this->assertStringNotContainsString('class="tinylytics_kudos"', $html);
    }

    // ── Featured image → og:image ─────────────────────────────────────────────

    /**
     * A real picture beats the generated title card in every preview that shows
     * one, so a post that has one advertises it as og:image. This is also what
     * puts the picture on the Mastodon preview card, which fetches the permalink
     * for exactly this tag.
     */
    public function testAFeaturedImageBecomesTheOgImage(): void
    {
        $this->db->upsertSetting('site_url', 'https://example.com');
        $this->writeTemplate('post.php', '<meta content="<?= $ogImageUrl ?>">');
        $this->writeMedia('lead.jpg');

        // Builder reads settings once, at construction.
        $builder = new Builder($this->config, $this->db);

        $post = $this->makePublishedPost('with-lead');
        $post->featured_image_url = '/media/lead.jpg';
        $post->save();

        $builder->buildPost($post);

        $html = file_get_contents($builder->postOutputDir($post->published_at, $post->slug) . '/index.html');
        $this->assertStringContainsString('https://example.com/media/lead.jpg', $html);
        $this->assertStringNotContainsString('og.png', $html);
    }

    /**
     * The title card is still generated and is still the fallback — removing a
     * featured image has to leave something behind rather than nothing.
     */
    public function testWithoutAFeaturedImageTheGeneratedCardIsStillUsed(): void
    {
        $this->db->upsertSetting('site_url', 'https://example.com');
        $this->writeTemplate('post.php', '<meta content="<?= $ogImageUrl ?>">');

        $post = $this->makePublishedPost('no-lead');
        $this->builder->buildPost($post);

        $dir  = $this->builder->postOutputDir($post->published_at, $post->slug);
        $html = file_get_contents($dir . '/index.html');
        // GD may be missing in CI, in which case no og.png exists and the tag is
        // empty — either way, what must not appear is a featured image URL.
        $this->assertStringNotContainsString('/media/', $html);
    }

    /**
     * A stored path whose file has gone missing must not be advertised: an
     * og:image is a URL a crawler fetches, and a 404 there is worse than the
     * title card that still works.
     */
    public function testAFeaturedImageWithNoFileOnDiskIsNotAdvertised(): void
    {
        $this->db->upsertSetting('site_url', 'https://example.com');
        $this->writeTemplate('post.php', '<meta content="<?= $ogImageUrl ?>">');

        $post = $this->makePublishedPost('missing-lead');
        $post->featured_image_url = '/media/gone.jpg';
        $post->save();

        $this->builder->buildPost($post);

        $html = file_get_contents($this->builder->postOutputDir($post->published_at, $post->slug) . '/index.html');
        $this->assertStringNotContainsString('gone.jpg', $html);
    }

    /**
     * A remote featured image (Micropub may send one) is advertised as-is. Its
     * scheme was allowlisted on the way in, and checking it here would mean an
     * outbound request on the build path. Deliberately asymmetric with the local
     * case above, which *is* checked because we can check it for free.
     */
    public function testARemoteFeaturedImageIsAdvertisedWithoutBeingChecked(): void
    {
        $this->db->upsertSetting('site_url', 'https://example.com');
        $this->writeTemplate('post.php', '<meta content="<?= $ogImageUrl ?>">');

        $builder = new Builder($this->config, $this->db);

        $post = $this->makePublishedPost('remote-lead');
        $post->featured_image_url = 'https://cdn.example.net/lead.jpg';
        $post->save();

        $builder->buildPost($post);

        $html = file_get_contents($builder->postOutputDir($post->published_at, $post->slug) . '/index.html');
        $this->assertStringContainsString('https://cdn.example.net/lead.jpg', $html);
    }

    /**
     * The double-draw guard, checked structurally because the failure is silent.
     *
     * effectiveFeaturedImage() falls back to the body's leading image, and
     * templates/post.php renders the body a few lines further down — so reading
     * the helper there would print a derived picture twice, once in the featured
     * figure and once in the content it was parsed out of. Only the *stored*
     * column has a slot of its own. The cards and the related-posts list may use
     * the helper freely: neither renders a titled post's body.
     */
    public function testThePostTemplateRendersOnlyTheStoredFeaturedImage(): void
    {
        $template = file_get_contents(dirname(__DIR__) . '/templates/post.php');

        $this->assertStringContainsString('post__featured', $template, 'precondition: the slot exists');

        // Comments stripped first — the template explains this rule in prose
        // directly above the markup, and naming the helper is not calling it.
        $code = '';
        foreach (token_get_all($template) as $token) {
            if (is_array($token) && in_array($token[0], [T_COMMENT, T_DOC_COMMENT], true)) {
                continue;
            }
            $code .= is_array($token) ? $token[1] : $token;
        }

        $this->assertStringNotContainsString(
            'effectiveFeaturedImage',
            $code,
            'templates/post.php must read featured_image_url directly, or a derived image renders twice'
        );
    }

    /**
     * The webmention form files a mention against the URL this page later asks about.
     *
     * webmention.io never discovers a link on its own, so the manual form in the
     * syndication footer is the only way a mention from a site that does not send
     * them reaches us at all. Its hidden target and the #webmentions section's
     * data-url have to name the same URL: the form decides what gets stored, the
     * section decides what gets displayed, and if they ever drift, a submission is
     * accepted and then invisible forever — on a page that reports no error.
     *
     * Also pinned: the endpoint is built from the webmention_domain setting. A
     * hardcoded host here would post every other installation's mentions to
     * whichever domain was in the template when it shipped.
     */
    public function testTheWebmentionFormTargetsTheUrlThePageQueries(): void
    {
        $template = file_get_contents(dirname(__DIR__) . '/templates/post.php');
        $this->assertNotFalse($template);

        // Comments stripped first: the markup is explained in prose directly
        // above it, and that prose names $canonical too.
        $code = '';
        foreach (token_get_all($template) as $token) {
            if (is_array($token) && in_array($token[0], [T_COMMENT, T_DOC_COMMENT], true)) {
                continue;
            }
            $code .= is_array($token) ? $token[1] : $token;
        }

        $this->assertSame(
            1,
            preg_match('/name="target"\s+value="<\?=\s*(.+?)\s*\?>"/s', $code, $submitted),
            'precondition: the syndication footer carries a hidden webmention target'
        );
        $this->assertSame(
            1,
            preg_match('/id="webmentions"\s+data-url="<\?=\s*(.+?)\s*\?>"/s', $code, $queried),
            'precondition: the webmentions section names the URL it fetches'
        );

        foreach (['submitted' => $submitted[1], 'queried' => $queried[1]] as $role => $expr) {
            preg_match_all('/\$[a-zA-Z_]\w*/', $expr, $vars);
            $this->assertSame(
                ['$canonical'],
                array_values(array_unique($vars[0])),
                "the $role webmention URL must be \$canonical and nothing else, or the form "
                . 'and the display go looking at different URLs'
            );
        }

        $this->assertMatchesRegularExpression(
            '/action="https:\/\/webmention\.io\/<\?=[^?]*\$webmentionDomain[^?]*\?>\/webmention"/',
            $code,
            'the webmention endpoint must come from the webmention_domain setting, not a literal host'
        );
    }

    public function testThePageQueriesItsOldAddressesButNeverSubmitsToOne(): void
    {
        $template = file_get_contents(dirname(__DIR__) . '/templates/post.php');
        $this->assertNotFalse($template);

        // The two halves pull opposite ways, which is why one test pins both.
        // webmention.io files a mention against the target it was sent to, so:
        //
        //  - the *query* has to name every address the post has ever had, or a
        //    rename makes the existing mentions vanish from the page;
        //  - the *submit* target has to name only the live one, or a new mention
        //    is accepted against an address that no longer resolves.
        $this->assertMatchesRegularExpression(
            '/id="webmentions".*?data-legacy-urls="<\?=[^?]*\$legacyUrls[^?]*\?>"/s',
            $template,
            'the webmentions section must ask about the addresses this post has left'
        );

        $this->assertSame(
            1,
            preg_match('/name="target"\s+value="<\?=\s*(.+?)\s*\?>"/s', $template, $submitted),
            'precondition: the syndication footer carries a hidden webmention target'
        );
        $this->assertStringNotContainsString(
            'legacy',
            $submitted[1],
            'a new mention must be submitted against the live address, never a vacated one'
        );

        $js = file_get_contents(dirname(__DIR__) . '/webmentions.js');
        $this->assertNotFalse($js);
        $this->assertStringContainsString(
            'section.dataset.legacyUrls',
            $js,
            'the attribute is inert unless webmentions.js reads it into the target[] list'
        );
    }

    /**
     * The closed webmention form is hidden by the critical half of theme.css.
     *
     * On an article the form sits in the column beside the body, level with its
     * first paragraph. Hidden only by the deferred sheet, it would stand open in
     * first paint on every article and then vanish — and a page that has finished
     * loading looks perfect, so nothing but this would say so.
     */
    public function testTheWebmentionFormIsHiddenInFirstPaint(): void
    {
        $css = file_get_contents(dirname(__DIR__) . '/theme.css');
        $this->assertNotFalse($css);
        $marker = strpos($css, '/* =END CRITICAL= */');
        $this->assertNotFalse($marker, 'precondition: theme.css still has a critical marker');
        $critical = substr($css, 0, $marker);

        $this->assertMatchesRegularExpression('/^\.wm-submit__form \{\s*display: none;/m', $critical);
        $this->assertMatchesRegularExpression('/^\.wm-submit__checkbox \{\s*position: absolute;/m', $critical);

        // The disclosure is three siblings tied by `~`. Wrapping one of them
        // leaves a toggle that does nothing.
        $this->assertStringContainsString('.wm-submit__checkbox:checked ~ .wm-submit__form', $critical);
        $template = file_get_contents(dirname(__DIR__) . '/templates/post.php');
        $this->assertNotFalse($template);
        $this->assertSame(
            1,
            preg_match('/class="wm-submit__checkbox">(.*?)<form class="wm-submit__form"/s', $template, $between)
        );
        $this->assertSame(
            substr_count($between[1], '<footer'),
            substr_count($between[1], '</footer>'),
            'the form must be a sibling of the checkbox, not inside the syndication row'
        );
        $this->assertDoesNotMatchRegularExpression('/<\/?(div|aside)\b/', $between[1]);
    }

    /**
     * A featured image is styled by sharing the body image's rules, never by
     * restating them.
     *
     * The two are the same object to a reader — same shadow, radius, width and
     * wide-viewport bleed — and a second copy of those declarations is how they
     * quietly stop matching. So the invariant is structural: no rule in
     * theme.css may target `.post__featured img` without also targeting
     * `.prose img` in the same selector list. The figure wrapper and the
     * lightbox anchor are exempt; they have no counterpart in the body.
     */
    public function testTheFeaturedImageSharesTheBodyImageStyling(): void
    {
        $css = file_get_contents(dirname(__DIR__) . '/theme.css');
        $this->assertNotFalse($css);

        // Strip comments so prose about the rule is not mistaken for one.
        $css = preg_replace('!/\*.*?\*/!s', '', $css) ?? $css;

        preg_match_all('/([^{}]+)\{[^{}]*\}/', $css, $rules, PREG_SET_ORDER);

        $found = 0;
        foreach ($rules as [, $selectorList]) {
            if (!str_contains($selectorList, '.post__featured img')) {
                continue;
            }
            $found++;
            $this->assertStringContainsString(
                '.prose img',
                $selectorList,
                'A rule targets .post__featured img without .prose img: '
                . trim(preg_replace('/\s+/', ' ', $selectorList))
                . ' — the featured image must share the body image styling, not restate it.'
            );
        }

        $this->assertGreaterThan(0, $found, 'No .post__featured img rules found — has theme.css been restructured?');
    }

    /**
     * And that shared styling has to be in the critical half. The featured
     * image is the Largest Contentful Paint element on a post that has one, so
     * styling it from the deferred sheet would repaint the biggest thing on the
     * page after first paint.
     */
    public function testTheFeaturedImageStylingIsInTheCriticalHalf(): void
    {
        $css = file_get_contents(dirname(__DIR__) . '/theme.css');
        $this->assertNotFalse($css);

        $marker = strpos($css, '/* =END CRITICAL= */');
        $this->assertNotFalse($marker, 'precondition: the critical-CSS marker exists');

        $lastRule = strrpos($css, '.post__featured img');
        $this->assertNotFalse($lastRule, 'precondition: the featured image is styled');
        $this->assertLessThan(
            $marker,
            $lastRule,
            '.post__featured img is styled after =END CRITICAL=, so the LCP image would restyle on deferred load.'
        );
    }

    /**
     * The OG card is the site's own scheme, not a palette of its own.
     *
     * A social preview is the first thing most readers see of a post, so a card
     * drawn in colours that no longer match the site is a brand mismatch nobody
     * notices — it renders on someone else's timeline, never on a page anyone
     * here looks at. The three constants in OgImage are `--color-bg`,
     * `--color-text` and `--color-muted` from theme.css's token block — the only
     * one since 1.61.0 made the site always dark — and this pins them to the
     * values still declared there.
     */
    public function testTheOgCardUsesTheThemesDarkPalette(): void
    {
        $css = file_get_contents(dirname(__DIR__) . '/theme.css');
        $this->assertNotFalse($css);

        // The first :root block, which declares `color-scheme: dark`, is the
        // default scheme. The light override sits in a media query after it
        // and the card does not follow it: the card is one image.
        $start = strpos($css, ':root {');
        $this->assertNotFalse($start, 'precondition: theme.css declares a :root token block');
        $this->assertStringContainsString(
            'color-scheme: dark',
            substr($css, $start, (int) strpos($css, '}', $start) - $start),
            'precondition: the token block is the dark one'
        );
        $block = substr($css, $start, (int) strpos($css, '}', $start) - $start);

        $expected = [];
        foreach (['bg', 'text', 'muted'] as $token) {
            $this->assertSame(
                1,
                preg_match('/--color-' . $token . ':\s*(#[0-9A-Fa-f]{6})/', $block, $m),
                "precondition: --color-$token is declared in the token block"
            );
            $expected[$token] = strtoupper($m[1]);
        }

        $og  = new \ReflectionClass(OgImage::class);
        $map = [
            'BG_COLOR'    => 'bg',
            'TITLE_COLOR' => 'text',
            'META_COLOR'  => 'muted',
        ];

        foreach ($map as $constant => $token) {
            [$r, $g, $b] = $og->getConstant($constant);
            $this->assertSame(
                $expected[$token],
                sprintf('#%02X%02X%02X', $r, $g, $b),
                "OgImage::$constant has drifted from theme.css --color-$token."
            );
        }
    }

    /**
     * And a retheme has to reach the cards already on disk.
     *
     * OgImageGenerator::forPost() redraws only when the hash it stamped last time
     * changes, and that hash is over the text and the font file — neither of
     * which moves when only the palette or the type scale does. So the design
     * version is in the hash, and bumping it is what republishes the set.
     *
     * The avatar is in it for the same reason from the other direction: the
     * setting can keep pointing at the same URL while the picture behind it is
     * replaced, so the stamp has to carry the file's mtime, not just its path.
     */
    public function testTheOgHashCoversTheCardDesign(): void
    {
        $src = file_get_contents(dirname(__DIR__) . '/src/OgImageGenerator.php');
        $this->assertNotFalse($src);

        $src = preg_replace('!/\*.*?\*/!s', '', $src) ?? $src;
        $src = preg_replace('!//[^\n]*!', '', $src) ?? $src;

        $this->assertSame(
            1,
            preg_match('/\$ogHash\s*=\s*hash\(([^;]*)\);/s', $src, $m),
            'precondition: OgImageGenerator::forPost() still computes $ogHash with hash()'
        );

        $this->assertStringContainsString(
            'OgImage::DESIGN_VERSION',
            $m[1],
            'The OG hash omits OgImage::DESIGN_VERSION, so a card retheme would '
            . 'leave every post already built showing the old design.'
        );

        $this->assertStringContainsString(
            '$avatarStamp',
            $m[1],
            'The OG hash omits the avatar stamp, so replacing the avatar would '
            . 'leave every card showing the old face.'
        );

        $this->assertSame(
            1,
            preg_match('/\$avatarStamp\s*=.*?filemtime/s', $src),
            'The avatar stamp does not include the file mtime, so swapping the '
            . 'picture behind an unchanged setting would not redraw the cards.'
        );
    }

    // ── The drawn context symbol ──────────────────────────────────────────────


    /**
     * The bookmark context is drawn on a page and typed in a status.
     *
     * ♺, ♥ and ↩ are characters, so they take the colour and weight of the line
     * they sit on. Unicode offers nothing for a bookmark but 🔖, an emoji — full
     * colour, emoji weight, beside three quiet glyphs — so the HTML renders Font
     * Awesome's bookmark as inline SVG instead. Mastodon and Bluesky take
     * characters, not markup, so `contextsText()` keeps the emoji.
     *
     * Both halves are pinned because either one alone looks like a leftover: an
     * emoji in the HTML reads as a missed spot, and markup in a status would
     * arrive as literal angle brackets.
     */
    public function testTheBookmarkSymbolIsDrawnInHtmlAndTypedInText(): void
    {
        $contexts = [['kind' => 'bookmark-of', 'url' => 'https://example.com/keep']];

        $html = Post::contextsHtml($contexts);
        $this->assertStringContainsString('post__context-icon', $html, 'The page must draw the bookmark, not type it.');
        $this->assertStringNotContainsString('🔖', $html);

        $this->assertSame('🔖 Bookmarked https://example.com/keep', Post::contextsText($contexts));
    }

    /**
     * And it is drawn in the reader's terms, not its own.
     *
     * The icon lands on a `.post__context` line that the post page sets to
     * .875rem and a list card to .8rem, both in `--color-muted`. A fill or a
     * pixel size baked into the markup would hold still while the line around it
     * moved — most visibly in dark mode, where a hard-coded colour is the one
     * thing on the line that does not invert.
     */
    public function testTheDrawnSymbolInheritsTheLinesColourAndSize(): void
    {
        $html = Post::contextsHtml([['kind' => 'bookmark-of', 'url' => 'https://example.com/keep']]);
        $this->assertStringContainsString('fill="currentColor"', $html);
        $this->assertDoesNotMatchRegularExpression(
            '/<svg[^>]*\b(width|height)="[\d.]+(px)?"/',
            $html,
            'The icon carries a pixel size, so it will not track the line it sits on.'
        );

        $css = file_get_contents(dirname(__DIR__) . '/theme.css');
        $this->assertNotFalse($css);
        $css = preg_replace('!/\*.*?\*/!s', '', $css) ?? $css;

        $this->assertMatchesRegularExpression(
            '/\.post__context-icon\s*\{[^}]*height:\s*[\d.]+em/',
            $css,
            'theme.css must size .post__context-icon in em, so it scales with the line.'
        );
    }

    /**
     * The same icon has to survive having no stylesheet at all.
     *
     * `contextsHtml()` is shared by the page and all three feeds, and a feed
     * reader renders the markup without theme.css. An `<svg>` with no intrinsic
     * size then falls back to the SVG default — 100% wide by 150px tall — so the
     * bookmark arrives the width of the reading column, which is what it did
     * until 1.44.1. Both dimensions are needed: height alone still leaves the
     * width at 100%, and the icon sits centred in a column-wide gap.
     *
     * They stay in `em` so the rule above still holds in a reader, and stay as
     * attributes rather than a `style=` so `.post__context-icon` outranks them
     * on the site. Nothing here can assert what a reader does, so this asserts
     * the property that makes it behave: a size, in em, on both axes, in the
     * feed output as well as the page.
     */
    public function testTheDrawnSymbolCarriesItsOwnSizeForFeedReaders(): void
    {
        $html = Post::contextsHtml([['kind' => 'bookmark-of', 'url' => 'https://example.com/keep']]);

        foreach (['width', 'height'] as $axis) {
            $this->assertMatchesRegularExpression(
                '/<svg[^>]*\b' . $axis . '="\.?\d[\d.]*em"/',
                $html,
                "The icon has no intrinsic $axis, so a feed reader draws it at the SVG default."
            );
        }
    }


    // ── RSVP ──────────────────────────────────────────────────────────────────

    /**
     * An RSVP's reply line says the answer, and still names the event as
     * u-in-reply-to — that class is what sends the event its webmention. The
     * value sits in a <data> element so an mf2 parser reads `yes`, not the words.
     */
    public function testAnRsvpRelabelsItsReplyLineAndKeepsTheReplyClass(): void
    {
        $html = Post::contextsHtml([['kind' => 'in-reply-to', 'url' => 'https://example.com/party']], 'yes');

        $this->assertStringContainsString('<data class="p-rsvp" value="yes">Going to</data>', $html);
        $this->assertStringContainsString('class="u-in-reply-to" href="https://example.com/party"', $html);
        $this->assertStringNotContainsString('In reply to', $html);

        $this->assertSame(
            '✓ Going to https://example.com/party',
            Post::contextsText([['kind' => 'in-reply-to', 'url' => 'https://example.com/party']], 'yes')
        );
    }

    /**
     * The site's name and the rest of the address are marked apart, for the post
     * page to set one large and the other small — and still read as one address
     * where there is no stylesheet, which is every feed reader.
     */
    public function testAContextNamesItsSiteApartFromThePath(): void
    {
        $line = static fn(string $url): string => Post::contextsHtml([['kind' => 'in-reply-to', 'url' => $url]]);

        $html = $line('https://www.example.com/posts/one?a=1&b=2');
        $this->assertStringContainsString('<span class="post__context-host">example.com</span>', $html);
        $this->assertStringContainsString('<span class="post__context-path">/posts/one?a=1&amp;b=2</span>', $html);
        $this->assertStringContainsString('href="https://www.example.com/posts/one?a=1&amp;b=2"', $html, 'the link keeps the whole address');
        $this->assertSame('↩ In reply to example.com/posts/one?a=1&amp;b=2', trim(strip_tags($html)));

        // A bare slash is not a path worth a line of its own.
        $this->assertStringNotContainsString('post__context-path', $line('https://example.com/'));
        $this->assertStringNotContainsString('<b>', $line('https://example.com/<b>'));
    }

    /** One answer, one event: a second reply target stays an ordinary reply. */
    public function testAnRsvpRelabelsOnlyTheFirstReplyTarget(): void
    {
        $html = Post::contextsHtml([
            ['kind' => 'in-reply-to', 'url' => 'https://example.com/party'],
            ['kind' => 'in-reply-to', 'url' => 'https://example.com/thread'],
        ], 'maybe');

        $this->assertSame(1, substr_count($html, 'p-rsvp'));
        $this->assertStringContainsString('Maybe going to</data>', $html);
        $this->assertStringContainsString('In reply to <a class="u-in-reply-to" href="https://example.com/thread"', $html);
    }

    /** Every value has its words, and anything else renders as a plain reply. */
    public function testEachRsvpValueHasItsOwnLabel(): void
    {
        $reply = [['kind' => 'in-reply-to', 'url' => 'https://example.com/party']];

        $this->assertSame('✗ Not going to https://example.com/party', Post::contextsText($reply, 'no'));
        $this->assertSame('? Maybe going to https://example.com/party', Post::contextsText($reply, 'maybe'));
        $this->assertSame('☆ Interested in https://example.com/party', Post::contextsText($reply, 'interested'));
        $this->assertSame('↩ In reply to https://example.com/party', Post::contextsText($reply, 'perhaps'));
        $this->assertSame('↩ In reply to https://example.com/party', Post::contextsText($reply));
    }

    /** The page renders it, end to end, from what save() stored. */
    public function testAnRsvpPostIsBuiltWithItsAnswer(): void
    {
        $this->writeTemplate('post.php', '<?= CMS\Post::contextsHtml($post->contexts, $post->rsvp) ?>');

        $post = $this->makePublishedPost('going');
        $post->rsvp = 'interested';
        $post->save();
        $post->saveContexts([['kind' => 'in-reply-to', 'url' => 'https://example.com/party']]);

        $post = Post::findById($this->db, (int) $post->id);
        $this->builder->buildPost($post);

        $dir = $this->builder->postOutputDir($post->published_at, $post->slug);
        $this->assertStringContainsString(
            '<data class="p-rsvp" value="interested">Interested in</data>',
            (string) file_get_contents($dir . '/index.html')
        );
    }

    /**
     * The real templates pass the rsvp, and so does every feed. Asserted from
     * source because a missing argument is silent: the line just reads "In reply
     * to" and nothing fails.
     */
    public function testEveryContextRendererIsHandedTheRsvp(): void
    {
        $root  = dirname(__DIR__);
        $files = ['templates/post.php', 'templates/partials/post-entry.php', 'src/Feed.php',
                  'src/JsonFeed.php', 'src/RssFeed.php', 'src/Syndication.php'];

        foreach ($files as $file) {
            $code = (string) file_get_contents($root . '/' . $file);
            preg_match_all('/Post::contexts(?:Html|Text)\(([^;]*)\)/', $code, $m);
            $this->assertNotEmpty($m[1], "$file no longer renders contexts — update this test");
            foreach ($m[1] as $args) {
                $this->assertStringContainsString('rsvp', $args, "$file renders contexts without the rsvp");
            }
        }
    }


    // ── Helpers ───────────────────────────────────────────────────────────────

    /** Put a file in the media directory so localPath() can resolve it. */
    private function writeMedia(string $filename): void
    {
        $dir = $this->root . '/content/media';
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        file_put_contents($dir . '/' . $filename, 'JPEG');
    }


    /** Put a minimal template in place so render() has something to include. */
    private function writeTemplate(string $name, string $body): void
    {
        if (!is_dir($this->root . '/templates')) {
            mkdir($this->root . '/templates', 0775, true);
        }
        file_put_contents($this->root . '/templates/' . $name, $body);
    }


    /** Write the pair of files a published build produces. */
    private function seedOutput(string $dir): void
    {
        mkdir($dir, 0775, true);
        file_put_contents($dir . '/index.html', '<html></html>');
        file_put_contents($dir . '/og.png', 'PNG');
    }

    private function makePublishedPost(string $slug): Post
    {
        $post = new Post($this->db);
        $post->title        = 'T';
        $post->slug         = $slug;
        $post->content      = 'x';
        $post->status       = 'published';
        $post->published_at = '2026-07-29 12:00:00';
        $post->save();

        return $post;
    }


    /**
     * Every template gets $assetVersion, whoever renders it.
     *
     * base.php is reached from six templates, each handing it its own compact()
     * list, so the stamp is injected by the render closure instead of travelling
     * in those lists. This pins that: a stub template that was never told about
     * $assetVersion still receives one.
     */
    public function testTemplatesReceiveAnAssetVersion(): void
    {
        $this->writeTemplate('post.php', '<i><?= $assetVersion ?></i>');

        $post = $this->makePublishedPost('stamped');
        $this->builder->buildPost($post);

        $expected = trim((string) file_get_contents(dirname(__DIR__) . '/VERSION'));
        $this->assertNotSame('', $expected, 'precondition: VERSION is readable');

        $html = file_get_contents(
            $this->builder->postOutputDir($post->published_at, $post->slug) . '/index.html'
        );
        $this->assertSame('<i>' . $expected . '</i>', $html);
    }

    /**
     * The four assets nginx caches for a week are all stamped.
     *
     * They are served with `expires 7d, must-revalidate`, so inside that window a
     * browser never asks whether they changed and an edit reaches a returning
     * reader up to a week late — on a deploy that reported success. The 1.31.0
     * webmention fix was live and correct while browsers ran the old script.
     *
     * An unstamped reference is silent, so the invariant is structural: in
     * base.php no reference to one of these files may appear without the query
     * stamp immediately after it.
     */
    public function testTheCachedThemeAssetsAreVersionStamped(): void
    {
        $base = file_get_contents(dirname(__DIR__) . '/templates/base.php');
        $this->assertNotFalse($base);

        // Comments stripped: the rule is explained in prose that names the files.
        $code = '';
        foreach (token_get_all($base) as $token) {
            if (is_array($token) && in_array($token[0], [T_COMMENT, T_DOC_COMMENT], true)) {
                continue;
            }
            $code .= is_array($token) ? $token[1] : $token;
        }

        $assets = ['theme.js', 'theme.min.css', 'theme.deferred.css', 'webmentions.js'];
        $found  = 0;

        foreach ($assets as $asset) {
            $pattern = '/["\']\/' . preg_quote($asset, '/') . '(<\?=\s*\$_asset\s*\?>)?/';
            preg_match_all($pattern, $code, $hits, PREG_SET_ORDER);

            foreach ($hits as $hit) {
                $found++;
                $this->assertArrayHasKey(
                    1,
                    $hit,
                    $asset . ' is referenced in base.php without the ?v= stamp, so an edit '
                    . 'to it will not reach a returning reader for up to seven days'
                );
            }
        }

        $this->assertGreaterThanOrEqual(
            count($assets),
            $found,
            'precondition: base.php references each cached theme asset at least once'
        );
    }

    // ── The home intro ────────────────────────────────────────────────────────

    /**
     * The intro heads the list of posts, but it is the page's representative
     * h-card and not a post: inside the h-feed, a parser would read it as one of
     * the feed's children. Page two has no intro.
     */
    public function testTheHomeIntroHeadsTheListButStaysOutsideTheFeed(): void
    {
        $this->db->upsertSetting('author_name', 'Jim Mitchell');
        $this->db->upsertSetting('posts_per_page', '1');
        $this->publishedPost('first', '2026-01-01 09:00:00');
        $this->publishedPost('second', '2026-01-02 09:00:00');
        $this->config['paths']['templates'] = dirname(__DIR__) . '/templates';
        (new Builder($this->config, $this->db))->buildIndex();

        $dom = new \DOMDocument();
        @$dom->loadHTML('<?xml encoding="utf-8"?>' . file_get_contents($this->outputPath('index.html')));
        $xpath = new \DOMXPath($dom);
        $count = static fn(string $query): int => (int) $xpath->evaluate('count(' . $query . ')');

        $intro = '//div[@class="post-list"]/div[contains(@class, "home-intro")]';
        $feed  = '/following-sibling::*[1][contains(@class, "h-feed")]';
        $this->assertSame(1, $count($intro));
        $this->assertSame(1, $count($intro . $feed . '/article'));
        $this->assertSame('Hey, I’m Jim Mitchell.', $xpath->evaluate('string(//p[@class="home-intro__hello"])'));

        $this->assertStringNotContainsString(
            'class="home-intro',
            (string) file_get_contents($this->outputPath('page/2/index.html'))
        );
    }

    // ── The post list ─────────────────────────────────────────────────────────

    /**
     * A date from this year goes without one; any other year is written out, or
     * an old post reads as a recent one.
     */
    public function testAListDateCarriesItsYearOnlyWhenItIsNotThisOne(): void
    {
        $this->db->upsertSetting('timezone', 'UTC');
        $year = (int) gmdate('Y');
        $this->publishedPost('this-year', $year . '-01-01 09:00:00');
        $this->publishedPost('last-year', ($year - 1) . '-12-31 09:00:00');
        $this->config['paths']['templates'] = dirname(__DIR__) . '/templates';
        (new Builder($this->config, $this->db))->buildIndex();

        $html = (string) file_get_contents($this->outputPath('index.html'));
        $this->assertStringContainsString('data-year="' . $year . '">Jan 1</time>', $html);
        $this->assertStringContainsString(
            'data-year="' . ($year - 1) . '">Dec 31, ' . ($year - 1) . '</time>',
            $html
        );
    }

    /** A type with no icon fails silently: the date just stands alone. */
    public function testEveryPostTypeHasAnIconInTheList(): void
    {
        $icons = require dirname(__DIR__) . '/templates/partials/post-type-icons.php';
        $this->assertSame([], array_diff(\CMS\Post::MICROPUB_TYPES, array_keys($icons)));

        $this->publishedPost('titled', '2026-01-01 09:00:00');
        $this->config['paths']['templates'] = dirname(__DIR__) . '/templates';
        (new Builder($this->config, $this->db))->buildIndex();
        $this->assertStringContainsString(
            $icons['article'] . '<time',
            (string) file_get_contents($this->outputPath('index.html'))
        );
    }

    /** First, middle and last pages each offer only the directions they have. */
    public function testPaginationLeavesOutADirectionWithNowhereToGo(): void
    {
        $this->db->upsertSetting('posts_per_page', '1');
        foreach (['a', 'b', 'c'] as $i => $slug) {
            $this->publishedPost($slug, '2026-01-0' . ($i + 1) . ' 09:00:00');
        }
        $this->config['paths']['templates'] = dirname(__DIR__) . '/templates';
        (new Builder($this->config, $this->db))->buildIndex();

        foreach (['index.html' => [0, 1], 'page/2/index.html' => [1, 1], 'page/3/index.html' => [1, 0]] as $file => $want) {
            $html = (string) file_get_contents($this->outputPath($file));
            $this->assertSame(
                $want,
                [substr_count($html, 'class="pagination__prev"'), substr_count($html, 'class="pagination__next"')],
                $file
            );
        }
        // Page 2 goes back to the list itself, never to a /page/1/ that is not built.
        $this->assertStringNotContainsString(
            '/page/1/',
            (string) file_get_contents($this->outputPath('page/2/index.html'))
        );
    }
}
