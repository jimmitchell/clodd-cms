<?php

declare(strict_types=1);

namespace CMS;

class Post
{
    public ?int    $id           = null;
    public string  $title        = '';
    public string  $slug         = '';
    public string  $content      = '';
    public ?string $excerpt      = null;
    public string  $status       = 'draft';
    public ?string $published_at = null;
    public string  $created_at   = '';
    public string  $updated_at   = '';
    public ?string $built_at     = null;
    public ?string $content_hash = null;
    public ?string $tooted_at    = null;
    public ?string $mastodon_url = null;
    public ?string $mastodon_status_id = null;
    public int     $mastodon_skip = 0;
    public ?string $bluesky_at   = null;
    public ?string $bluesky_url  = null;
    public ?string $bluesky_rkey = null;
    public int     $bluesky_skip  = 0;
    /** When to ask bsky.app whether the last edit surfaced; null once asked. */
    public ?string $bluesky_verify_at = null;
    /** 1 once that answer came back no — see Bluesky::isVisible(). */
    public int     $bluesky_stale = 0;
    public ?string $pixelfed_at   = null;
    public ?string $pixelfed_url  = null;
    public ?string $pixelfed_status_id = null;
    public int     $pixelfed_skip = 0;
    /** 1 to keep this article out of subscribers' inboxes — see Newsletter. */
    public int     $newsletter_skip = 0;
    /** When the subscriber email went out; null until it has. */
    public ?string $newsletter_at   = null;
    public ?string $og_image_hash      = null;
    public ?string $webmentions_sent_at = null;
    public string  $post_kind    = 'standard';
    public ?string $deleted_at   = null;
    /** The picture that leads a titled post — see effectiveFeaturedImage(). */
    public ?string $featured_image_url = null;
    public string  $featured_image_alt = '';
    /**
     * The answer to the event this post replies to — one of RSVP_VALUES, or
     * null on anything that is not an RSVP. The event is the in-reply-to
     * context; Micropub refuses an rsvp without one.
     */
    public ?string $rsvp = null;

    /** @var array<array<string,mixed>>  [['id'=>int,'name'=>string,'slug'=>string,'description'=>string], ...] */
    public array $categories = [];

    /** @var array<array<string,mixed>>  [['id'=>int,'name'=>string,'slug'=>string], ...] */
    public array $tags = [];

    /** @var array<array<string,mixed>>  [['id'=>int,'url'=>string,'alt'=>string,'sort_order'=>int,'media_id'=>?int], ...] */
    public array $photos = [];

    /** @var array<array<string,mixed>>  [['id'=>int,'kind'=>'video'|'audio','url'=>string,'sort_order'=>int,'media_id'=>?int], ...] */
    public array $media = [];
    public array $contexts = [];

    /**
     * True unless this object was loaded via fromRow() and hasn't yet gone
     * through hydrateManyTerms() — see ensureHydrated(). A freshly constructed
     * Post is accurate by construction (save()/saveTerms()/savePhotos()/
     * saveContexts() each keep their own slice current), so it starts true.
     */
    public bool $termsHydrated = true;

    private Database $db;

    public function __construct(Database $db)
    {
        $this->db = $db;
    }

    // ── Finders ───────────────────────────────────────────────────────────────

    /**
     * Return all posts, optionally filtered by status.
     * Ordered by published_at DESC, then created_at DESC.
     *
     * @return self[]
     */
    public static function findAll(Database $db, ?string $status = null, ?int $limit = null, int $offset = 0): array
    {
        $sql    = "SELECT * FROM posts WHERE deleted_at IS NULL" . ($status !== null ? " AND status = :status" : "") . " ORDER BY published_at DESC, created_at DESC";
        $params = $status !== null ? ['status' => $status] : [];

        // LIMIT/OFFSET are interpolated rather than bound: PDO's SQLite driver
        // binds them as strings by default, which SQLite rejects in this
        // position. Both are cast to int by the signature, so there is nothing
        // here an argument could inject.
        if ($limit !== null) {
            $sql .= ' LIMIT ' . max(0, $limit) . ' OFFSET ' . max(0, $offset);
        }

        $posts = array_map(fn($row) => self::fromRow($db, $row), $db->select($sql, $params));
        self::hydrateManyTerms($db, $posts);
        return $posts;
    }

    /** Count of non-deleted posts, optionally filtered by status. */
    public static function countAll(Database $db, ?string $status = null): int
    {
        $row = $db->selectOne(
            "SELECT COUNT(*) AS c FROM posts WHERE deleted_at IS NULL"
                . ($status !== null ? " AND status = :status" : ""),
            $status !== null ? ['status' => $status] : []
        );

        return (int) ($row['c'] ?? 0);
    }

    // ── Micropub post list (q=source with no url) ─────────────────────────────

    /**
     * The Post Type Discovery names this server can list and filter by, in the
     * order q=config advertises them.
     */
    public const MICROPUB_TYPES = ['note', 'article', 'photo', 'reply', 'rsvp', 'repost', 'like', 'bookmark', 'video', 'audio'];

    /** The kinds a post_media row may be: the Micropub property each stands for. */
    public const MEDIA_KINDS = ['video', 'audio'];

    /** Micropub post-status values a client may send or receive. */
    public const MICROPUB_STATUSES = ['published', 'draft'];

    /**
     * The post-status Micropub reports for this post.
     *
     * A scheduled post is `published`, because that is what it is going to be:
     * its date is set and nothing more needs doing to it. Reporting it as
     * `draft` filed it with the drafts in clients that list them apart, and a
     * client that sends the status it was given back on every update — as
     * obsidian-micropub does — turned it into one. `findForMicropub()` filters
     * by the same rule, so a client's lists agree with what each item says.
     */
    public function micropubStatus(): string
    {
        return $this->status === 'draft' ? 'draft' : 'published';
    }

    /**
     * Marks the post published, as an update's `post-status: published` asks —
     * which for a post dated in the future means scheduled, as it does on
     * create.
     *
     * Without that, a scheduled post reported as `published` and sent straight
     * back went live at once with a date still to come. An undated post is
     * dated now, which is the first time it goes out.
     */
    public function markPublished(int $now): void
    {
        if ($this->published_at === null) {
            $this->published_at = date('Y-m-d H:i:s', $now);
        }
        $ts = strtotime($this->published_at);
        $this->status = ($ts !== false && $ts > $now) ? 'scheduled' : 'published';
    }

    /**
     * The Post Type Discovery name for this post.
     *
     * PTD precedence: an interaction wins over article/note, so a titled reply
     * is a `reply`. An RSVP outranks everything, as PTD has it — it is a reply
     * that also carries an answer. Reads the hydrated contexts, so it costs no
     * query.
     *
     * One deviation from strict PTD: a *titled* post carrying photos is
     * `article` here rather than `photo`, because `post_kind` is what the site
     * actually renders from and Micropub only assigns 'photo' to titleless
     * posts. Video and audio have no post_kind, so they follow PTD strictly: a
     * video anywhere makes a `video`, above `photo`, and audio makes an
     * `audio`, below it, title or not. Reads the hydrated media rows.
     *
     * findForMicropub() filters with SQL that mirrors this ladder exactly —
     * change one and you must change the other, or the list will hide posts a
     * client can see elsewhere.
     */
    public function micropubType(): string
    {
        if ($this->rsvp !== null) {
            return 'rsvp';
        }

        $kinds = array_map(fn($c) => (string) ($c['kind'] ?? ''), $this->contexts);

        foreach (['in-reply-to' => 'reply', 'repost-of' => 'repost', 'like-of' => 'like', 'bookmark-of' => 'bookmark'] as $kind => $type) {
            if (in_array($kind, $kinds, true)) {
                return $type;
            }
        }

        if ($this->hasMedia('video')) {
            return 'video';
        }

        if ($this->post_kind === 'photo') {
            return 'photo';
        }

        if ($this->hasMedia('audio')) {
            return 'audio';
        }

        return $this->title !== '' ? 'article' : 'note';
    }

    /** micropubType() as a reader sees it. Video and audio are not editor types. */
    public function typeLabel(): string
    {
        $type = $this->micropubType();
        return self::EDITOR_TYPES[$type] ?? ucfirst($type);
    }

    /**
     * This post's `category` values as Micropub sees them: one flat list of
     * category *and* tag names, categories first.
     *
     * Micropub has a single `category` namespace where this CMS has two tables.
     * A name arriving over Micropub becomes a category only if one already has
     * that slug; everything else becomes a tag. So a post created with
     * `category: [alpha, beta]` normally holds both as **tags**, and
     * `$post->categories` is empty.
     *
     * That asymmetry is why this lives here rather than being written out at
     * each call site. micropub.php's `add` and `delete` update handlers each
     * read `$post->categories` alone, found nothing, and wrote their result
     * back over the whole set — so an `add` destroyed the post's existing terms
     * and a `delete` naming one value cleared all of them. Anything that needs a
     * post's current terms asks here.
     *
     * @return string[]
     */
    public function micropubTermNames(): array
    {
        $names = array_merge(
            array_map(fn($c) => (string) $c['name'], $this->categories),
            array_map(fn($t) => (string) $t['name'], $this->tags),
        );

        return array_values(array_filter($names, fn($n) => $n !== ''));
    }

    /**
     * SQL predicate selecting posts of one Post Type Discovery type, against a
     * `posts` row aliased `p`. Mirrors micropubType() — see the note there.
     *
     * Public because Newsletter asks the same question ("which posts are
     * articles?") and must get the same answer the Micropub list does.
     */
    public static function micropubTypePredicate(string $type): string
    {
        $has    = fn(string $kind) => "EXISTS (SELECT 1 FROM post_contexts pc WHERE pc.post_id = p.id AND pc.kind = '{$kind}')";
        $anyCtx = "EXISTS (SELECT 1 FROM post_contexts pc WHERE pc.post_id = p.id)";
        $media  = fn(string $kind) => "EXISTS (SELECT 1 FROM post_media pm WHERE pm.post_id = p.id AND pm.kind = '{$kind}')";
        // Below the interactions, PTD's media rungs: video, then photo, then
        // audio. Everything under a rung excludes it.
        $plain  = 'NOT ' . $anyCtx . ' AND NOT ' . $media('video')
                . " AND p.post_kind <> 'photo' AND NOT " . $media('audio');

        // Each interaction excludes the ones above it, matching the ladder's
        // first-match-wins order. Only `reply` needs to exclude `rsvp`: an RSVP
        // always has an in-reply-to, which every rung below reply excludes.
        return match ($type) {
            'rsvp'     => 'p.rsvp IS NOT NULL',
            'reply'    => 'p.rsvp IS NULL AND ' . $has('in-reply-to'),
            'repost'   => 'NOT ' . $has('in-reply-to') . ' AND ' . $has('repost-of'),
            'like'     => 'NOT ' . $has('in-reply-to') . ' AND NOT ' . $has('repost-of') . ' AND ' . $has('like-of'),
            'bookmark' => 'NOT ' . $has('in-reply-to') . ' AND NOT ' . $has('repost-of')
                          . ' AND NOT ' . $has('like-of') . ' AND ' . $has('bookmark-of'),
            'video'    => 'NOT ' . $anyCtx . ' AND ' . $media('video'),
            'photo'    => 'NOT ' . $anyCtx . ' AND NOT ' . $media('video') . " AND p.post_kind = 'photo'",
            'audio'    => 'NOT ' . $anyCtx . ' AND NOT ' . $media('video')
                          . " AND p.post_kind <> 'photo' AND " . $media('audio'),
            'article'  => $plain . " AND p.title <> ''",
            'note'     => $plain . " AND p.title = ''",
            default    => '1 = 1',
        };
    }

