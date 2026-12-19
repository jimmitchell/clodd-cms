<?php

declare(strict_types=1);

namespace CMS\Tests;

use CMS\Bluesky;
use CMS\Builder;
use CMS\Database;
use CMS\Post;
use CMS\PostPublisher;
use CMS\Syndication;

/**
 * The one place that knows what publishing a post entails.
 *
 * Every assertion here was a bug at one entry point and correct at another
 * before 1.37.0 — see the class docblock on PostPublisher. They are pinned
 * against the publisher rather than against any one caller precisely so that
 * adding a sixth entry point cannot reintroduce them.
 */
final class PostPublisherTest extends TempSiteTestCase
{
    private PostPublisher $publisher;
    private Builder $builder;

    protected function setUp(): void
    {
        parent::setUp();
        $this->stubTemplate('post.php', '<h1><?= $post->title ?></h1>');

        $this->builder = new class ($this->config, $this->db) extends Builder {
            /** @var string[] */ public array $built = [];
            /** @var int[] */    public array $categoryArchives = [];
            /** @var int[] */    public array $tagArchives = [];
            public int $sharedRebuilds = 0;
            /** @var string[] */ public array $feeds = [];

            public function buildPost(Post $post): void
            {
                $this->built[] = $post->slug;
                parent::buildPost($post);
            }

            public function buildCategoryArchive(int $categoryId): void { $this->categoryArchives[] = $categoryId; }
            public function buildTagArchive(int $tagId): void           { $this->tagArchives[] = $tagId; }
            public function rebuildSharedResources(): void              { $this->sharedRebuilds++; }
            public function buildFeed(): void                           { $this->feeds[] = 'atom'; }
            public function buildJsonFeed(): void                       { $this->feeds[] = 'json'; }
            public function buildRssFeed(): void                        { $this->feeds[] = 'rss'; }
        };

        $this->publisher = new PostPublisher($this->db, $this->builder);
    }

    // ── Vacated addresses ─────────────────────────────────────────────────────

    public function testRenamingAPublishedPostRemembersTheAddressItLeft(): void
    {
        $post = $this->publishedPost('the-old-name', '2026-01-02 09:00:00');

        $before = $this->publisher->snapshot($post);
        $post->slug = 'the-new-name';
        $post->save();
        $this->publisher->rebuildAfterSave($post, $before);

        // Pinned against the publisher, not any one caller: six entry points
        // reach this method, and a redirect that exists only when the edit came
        // from the admin is the shape of bug this class was written to end.
        $this->assertSame(
            ['2026/01/02/the-old-name'],
            Post::legacyPaths($this->db, (int) $post->id)
        );
    }

    public function testRedatingAPublishedPostRemembersTheAddressItLeft(): void
    {
        $post = $this->publishedPost('same-slug', '2026-01-02 09:00:00');

        $before = $this->publisher->snapshot($post);
        $post->published_at = '2026-06-01 09:00:00';
        $post->save();
        $this->publisher->rebuildAfterSave($post, $before);

        // The date is half the permalink, so moving it moves the URL just as a
        // rename does — which is why the whole path is stored, not the slug.
        $this->assertSame(
            ['2026/01/02/same-slug'],
            Post::legacyPaths($this->db, (int) $post->id)
        );
    }

    public function testASaveThatMovesNothingRecordsNothing(): void
    {
        $post = $this->publishedPost('stays-put', '2026-01-02 09:00:00');

        $before = $this->publisher->snapshot($post);
        $post->title = 'Retitled, same address';
        $post->save();
        $this->publisher->rebuildAfterSave($post, $before);

        $this->assertSame([], Post::legacyPaths($this->db, (int) $post->id));
    }

    public function testADraftRenamedBeforeItIsEverPublicLeavesNoRedirect(): void
    {
        $post = $this->publishedPost('working-title', '2026-01-02 09:00:00');
        $post->status = 'draft';
        $post->save();

        $before = $this->publisher->snapshot($post);
        $post->slug = 'final-title';
        $post->save();
        $this->publisher->rebuildAfterSave($post, $before);

        // An address nobody could reach is not one to redirect: snapshot() keeps
        // 'path' only while the post was published, for the same reason it keeps
        // 'dir' only then.
        $this->assertSame([], Post::legacyPaths($this->db, (int) $post->id));
    }

    // ── Neighbours ────────────────────────────────────────────────────────────

