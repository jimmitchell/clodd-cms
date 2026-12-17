<?php

declare(strict_types=1);

namespace CMS\Tests;

use CMS\Builder;
use CMS\Post;
use CMS\PostPublisher;

/**
 * What a publish is allowed to skip.
 *
 * A save ran inside the PHP-FPM request, and in 1.67.0 it took about 30
 * seconds of a core on prod, long enough to leave the site unresponsive. Each
 * skip here is something only the post's own page shows, so rebuilding more
 * was pure cost. Each test pins the skip *and* what must still happen, because
 * a cut that drops too much is silent: the page you just saved still looks
 * right.
 *
 * Archive renders are counted through the taxonomy template rather than by
 * overriding buildCategoryArchive(), because the skip is the method returning
 * early on its guard, and an override would bypass the guard it is checking.
 */
final class PublishCostTest extends TempSiteTestCase
{
    private Builder $builder;

    protected function setUp(): void
    {
        parent::setUp();
        $this->stubTemplate('post.php', <<<'PHP'
<h1><?= $post->title ?></h1>
PREV:<?= $prevPost?->title ?> NEXT:<?= $nextPost?->title ?>

<?php foreach ($relatedPosts as $r): ?>RELATED:<?= $r->title ?> <?php endforeach; ?>
PHP);
        $this->stubTemplate('taxonomy.php', '<?php $GLOBALS[\'taxonomyRenders\'][] = $term[\'slug\'];');
        $this->stubTemplate('index.php', '<?php foreach ($posts as $p) { echo $postHtml[$p->id] ?? ""; }');
        $this->stubTemplate('search.php', '');
        $this->stubTemplate('404.php', '');
        $GLOBALS['taxonomyRenders'] = [];

        $this->builder = new Builder($this->config, $this->db);
    }

    protected function tearDown(): void
    {
        unset($GLOBALS['taxonomyRenders']);
        parent::tearDown();
    }

    // ── Neighbours ────────────────────────────────────────────────────────────

    /**
     * The post either side of a publish needs its prev/next link and nothing
     * else. Both neighbours of an article are usually asides, and each one
     * rebuilt the whole Notes archive, which on prod was the largest single
     * cost of a publish once 1.67.1 had removed the related-posts cascade.
     */
    public function testPublishingRebuildsTheNeighboursPageButNotItsArchives(): void
    {
        $older = $this->publishedPost('older', '2026-01-01 09:00:00');
        $older->saveTerms([$this->category('notes')], []);
        $this->builder->buildPost($older);

        $new = $this->publishedPost('newer', '2026-01-02 09:00:00');
        $new->saveTerms([$this->category('posts')], []);

        $GLOBALS['taxonomyRenders'] = [];
        (new PostPublisher($this->db, $this->builder))->rebuildAfterSave($new, $this->publisherSnapshotOfNothing());

        $this->assertStringContainsString(
            'NEXT:Newer',
            $this->page($older),
            'the neighbour must still gain its link to the new post'
        );
        $this->assertSame(['posts'], $GLOBALS['taxonomyRenders'],
            'only the new post\'s own archive changes; the neighbour\'s does not show prev/next');
    }

    // ── buildPostPage() ───────────────────────────────────────────────────────

    /**
     * The post-syndication pass adds links only the permalink page prints, so
     * it must not set off the archive or related-posts passes again.
     */
    public function testBuildPostPageRendersOnlyThePage(): void
    {
        $this->db->upsertSetting('show_related_posts', '1');
        $this->builder = new Builder($this->config, $this->db);

        $php       = $this->category('php');
        $neighbour = $this->publishedPost('neighbour', '2026-01-01 09:00:00');
        $neighbour->saveTerms([$php], []);
        $post      = $this->publishedPost('subject', '2026-01-02 09:00:00');
        $post->saveTerms([$php], []);

        $GLOBALS['taxonomyRenders'] = [];
        $this->builder->buildPostPage($post);

        $this->assertFileExists($this->pagePath($post));
        $this->assertSame([], $GLOBALS['taxonomyRenders']);
        $this->assertFileDoesNotExist($this->pagePath($neighbour),
            'the related-posts pass must not run: it would have written the neighbour\'s page');
    }

    /**
     * Taking a post down has to take it out of its archives too, so that path
     * is never trimmed. buildPostPage() hands it to buildPost() whole.
     */
    public function testBuildPostPageOnAnUnpublishedPostStillClearsItsArchives(): void
    {
        $post = $this->publishedPost('going', '2026-01-02 09:00:00');
        $post->saveTerms([$this->category('php')], []);
        $this->builder->buildPost($post);
        $this->assertFileExists($this->pagePath($post));

        $post->status = 'draft';
        $post->save();

        $GLOBALS['taxonomyRenders'] = [];
        $this->builder->buildPostPage($post);

        $this->assertFileDoesNotExist($this->pagePath($post));
        $this->assertSame(['php'], $GLOBALS['taxonomyRenders']);
    }

    /**
     * The guards are held for one page only. Left set, every later save on the
     * same Builder would silently stop rebuilding archives.
     */
    public function testBuildPostPageReleasesTheGuardsItHolds(): void
    {
        $php  = $this->category('php');
        $post = $this->publishedPost('first', '2026-01-02 09:00:00');
        $post->saveTerms([$php], []);

        $this->builder->buildPostPage($post);
        $GLOBALS['taxonomyRenders'] = [];
        $this->builder->buildPost($post);

        $this->assertSame(['php'], $GLOBALS['taxonomyRenders']);
    }

    // ── Rendered note bodies ──────────────────────────────────────────────────

    /**
     * Note bodies are held for the life of the Builder, so the home page and
     * the Notes archive share one rendering. The key includes the body, so an
     * edit in the same request must not be served the old text.
     */
    public function testAnEditedNoteIsNotServedItsEarlierRendering(): void
    {
        $note = $this->publishedPost('a-note', '2026-01-02 09:00:00', 'published', '', 'The first draft.', 'aside');
        $this->builder->buildIndex();
        $this->assertStringContainsString('The first draft.', (string) file_get_contents($this->outputPath('index.html')));

        $note->content = 'The corrected text.';
        $note->save();
        $this->builder->buildIndex();

        $html = (string) file_get_contents($this->outputPath('index.html'));
        $this->assertStringContainsString('The corrected text.', $html);
        $this->assertStringNotContainsString('The first draft.', $html);
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    /** @return array<string,mixed> */
    private function publisherSnapshotOfNothing(): array
    {
        return (new PostPublisher($this->db, $this->builder))->snapshotOfNothing();
    }

    private function pagePath(Post $post): string
    {
        return $this->builder->postOutputDir($post->published_at, $post->slug) . '/index.html';
    }

    private function page(Post $post): string
    {
        return (string) file_get_contents($this->pagePath($post));
    }

    private function category(string $slug): int
    {
        return $this->db->insert('categories', ['name' => ucfirst($slug), 'slug' => $slug]);
    }
}