    /**
     * Posts for the Micropub "Query for Post List" extension — newest first,
     * optionally filtered by Post Type Discovery type and by post-status.
     *
     * `$postStatus` is the Micropub value, not the column: 'published' covers
     * both our 'published' and 'scheduled' rows, and 'draft' only drafts,
     * because that is what `micropubStatus()` reports for each. Filtering and
     * reporting have to agree or a client's lists disagree with their items.
     *
     * @return self[]
     */
    public static function findForMicropub(
        Database $db,
        ?string $postType = null,
        ?string $postStatus = null,
        int $limit = 20,
        int $offset = 0
    ): array {
        $where  = ['p.deleted_at IS NULL'];
        $params = [];

        if ($postStatus === 'published') {
            $where[] = "p.status IN ('published', 'scheduled')";
        } elseif ($postStatus === 'draft') {
            $where[] = "p.status = 'draft'";
        }

        if ($postType !== null && in_array($postType, self::MICROPUB_TYPES, true)) {
            $where[] = '(' . self::micropubTypePredicate($postType) . ')';
        }

        // Undated drafts have a NULL published_at, which SQLite sorts last under
        // DESC — the opposite of useful for a list whose point is showing recent
        // work, so fall back to created_at. The id tiebreak keeps offset paging
        // stable when two posts share a timestamp.
        $sql = 'SELECT p.* FROM posts p WHERE ' . implode(' AND ', $where)
             . ' ORDER BY COALESCE(p.published_at, p.created_at) DESC, p.id DESC';

        // LIMIT/OFFSET are interpolated rather than bound: PDO's SQLite driver
        // binds them as strings by default, which SQLite rejects in this
        // position. Both are cast to int by the signature, so there is nothing
        // here an argument could inject.
        $sql .= ' LIMIT ' . max(0, $limit) . ' OFFSET ' . max(0, $offset);

        $posts = array_map(fn($row) => self::fromRow($db, $row), $db->select($sql, $params));
        self::hydrateManyTerms($db, $posts);
        return $posts;
    }

    /**
     * All soft-deleted posts, most recently deleted first.
     *
     * @return self[]
     */
    public static function findDeleted(Database $db): array
    {
        $posts = array_map(
            fn($row) => self::fromRow($db, $row),
            $db->select("SELECT * FROM posts WHERE deleted_at IS NOT NULL ORDER BY deleted_at DESC")
        );
        self::hydrateManyTerms($db, $posts);
        return $posts;
    }

    public static function findById(Database $db, int $id): ?self
    {
        $row = $db->selectOne("SELECT * FROM posts WHERE id = :id", ['id' => $id]);
        if (!$row) {
            return null;
        }
        $post = self::fromRow($db, $row);
        self::hydrateManyTerms($db, [$post]);
        return $post;
    }

    public static function findBySlug(Database $db, string $slug): ?self
    {
        $row = $db->selectOne("SELECT * FROM posts WHERE slug = :slug", ['slug' => $slug]);
        if (!$row) {
            return null;
        }
        $post = self::fromRow($db, $row);
        self::hydrateManyTerms($db, [$post]);
        return $post;
    }

    /**
     * Return all published posts in a given category, newest first.
     *
     * @return self[]
     */
    public static function findByCategory(Database $db, int $categoryId): array
    {
        $rows = $db->select(
            "SELECT p.* FROM posts p
              JOIN post_categories pc ON pc.post_id = p.id
             WHERE pc.category_id = :cid AND p.status = 'published' AND p.deleted_at IS NULL
             ORDER BY p.published_at DESC",
            ['cid' => $categoryId]
        );
        $posts = array_map(fn($row) => self::fromRow($db, $row), $rows);
        self::hydrateManyTerms($db, $posts);
        return $posts;
    }

    /**
     * Return all published posts with a given tag, newest first.
     *
     * @return self[]
     */
    public static function findByTag(Database $db, int $tagId): array
    {
        $rows = $db->select(
            "SELECT p.* FROM posts p
              JOIN post_tags pt ON pt.post_id = p.id
             WHERE pt.tag_id = :tid AND p.status = 'published' AND p.deleted_at IS NULL
             ORDER BY p.published_at DESC",
            ['tid' => $tagId]
        );
        $posts = array_map(fn($row) => self::fromRow($db, $row), $rows);
        self::hydrateManyTerms($db, $posts);
        return $posts;
    }


    // ── Related posts ─────────────────────────────────────────────────────────

    /**
     * The SQL naming the posts eligible to appear as a related post, and the
     * expression scoring how close each one is to post `:self`.
     *
     * Eligibility mirrors micropubTypePredicate('article') — a title and not a
     * photo — with `aside` excluded by name as well, so a titleless kind that
     * somehow acquires a title cannot slip into the list. Both sides of the
     * feature use it: findRelated() takes the top few, findRelatedNeighbours()
     * takes all of them.
     *
     * A shared category counts double. Tags are barely used on this site (12
     * post_tags rows against 117 post_categories), so tag overlap is the weaker
     * signal and should not outrank a genuine category match.
     *
     * The two overlap subqueries are grouped by post rather than joined
     * directly because a post sharing three categories must score 6, not appear
     * three times. Both are covered by idx_post_categories_cat and
     * idx_post_tags_tag (schema V26).
     *
     * `:self` appears three times, so callers bind three separately-named
     * parameters — PDO's SQLite driver is on native prepares here and reusing
     * one name is the kind of thing that works until it doesn't.
     */
    private const RELATED_SCORE = '(2 * COALESCE(sc.n, 0) + COALESCE(st.n, 0))';

    private const RELATED_FROM = "
          FROM posts p
          LEFT JOIN (SELECT post_id, COUNT(*) AS n FROM post_categories
                      WHERE category_id IN (SELECT category_id FROM post_categories WHERE post_id = :cid)
                      GROUP BY post_id) sc ON sc.post_id = p.id
          LEFT JOIN (SELECT post_id, COUNT(*) AS n FROM post_tags
                      WHERE tag_id IN (SELECT tag_id FROM post_tags WHERE post_id = :tid)
                      GROUP BY post_id) st ON st.post_id = p.id
         WHERE p.id <> :self
           AND p.status = 'published'
           AND p.deleted_at IS NULL
           AND p.title <> ''
           AND p.post_kind NOT IN ('aside', 'photo')
           AND (2 * COALESCE(sc.n, 0) + COALESCE(st.n, 0)) > 0";

    /**
     * Titled published posts sharing a category or tag with $post, best match
     * first, ties broken by recency.
     *
     * Returns [] for a post with no id — an unsaved post has no junction rows,
     * so the query could only ever match on nothing.
     *
     * @return self[]
     */
    public static function findRelated(Database $db, self $post, int $limit = 3): array
    {
        if ($post->id === null) {
            return [];
        }
        // LIMIT is interpolated, not bound: PDO's SQLite driver binds integers
        // as strings, which SQLite then refuses. Same reasoning as findAll().
        $limit = max(0, $limit);
        if ($limit === 0) {
            return [];
        }
        $rows = $db->select(
            'SELECT p.*, ' . self::RELATED_SCORE . ' AS related_score'
            . self::RELATED_FROM
            . ' ORDER BY related_score DESC, p.published_at DESC'
            . ' LIMIT ' . $limit,
            ['cid' => $post->id, 'tid' => $post->id, 'self' => $post->id]
        );
        $posts = array_map(fn($row) => self::fromRow($db, $row), $rows);
        // Hydrated: templates/partials/related-posts.php reads $post->photos for
        // the thumbnail. Four queries for the whole batch, not per post.
        self::hydrateManyTerms($db, $posts);
        return $posts;
    }

    /**
     * Every titled published post whose own related list could change when
     * $post changes — that is, everything sharing a term with it.
     *
     * This is findRelated() without the limit. A post entering or leaving the
     * site alters the ranking for all of them, not just the three it would
     * itself display, so the rebuild pass in Builder has to cover the lot.
     *
     * Deliberately unhydrated: the caller only re-renders these, and
     * Builder::buildPost() hydrates whatever it renders.
     *
     * @return self[]
     */
    public static function findRelatedNeighbours(Database $db, self $post): array
    {
        if ($post->id === null) {
            return [];
        }
        $rows = $db->select(
            'SELECT p.*' . self::RELATED_FROM,
            ['cid' => $post->id, 'tid' => $post->id, 'self' => $post->id]
        );
        return array_map(fn($row) => self::fromRow($db, $row), $rows);
    }

    // ── Persistence ───────────────────────────────────────────────────────────

    /**
     * Insert (new) or update (existing) the post. Returns true on success.
     */
    public function save(): bool
    {
        // Here because every write path ends here: the editor, the API, Micropub,
        // XML-RPC and the importer.
        $this->title              = Helpers::cleanText($this->title);
        $this->content            = Helpers::cleanText($this->content);
        $this->excerpt            = $this->excerpt !== null ? Helpers::cleanText($this->excerpt) : null;
        $this->featured_image_alt = Helpers::cleanText($this->featured_image_alt);

        // A featured image belongs to a titled post. Flipping one to an aside
        // or a photo clears it on the object, not just in the row — the build
        // that follows a save reads this object, and a stale value would render
        // a featured figure on a post that no longer has the slot for one.
        if ($this->isNote()) {
            $this->featured_image_url = null;
            $this->featured_image_alt = '';
        }

        $data = [
            'title'         => $this->title,
            'slug'          => $this->slug,
            'content'       => $this->content,
            'excerpt'       => $this->excerpt,
            'status'        => $this->status,
            'published_at'  => $this->published_at,
            'mastodon_skip' => $this->mastodon_skip,
            'bluesky_skip'  => $this->bluesky_skip,
            'pixelfed_skip' => $this->pixelfed_skip,
            'newsletter_skip' => $this->newsletter_skip,
            'post_kind'     => $this->post_kind,
            'featured_image_url' => $this->featured_image_url,
            'featured_image_alt' => $this->featured_image_alt,
            'rsvp'          => $this->rsvp,
            'updated_at'    => date('Y-m-d H:i:s'),
        ];

        // On the object as well as the row: the build that follows a save
        // renders from this object, and a stale value put the previous edit's
        // time in the page's dateModified.
        $this->updated_at = $data['updated_at'];

        if ($this->id === null) {
            $this->id = $this->db->insert('posts', $data);
            return $this->id > 0;
        }

        $affected = $this->db->update('posts', $data, 'id = :id', ['id' => $this->id]);
        return $affected >= 0; // 0 rows affected is still "ok" (no changes)
    }

    public function delete(): bool
    {
        if ($this->id === null) {
            return false;
        }
        $affected = $this->db->delete('posts', 'id = :id', ['id' => $this->id]);
        return $affected > 0;
    }

    /**
     * Soft-delete: mark the post deleted without removing the row, so a
     * Micropub undelete can restore it.
     */
    public function softDelete(): bool
    {
        if ($this->id === null) {
            return false;
        }
        $now = date('Y-m-d H:i:s');
        $this->deleted_at = $now;
        return $this->db->update('posts', ['deleted_at' => $now, 'updated_at' => $now], 'id = :id', ['id' => $this->id]) >= 0;
    }

    /**
     * Undo a soft delete.
     */
    public function restore(): bool
    {
        if ($this->id === null) {
            return false;
        }
        $this->deleted_at = null;
        return $this->db->update('posts', ['deleted_at' => null, 'updated_at' => date('Y-m-d H:i:s')], 'id = :id', ['id' => $this->id]) >= 0;
    }