    public function testMovingAPostRebuildsBothTheOldAndNewNeighbours(): void
    {
        $first  = $this->publishedPost('first',  '2026-01-01 09:00:00');
        $middle = $this->publishedPost('middle', '2026-01-02 09:00:00');
        $last   = $this->publishedPost('last',   '2026-01-03 09:00:00');

        $before = $this->publisher->snapshot($middle);
        $middle->published_at = '2026-06-01 09:00:00';
        $middle->save();

        $this->reset();
        $this->publisher->rebuildAfterSave($middle, $before);

        $this->assertContains($first->slug, $this->builder->built,
            'The post before the old position keeps a "next" link to a post that moved away.');
        $this->assertContains($last->slug, $this->builder->built);
    }

    public function testAnEditThatChangesNeitherTitleNorUrlLeavesNeighboursAlone(): void
    {
        $this->publishedPost('first', '2026-01-01 09:00:00');
        $middle = $this->publishedPost('middle', '2026-01-02 09:00:00');
        $this->publishedPost('last', '2026-01-03 09:00:00');

        $before = $this->publisher->snapshot($middle);
        $middle->content = 'A typo, fixed.';
        $middle->save();

        $this->reset();
        $this->publisher->rebuildAfterSave($middle, $before);

        $this->assertSame(['middle'], $this->builder->built,
            'Neighbours render only this post title and URL, so a body edit cannot have disturbed them.');
    }

    public function testNeighboursAreBuiltOnceWhenTheOldAndNewPairsOverlap(): void
    {
        $this->publishedPost('first', '2026-01-01 09:00:00');
        $middle = $this->publishedPost('middle', '2026-01-02 09:00:00');
        $this->publishedPost('last', '2026-01-03 09:00:00');

        $before = $this->publisher->snapshot($middle);
        $middle->title = 'Retitled in place';
        $middle->save();

        $this->reset();
        $this->publisher->rebuildAfterSave($middle, $before);

        foreach (array_count_values($this->builder->built) as $slug => $n) {
            $this->assertSame(1, $n, "Built {$slug} {$n} times.");
        }
    }

    // ── Terms ─────────────────────────────────────────────────────────────────

    public function testTheArchiveAPostLeavesIsRebuilt(): void
    {
        $old = (int) $this->db->insert('categories', ['name' => 'Leaving', 'slug' => 'leaving', 'description' => '']);
        $new = (int) $this->db->insert('categories', ['name' => 'Arriving', 'slug' => 'arriving', 'description' => '']);

        $post = $this->publishedPost('moved', '2026-01-02 09:00:00');
        $post->saveTerms([$old], []);

        $before = $this->publisher->snapshot($post);
        $this->assertSame([$old], $before['catIds'], 'The snapshot must be taken before saveTerms() refreshes the in-memory terms.');

        $post->saveTerms([$new], []);

        $this->reset();
        $this->publisher->rebuildAfterSave($post, $before);

        $this->assertContains($old, $this->builder->categoryArchives,
            'The vacated archive still shows the post card until it is rebuilt.');
    }

    public function testTagsGetTheSameTreatmentAsCategories(): void
    {
        $old = (int) $this->db->insert('tags', ['name' => 'old', 'slug' => 'old']);
        $post = $this->publishedPost('retagged', '2026-01-02 09:00:00');
        $post->saveTerms([], [$old]);

        $before = $this->publisher->snapshot($post);
        $post->saveTerms([], []);

        $this->reset();
        $this->publisher->rebuildAfterSave($post, $before);

        $this->assertContains($old, $this->builder->tagArchives);
    }

    // ── Feeds ─────────────────────────────────────────────────────────────────

    /**
     * The index can be skipped on a body-only edit; the feeds cannot, because
     * all three carry the whole body. Building two of them left feed.rss on the
     * pre-edit text, and looking right because the other two were.
     */
    public function testABodyOnlyEditSkipsTheIndexButRebuildsAllThreeFeeds(): void
    {
        $post = $this->publishedPost('titled', '2026-01-02 09:00:00');

        $before = $this->publisher->snapshot($post);
        $post->content = 'Rewritten body.';
        $post->save();

        $this->reset();
        $this->publisher->rebuildAfterSave($post, $before);

        $this->assertSame(0, $this->builder->sharedRebuilds, 'Nothing the index displays changed.');
        $this->assertEqualsCanonicalizing(['atom', 'json', 'rss'], $this->builder->feeds,
            'Every feed carries the whole body, so a body edit changes all three.');
    }

    public function testATitleChangeRebuildsTheSharedPages(): void
    {
        $post = $this->publishedPost('titled', '2026-01-02 09:00:00');

        $before = $this->publisher->snapshot($post);
        $post->title = 'A different headline';
        $post->save();

        $this->reset();
        $this->publisher->rebuildAfterSave($post, $before);

        $this->assertSame(1, $this->builder->sharedRebuilds);
    }

    /** A note's whole body is rendered into the home and archive cards. */
    public function testEditingANoteAlwaysRebuildsTheSharedPages(): void
    {
        $note = $this->publishedPost('a-note', '2026-01-02 09:00:00');
        $note->title     = '';
        $note->post_kind = 'aside';
        $note->save();

        $before = $this->publisher->snapshot($note);
        $note->content = 'Reworded note.';
        $note->save();

        $this->reset();
        $this->publisher->rebuildAfterSave($note, $before);

        $this->assertSame(1, $this->builder->sharedRebuilds,
            'The home page renders a note in full, so its body edit has to propagate.');
    }

    /** Adding a category changes the card set on the index. */
    public function testChangingTermsRebuildsTheSharedPages(): void
    {
        $cat  = (int) $this->db->insert('categories', ['name' => 'New', 'slug' => 'new', 'description' => '']);
        $post = $this->publishedPost('titled', '2026-01-02 09:00:00');

        $before = $this->publisher->snapshot($post);
        $post->saveTerms([$cat], []);

        $this->reset();
        $this->publisher->rebuildAfterSave($post, $before);

        $this->assertSame(1, $this->builder->sharedRebuilds);
    }

    // ── Drafts ────────────────────────────────────────────────────────────────

    public function testADraftThatWasNeverPublicTouchesNothingShared(): void
    {
        $post          = new Post($this->db);
        $post->title   = 'Draft';
        $post->slug    = 'draft';
        $post->content = 'Not yet.';
        $post->status  = 'draft';
        $post->save();

        $before = $this->publisher->snapshot($post);
        $this->reset();
        $this->publisher->rebuildAfterSave($post, $before);

        $this->assertSame(0, $this->builder->sharedRebuilds);
        $this->assertSame([], $this->builder->feeds);
    }

    /** Unpublishing is not "nothing changed" — the post has to leave the shared pages. */
    public function testUnpublishingRebuildsTheSharedPages(): void
    {
        $post   = $this->publishedPost('going-away', '2026-01-02 09:00:00');
        $before = $this->publisher->snapshot($post);

        $post->status = 'draft';
        $post->save();

        $this->reset();
        $this->publisher->rebuildAfterSave($post, $before);

        $this->assertSame(1, $this->builder->sharedRebuilds);
    }

    // ── Syndication ordering ──────────────────────────────────────────────────

    /**
     * Mastodon fetches the permalink once, seconds after the status is created,
     * and never retries. Publishing before the page is on disk loses the card
     * permanently — on a status that otherwise looks perfect.
     */
    public function testTheSyndicationBlockIsDocumentedAsRunningAfterTheBuild(): void
    {
        $src = (string) file_get_contents(dirname(__DIR__) . '/src/PostPublisher.php');

        $syndicate = strpos($src, 'function syndicateAfterBuild');
        $rebuild   = strpos($src, 'function rebuildAfterSave');

        $this->assertNotFalse($syndicate);
        $this->assertNotFalse($rebuild);
        $this->assertLessThan($syndicate, $rebuild,
            'rebuildAfterSave() is declared first so the ordering is legible in the file, not only in the docblock.');
    }

    /** With no Syndication wired in there is nothing to publish and nothing to raise. */
    public function testSyndicationIsOptional(): void
    {
        $post = $this->publishedPost('unsyndicated', '2026-01-02 09:00:00');

        $this->reset();
        $this->publisher->syndicateAfterBuild($post);
        $this->publisher->resyndicateAfterBuild($post, $this->publisher->snapshot($post));

        $this->assertSame([], $this->builder->built);
    }

    // ── Delete ────────────────────────────────────────────────────────────────

    /**
     * The copies have to come down *before* the row goes, because the row is
     * where their ids live. admin/api.php had this inverted — it built the post
     * before deleting it rather than after — which is the sort of ordering that
     * survives review precisely because nothing observable goes wrong until the
     * day it does.
     *
     * Structural, because the ordering leaves no trace to assert on afterwards:
     * by the time deletePost() returns, either the ids were read or they were
     * lost, and the row looks the same either way.
     */
    public function testTheCopiesAreRemovedBeforeTheRowIsDeleted(): void
    {
        $src  = (string) file_get_contents(dirname(__DIR__) . '/src/PostPublisher.php');
        $body = substr($src, strpos($src, 'function deletePost('));

        $remove = strpos($body, 'syndication?->remove(');
        $delete = strpos($body, '$post->delete()');

        $this->assertNotFalse($remove, 'deletePost() must take the syndicated copies down.');
        $this->assertNotFalse($delete);
        $this->assertLessThan($delete, $remove,
            'The row carries the Mastodon, Bluesky and Pixelfed ids — remove() has nothing to work from once it is gone.');
    }