    /**
     * Replace all category and tag associations for this post.
     * Silently ignores IDs that do not exist in the respective tables.
     *
     * @param int[] $categoryIds
     * @param int[] $tagIds
     */
    public function saveTerms(array $categoryIds, array $tagIds): void
    {
        if ($this->id === null) {
            return;
        }

        // Replace category associations.
        $this->db->exec("DELETE FROM post_categories WHERE post_id = :post_id", [':post_id' => $this->id]);
        foreach (array_unique($categoryIds) as $cid) {
            $cid = (int) $cid;
            if ($cid > 0) {
                $this->db->exec(
                    "INSERT OR IGNORE INTO post_categories (post_id, category_id) VALUES (:post_id, :category_id)",
                    [':post_id' => $this->id, ':category_id' => $cid]
                );
            }
        }

        // Replace tag associations.
        $this->db->exec("DELETE FROM post_tags WHERE post_id = :post_id", [':post_id' => $this->id]);
        foreach (array_unique($tagIds) as $tid) {
            $tid = (int) $tid;
            if ($tid > 0) {
                $this->db->exec(
                    "INSERT OR IGNORE INTO post_tags (post_id, tag_id) VALUES (:post_id, :tag_id)",
                    [':post_id' => $this->id, ':tag_id' => $tid]
                );
            }
        }

        // Refresh the in-memory arrays.
        $this->categories = $this->db->select(
            "SELECT c.id, c.name, c.slug, c.description
               FROM categories c
               JOIN post_categories pc ON pc.category_id = c.id
              WHERE pc.post_id = :post_id
              ORDER BY c.name",
            [':post_id' => $this->id]
        );
        $this->tags = $this->db->select(
            "SELECT t.id, t.name, t.slug
               FROM tags t
               JOIN post_tags pt ON pt.tag_id = t.id
              WHERE pt.post_id = :post_id
              ORDER BY t.name",
            [':post_id' => $this->id]
        );
    }

    /**
     * Replace all photo rows for this post (Micropub u-photo property).
     * Each entry: ['url' => string, 'alt' => string, 'media_id' => ?int].
     * Order in the array becomes sort_order.
     *
     * @param array<array<string,mixed>> $photos
     */
    public function savePhotos(array $photos): void
    {
        if ($this->id === null) {
            return;
        }

        $this->db->delete('post_photos', 'post_id = :post_id', ['post_id' => $this->id]);
        foreach (array_values($photos) as $i => $photo) {
            $url = trim((string) ($photo['url'] ?? ''));
            if ($url === '') {
                continue;
            }
            $this->db->insert('post_photos', [
                'post_id'    => $this->id,
                'url'        => $url,
                'alt'        => (string) ($photo['alt'] ?? ''),
                'sort_order' => $i,
                'media_id'   => $photo['media_id'] ?? null,
            ]);
        }

        // Refresh the in-memory array.
        $this->photos = $this->db->select(
            "SELECT id, url, alt, sort_order, media_id
               FROM post_photos
              WHERE post_id = :post_id
              ORDER BY sort_order, id",
            ['post_id' => $this->id]
        );
    }

    /**
     * Photos for a set of post ids, keyed by post id — for the feed generators,
     * which select raw rows instead of Post objects.
     *
     * @param int[] $ids
     * @return array<int, array<array<string,mixed>>>
     */
    public static function photosForPostIds(Database $db, array $ids): array
    {
        if (empty($ids)) {
            return [];
        }
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $map = [];
        $rows = $db->select(
            "SELECT post_id, url, alt
               FROM post_photos
              WHERE post_id IN ($placeholders)
              ORDER BY post_id, sort_order, id",
            $ids
        );
        foreach ($rows as $row) {
            $map[(int) $row['post_id']][] = [
                'url' => (string) $row['url'],
                'alt' => (string) ($row['alt'] ?? ''),
            ];
        }
        return $map;
    }

    // ── Video and audio (Micropub u-video, u-audio) ───────────────────────────

    /**
     * Replace all video and audio rows for this post.
     * Each entry: ['kind' => 'video'|'audio', 'url' => string, 'media_id' => ?int].
     * Order in the array becomes sort_order; a row of any other kind is skipped.
     *
     * @param array<array<string,mixed>> $media
     */
    public function saveMedia(array $media): void
    {
        if ($this->id === null) {
            return;
        }

        $this->db->delete('post_media', 'post_id = :post_id', ['post_id' => $this->id]);
        foreach (array_values($media) as $i => $row) {
            $kind = (string) ($row['kind'] ?? '');
            $url  = trim((string) ($row['url'] ?? ''));
            if ($url === '' || !in_array($kind, self::MEDIA_KINDS, true)) {
                continue;
            }
            $this->db->insert('post_media', [
                'post_id'    => $this->id,
                'kind'       => $kind,
                'url'        => $url,
                'sort_order' => $i,
                'media_id'   => $row['media_id'] ?? null,
            ]);
        }

        $this->media = $this->db->select(
            "SELECT id, kind, url, sort_order, media_id
               FROM post_media
              WHERE post_id = :post_id
              ORDER BY sort_order, id",
            ['post_id' => $this->id]
        );
    }

    /**
     * Re-read this post's video and audio rows, for the code that decides what
     * to syndicate — see loadContexts() for why it doesn't trust the object.
     */
    public function loadMedia(): void
    {
        if ($this->id === null) {
            return;
        }

        $this->media = $this->db->select(
            "SELECT id, kind, url, sort_order, media_id
               FROM post_media
              WHERE post_id = :post_id
              ORDER BY sort_order, id",
            ['post_id' => $this->id]
        );
    }

    /** True when the post carries at least one row of this kind. */
    public function hasMedia(string $kind): bool
    {
        foreach ($this->media as $row) {
            if (($row['kind'] ?? '') === $kind) {
                return true;
            }
        }
        return false;
    }

    /**
     * The URLs of this post's rows of one kind, in order.
     *
     * @return string[]
     */
    public function mediaUrls(string $kind): array
    {
        $urls = [];
        foreach ($this->media as $row) {
            if (($row['kind'] ?? '') === $kind) {
                $urls[] = (string) $row['url'];
            }
        }
        return $urls;
    }

    /**
     * Video and audio for a set of post ids, keyed by post id — for the feed
     * generators, which select raw rows instead of Post objects.
     *
     * @param int[] $ids
     * @return array<int, array<array{kind:string,url:string}>>
     */
    public static function mediaForPostIds(Database $db, array $ids): array
    {
        if (empty($ids)) {
            return [];
        }
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $map = [];
        $rows = $db->select(
            "SELECT post_id, kind, url
               FROM post_media
              WHERE post_id IN ($placeholders)
              ORDER BY post_id, sort_order, id",
            $ids
        );
        foreach ($rows as $row) {
            $map[(int) $row['post_id']][] = [
                'kind' => (string) $row['kind'],
                'url'  => (string) $row['url'],
            ];
        }
        return $map;
    }

    /**
     * Render video and audio rows as players (u-video, u-audio), for the
     * templates and the feeds alike.
     *
     * The URL goes through Helpers::safeUrl() as well as being escaped: a src
     * on a media element is inert today, but the rows come from a client, and
     * one allowlist here means no later consumer has to remember. A row whose
     * URL fails it is dropped rather than drawn as a broken player.
     *
     * @param array<array<string,mixed>> $media
     */
    public static function mediaHtml(array $media, string $siteUrl = ''): string
    {
        $html = '';
        foreach ($media as $row) {
            $kind = (string) ($row['kind'] ?? '');
            if (!in_array($kind, self::MEDIA_KINDS, true)) {
                continue;
            }
            $url = (string) ($row['url'] ?? '');
            if ($siteUrl !== '' && str_starts_with($url, '/')) {
                $url = rtrim($siteUrl, '/') . $url;
            }
            $url = Helpers::safeUrl($url);
            if ($url === '') {
                continue;
            }
            $src   = htmlspecialchars($url, ENT_QUOTES, 'UTF-8');
            $html .= '<figure class="post__media post__media--' . $kind . '">'
                   . '<' . $kind . ' class="u-' . $kind . '" controls preload="metadata" src="' . $src . '">'
                   . '<a href="' . $src . '">' . ($kind === 'video' ? 'Watch the video' : 'Listen to the audio') . '</a>'
                   . '</' . $kind . '></figure>' . "\n";
        }
        return $html;
    }

    // ── Effective photos (attached rows, or the body's images) ────────────────