    public function testASoftDeleteKeepsTheRowSoUndeleteCanFindIt(): void
    {
        $post = $this->publishedPost('recoverable', '2026-01-02 09:00:00');
        $id   = $post->id;

        $this->publisher->deletePost($post, soft: true);

        $found = Post::findById($this->db, (int) $id);
        $this->assertNotNull($found, 'A soft delete must leave the row for action=undelete.');
        $this->assertNotNull($found->deleted_at);
    }

    public function testAHardDeleteRemovesTheRow(): void
    {
        $post = $this->publishedPost('final', '2026-01-02 09:00:00');
        $id   = $post->id;

        $this->publisher->deletePost($post);

        $this->assertNull(Post::findById($this->db, (int) $id));
    }

    // ── A save that overlaps a publish still sending its copies ───────────────

    public function testAnEditSavedWhileTheCopyIsBeingMadeStillReachesIt(): void
    {
        [$post, $bluesky] = $this->syndicatedSetup();
        $bluesky->whileSending = function () use ($post): void {
            $this->saveElsewhere($post, static fn(Post $p) => $p->content = 'Second words');
        };

        $this->publisher->syndicateAfterBuild($post);

        $this->assertSame(['First words'], $bluesky->posted);
        $this->assertSame(['Second words'], $bluesky->edited);
        $this->assertPageShows($post, 'Second words|https://bsky.app/profile/jim.example/post/abc');
    }

    /** The other way round: the copy is recorded between the edit's load and its save. */
    public function testAnEditLoadedBeforeTheCopyWasRecordedStillReachesIt(): void
    {
        [$post, $bluesky] = $this->syndicatedSetup();

        $edit   = Post::findById($this->db, (int) $post->id);
        $before = $this->publisher->snapshot($edit);
        $this->publisher->syndicateAfterBuild($post);
        $edit->content = 'Second words';
        $edit->save();
        $this->publisherElsewhere()->rebuildAfterSave($edit, $before);
        $this->publisherElsewhere()->resyndicateAfterBuild($edit, $before);

        $this->assertSame(['Second words'], $bluesky->edited);
        $this->assertPageShows($post, 'Second words|https://bsky.app/profile/jim.example/post/abc');
    }

    /**
     * Saved before sending starts, the edit goes out as the original, which
     * leaves Bluesky's one edit unspent. The save also unticks the disabled
     * network checkboxes, and that must not cancel the copy.
     */
    public function testAnEditSavedBeforeSendingStartsIsWhatGetsSent(): void
    {
        [$post, $bluesky] = $this->syndicatedSetup();
        $this->saveElsewhere($post, static function (Post $p): void {
            $p->content      = 'Second words';
            $p->bluesky_skip = 1;
        });

        $this->publisher->syndicateAfterBuild($post);

        $this->assertSame(['Second words'], $bluesky->posted);
        $this->assertSame([], $bluesky->edited);
    }

    public function testUnpublishingWhileTheCopyIsBeingMadeTakesItDown(): void
    {
        [$post, $bluesky] = $this->syndicatedSetup();
        $bluesky->whileSending = function () use ($post): void {
            $this->saveElsewhere($post, static fn(Post $p) => $p->status = 'draft');
        };

        $this->publisher->syndicateAfterBuild($post);

        $this->assertSame(['abc'], $bluesky->deleted);
        $this->assertNull(Post::findById($this->db, (int) $post->id)?->bluesky_rkey);
        $this->assertFileDoesNotExist($this->pageOf($post));
    }

    public function testDeletingWhileTheCopyIsBeingMadeTakesItDown(): void
    {
        [$post, $bluesky] = $this->syndicatedSetup();
        $bluesky->whileSending = function () use ($post): void {
            $this->publisherElsewhere()->deletePost(Post::findById($this->db, (int) $post->id));
        };

        $this->publisher->syndicateAfterBuild($post);

        $this->assertSame(['abc'], $bluesky->deleted);
        $this->assertNull(Post::findById($this->db, (int) $post->id));
        $this->assertFileDoesNotExist($this->pageOf($post));
    }

    public function testDeletingAPostLoadedBeforeItsCopyWasRecordedTakesItDown(): void
    {
        [$post, $bluesky] = $this->syndicatedSetup();

        $stale = Post::findById($this->db, (int) $post->id);
        $this->publisher->syndicateAfterBuild($post);
        $this->publisherElsewhere()->deletePost($stale);

        $this->assertSame(['abc'], $bluesky->deleted);
    }

    public function testAnUndisturbedPublishSendsNoEdit(): void
    {
        [$post, $bluesky] = $this->syndicatedSetup();

        $before = $this->publisher->snapshotOfNothing();
        $this->publisher->syndicateAfterBuild($post);
        $this->publisher->resyndicateAfterBuild($post, $before);

        $this->assertSame(['First words'], $bluesky->posted);
        $this->assertSame([], $bluesky->edited);
        $this->assertSame('abc', $post->bluesky_rkey, 'the caller\'s post knows its copy');
        $this->assertPageShows($post, 'First words|https://bsky.app/profile/jim.example/post/abc');
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    /** The stand-in network behind every publisher syndicatedSetup() wires up. */
    private RecordingBluesky $bluesky;

    /**
     * A published, built, unsent note, and a Bluesky that records what it is asked.
     *
     * @return array{Post, RecordingBluesky}
     */
    private function syndicatedSetup(): array
    {
        $this->stubTemplate('post.php', '<?= $post->content ?>|<?= $post->bluesky_url ?>');

        $this->bluesky = new RecordingBluesky('jim.example', 'unused');
        $this->publisher = $this->publisherElsewhere();

        $post            = $this->publishedPost('overlap', '2026-01-02 09:00:00');
        $post->title     = '';
        $post->post_kind = 'aside';
        $post->content   = 'First words';
        $post->save();
        $this->builder->buildPost($post);

        return [$post, $this->bluesky];
    }

    /** What another request would build for itself, talking to the same network. */
    private function publisherElsewhere(): PostPublisher
    {
        $syndication = new class ($this->db, $this->config, $this->bluesky) extends Syndication {
            /** @param array<string,mixed> $config */
            public function __construct(Database $db, array $config, private Bluesky $fake)
            {
                parent::__construct($db, $config);
            }

            protected function bluesky(): Bluesky
            {
                return $this->fake;
            }
        };

        return new PostPublisher($this->db, $this->builder, $syndication);
    }

    /** Change and save the post the way a second request does, start to finish. */
    private function saveElsewhere(Post $post, callable $change): void
    {
        $publisher = $this->publisherElsewhere();
        $other     = Post::findById($this->db, (int) $post->id);
        $before    = $publisher->snapshot($other);
        $change($other);
        $other->save();
        $publisher->rebuildAfterSave($other, $before);
        $publisher->resyndicateAfterBuild($other, $before);
    }

    private function pageOf(Post $post): string
    {
        return $this->builder->postOutputDir($post->published_at, $post->slug) . '/index.html';
    }

    private function assertPageShows(Post $post, string $expected): void
    {
        $this->assertSame($expected, trim((string) file_get_contents($this->pageOf($post))));
    }

    private function reset(): void
    {
        $this->builder->built            = [];
        $this->builder->categoryArchives = [];
        $this->builder->tagArchives      = [];
        $this->builder->sharedRebuilds   = 0;
        $this->builder->feeds            = [];
    }

}

/** A Bluesky that records what it is asked, and can be interrupted mid-send. */
final class RecordingBluesky extends Bluesky
{
    /** @var string[] */ public array $posted = [];
    /** @var string[] */ public array $edited = [];
    /** @var string[] */ public array $deleted = [];
    public ?\Closure $whileSending = null;

    public function postToBluesky(string $context, string $title, string $excerpt, string $url, array $images = [], ?string $cardImagePath = null, array $links = []): array
    {
        $this->posted[] = $excerpt;
        if ($this->whileSending !== null) {
            ($this->whileSending)();
        }
        return ['url' => 'https://bsky.app/profile/jim.example/post/abc', 'rkey' => 'abc'];
    }

    public function editPost(string $rkey, string $context, string $title, string $excerpt, string $url, array $images = [], array $links = []): string
    {
        $this->edited[] = $excerpt;
        return self::EDIT_WRITTEN;
    }

    public function deletePost(string $rkey): bool
    {
        $this->deleted[] = $rkey;
        return true;
    }
}