    /**
     * Pull src/alt pairs out of a post body, in document order.
     *
     * Bodies are Markdown with HTML allowed, so both an image written as
     * ![alt](/media/photo.jpg) and one written as an <img> tag count. A
     * [gallery ids="…"] shortcode names no URLs and yields nothing.
     *
     * @return array<array{url:string,alt:string}>
     */
    public static function imagesInBody(string $body): array
    {
        if ($body === '') {
            return [];
        }

        $pattern = '/!\[(?P<mdalt>[^\]]*)\]\(\s*<?(?P<mdsrc>[^)\s>]+)>?[^)]*\)'
                 . '|<img\b(?P<tag>[^>]*)>/is';
        if (!preg_match_all($pattern, $body, $matches, PREG_SET_ORDER)) {
            return [];
        }

        $images = [];
        foreach ($matches as $match) {
            if (($match['mdsrc'] ?? '') !== '') {
                $url = $match['mdsrc'];
                $alt = $match['mdalt'];
            } else {
                $tag = $match['tag'] ?? '';
                if (!preg_match('/\bsrc\s*=\s*(["\'])(.*?)\1/is', $tag, $src)) {
                    continue;
                }
                $url = $src[2];
                $alt = preg_match('/\balt\s*=\s*(["\'])(.*?)\1/is', $tag, $altMatch) ? $altMatch[2] : '';
            }

            $images[] = [
                'url' => html_entity_decode($url, ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                'alt' => html_entity_decode($alt, ENT_QUOTES | ENT_HTML5, 'UTF-8'),
            ];
        }

        return $images;
    }

    /**
     * The photos a post *has*, whichever way it was written.
     *
     * Micropub stores the picture as post_photos rows (the u-photo property).
     * A photo post written in the admin keeps it in the body instead — that is
     * the documented convention in the editor, image in the content and caption
     * in the excerpt — so the body's images are the fallback.
     *
     * Only `photo` posts fall back: an article with inline illustrations must
     * not start advertising them as its photo property, which would change how
     * a client reads its type.
     *
     * **This is for consumers that report a post's photos as data** — the
     * Micropub source representation, JSON Feed's item.image, syndication
     * attachments. Anything that renders photos *next to* the body must keep
     * reading `$post->photos` directly, or a derived image is drawn twice: once
     * in the photos block and once in the content it was parsed out of.
     *
     * Static, and taking raw values, because JsonFeed::render() works from
     * database rows rather than Post objects.
     *
     * @param array<array<string,mixed>> $photos
     * @return array<array<string,mixed>>
     */
    public static function photosOrBodyImages(array $photos, string $content, ?string $postKind): array
    {
        if ($photos !== []) {
            return $photos;
        }
        if ($postKind !== 'photo') {
            return [];
        }

        $derived = [];
        foreach (self::imagesInBody($content) as $i => $image) {
            $derived[] = [
                'id'         => null,
                'url'        => $image['url'],
                'alt'        => $image['alt'],
                'sort_order' => $i,
                'media_id'   => null,
            ];
        }
        return $derived;
    }

    /** photosOrBodyImages() for this post. */
    public function effectivePhotos(): array
    {
        return self::photosOrBodyImages($this->photos, $this->content, $this->post_kind);
    }

    // ── Featured image (the stored one, or the body's leading image) ──────────

    /**
     * Normalise an image URL for storage: same-origin absolutes become
     * site-relative, and anything whose scheme Helpers::safeUrl() refuses is
     * rejected outright. Returns null when there is nothing usable.
     *
     * A featured image URL reaches an `href` in templates/post.php, and an href
     * is a live sink where a `src` is inert — the same reasoning that put this
     * check on Micropub photos when the 1.15.2 lightbox turned them into links.
     * One definition, called from both places.
     */
    public static function normaliseImageUrl(string $url, string $siteUrl = ''): ?string
    {
        $url     = trim($url);
        $siteUrl = rtrim($siteUrl, '/');
        if ($url === '') {
            return null;
        }
        if ($siteUrl !== '' && str_starts_with($url, $siteUrl . '/')) {
            $url = substr($url, strlen($siteUrl));
        }
        // Checked after the origin rewrite, so a same-site absolute URL is
        // judged in the site-relative form that is actually stored.
        return Helpers::safeUrl($url) === '' ? null : $url;
    }

    /**
     * The body's first image, but only when nothing but whitespace precedes it.
     *
     * This is the "featured image" of every post written before the field
     * existed — the WordPress import left the picture as the opening paragraph,
     * and MarsEdit writes them the same way. An image further down the body is
     * an illustration and is not returned.
     *
     * @return array{url:string,alt:string}|null
     */
    public static function leadingBodyImage(string $body): ?array
    {
        $first = self::imagesInBody($body)[0] ?? null;
        if ($first === null) {
            return null;
        }

        // Whatever the body opens with has to *be* that image. Strip the things
        // that are not content — leading whitespace, an HTML comment, and the
        // paragraph wrapper an image written as HTML usually arrives in — then
        // require an image at the very front. A sentence in front of it means
        // the picture illustrates the post rather than leading it.
        $lead = ltrim($body);
        $lead = preg_replace('/^(?:<!--.*?-->\s*)+/s', '', $lead) ?? $lead;
        $lead = preg_replace('/^<p\b[^>]*>\s*/i', '', $lead) ?? $lead;

        return preg_match('/^(?:!\[[^\]]*\]\(|<img\b)/i', $lead) === 1 ? $first : null;
    }

    /**
     * The body with its leading image removed, for promoting that image into
     * the featured field without rendering it twice.
     *
     * Returns the body unchanged when leadingBodyImage() finds nothing, so it
     * is safe to call on anything. The paragraph an HTML image usually arrives
     * wrapped in goes with it — an empty <p> left behind would print as a gap.
     */
    public static function withoutLeadingImage(string $body): string
    {
        if (self::leadingBodyImage($body) === null) {
            return $body;
        }

        $lead = '/^(\s*(?:<!--.*?-->\s*)*)'
              . '(?:<p\b[^>]*>\s*(?:!\[[^\]]*\]\([^)]*\)|<img\b[^>]*>)\s*<\/p>'
              . '|!\[[^\]]*\]\([^)]*\)'
              . '|<img\b[^>]*>)'
              . '\s*/is';

        $stripped = preg_replace($lead, '', $body, 1);
        return $stripped === null ? $body : ltrim($stripped);
    }

    /**
     * The body to render, with a leading image removed when it is the same
     * picture as the stored featured image.
     *
     * Without this the picture appears twice — once in the featured figure and
     * once at the top of the body — and there are two ordinary ways to arrive
     * there. A Micropub client that round-trips `q=source` reads back the
     * derived `featured` property and may send it as a stored one while the
     * image is still in the body; and an author can pick a featured image in
     * the editor that they had already pasted at the top of the post.
     *
     * Guarding here rather than at each write path means the page and the feeds
     * cannot disagree, and no client has to know the rule. It is deliberately
     * an exact URL match: a *different* picture at the top of the body is a
     * legitimate thing to have below a featured image.
     */
    public static function contentForRender(string $content, ?string $featuredUrl): string
    {
        $featuredUrl = $featuredUrl !== null ? trim($featuredUrl) : '';
        if ($featuredUrl === '') {
            return $content;
        }

        $leading = self::leadingBodyImage($content);
        if ($leading === null || $leading['url'] !== $featuredUrl) {
            return $content;
        }

        return self::withoutLeadingImage($content);
    }

    /** contentForRender() for this post. */
    public function renderableContent(): string
    {
        return self::contentForRender($this->content, $this->featured_image_url);
    }

    /**
     * The featured image this post *has*, whichever way it was written: the
     * stored one, else the body's leading image on a titled post.
     *
     * **This is for consumers that report the post's image as data** — og:image,
     * the card and related-post thumbnails, JSON Feed's item.image, the Bluesky
     * link card thumbnail. Anything that *renders* the image beside the body
     * must read `$post->featured_image_url` directly, or a derived image is
     * drawn twice: once in the featured slot and once in the body it came from.
     * The same contract photosOrBodyImages() carries, for the same reason.
     *
     * Only titled posts derive. A note leads with its own photos and has no
     * featured slot, and an aside is not an article with a picture at the top.
     *
     * @return array{url:string,alt:string}|null
     */
    public static function featuredOrLeadingImage(?string $url, string $alt, string $content, ?string $postKind): ?array
    {
        $url = $url !== null ? trim($url) : '';
        if ($url !== '') {
            return ['url' => $url, 'alt' => $alt];
        }
        if (($postKind ?? 'standard') !== 'standard') {
            return null;
        }
        return self::leadingBodyImage($content);
    }

    /** featuredOrLeadingImage() for this post. */
    public function effectiveFeaturedImage(): ?array
    {
        return self::featuredOrLeadingImage(
            $this->featured_image_url,
            $this->featured_image_alt,
            $this->content,
            $this->post_kind
        );
    }

    /**
     * Render a *stored* featured image as an h-entry figure (u-featured), for
     * the feed generators; templates render their own markup.
     *
     * Takes the raw column value rather than effectiveFeaturedImage() on
     * purpose: a derived image is one the body already contains, and the feeds
     * ship the whole body, so deriving here would put it in the entry twice.
     * Empty string when there is no stored image — the caller concatenates.
     *
     * u-featured and not u-photo: an article's lead picture is not its photo
     * property, and saying otherwise changes how a client reads its type.
     */
    public static function storedFeaturedHtml(?string $url, string $alt = '', string $siteUrl = ''): string
    {
        $url = $url !== null ? trim($url) : '';
        if ($url === '') {
            return '';
        }
        if ($siteUrl !== '' && str_starts_with($url, '/')) {
            $url = rtrim($siteUrl, '/') . $url;
        }
        return '<figure><img class="u-featured" src="' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8')
             . '" alt="' . htmlspecialchars($alt, ENT_QUOTES, 'UTF-8') . '"></figure>';
    }

    /**
     * Render photos as h-entry figures (u-photo). Used by the feed generators;
     * templates render their own markup.
     *
     * @param array<array<string,mixed>> $photos
     */
    public static function photosHtml(array $photos, string $siteUrl = ''): string
    {
        $html = '';
        foreach ($photos as $photo) {
            $url = (string) $photo['url'];
            if ($siteUrl !== '' && str_starts_with($url, '/')) {
                $url = rtrim($siteUrl, '/') . $url;
            }
            $alt   = htmlspecialchars((string) ($photo['alt'] ?? ''), ENT_QUOTES, 'UTF-8');
            $src   = htmlspecialchars($url, ENT_QUOTES, 'UTF-8');
            $html .= '<figure><img class="u-photo" src="' . $src . '" alt="' . $alt . '"></figure>' . "\n";
        }
        return $html;
    }

    /** The values the Micropub `rsvp` property may take. */
    public const RSVP_VALUES = ['yes', 'no', 'maybe', 'interested'];

    /**
     * Normalise an rsvp value, or null if it is not one of RSVP_VALUES.
     * Micropub's values are lowercase; a client sending "Yes" meant yes.
     */
    public static function rsvpValue(mixed $value): ?string
    {
        if (!is_string($value)) {
            return null;
        }
        $value = strtolower(trim($value));
        return in_array($value, self::RSVP_VALUES, true) ? $value : null;
    }

    /**
     * The types the admin editor offers, in OutPost's order, keyed by the Post
     * Type Discovery name micropubType() reports.
     */
    public const EDITOR_TYPES = [
        'article'  => 'Article',
        'note'     => 'Note',
        'photo'    => 'Photo',
        'reply'    => 'Reply',
        'like'     => 'Like',
        'repost'   => 'Repost',
        'bookmark' => 'Bookmark',
        'rsvp'     => 'RSVP',
    ];

    /** The context row each interaction type is made of. An RSVP is a reply. */
    public const TYPE_CONTEXT_KIND = [
        'reply'    => 'in-reply-to',
        'rsvp'     => 'in-reply-to',
        'like'     => 'like-of',
        'repost'   => 'repost-of',
        'bookmark' => 'bookmark-of',
    ];

    /** True for the types that answer another URL — the ones with a target. */
    public static function isInteractionType(string $type): bool
    {
        return isset(self::TYPE_CONTEXT_KIND[$type]);
    }

    /**
     * The `post_kind` an editor type is stored as.
     *
     * The inverse of editorType() — change one and you must change the other,
     * or a post saved as a Reply reopens as something else. PostEditorTypeTest
     * round-trips every type through both, and checks micropubType() agrees
     * wherever PTD can tell.
     *
     * An interaction follows the rule micropub.php applies: titled is
     * `standard`, titleless is a note. Its type comes from its context row, so
     * the kind only decides how it renders.
     */
    public static function postKindForType(string $type, string $title): string
    {
        return match ($type) {
            'note'  => 'aside',
            'photo' => 'photo',
            default => self::isInteractionType($type) && trim($title) === '' ? 'aside' : 'standard',
        };
    }

    /**
     * The editor type this post was saved as — postKindForType() run backwards.
     *
     * Not micropubType(), which is Post Type Discovery and calls any titled
     * post without photos an article. The editor lets a note carry a title, so
     * reading PTD back would reopen a titled note as an Article and save it as
     * `standard`. Interactions agree with PTD; the rest read the stored kind.
     */
    public function editorType(): string
    {
        $type = $this->micropubType();
        if (self::isInteractionType($type)) {
            return $type;
        }

        return match ($this->post_kind) {
            'aside' => 'note',
            'photo' => 'photo',
            default => 'article',
        };
    }

    /** Micropub context kinds in display order (strongest interaction first). */
    public const CONTEXT_KINDS = ['repost-of', 'like-of', 'in-reply-to', 'bookmark-of'];

    /**
     * Replace all context rows for this post (Micropub in-reply-to / like-of /
     * repost-of / bookmark-of). Each entry: ['kind' => string, 'url' => string].
     *
     * @param array<array<string,string>> $contexts
     */
    public function saveContexts(array $contexts): void
    {
        if ($this->id === null) {
            return;
        }

        $this->db->delete('post_contexts', 'post_id = :post_id', ['post_id' => $this->id]);
        foreach ($contexts as $context) {
            $kind = (string) ($context['kind'] ?? '');
            $url  = trim((string) ($context['url'] ?? ''));
            if ($url === '' || !in_array($kind, self::CONTEXT_KINDS, true)) {
                continue;
            }
            $this->db->insert('post_contexts', [
                'post_id' => $this->id,
                'kind'    => $kind,
                'url'     => $url,
            ]);
        }

        $this->loadContexts();
    }

    /**
     * Re-read this post's contexts from the database.
     *
     * Contexts are hydrated on some paths and not others, and syndication runs
     * from every one of them — so the code that decides what to send reloads
     * rather than trusting whatever happens to be on the object.
     */
    public function loadContexts(): void
    {
        if ($this->id === null) {
            return;
        }

        $this->contexts = array_map(
            fn(array $row) => ['kind' => (string) $row['kind'], 'url' => (string) $row['url']],
            $this->db->select(
                "SELECT kind, url FROM post_contexts WHERE post_id = :post_id ORDER BY id",
                ['post_id' => $this->id]
            )
        );
    }

    /**
     * Contexts for a set of post ids, keyed by post id — for the feed generators,
     * which select raw rows instead of Post objects.
     *
     * @param int[] $ids
     * @return array<int, array<array<string,string>>>
     */
    public static function contextsForPostIds(Database $db, array $ids): array
    {
        if (empty($ids)) {
            return [];
        }
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $map = [];
        $rows = $db->select(
            "SELECT post_id, kind, url
               FROM post_contexts
              WHERE post_id IN ($placeholders)
              ORDER BY post_id, id",
            $ids
        );
        foreach ($rows as $row) {
            $map[(int) $row['post_id']][] = [
                'kind' => (string) $row['kind'],
                'url'  => (string) $row['url'],
            ];
        }
        return $map;
    }

    /**
     * The symbol, verb and mf2 class each context kind is announced with.
     *
     * One table for the page, the feeds and the copies on Mastodon and Bluesky:
     * a reply that says "In reply to" here and nothing at all there is exactly
     * the drift this is meant to prevent.
     */
    private const CONTEXT_LABELS = [
        'repost-of'   => ['♺', 'Reposted', 'u-repost-of'],
        'like-of'     => ['♥', 'Liked', 'u-like-of'],
        'in-reply-to' => ['↩', 'In reply to', 'u-in-reply-to'],
        'bookmark-of' => ['🔖', 'Bookmarked', 'u-bookmark-of'],
    ];

    /**
     * What an RSVP's in-reply-to line says instead of "In reply to", by rsvp
     * value. Characters, not emoji, for the reason CONTEXT_ICONS gives: ✓ ✗ ☆
     * have no emoji presentation, so they arrive in the line's own colour and
     * weight. The class stays u-in-reply-to — an RSVP is a reply to the event,
     * and that is what sends the event its webmention.
     */
    private const RSVP_LABELS = [
        'yes'        => ['✓', 'Going to'],
        'no'         => ['✗', 'Not going to'],
        'maybe'      => ['?', 'Maybe going to'],
        'interested' => ['☆', 'Interested in'],
    ];

    /**
     * Context symbols that are drawn rather than typed, as inline SVG.
     *
     * ♺, ♥ and ↩ are characters: the reader's own font draws them, at the muted
     * colour and weight of the line they sit on. Unicode has no bookmark among
     * them — 🔖 is an emoji, so it arrives as whatever full-colour picture the
     * platform ships, at emoji weight, beside three quiet glyphs. This one is
     * drawn instead: Font Awesome Free 6.7.2's solid bookmark (icons CC BY 4.0),
     * inlined so it inherits `currentColor` and the line's size like the others.
     *
     * Only the HTML rendering uses this. `contextsText()` still takes the symbol
     * from CONTEXT_LABELS, because Mastodon and Bluesky are handed characters,
     * not markup — which is why 🔖 stays in the table above rather than being
     * replaced by it.
     *
     * A feed reader that strips SVG leaves the line reading "Bookmarked
     * example.com", which is the whole meaning: the symbol is `aria-hidden` on
     * the site for the same reason.
     *
     * A feed reader that *keeps* it has no theme.css, and an `<svg>` with no
     * intrinsic size falls back to the SVG default of 100% by 150px — the icon
     * arrives the width of the column, which is what it did until 1.44.1. So the
     * markup carries its own width and height, in `em` rather than pixels: the
     * attributes are the lowest-priority sizing there is, so `.post__context-icon`
     * still wins on the site and the icon still tracks the line it sits on
     * (.78rem on a post page, 1rem in a list) in both places.
     */
    private const CONTEXT_ICONS = [
        'bookmark-of' =>
            '<svg class="post__context-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 384 512"'
            . ' width=".64em" height=".85em" aria-hidden="true" focusable="false">'
            . '<path fill="currentColor" d="M0 48V487.7C0 501.1'
            . ' 10.9 512 24.3 512c5 0 9.9-1.5 14-4.4L192 400 345.7 507.6c4.1 2.9 9 4.4 14 4.4c13.4 0'
            . ' 24.3-10.9 24.3-24.3V48c0-26.5-21.5-48-48-48H48C21.5 0 0 21.5 0 48z"/></svg>',
    ];

    /**
     * Render context lines ("↩ In reply to <a>…</a>") with mf2 u-* classes.
     * Shared by the feed generators and templates.
     *
     * Pass the post's rsvp and its in-reply-to line becomes the answer ("✓ Going
     * to <a>…</a>"), with the value in a `<data class="p-rsvp">` so a parser
     * reads `yes` rather than the words.
     *
     * @param array<array<string,string>> $contexts
     */
    public static function contextsHtml(array $contexts, ?string $rsvp = null): string
    {
        $html = '';
        foreach (self::sortedContexts($contexts, $rsvp) as [$symbol, $verb, $class, $url, $kind, $rsvpValue]) {
            $text = preg_replace('#^https?://(?:www\.)?#i', '', $url);
            if (mb_strlen($text) > 60) {
                $text = mb_substr($text, 0, 57) . '…';
            }
            if ($rsvpValue !== null) {
                $verb = '<data class="p-rsvp" value="' . $rsvpValue . '">' . $verb . '</data>';
            }
            // Host and path apart, for the post page to set the one large and
            // the other small. Inline spans, so without theme.css — a feed
            // reader — they still read as the one address they are.
            $hostLength = strcspn($text, '/?#');
            $host       = substr($text, 0, $hostLength);
            $path       = substr($text, $hostLength);
            $label      = '<span class="post__context-host">' . htmlspecialchars($host, ENT_QUOTES, 'UTF-8') . '</span>';
            if ($path !== '' && $path !== '/') {
                $label .= '<span class="post__context-path">' . htmlspecialchars($path, ENT_QUOTES, 'UTF-8') . '</span>';
            }
            $html .= '<p class="post__context">' . self::symbolHtml($kind, $symbol) . ' ' . $verb
                . ' <a class="' . $class . '" href="' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8')
                . '" rel="nofollow">' . $label . '</a></p>' . "\n";
        }
        return $html;
    }

    /**
     * The same context lines as plain text ("↩ In reply to https://…"), one per
     * line, for the copies that go to Mastodon and Bluesky.
     *
     * The URL is written out in full rather than trimmed the way the page trims
     * it: Mastodon linkifies whatever it finds in the status text, so a
     * shortened URL would arrive as unclickable words.
     *
     * @param array<array<string,string>> $contexts
     */
    public static function contextsText(array $contexts, ?string $rsvp = null): string
    {
        $lines = [];
        foreach (self::sortedContexts($contexts, $rsvp) as [$symbol, $verb, , $url]) {
            $lines[] = $symbol . ' ' . $verb . ' ' . $url;
        }
        return implode("\n", $lines);
    }

    /**
     * Contexts worth rendering, in display order (repost > like > reply >
     * bookmark), each resolved to the symbol, verb, class and URL to show.
     *
     * An rsvp relabels the first in-reply-to only, and is returned beside it so
     * the HTML can mark it up. An RSVP answers one event; a second reply target
     * stays an ordinary reply rather than claiming the same answer twice.
     *
     * @param  array<array<string,string>> $contexts
     * @return array<array{0:string,1:string,2:string,3:string,4:string,5:?string}>
     */
    private static function sortedContexts(array $contexts, ?string $rsvp = null): array
    {
        $rsvp = self::rsvpValue($rsvp);

        usort($contexts, fn($a, $b) =>
            array_search($a['kind'] ?? '', self::CONTEXT_KINDS, true)
            <=> array_search($b['kind'] ?? '', self::CONTEXT_KINDS, true));

        $resolved = [];
        foreach ($contexts as $context) {
            $kind = (string) ($context['kind'] ?? '');
            $url  = trim((string) ($context['url'] ?? ''));
            if ($url === '' || !isset(self::CONTEXT_LABELS[$kind])) {
                continue;
            }
            [$symbol, $verb, $class] = self::CONTEXT_LABELS[$kind];
            $answer = null;
            if ($kind === 'in-reply-to' && $rsvp !== null) {
                [$symbol, $verb] = self::RSVP_LABELS[$rsvp];
                [$answer, $rsvp] = [$rsvp, null];
            }
            $resolved[] = [$symbol, $verb, $class, $url, $kind, $answer];
        }
        return $resolved;
    }

    /**
     * The symbol as it goes on a page: the drawn icon where there is one, the
     * character otherwise. Decorative either way — the verb beside it carries
     * the meaning, so both are hidden from a screen reader.
     */
    private static function symbolHtml(string $kind, string $symbol): string
    {
        return self::CONTEXT_ICONS[$kind] ?? '<span aria-hidden="true">' . $symbol . '</span>';
    }

    // ── Build helpers ─────────────────────────────────────────────────────────

    /**
     * Mark this post as built: store the hash and timestamp.
     */
    public function markBuilt(string $contentHash): void
    {
        $now              = date('Y-m-d H:i:s');
        $this->built_at   = $now;
        $this->content_hash = $contentHash;

        $this->db->update(
            'posts',
            ['built_at' => $now, 'content_hash' => $contentHash],
            'id = :id',
            ['id' => $this->id]
        );
    }

    /**
     * Record that an OG image was generated with the given hash.
     */
    public function markOgBuilt(string $hash): void
    {
        $this->og_image_hash = $hash;

        $this->db->update(
            'posts',
            ['og_image_hash' => $hash],
            'id = :id',
            ['id' => $this->id]
        );
    }

    /**
     * Record that this post was successfully posted to Bluesky.
     * Optionally stores the canonical bsky.app URL and the record key a later
     * edit or delete addresses the record by.
     */
    public function markBluesky(string $url = '', string $rkey = ''): void
    {
        $now              = date('Y-m-d H:i:s');
        $this->bluesky_at = $now;
        $cols = ['bluesky_at' => $now];

        if ($url !== '') {
            $this->bluesky_url = $url;
            $cols['bluesky_url'] = $url;
        }
        if ($rkey !== '') {
            $this->bluesky_rkey = $rkey;
            $cols['bluesky_rkey'] = $rkey;
        }

        $this->db->update('posts', $cols, 'id = :id', ['id' => $this->id]);
    }

    /**
     * Re-read which copies exist, and return whether that has changed.
     *
     * A publish sends its copies after the author has their editor back, so a
     * save made meanwhile holds a post loaded before they were recorded.
     */
    public function reloadCopies(): bool
    {
        $fields = [
            'tooted_at', 'mastodon_url', 'mastodon_status_id',
            'bluesky_at', 'bluesky_url', 'bluesky_rkey',
            'pixelfed_at', 'pixelfed_url', 'pixelfed_status_id',
        ];

        $row = $this->db->selectOne(
            'SELECT ' . implode(', ', $fields) . ' FROM posts WHERE id = :id',
            ['id' => $this->id]
        );
        if (!$row) {
            return false;
        }

        $changed = false;
        foreach ($fields as $field) {
            $changed      = $changed || $this->$field !== $row[$field];
            $this->$field = $row[$field];
        }

        return $changed;
    }

    /**
     * Point this post at different remote copies, from the editor's URL fields.
     *
     * Each field travels with a "_was" twin holding what the form was rendered
     * with, and only a difference between the two counts as an edit. Comparing
     * against the database instead is wrong: publishing redirects back to the
     * editor before syndication has run, so that form shows an empty field, and
     * the next save read it as "unlink" and threw away the link recorded in the
     * meantime. The edit was then never sent, and a delete would have left the
     * copy up.
     *
     * The remote id is re-read from the new URL, so later edits and deletes
     * follow it rather than whichever copy was there before.
     *
     * @param array<string,mixed> $form
     */
    public function relinkCopies(array $form): void
    {
        $networks = [
            'mastodon_url' => ['mastodon_status_id', Helpers::mastodonStatusId(...)],
            'bluesky_url'  => ['bluesky_rkey', Helpers::blueskyRkey(...)],
            'pixelfed_url' => ['pixelfed_status_id', Helpers::pixelfedStatusId(...)],
        ];

        $cols = [];
        foreach ($networks as $field => [$idField, $idFromUrl]) {
            // No twin means a form from before it existed: assume untouched.
            if (!isset($form[$field], $form[$field . '_was'])) {
                continue;
            }

            $url = trim((string) $form[$field]);
            if ($url === trim((string) $form[$field . '_was'])) {
                continue;
            }

            $this->$field   = $cols[$field]   = $url !== '' ? $url : null;
            $this->$idField = $cols[$idField] = $url !== '' ? $idFromUrl($url) : null;
        }

        if ($cols !== []) {
            $this->db->update('posts', $cols, 'id = :id', ['id' => $this->id]);
        }
    }

    /**
     * Record that the Bluesky record was rewritten and nobody has yet checked
     * whether bsky.app is showing the new words.
     *
     * The delay is what makes the answer mean something: the AppView takes a
     * few seconds to index an ordinary write, so asking immediately would call
     * every edit stale. Verification runs from cron — see
     * Syndication::verifyBluesky().
     *
     * Written with gmdate(), not date(): the due-row query compares this against
     * SQLite's datetime('now'), which is UTC whatever the site timezone says.
     */
    public function markBlueskyUnverified(): void
    {
        if ($this->id === null) {
            return;
        }

        $due                     = gmdate('Y-m-d H:i:s', time() + 300);
        $this->bluesky_verify_at = $due;
        $this->db->update('posts', ['bluesky_verify_at' => $due], 'id = :id', ['id' => $this->id]);
    }

    /**
     * Record what the check found: true when bsky.app is showing what the repo
     * holds, false when it is still serving the older record, null when the
     * question could not be answered — which leaves the previous verdict alone
     * rather than clearing a warning on no evidence.
     */
    public function markBlueskyVerified(?bool $visible): void
    {
        if ($this->id === null) {
            return;
        }

        $this->bluesky_verify_at = null;
        $cols = ['bluesky_verify_at' => null];

        if ($visible !== null) {
            $this->bluesky_stale  = $visible ? 0 : 1;
            $cols['bluesky_stale'] = $this->bluesky_stale;
        }

        $this->db->update('posts', $cols, 'id = :id', ['id' => $this->id]);
    }

    /**
     * Record that outgoing webmentions were sent for this post.
     */
    public function markWebmentionsSent(): void
    {
        $now = date('Y-m-d H:i:s');
        $this->webmentions_sent_at = $now;
        $this->db->update('posts', ['webmentions_sent_at' => $now], 'id = :id', ['id' => $this->id]);
    }

    /**
     * Record that this post was successfully tooted to Mastodon.
     * Optionally stores the canonical toot URL and the status id a later edit
     * or delete addresses the toot by.
     */
    public function markTooted(string $url = '', string $statusId = ''): void
    {
        $now             = date('Y-m-d H:i:s');
        $this->tooted_at = $now;
        $cols = ['tooted_at' => $now];

        if ($url !== '') {
            $this->mastodon_url = $url;
            $cols['mastodon_url'] = $url;
        }
        if ($statusId !== '') {
            $this->mastodon_status_id = $statusId;
            $cols['mastodon_status_id'] = $statusId;
        }

        $this->db->update('posts', $cols, 'id = :id', ['id' => $this->id]);
    }

    /**
     * Record that this post was successfully posted to Pixelfed.
     *
     * The Pixelfed copy is addressed by status id exactly as the Mastodon one
     * is — Pixelfed speaks the Mastodon API — so this mirrors markTooted().
     */
    public function markPixelfed(string $url = '', string $statusId = ''): void
    {
        $now                = date('Y-m-d H:i:s');
        $this->pixelfed_at  = $now;
        $cols = ['pixelfed_at' => $now];

        if ($url !== '') {
            $this->pixelfed_url = $url;
            $cols['pixelfed_url'] = $url;
        }
        if ($statusId !== '') {
            $this->pixelfed_status_id = $statusId;
            $cols['pixelfed_status_id'] = $statusId;
        }

        $this->db->update('posts', $cols, 'id = :id', ['id' => $this->id]);
    }

    /**
     * Forget every trace of a syndicated copy, for one network or any subset.
     *
     * Called once the remote copy is gone: the post page links to
     * mastodon_url / bluesky_url / pixelfed_url, so leaving them behind would
     * publish a link to a status that no longer exists. Clearing tooted_at /
     * bluesky_at / pixelfed_at also re-arms first-publish syndication, which is
     * what an unpublish-then-republish should do.
     */
    public function clearSyndication(bool $mastodon = true, bool $bluesky = true, bool $pixelfed = true): void
    {
        if ($this->id === null) {
            return;
        }

        $cols = [];
        if ($mastodon) {
            $this->tooted_at = $this->mastodon_url = $this->mastodon_status_id = null;
            $cols += ['tooted_at' => null, 'mastodon_url' => null, 'mastodon_status_id' => null];
        }
        if ($bluesky) {
            $this->bluesky_at = $this->bluesky_url = $this->bluesky_rkey = null;
            // A copy that is gone cannot be showing the wrong words, so the
            // pending check and the warning go with it.
            $this->bluesky_verify_at = null;
            $this->bluesky_stale     = 0;
            $cols += [
                'bluesky_at'        => null,
                'bluesky_url'       => null,
                'bluesky_rkey'      => null,
                'bluesky_verify_at' => null,
                'bluesky_stale'     => 0,
            ];
        }
        if ($pixelfed) {
            $this->pixelfed_at = $this->pixelfed_url = $this->pixelfed_status_id = null;
            $cols += ['pixelfed_at' => null, 'pixelfed_url' => null, 'pixelfed_status_id' => null];
        }
        if ($cols === []) {
            return;
        }

        $this->db->update('posts', $cols, 'id = :id', ['id' => $this->id]);
    }


    // ── Excerpt resolution ────────────────────────────────────────────────────

    /**
     * Returns the effective excerpt for display:
     *  1. Explicit excerpt (stored, user-entered plain text) — tags stripped.
     *  2. Text before <!--more--> in the post content — Markdown stripped.
     *  3. Auto-generated: first 200 characters of plain-text content with ellipsis.
     *
     * Plain text in every case: escape it to print it, but do not strip tags
     * from it again. A "<video>" in here is words about a tag.
     */
    public function effectiveExcerpt(): ?string
    {
        if ($this->excerpt !== null && $this->excerpt !== '') {
            return strip_tags($this->excerpt);
        }

        $pos = strpos($this->content, '<!--more-->');
        if ($pos !== false) {
            $plain = self::plaintextFromMarkdown(substr($this->content, 0, $pos));
            return $plain !== '' ? $plain : null;
        }

        // Auto-generate from the full content.
        $plain = self::plaintextFromMarkdown($this->content);
        if ($plain === '') {
            return null;
        }
        if (mb_strlen($plain) <= 200) {
            return $plain;
        }
        $truncated = mb_substr($plain, 0, 200);
        $lastSpace = mb_strrpos($truncated, ' ');
        if ($lastSpace !== false) {
            $truncated = mb_substr($truncated, 0, $lastSpace);
        }
        return rtrim($truncated) . '…';
    }

    /**
     * A link definition at the foot of a body: `[label]: url "Optional title"`.
     *
     * Up to three spaces of indent, an optionally angle-bracketed target, and an
     * optional title in quotes or parentheses — CommonMark's shape. A label
     * opening with `^` is a GFM footnote, not a link, and is left alone.
     */
    private const LINK_DEFINITION = '/^\h{0,3}\[(?!\^)([^\]\n]+)\]:\h*<?([^\s<>]+)>?'
        . '(?:\h+(?:"[^"\n]*"|\'[^\'\n]*\'|\([^)\n]*\)))?\h*$/m';

    /**
     * Strip common Markdown syntax and HTML tags, returning normalized plain text.
     *
     * $keepBreaks keeps the body's line structure instead of flattening it to a
     * single line. Only syndication asks for that — see noteText().
     */
    public static function plaintextFromMarkdown(string $md, bool $keepBreaks = false): string
    {
        // Read off the raw source: strip_tags() eats an angle-bracketed target
        // before it could be seen, and a definition can sit anywhere.
        $definitions = self::linkDefinitions($md);

        // A definition line is machinery, not words — the reader follows the
        // [text][label] elsewhere in the body, never this. Left in, it reached
        // og:description, the search index and every syndicated status as a
        // literal "[label]: https://…".
        //
        // Off the raw source, and so before strip_tags(): that eats an
        // angle-bracketed target whole, and what it leaves behind — a bare
        // "[label]:" — no longer looks like a definition to anything.
        $text = self::replace(self::LINK_DEFINITION, '', $md);          // link definitions
        $text = strip_tags($text);
        $text = self::replace('/^#{1,6}\h+/m', '', $text);              // headings
        $text = self::replace('/(\*{1,3}|_{1,3})(.*?)\1/s', '$2', $text); // bold/italic
        $text = self::replace('/~~(.+?)~~/s', '$1', $text);             // strikethrough
        $text = self::replace('/`+[^`]*`+/', '', $text);                // inline code
        $text = self::replace('/!\[[^\]]*\]\([^\)]*\)/', '', $text);    // images
        $text = self::replace('/!\[[^\]]*\]\[[^\]]*\]/', '', $text);    // ref images
        $text = self::replace('/\[([^\]]+)\]\([^\)]*\)/', '$1', $text); // links
        $text = self::replace('/\[([^\]]+)\]\[[^\]]*\]/', '$1', $text); // ref links
        // Shortcut references — `[label]` standing alone, its URL at the foot
        // of the body. Only ones something actually defines: that is what tells
        // a link from an ordinary bracketed aside like "[sic]", and it is the
        // same test CommonMark applies before rendering one as a link at all.
        if ($definitions !== []) {
            $text = preg_replace_callback(
                '/(!?)\[([^\]\[]+)\]/',
                static function (array $m) use ($definitions): string {
                    if (!isset($definitions[self::linkLabel($m[2])])) {
                        return $m[0];
                    }

                    // `![label]` is the picture itself, and goes the way every
                    // other image here goes.
                    return $m[1] === '!' ? '' : $m[2];
                },
                $text
            ) ?? $text;
        }
        $text = self::replace('/^>\h*/m', '', $text);                   // blockquotes
        $text = self::replace('/^[-*_]{3,}\h*$/m', '', $text);         // hr

        // After the Markdown has gone, because an escaped "&#42;" is an
        // asterisk the author wanted read as one.
        $text = Helpers::decodeEntities($text);

        if ($keepBreaks) {
            // Runs of spaces and tabs still collapse, and every line is
            // trimmed, but the newlines themselves stay. Three or more in a
            // row become one blank line — the site renders any run of them as
            // a single paragraph break, so anything more would be a gap the
            // reader never sees here.
            $text = self::replace('/[^\S\n]+/', ' ', $text);
            $text = self::replace('/ *\n */', "\n", $text);
            $text = self::replace('/\n{3,}/', "\n\n", $text);

            return trim($text);
        }

        $text = self::replace('/\s+/', ' ', $text);
        return trim($text);
    }

    /**
     * preg_replace() that leaves the text alone when PCRE gives up on it, as it
     * does on a run of about 1 MB, rather than handing null to the next step.
     */
    private static function replace(string $pattern, string $replacement, string $text): string
    {
        return preg_replace($pattern, $replacement, $text) ?? $text;
    }

    /**
     * The http(s) URLs the links in a Markdown body point at, in the order they
     * appear and without repeats.
     *
     * plaintextFromMarkdown() keeps a link's words and drops its URL, which is
     * right for an excerpt sitting next to the real thing and wrong for a note:
     * a note syndicates as plain text with no permalink beside it, so the URL
     * has nowhere else to be. Syndication puts these on the end.
     *
     * Every form, matched in one pass so document order is preserved:
     * `[text](url)`, a raw `<a href>`, an autolink `<url>` — that one because
     * strip_tags() eats them whole, taking the words with them — and the three
     * reference shapes `[text][label]`, `[text][]` and `[label]`, resolved
     * through the definitions at the foot of the body.
     *
     * Images are skipped: a status that trailed the file it just attached would
     * be noise. So is anything that is not http(s) — a mailto:, a relative
     * path, or a definition target that turns out to be neither.
     *
     * @return string[]
     */
    public static function linkUrls(string $md): array
    {
        $definitions = self::linkDefinitions($md);

        // Ordered alternation, and the order is load-bearing: `[text](url)` and
        // `[text][label]` have to be tried before the bare `[label]` shortcut,
        // or every one of them would match as a shortcut on its opening
        // bracket. The shortcut's lookahead refuses the same three characters
        // from the other side, so a link whose target this does not take —
        // `[local](/a/path)` — yields nothing rather than falling through to
        // the shortcut branch and resolving as a label.
        //
        // Its lookbehind refuses a closing bracket for the sake of `![alt][x]`:
        // the `(?<!!)` on the reference branch stops that matching as a link,
        // which leaves `[x]` sitting there looking exactly like a shortcut, and
        // the picture would have trailed its own file.
        $pattern = '~'
            . '(?<!!)\[[^\]]*\]\(\s*<?(?P<inline>https?://[^\s<>()]+)'
            . '|(?<!!)\[(?P<refText>[^\]]*)\]\[(?P<refLabel>[^\]]*)\]'
            . '|<a\b[^>]*?\bhref\s*=\s*["\'](?P<anchor>https?://[^"\']+)["\']'
            . '|<(?P<auto>https?://[^\s<>]+)>'
            . '|(?<![!\]])\[(?P<shortcut>[^\]\[]+)\](?!\h*[\[(:])'
            . '~i';

        if (!preg_match_all($pattern, $md, $matches, PREG_SET_ORDER | PREG_UNMATCHED_AS_NULL)) {
            return [];
        }

        $urls = [];
        foreach ($matches as $match) {
            // Null tells an alternative that did not match from one that
            // matched empty — `[text][]` names its label with its own words.
            $url = $match['inline'] ?? $match['anchor'] ?? $match['auto'] ?? null;

            if ($url === null) {
                $label = $match['refLabel'] ?? null;
                if ($label !== null) {
                    $label = $label !== '' ? $label : (string) $match['refText'];
                } else {
                    $label = $match['shortcut'];
                }

                $url = $label === null ? null : ($definitions[self::linkLabel($label)] ?? null);
            }

            if ($url === null || preg_match('~^https?://~i', $url) !== 1) {
                continue;
            }

            $urls[] = html_entity_decode($url, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }

        return array_values(array_unique($urls));
    }

    /**
     * The link definitions in a body, keyed by normalised label.
     *
     * First definition wins, as CommonMark says. An unused one contributes
     * nothing on its own — a definition is only a link once something in the
     * body refers to it.
     *
     * @return array<string,string>
     */
    private static function linkDefinitions(string $md): array
    {
        if (!preg_match_all(self::LINK_DEFINITION, $md, $matches, PREG_SET_ORDER)) {
            return [];
        }

        $definitions = [];
        foreach ($matches as $match) {
            $definitions[self::linkLabel($match[1])] ??= $match[2];
        }

        return $definitions;
    }

    /**
     * A reference label as CommonMark compares them: trimmed, inner whitespace
     * collapsed, case folded. `[My Ref]` and `[my   ref]` are the same link.
     */
    private static function linkLabel(string $label): string
    {
        return mb_strtolower(trim((string) preg_replace('/\s+/', ' ', $label)), 'UTF-8');
    }

    // ── Slug helpers ──────────────────────────────────────────────────────────

    /**
     * Derive a slug from the opening words of a post body — used for asides,
     * which have no title to slugify.
     *
     * Returns '' when the body yields nothing usable (a bare like-of, or a
     * photo-only post). Callers treat that as "fall back to the post id".
     * Note this cannot defer to Helpers::slugify() for the empty check: that
     * returns the literal 'untitled' rather than an empty string.
     */
    public static function slugFromContent(string $content, int $words = 5, int $maxChars = 60): string
    {
        $plain = self::plaintextFromMarkdown($content);
        if ($plain === '') {
            return '';
        }

        $opening = implode(' ', array_slice(preg_split('/\s+/', $plain), 0, $words));
        $slug    = Helpers::slugify($opening);
        if ($slug === 'untitled') {
            return '';
        }

        // Cap the length so a body opening with a URL or long compound token
        // doesn't produce an unwieldy slug. Trim back to a hyphen boundary so
        // the last word isn't chopped mid-way.
        if (strlen($slug) > $maxChars) {
            $slug     = substr($slug, 0, $maxChars);
            $lastDash = strrpos($slug, '-');
            if ($lastDash !== false && $lastDash > 0) {
                $slug = substr($slug, 0, $lastDash);
            }
            $slug = trim($slug, '-');
        }

        return $slug;
    }

    /**
     * Slugify $base and make it unique, appending a numeric suffix on collision.
     * Pass the id of the post being saved as $excludeId so it doesn't collide
     * with itself.
     *
     * Digit-only slugs get a "-post" suffix: asides created before slugs were
     * derived from content use the bare post id, and a new post must not land
     * on one of those legacy URLs.
     */
    public static function resolveUniqueSlug(Database $db, string $base, ?int $excludeId = null): string
    {
        // Check before slugifying: Helpers::slugify() renders empty input as the
        // literal 'untitled', which admin validation rejects as a slug.
        $base = trim($base) === '' ? 'post' : Helpers::slugify($base);

        // A legacy aside keeps its own numeric slug when re-saved — applying the
        // digit guard here would rewrite "234" to "234-post" and break a live URL.
        if ($excludeId !== null) {
            $current = $db->selectOne("SELECT slug FROM posts WHERE id = :id", ['id' => $excludeId]);
            if ($current && $current['slug'] === $base) {
                return $base;
            }
        }

        if (ctype_digit($base)) {
            $base .= '-post';
        }

        $candidate = $base;
        $suffix    = 2;
        while (true) {
            $existing = self::findBySlug($db, $candidate);
            if ($existing === null || $existing->id === $excludeId) {
                return $candidate;
            }
            $candidate = $base . '-' . $suffix++;
        }
    }

    // ── URL helpers ───────────────────────────────────────────────────────────

    /**
     * Returns the date + slug path segment used in public URLs and file paths.
     * e.g. "2026/03/01/my-post-slug"  (no leading or trailing slash)
     */
    public static function datePath(string $published_at, string $slug, string $tz = ''): string
    {
        if ($tz !== '') {
            $dt = new \DateTime($published_at, new \DateTimeZone('UTC'));
            $dt->setTimezone(new \DateTimeZone($tz));
            return $dt->format('Y/m/d') . '/' . $slug;
        }
        $ts = strtotime($published_at);
        if ($ts === false) {
            throw new \InvalidArgumentException("Invalid published_at date: {$published_at}");
        }
        return date('Y/m/d', $ts) . '/' . $slug;
    }

    /**
     * Record an address this post has moved away from, so the old URL can still
     * be redirected and its webmentions still found.
     *
     * $oldPath is a Post::datePath() output — "2026/06/30/783", no surrounding
     * slashes. Pass null (or the path the post still occupies) and this is a
     * no-op, so callers can hand over a snapshot without testing it first.
     *
     * Two orderings matter here:
     *
     *  - The row for the post's *new* address is deleted first. A post moved
     *    back onto an address it once had would otherwise redirect to itself,
     *    which nginx answers as a loop.
     *  - The insert ignores a conflict on path, so an address two posts have
     *    each occupied belongs to whoever vacated it first and is not silently
     *    stolen by the second. Whichever way that is resolved it must be
     *    deterministic: the alternative is a 301 that changes destination
     *    depending on save order.
     */
    public function recordLegacyPath(?string $oldPath, string $tz = ''): void
    {
        if ($oldPath === null || $oldPath === '' || $this->id === null) {
            return;
        }

        $current = $this->published_at !== null
            ? self::datePath($this->published_at, $this->slug, $tz)
            : null;

        if ($current === $oldPath) {
            return;
        }

        if ($current !== null) {
            $this->db->delete('post_legacy_urls', 'path = :path', ['path' => $current]);
        }

        // exec() rather than insert(): the helper builds a plain INSERT, and
        // the OR IGNORE is the whole point — see the docblock.
        $this->db->exec(
            "INSERT OR IGNORE INTO post_legacy_urls (post_id, path) VALUES (:post_id, :path)",
            ['post_id' => $this->id, 'path' => $oldPath]
        );
    }

    /**
     * Every address this post used to be reachable at, oldest first.
     *
     * Returned as datePath segments with no surrounding slashes, matching what
     * recordLegacyPath() stores — the caller decides whether it wants a URL or
     * a redirect rule out of them.
     */
    public static function legacyPaths(Database $db, int $postId): array
    {
        $rows = $db->select(
            "SELECT path FROM post_legacy_urls WHERE post_id = :id ORDER BY id",
            ['id' => $postId]
        );

        return array_map(static fn(array $row): string => (string) $row['path'], $rows);
    }

    /**
     * The path segment that addresses this post, with no leading or trailing
     * slash — the date-based permalink once there is a publish date, otherwise
     * the bare slug.
     *
     * Use this for anything a client will send back to identify the post (the
     * Micropub Location header, for instance). Both forms resolve to the same
     * post, because slugs are unique and lookups match on the final segment, so
     * a draft addressed by slug keeps working after it gains a date.
     *
     * Not the same as a *public* URL: an unpublished post has no page on disk,
     * so the returned path 404s for visitors until the post is published.
     */
    public function addressablePath(string $tz = ''): string
    {
        return $this->published_at !== null
            ? self::datePath($this->published_at, $this->slug, $tz)
            : $this->slug;
    }

    // ── Adjacent post navigation ──────────────────────────────────────────────

    /**
     * The nearest published post older than this one (for "← Previous" links).
     */
    public static function findPrev(Database $db, self $post): ?self
    {
        if ($post->published_at === null) {
            return null;
        }
        $row = $db->selectOne(
            "SELECT * FROM posts
              WHERE status = 'published'
                AND deleted_at IS NULL
                AND published_at < :pub
              ORDER BY published_at DESC
              LIMIT 1",
            ['pub' => $post->published_at]
        );
        if (!$row) {
            return null;
        }
        // Not hydrated: the prev/next links in templates/post.php read only
        // title, slug, published_at and post_kind. Loading categories, tags,
        // photos and contexts cost four extra queries per call, twice per post,
        // for data nothing rendered.
        return self::fromRow($db, $row);
    }

    /**
     * The nearest published post newer than this one (for "Next →" links).
     */
    public static function findNext(Database $db, self $post): ?self
    {
        if ($post->published_at === null) {
            return null;
        }
        $row = $db->selectOne(
            "SELECT * FROM posts
              WHERE status = 'published'
                AND deleted_at IS NULL
                AND published_at > :pub
              ORDER BY published_at ASC
              LIMIT 1",
            ['pub' => $post->published_at]
        );
        if (!$row) {
            return null;
        }
        // Not hydrated — see findPrev().
        return self::fromRow($db, $row);
    }

    // ── Scheduled post promotion ──────────────────────────────────────────────

    /**
     * Flip any due scheduled posts to 'published'.
     * Returns the IDs of promoted posts (for the caller to rebuild).
     *
     * @return int[]
     */
    public static function promoteScheduled(Database $db): array
    {
        // Select and update in one immediate transaction. Apart it was a race:
        // the cron runner and a web request arriving together both read the
        // same due rows, both returned those ids, and the caller syndicates
        // whatever it is handed — so the post went out to Mastodon, Bluesky and
        // Pixelfed twice. The window is small and the consequence is public,
        // which is the worst combination to leave to luck.
        //
        // The UPDATE repeats the status predicate so it can only ever move rows
        // that are still scheduled, and the returned ids are filtered to what
        // was actually changed. Belt and braces: with BEGIN IMMEDIATE the
        // second caller cannot see the row as scheduled at all, but that keeps
        // this correct even if someone later loosens the transaction.
        return $db->transaction(static function () use ($db): array {
            $due = $db->select(
                "SELECT id FROM posts
                  WHERE status = 'scheduled'
                    AND deleted_at IS NULL
                    AND published_at <= datetime('now')"
            );

            if (empty($due)) {
                return [];
            }

            $ids          = array_map('intval', array_column($due, 'id'));
            $placeholders = implode(',', array_fill(0, count($ids), '?'));

            $db->exec(
                "UPDATE posts
                    SET status = 'published', updated_at = ?
                  WHERE id IN ($placeholders)
                    AND status = 'scheduled'",
                array_merge([date('Y-m-d H:i:s')], $ids)
            );

            // Every id, not just the rows the UPDATE reported changing. Holding
            // the write lock across both statements means the two always agree,
            // but if they ever did not, the safe direction is to hand the caller
            // too many ids rather than too few: a redundant id rebuilds a post
            // that was already correct, while a missing one leaves a published
            // post unbuilt and invisible to the next promotion query.
            return $ids;
        });
    }

    // ── Private ───────────────────────────────────────────────────────────────

    private static function fromRow(Database $db, array $row): self
    {
        $post               = new self($db);
        // findPrev()/findNext() return objects straight from fromRow() without
        // hydrating terms — flag it so a caller that renders this object as a
        // page in its own right (not just for its title/slug) can catch that.
        $post->termsHydrated = false;
        $post->id           = (int) $row['id'];
        $post->title        = $row['title'];
        $post->slug         = $row['slug'];
        $post->content      = $row['content'];
        $post->excerpt      = $row['excerpt'] ?? null;
        $post->status       = $row['status'];
        $post->published_at = $row['published_at'] ?? null;
        $post->created_at   = $row['created_at'] ?? '';
        $post->updated_at   = $row['updated_at'] ?? '';
        $post->built_at     = $row['built_at'] ?? null;
        $post->content_hash = $row['content_hash'] ?? null;
        $post->tooted_at          = $row['tooted_at']    ?? null;
        $post->mastodon_url       = $row['mastodon_url'] ?? null;
        $post->mastodon_status_id = $row['mastodon_status_id'] ?? null;
        $post->mastodon_skip = (int) ($row['mastodon_skip'] ?? 0);
        $post->bluesky_at    = $row['bluesky_at']   ?? null;
        $post->bluesky_url   = $row['bluesky_url']  ?? null;
        $post->bluesky_rkey  = $row['bluesky_rkey'] ?? null;
        $post->bluesky_skip  = (int) ($row['bluesky_skip']  ?? 0);
        $post->bluesky_verify_at = $row['bluesky_verify_at'] ?? null;
        $post->bluesky_stale = (int) ($row['bluesky_stale'] ?? 0);
        $post->pixelfed_at        = $row['pixelfed_at']        ?? null;
        $post->pixelfed_url       = $row['pixelfed_url']       ?? null;
        $post->pixelfed_status_id = $row['pixelfed_status_id'] ?? null;
        $post->pixelfed_skip      = (int) ($row['pixelfed_skip'] ?? 0);
        $post->newsletter_skip    = (int) ($row['newsletter_skip'] ?? 0);
        $post->newsletter_at      = $row['newsletter_at'] ?? null;
        $post->og_image_hash       = $row['og_image_hash']       ?? null;
        $post->webmentions_sent_at = $row['webmentions_sent_at'] ?? null;
        $post->post_kind           = $row['post_kind']           ?? 'standard';
        $post->deleted_at          = $row['deleted_at']          ?? null;
        $post->featured_image_url  = $row['featured_image_url']  ?? null;
        $post->featured_image_alt  = (string) ($row['featured_image_alt'] ?? '');
        $post->rsvp                = self::rsvpValue($row['rsvp'] ?? null);

        return $post;
    }

    public function isAside(): bool
    {
        return $this->post_kind === 'aside';
    }

    public function isPhoto(): bool
    {
        return $this->post_kind === 'photo';
    }

    /**
     * Body-first kinds: asides and photo posts. These render their full content
     * on list cards instead of an excerpt, omit the h1 on their permalink, and
     * syndicate as native notes (no title, no link back).
     */
    public function isNote(): bool
    {
        return self::isNoteKind($this->post_kind);
    }

    /**
     * isNote() for callers holding a raw `post_kind` value rather than a Post —
     * the feed generators select rows directly for speed. Keeping the definition
     * here means adding a kind can't silently miss one of them.
     */
    public static function isNoteKind(?string $kind): bool
    {
        return in_array($kind ?? 'standard', ['aside', 'photo'], true);
    }

    /**
     * The step a title is set at, by length: `xl`, `l`, `m` or `s`.
     *
     * An article's title is the poster on its own page, and a
     * size that suits "Valley" puts a 90-character title on five lines. CSS
     * cannot measure text, so the build stamps the step as `data-title-size`
     * and theme.css sizes each one. Characters rather than words, because the
     * width a title takes is what is being chosen for.
     *
     * The cut points came from the 121 titled posts on the site in December
     * 2026: median 25 characters, 90th percentile 44, longest 90. So `l` is the
     * common case, `m` a sentence, and `s` the long tail; `xl` is for a word or
     * two, where the poster treatment is the point.
     */
    public function titleSize(): string
    {
        return self::titleSizeFor($this->title);
    }

    /** titleSize() for a title that is not a post's: a static page's header. */
    public static function titleSizeFor(string $title): string
    {
        $length = mb_strlen(trim($title));

        return match (true) {
            $length <= 12 => 'xl',
            $length <= 28 => 'l',
            $length <= 50 => 'm',
            default       => 's',
        };
    }

    /**
     * Whether a note's body is short enough to set as a pull quote on its own
     * page: `short` at about a sentence (160 characters of text), '' otherwise.
     *
     * A note has no title, so on its permalink the words are the headline. A
     * one-liner can take that literally; two paragraphs set the same size would
     * read as shouting. Static, and fed the rendered HTML, because the page
     * builds from `$html` and the text is what is measured, not the Markdown.
     */
    public static function noteSize(string $html): string
    {
        $text = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?? '');

        return $text !== '' && mb_strlen($text) <= 160 ? 'short' : '';
    }

    /**
     * The plain-text words of a note, for syndication and the search index.
     *
     * A photo post written in the admin keeps its words in the excerpt — the
     * content holds only the picture, and plaintextFromMarkdown() strips
     * images, so reading the body would yield an empty string and syndicate a
     * blank status.
     *
     * Micropub has no caption property: a client sends the words as `content`
     * and the picture as `photo`, so a photo post created that way has an empty
     * excerpt and its words in the body. Falling back to the body picks those
     * up, and still returns '' for an admin photo post whose body is nothing
     * but the image.
     *
     * $keepBreaks keeps the paragraph and line breaks the author typed.
     * Syndication passes true: a note goes out as its *whole* body, so
     * flattening it hands Mastodon and Bluesky one unbroken wall of text where
     * the site shows several paragraphs. The search index leaves it false —
     * that JSON is matched against, never read.
     *
     * A photo caption is stored as plain text and so keeps its breaks either
     * way; only trailing whitespace is taken off it.
     */
    public function noteText(bool $keepBreaks = false): string
    {
        $caption = $this->photoCaption();
        if ($caption !== '') {
            return $caption;
        }

        return trim(self::plaintextFromMarkdown($this->content, $keepBreaks));
    }

    /**
     * Whether the body has a `<video>` or `<audio>` element written into it,
     * as a Micropub client puts one where it was dropped in the writing. Read
     * off the source, so one shown in a code block counts too, which costs
     * no more than a link home.
     */
    public function bodyHasMedia(): bool
    {
        return preg_match('/<(?:video|audio)\b/i', $this->content) === 1;
    }

    /**
     * The URLs the links in a note point at — see Post::linkUrls().
     *
     * Read from whichever of the caption and the body noteText() read, so the
     * links a status trails are the links in the words it carries.
     *
     * @return string[]
     */
    public function noteLinks(): array
    {
        $caption = $this->photoCaption();

        return self::linkUrls($caption !== '' ? $caption : $this->content);
    }

    /**
     * A photo post's stored caption, trimmed; '' for any other kind, and for a
     * photo post that has none. The one place the caption-or-body rule lives.
     */
    private function photoCaption(): string
    {
        return $this->isPhoto() ? trim((string) $this->excerpt) : '';
    }

    /**
     * A photo post's caption as an HTML paragraph, for appending to feed content
     * and the permalink body. Empty string for any other kind, or no excerpt.
     *
     * Takes raw values rather than a Post because the feed generators select
     * rows directly.
     */
    public static function photoCaptionHtml(?string $kind, ?string $excerpt, string $class = ''): string
    {
        if ($kind !== 'photo') {
            return '';
        }
        $text = trim((string) $excerpt);
        if ($text === '') {
            return '';
        }

        return '<p' . ($class !== '' ? ' class="' . htmlspecialchars($class, ENT_QUOTES, 'UTF-8') . '"' : '') . '>'
            . htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
            . '</p>';
    }

    /**
     * Batch-load categories and tags for an array of Post objects.
     * Executes exactly 2 queries regardless of how many posts are passed.
     *
     * @param self[] $posts
     */
    private static function hydrateManyTerms(Database $db, array $posts): void
    {
        if (empty($posts)) {
            return;
        }

        $ids          = array_map(fn($p) => $p->id, $posts);
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $byId         = [];
        foreach ($posts as $post) {
            $byId[$post->id] = $post;
            $post->categories = [];
            $post->tags       = [];
        }

        $catRows = $db->select(
            "SELECT pc.post_id, c.id, c.name, c.slug, c.description
               FROM categories c
               JOIN post_categories pc ON pc.category_id = c.id
              WHERE pc.post_id IN ($placeholders)
              ORDER BY c.name",
            $ids
        );
        foreach ($catRows as $row) {
            $pid = (int) $row['post_id'];
            if (isset($byId[$pid])) {
                $byId[$pid]->categories[] = [
                    'id'          => $row['id'],
                    'name'        => $row['name'],
                    'slug'        => $row['slug'],
                    'description' => $row['description'],
                ];
            }
        }

        $tagRows = $db->select(
            "SELECT pt.post_id, t.id, t.name, t.slug
               FROM tags t
               JOIN post_tags pt ON pt.tag_id = t.id
              WHERE pt.post_id IN ($placeholders)
              ORDER BY t.name",
            $ids
        );
        foreach ($tagRows as $row) {
            $pid = (int) $row['post_id'];
            if (isset($byId[$pid])) {
                $byId[$pid]->tags[] = [
                    'id'   => $row['id'],
                    'name' => $row['name'],
                    'slug' => $row['slug'],
                ];
            }
        }

        // Photos ride along with terms so every finder hydrates them too.
        foreach ($posts as $post) {
            $post->photos = [];
        }
        $photoRows = $db->select(
            "SELECT post_id, id, url, alt, sort_order, media_id
               FROM post_photos
              WHERE post_id IN ($placeholders)
              ORDER BY post_id, sort_order, id",
            $ids
        );
        foreach ($photoRows as $row) {
            $pid = (int) $row['post_id'];
            if (isset($byId[$pid])) {
                $byId[$pid]->photos[] = [
                    'id'         => (int) $row['id'],
                    'url'        => (string) $row['url'],
                    'alt'        => (string) ($row['alt'] ?? ''),
                    'sort_order' => (int) $row['sort_order'],
                    'media_id'   => $row['media_id'] !== null ? (int) $row['media_id'] : null,
                ];
            }
        }

        // Video and audio ride along as well, for the same reason.
        foreach ($posts as $post) {
            $post->media = [];
        }
        $mediaRows = $db->select(
            "SELECT post_id, id, kind, url, sort_order, media_id
               FROM post_media
              WHERE post_id IN ($placeholders)
              ORDER BY post_id, sort_order, id",
            $ids
        );
        foreach ($mediaRows as $row) {
            $pid = (int) $row['post_id'];
            if (isset($byId[$pid])) {
                $byId[$pid]->media[] = [
                    'id'         => (int) $row['id'],
                    'kind'       => (string) $row['kind'],
                    'url'        => (string) $row['url'],
                    'sort_order' => (int) $row['sort_order'],
                    'media_id'   => $row['media_id'] !== null ? (int) $row['media_id'] : null,
                ];
            }
        }

        // Contexts ride along too (reply/like/repost/bookmark targets).
        foreach ($posts as $post) {
            $post->contexts = [];
        }
        $contextRows = $db->select(
            "SELECT post_id, kind, url
               FROM post_contexts
              WHERE post_id IN ($placeholders)
              ORDER BY post_id, id",
            $ids
        );
        foreach ($contextRows as $row) {
            $pid = (int) $row['post_id'];
            if (isset($byId[$pid])) {
                $byId[$pid]->contexts[] = [
                    'kind' => (string) $row['kind'],
                    'url'  => (string) $row['url'],
                ];
            }
        }

        foreach ($posts as $post) {
            $post->termsHydrated = true;
        }
    }

    /**
     * Load categories/tags/photos/contexts for $post if it isn't already
     * hydrated — e.g. an object returned by findPrev()/findNext(), which skip
     * hydration since their usual purpose (nav-link title/slug) doesn't need
     * it. Anything that renders $post as a page in its own right must call
     * this first, since photos/categories/tags/contexts feed the template.
     */
    public static function ensureHydrated(Database $db, self $post): void
    {
        if (!$post->termsHydrated) {
            self::hydrateManyTerms($db, [$post]);
        }
    }
}
