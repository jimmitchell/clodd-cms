<?php

declare(strict_types=1);

namespace CMS\Tests;

use CMS\Bluesky;
use CMS\Database;
use CMS\Mastodon;
use CMS\Pixelfed;
use CMS\Post;
use CMS\Syndication;
use CMS\SyndicationText;

/**
 * What actually reaches Mastodon and Bluesky when a post is published.
 *
 * A syndication bug is invisible locally — the copy is only wrong on somebody
 * else's server — so the two pieces that decide what gets sent are pinned here:
 * the words a note contributes, and the form encoding of the status POST.
 */
final class SyndicationTest extends TempSiteTestCase
{
    private function photoPost(string $content, ?string $excerpt): Post
    {
        $post            = new Post($this->db);
        $post->post_kind = 'photo';
        $post->content   = $content;
        $post->excerpt   = $excerpt;

        return $post;
    }

    // ── noteText ──────────────────────────────────────────────────────────────

    /**
     * Micropub has no caption property: a client sends the words as `content`
     * and the picture as `photo`. Reading only the excerpt syndicated those
     * posts as a bare photo with the caption dropped.
     */
    public function testPhotoPostFromMicropubSyndicatesItsBodyText(): void
    {
        $post = $this->photoPost('Sunset over the marina, warm enough to sit outside.', null);

        $this->assertSame('Sunset over the marina, warm enough to sit outside.', $post->noteText());
    }

    public function testPhotoPostFromTheAdminSyndicatesItsCaption(): void
    {
        $post = $this->photoPost('![A flower](/content/media/2026/08/flower.jpg)', 'A pretty flower post.');

        $this->assertSame('A pretty flower post.', $post->noteText());
    }

    /**
     * An admin photo post is a picture and nothing else, in Markdown or as raw
     * HTML. With no caption there are no words to send, and the callers skip
     * rather than publish a blank status.
     */
    public function testPhotoPostWithOnlyAPictureHasNoText(): void
    {
        $markdown = $this->photoPost('![](/content/media/2026/08/flower.jpg)', null);
        $html     = $this->photoPost('<img src="/content/media/2026/08/flower.jpg" alt="A flower">', '');

        $this->assertSame('', $markdown->noteText());
        $this->assertSame('', $html->noteText());
    }

    /**
     * The WordPress import left entities in its bodies. Every consumer of this
     * text escapes it or sends it as plain text, so one left in was read as a
     * literal "&#8217;" — on the prev/next links, in og:description, and in
     * anything syndicated.
     */
    public function testPlaintextDecodesEntitiesAfterTheMarkdownHasGone(): void
    {
        $this->assertSame('It’s been a while… “ok”', Post::plaintextFromMarkdown('It&#8217;s been *a while*&#8230; &ldquo;ok&rdquo;'));
        $this->assertSame('5 * 3 * 2, and the <video> tag', Post::plaintextFromMarkdown('5 &#42; 3 &#42; 2, and the &lt;video&gt; tag'));
        $this->assertSame('', Post::plaintextFromMarkdown('&nbsp;'));
    }

    public function testAnExcerptKeepsATagItIsTalkingAbout(): void
    {
        $post          = new Post($this->db);
        $post->title   = 'Video';
        $post->content = 'Use the &lt;video&gt; tag, it&#8217;s easy.';

        $this->assertSame('Use the <video> tag, it’s easy.', $post->effectiveExcerpt());
    }

    public function testAsideSyndicatesItsBodyText(): void
    {
        $post            = new Post($this->db);
        $post->post_kind = 'aside';
        $post->content   = 'Reading **the docs** again, for [the third time](https://example.com/).';
        $post->excerpt   = 'ignored';

        $this->assertSame('Reading the docs again, for the third time.', $post->noteText());
    }

    /**
     * A note goes out as its whole body, so the paragraphs the author typed have
     * to reach the network. Every newline used to collapse into a space, which
     * sent one wall of text where the site shows several paragraphs.
     */
    public function testAsideKeepsItsParagraphBreaks(): void
    {
        $post            = new Post($this->db);
        $post->post_kind = 'aside';
        $post->content   = "First line.\nSecond line.\n\nA new paragraph.";

        $this->assertSame(
            "First line.\nSecond line.\n\nA new paragraph.",
            $post->noteText(true)
        );
    }

    /**
     * Spaces and tabs still collapse, trailing whitespace still goes, and a run
     * of blank lines is the one paragraph break the site renders it as — a
     * status should not carry a gap no reader of the post would see.
     */
    public function testKeepingBreaksStillNormalisesTheRestOfTheWhitespace(): void
    {
        $post            = new Post($this->db);
        $post->post_kind = 'aside';
        $post->content   = "Spaced   out.   \n\n\n\n  Way down here.\t\tAfter a tab.";

        $this->assertSame(
            "Spaced out.\n\nWay down here. After a tab.",
            $post->noteText(true)
        );
    }

    /**
     * The search index is matched against, never read, and its entries render
     * as one-line result cards — so it keeps the flattened text it always had.
     */
    public function testTheDefaultStillFlattensForTheSearchIndex(): void
    {
        $post            = new Post($this->db);
        $post->post_kind = 'aside';
        $post->content   = "First line.\n\nA new paragraph.";

        $this->assertSame('First line. A new paragraph.', $post->noteText());
    }

    // ── Link trailer ──────────────────────────────────────────────────────────

    /**
     * Flattening a body keeps a link's words and drops the address they point
     * at. A note has no permalink beside it to fall back on, so a note that
     * existed to point somewhere syndicated as a sentence about nothing.
     *
     * Three forms, in document order and without repeats. An image is not a
     * link the reader can follow, and a status trailing the file it just
     * attached would be noise.
     */
    public function testLinkUrlsFindsEveryFormOfLinkInOrder(): void
    {
        $md = "Read [this piece](https://example.com/a \"A title\") and "
            . '<a href="https://example.com/b">that one</a>.' . "\n\n"
            . 'Then <https://example.com/c>, plus ![a picture](https://example.com/img.jpg) '
            . 'and [the first again](https://example.com/a).';

        $this->assertSame(
            ['https://example.com/a', 'https://example.com/b', 'https://example.com/c'],
            Post::linkUrls($md)
        );
    }

    /**
     * The three reference shapes, resolved through the definitions at the foot
     * of the body. Before this they yielded nothing and the definition line
     * itself survived flattening, so a note pointing somewhere by reference
     * reached the timeline as a literal "[label]: https://…".
     */
    public function testLinkUrlsResolvesEveryReferenceShape(): void
    {
        $md = "Full [this piece][piece], collapsed [Piece][], shortcut [followup].\n\n"
            . '[piece]: https://example.org/piece "A title"' . "\n"
            . '[followup]: <https://example.org/followup>' . "\n";

        $this->assertSame(
            ['https://example.org/piece', 'https://example.org/followup'],
            Post::linkUrls($md)
        );
    }

    /**
     * A label is only a link once something defines it — the same test
     * CommonMark applies. That is what keeps an ordinary bracketed aside from
     * being read as one, and what makes an unused definition contribute
     * nothing.
     */
    public function testAnUndefinedLabelIsNotALink(): void
    {
        $md = "Nothing to see: [sic], [a][b].\n\n[unused]: https://example.org/never\n";

        $this->assertSame([], Post::linkUrls($md));
        $this->assertSame('Nothing to see: [sic], a.', Post::plaintextFromMarkdown($md));
    }

    /** Labels compare trimmed, whitespace-collapsed and case-folded. */
    public function testAReferenceLabelIsMatchedLoosely(): void
    {
        $md = "[one][A] and [My  Ref][]\n\n[a]: https://example.org/one\n[my ref]: https://example.org/two\n";

        $this->assertSame(['https://example.org/one', 'https://example.org/two'], Post::linkUrls($md));
    }

    /**
     * A reference image is the picture itself, like any other. The guard that
     * keeps `![alt][x]` off the list leaves `[x]` sitting there looking exactly
     * like a shortcut, so the status trailed the file it had just attached.
     */
    public function testAReferenceImageIsNotALink(): void
    {
        $md = "Look: ![a flower][flower], and again ![flower].\n\n[flower]: https://example.org/flower.jpg\n";

        $this->assertSame([], Post::linkUrls($md));
        $this->assertSame('Look: , and again .', Post::plaintextFromMarkdown($md));
    }

    /** A `[^1]` label is a GFM footnote, not a link, and is left alone. */
    public function testAFootnoteDefinitionIsNotALinkDefinition(): void
    {
        $md = "Style[^1] matters.\n\n[^1]: Just a note.\n";

        $this->assertSame([], Post::linkUrls($md));
        $this->assertStringContainsString('[^1]', Post::plaintextFromMarkdown($md));
    }

    /**
     * A definition line is machinery, not words. Left in, it reached
     * og:description, the search index and every syndicated status verbatim.
     */
    public function testDefinitionLinesLeaveNothingBehindWhenFlattened(): void
    {
        $md = "The words.\n\n[piece]: https://example.org/piece \"A title\"\n"
            . '[followup]: <https://example.org/followup>' . "\n";

        $this->assertSame('The words.', Post::plaintextFromMarkdown($md, true));
    }

    /** Only what a reader can follow: no mailto:, no javascript:, no relative path. */
    public function testLinkUrlsTakesOnlyHttpUrls(): void
    {
        $md = '[mail](mailto:jim@example.com), [script](javascript:alert(1)), '
            . "[local](/2026/08/a-post/), [rel][r], [real](https://example.com/x).\n\n"
            . "[r]: /2026/08/another/\n";

        $this->assertSame(['https://example.com/x'], Post::linkUrls($md));
    }

    /**
     * noteLinks() reads whichever of the caption and the body noteText() read,
     * so the links a status trails are the links in the words it carries.
     */
    public function testAPhotoPostTrailsTheLinksInItsCaption(): void
    {
        $post = $this->photoPost(
            '![A flower](/content/media/2026/08/flower.jpg)',
            'Shot with [this lens](https://example.com/lens).'
        );

        $this->assertSame(['https://example.com/lens'], $post->noteLinks());
    }

    // ── Mastodon status body ──────────────────────────────────────────────────

    /**
     * Rails reads media_ids[0]=… as a hash, and `permit(media_ids: [])` then
     * drops it — the pictures never made it onto the status, and a photo post
     * with its words in the body was rejected outright as an empty status.
     */
    public function testStatusBodyRepeatsMediaIdsAsAnArray(): void
    {
        $statusBody = new \ReflectionMethod(Mastodon::class, 'statusBody');

        $body = $statusBody->invoke(null, 'A caption', ['111', '222']);

        parse_str($body, $parsed);
        $this->assertSame(['111', '222'], $parsed['media_ids']);
        $this->assertSame('A caption', $parsed['status']);
        $this->assertSame('public', $parsed['visibility']);
        $this->assertStringNotContainsString('media_ids%5B0%5D', $body);
    }

    public function testStatusBodyWithoutMediaIsUnchanged(): void
    {
        $statusBody = new \ReflectionMethod(Mastodon::class, 'statusBody');

        $body = $statusBody->invoke(null, 'Just words', []);

        parse_str($body, $parsed);
        $this->assertSame(['status' => 'Just words', 'visibility' => 'public'], $parsed);
    }

    /**
     * The edit endpoint cannot change a status's visibility and does not accept
     * the parameter; sending it anyway risks a 422 on every edit.
     */
    public function testEditBodyOmitsVisibility(): void
    {
        $statusBody = new \ReflectionMethod(Mastodon::class, 'statusBody');

        $body = $statusBody->invoke(null, 'Fixed a typo', ['111'], false);

        parse_str($body, $parsed);
        $this->assertSame('Fixed a typo', $parsed['status']);
        $this->assertSame(['111'], $parsed['media_ids']);
        $this->assertArrayNotHasKey('visibility', $parsed);
    }

    // ── Rewriting a Bluesky record ────────────────────────────────────────────

    /**
     * putRecord is a write to the user's repo whichever way it goes, so a save
     * that didn't touch the syndicated words must not send one.
     */
    public function testAnUnchangedBlueskyRecordIsRecognised(): void
    {
        $sameRecord = new \ReflectionMethod(Bluesky::class, 'sameRecord');

        $current = [
            '$type'     => 'app.bsky.feed.post',
            'text'      => 'A note',
            'createdAt' => '2026-08-01T10:00:00Z',
            // The Bluesky app tags records with a language of its own accord.
            'langs'     => ['en'],
        ];
        $updated = [
            '$type'     => 'app.bsky.feed.post',
            'text'      => 'A note',
            'createdAt' => '2026-08-01T10:00:00Z',
        ];

        $this->assertTrue($sameRecord->invoke(null, $current, $updated));
    }

    public function testAChangedBlueskyRecordIsRecognised(): void
    {
        $sameRecord = new \ReflectionMethod(Bluesky::class, 'sameRecord');

        $current = ['text' => 'A note', 'createdAt' => '2026-08-01T10:00:00Z'];

        $this->assertFalse($sameRecord->invoke(
            null,
            $current,
            ['text' => 'A note, corrected', 'createdAt' => '2026-08-01T10:00:00Z']
        ));
        // A picture added to the post is a change even when the words are not.
        $this->assertFalse($sameRecord->invoke(
            null,
            $current,
            ['text' => 'A note', 'createdAt' => '2026-08-01T10:00:00Z', 'embed' => ['images' => []]]
        ));
    }

    // ── Alt text on a reused embed ────────────────────────────────────────────

    /** Worked out with Python's base64 and hashlib, so the encoder is not checked against itself. */
    public function testABlobCidIsTheOneAPdsWouldGive(): void
    {
        $blobCid = new \ReflectionMethod(Bluesky::class, 'blobCid');

        $this->assertSame(
            'bafkreifzjut3te2nhyekklss27nh3k72ysco7y32koao5eei66wof36n5e',
            $blobCid->invoke(null, 'hello world')
        );
    }

    public function testAnAltTextEditReachesTheReusedEmbed(): void
    {
        [$embed, $images] = $this->embedOf(['one' => 'A peir', 'two' => 'A dog']);
        $images[0]['alt'] = 'A pier';

        $updated = $this->withCurrentAlt($embed, $images);

        $this->assertSame(['A pier', 'A dog'], array_column($updated['images'], 'alt'));

        // Only the words may move: bsky.app drops an edit that changes the rest.
        $embed['images'][0]['alt'] = 'A pier';
        $this->assertSame($embed, $updated);
    }

    /** The old blobs stay in their old order, so the words have to find them. */
    public function testAltTextFollowsThePictureNotThePosition(): void
    {
        [$embed, $images] = $this->embedOf(['one' => 'A pier', 'two' => 'A dog']);
        $images[1]['alt'] = 'A black dog';

        $updated = $this->withCurrentAlt($embed, array_reverse($images));

        $this->assertSame(['A pier', 'A black dog'], array_column($updated['images'], 'alt'));
    }

    /** The embed still holds the old picture, so the new one's words are wrong for it. */
    public function testASwappedPictureDoesNotLendItsAltTextToTheOldOne(): void
    {
        [$embed]     = $this->embedOf(['one' => 'A pier']);
        [, $swapped] = $this->embedOf(['other' => 'A dog']);

        $this->assertSame($embed, $this->withCurrentAlt($embed, $swapped));
    }

    /**
     * An images embed and the local photos it was made from.
     *
     * @param  array<string,string> $photos file contents => alt text
     * @return array{array<string,mixed>, list<array{path:string,mime:string,alt:string}>}
     */
    private function embedOf(array $photos): array
    {
        $blobCid = new \ReflectionMethod(Bluesky::class, 'blobCid');
        $items   = $images = [];
        foreach ($photos as $bytes => $alt) {
            $path = $this->root . '/' . $bytes . '.jpg';
            file_put_contents($path, $bytes);
            $images[] = ['path' => $path, 'mime' => 'image/jpeg', 'alt' => $alt];
            $items[]  = [
                'alt'         => $alt,
                'image'       => ['$type' => 'blob', 'ref' => ['$link' => $blobCid->invoke(null, $bytes)]],
                'aspectRatio' => ['width' => 4, 'height' => 3],
            ];
        }

        return [['$type' => 'app.bsky.embed.images', 'images' => $items], $images];
    }

    /**
     * @param  array<string,mixed>                                  $embed
     * @param  list<array{path:string,mime:string,alt:string}>      $images
     * @return array<string,mixed>
     */
    private function withCurrentAlt(array $embed, array $images): array
    {
        return (new \ReflectionMethod(Bluesky::class, 'withCurrentAlt'))->invoke(null, $embed, $images);
    }

    // ── Forgetting a copy that is gone ────────────────────────────────────────

    /**
     * The post page links to mastodon_url / bluesky_url, so a copy that has been
     * deleted must leave no link behind. Clearing tooted_at / bluesky_at also
     * re-arms first-publish syndication for an unpublish-then-republish.
     */
    public function testClearSyndicationForgetsBothCopies(): void
    {
        $post = $this->savedPost();
        $post->markTooted('https://mastodon.social/@jim/113456789', '113456789');
        $post->markBluesky('https://bsky.app/profile/jim.example/post/3kv7qabcd2s', '3kv7qabcd2s');

        $post->clearSyndication();

        $reloaded = Post::findById($this->db, (int) $post->id);
        foreach ([$post, $reloaded] as $subject) {
            $this->assertNull($subject->tooted_at);
            $this->assertNull($subject->mastodon_url);
            $this->assertNull($subject->mastodon_status_id);
            $this->assertNull($subject->bluesky_at);
            $this->assertNull($subject->bluesky_url);
            $this->assertNull($subject->bluesky_rkey);
        }
    }

    /**
     * A delete that failed against one network — instance down, token expired —
     * must leave that copy's id alone, because it is still out there and still
     * the only way back to it.
     */
    public function testClearSyndicationLeavesTheNetworkItWasNotToldAbout(): void
    {
        $post = $this->savedPost();
        $post->markTooted('https://mastodon.social/@jim/113456789', '113456789');
        $post->markBluesky('https://bsky.app/profile/jim.example/post/3kv7qabcd2s', '3kv7qabcd2s');

        $post->clearSyndication(mastodon: false, bluesky: true);

        $reloaded = Post::findById($this->db, (int) $post->id);
        $this->assertSame('113456789', $reloaded->mastodon_status_id);
        $this->assertSame('https://mastodon.social/@jim/113456789', $reloaded->mastodon_url);
        $this->assertNull($reloaded->bluesky_rkey);
        $this->assertNull($reloaded->bluesky_url);
    }

    // ── The editor's URL fields ───────────────────────────────────────────────

    /**
     * Publishing returns the author to the editor before syndication has run, so
     * the form they edit next was rendered with no URL. Saving it must not
     * unlink the copy made in the meantime: that is what stopped a prompt edit
     * from ever reaching Bluesky.
     */
    public function testAFormRenderedBeforeSyndicationDoesNotUnlinkTheCopies(): void
    {
        $post = $this->savedPost();
        $post->markTooted('https://mastodon.social/@jim/113456789', '113456789');
        $post->markBluesky('https://bsky.app/profile/jim.example/post/3kv7qabcd2s', '3kv7qabcd2s');

        $post->relinkCopies([
            'mastodon_url' => '', 'mastodon_url_was' => '',
            'bluesky_url'  => '', 'bluesky_url_was'  => '',
        ]);

        foreach ([$post, Post::findById($this->db, (int) $post->id)] as $subject) {
            $this->assertSame('113456789', $subject->mastodon_status_id);
            $this->assertSame('3kv7qabcd2s', $subject->bluesky_rkey);
            $this->assertNotNull($subject->bluesky_url);
        }
    }

    public function testChangingOrClearingAUrlFieldStillRelinksTheCopy(): void
    {
        $old  = 'https://bsky.app/profile/jim.example/post/3kv7qabcd2s';
        $post = $this->savedPost();
        $post->markBluesky($old, '3kv7qabcd2s');

        $new = 'https://bsky.app/profile/jim.example/post/3n4zw7uiwhi2y';
        $post->relinkCopies(['bluesky_url' => $new, 'bluesky_url_was' => $old]);
        $reloaded = Post::findById($this->db, (int) $post->id);
        $this->assertSame($new, $reloaded->bluesky_url);
        $this->assertSame('3n4zw7uiwhi2y', $reloaded->bluesky_rkey);

        $post->relinkCopies(['bluesky_url' => '', 'bluesky_url_was' => $new]);
        $reloaded = Post::findById($this->db, (int) $post->id);
        $this->assertNull($reloaded->bluesky_url);
        $this->assertNull($reloaded->bluesky_rkey);
    }

    /** A URL field with no twin can never be edited, so the two must travel together. */
    public function testEveryUrlFieldInTheEditorCarriesWhatItWasRenderedWith(): void
    {
        $source = (string) file_get_contents(dirname(__DIR__) . '/admin/post-edit.php');

        foreach (['mastodon', 'bluesky', 'pixelfed'] as $network) {
            $fields = substr_count($source, 'name="' . $network . '_url"');
            $this->assertGreaterThan(0, $fields);
            $this->assertSame($fields, substr_count($source, 'name="' . $network . '_url_was"'));
        }
    }

    // ── Is the edit actually visible? ─────────────────────────────────────────

    /**
     * Bluesky's AppView drops any edit but a post's first, made within five
     * minutes, so putRecord answering 200 does not mean anybody can see the new
     * words. The verdict is
     * fetched a few minutes later, from cron, and these pin the bookkeeping that
     * gets a post into and out of that queue — the network call itself has no
     * seam to test against.
     */
    public function testAnEditIsQueuedForVerificationFiveMinutesOut(): void
    {
        $post = $this->savedPost();
        $post->markBluesky('https://bsky.app/profile/jim.example/post/3kv7qabcd2s', '3kv7qabcd2s');

        $before = time();
        $post->markBlueskyUnverified();

        $reloaded = Post::findById($this->db, (int) $post->id);
        $this->assertNotNull($reloaded->bluesky_verify_at);

        // UTC, because the query that reads it back compares against SQLite's
        // datetime('now'). A local timestamp would be due early or never.
        $due = (int) strtotime($reloaded->bluesky_verify_at . ' UTC');
        $this->assertGreaterThanOrEqual($before + 300, $due);
        $this->assertLessThanOrEqual(time() + 301, $due);
    }

    public function testVerificationOnlyPicksUpChecksThatHaveComeDue(): void
    {
        $post = $this->savedPost();
        $post->markBluesky('https://bsky.app/profile/jim.example/post/3kv7qabcd2s', '3kv7qabcd2s');
        $post->markBlueskyUnverified();

        $this->assertSame([], $this->dueForVerification(), 'a fresh edit is not due yet');

        $this->db->update(
            'posts',
            ['bluesky_verify_at' => gmdate('Y-m-d H:i:s', time() - 60)],
            'id = :id',
            ['id' => $post->id]
        );

        $this->assertSame([(int) $post->id], $this->dueForVerification());
    }

    public function testAPostWithNoRecordKeyIsNeverDueForVerification(): void
    {
        $post = $this->savedPost();
        $post->markBlueskyUnverified();
        $this->db->update(
            'posts',
            ['bluesky_verify_at' => gmdate('Y-m-d H:i:s', time() - 60)],
            'id = :id',
            ['id' => $post->id]
        );

        // Nothing addressable to ask about: markBluesky() was never called, so
        // there is no rkey to hand the AppView.
        $this->assertSame([], $this->dueForVerification());
    }

    public function testTheVerdictClearsTheQueueAndRecordsWhatWasSeen(): void
    {
        $post = $this->savedPost();
        $post->markBluesky('https://bsky.app/profile/jim.example/post/3kv7qabcd2s', '3kv7qabcd2s');
        $post->markBlueskyUnverified();

        $post->markBlueskyVerified(false);
        $reloaded = Post::findById($this->db, (int) $post->id);
        $this->assertNull($reloaded->bluesky_verify_at);
        $this->assertSame(1, $reloaded->bluesky_stale);

        $post->markBlueskyUnverified();
        $post->markBlueskyVerified(true);
        $reloaded = Post::findById($this->db, (int) $post->id);
        $this->assertNull($reloaded->bluesky_verify_at);
        $this->assertSame(0, $reloaded->bluesky_stale, 'a copy seen to be current is no longer flagged');
    }

    /**
     * An unreachable AppView is evidence of nothing. It must not clear a warning
     * that is still true, nor raise one that was never established.
     */
    public function testAnUnanswerableCheckLeavesTheVerdictAlone(): void
    {
        $post = $this->savedPost();
        $post->markBluesky('https://bsky.app/profile/jim.example/post/3kv7qabcd2s', '3kv7qabcd2s');
        $post->markBlueskyUnverified();
        $post->markBlueskyVerified(false);

        $post->markBlueskyUnverified();
        $post->markBlueskyVerified(null);

        $reloaded = Post::findById($this->db, (int) $post->id);
        $this->assertNull($reloaded->bluesky_verify_at, 'the check is spent either way');
        $this->assertSame(1, $reloaded->bluesky_stale);
    }

    /**
     * The badge points at a copy on Bluesky. Once that copy is gone the badge is
     * describing nothing, so it goes with it.
     */
    public function testForgettingTheCopyAlsoDropsItsWarning(): void
    {
        $post = $this->savedPost();
        $post->markBluesky('https://bsky.app/profile/jim.example/post/3kv7qabcd2s', '3kv7qabcd2s');
        $post->markBlueskyUnverified();
        $post->markBlueskyVerified(false);

        $post->clearSyndication();

        $reloaded = Post::findById($this->db, (int) $post->id);
        foreach ([$post, $reloaded] as $subject) {
            $this->assertNull($subject->bluesky_verify_at);
            $this->assertSame(0, $subject->bluesky_stale);
        }
    }

    /**
     * The same predicate Syndication::verifyBluesky() runs, so the tests above
     * pin what the cron will actually pick up.
     *
     * @return list<int>
     */
    private function dueForVerification(): array
    {
        $rows = $this->db->select(
            "SELECT id
               FROM posts
              WHERE bluesky_verify_at IS NOT NULL
                AND bluesky_verify_at <= datetime('now')
                AND bluesky_rkey IS NOT NULL
                AND deleted_at IS NULL
              ORDER BY bluesky_verify_at"
        );

        return array_map(static fn(array $r): int => (int) $r['id'], $rows);
    }

    // ── What gets sent ────────────────────────────────────────────────────────

    public function testAStandardPostSyndicatesItsTitleExcerptAndUrl(): void
    {
        $this->db->upsertSetting('site_url', 'https://example.com');

        $post = $this->savedPost();
        $post->title        = 'A proper post';
        $post->excerpt      = 'The short version.';
        $post->slug         = 'a-proper-post';
        $post->status       = 'published';
        $post->published_at = '2026-08-01 09:00:00';

        $payload = $this->payloadFor($post);

        $this->assertSame('A proper post', $payload['title']);
        $this->assertSame('The short version.', $payload['excerpt']);
        $this->assertSame('https://example.com/2026/08/01/a-proper-post/', $payload['url']);
    }

    /**
     * A featured image is the link card's *thumbnail*, and only that.
     *
     * It must never join `images`. A Bluesky record holds exactly one embed and
     * an image embed outranks the external card (Bluesky::postToBluesky()), so
     * attaching the lead picture would silently cost every titled post that has
     * one the card 1.21.1 gave it — a regression that looks like nothing at all
     * from here and only shows up on bsky.app.
     */
    public function testAFeaturedImageIsTheCardThumbnailAndNotAnAttachment(): void
    {
        $this->db->upsertSetting('site_url', 'https://example.com');

        $mediaDir = sys_get_temp_dir() . '/media';
        if (!is_dir($mediaDir)) {
            mkdir($mediaDir, 0775, true);
        }
        $file = $mediaDir . '/lead_' . bin2hex(random_bytes(4)) . '.jpg';
        file_put_contents($file, 'JPEG');

        try {
            $post = $this->savedPost();
            $post->title        = 'An illustrated post';
            $post->excerpt      = 'The short version.';
            $post->slug         = 'illustrated';
            $post->status       = 'published';
            $post->published_at = '2026-08-01 09:00:00';
            $post->featured_image_url = '/media/' . basename($file);
            $post->save();

            $payload = $this->payloadFor($post);

            $this->assertSame($file, $payload['og_image'], 'the card thumbnail is the featured image');
            $this->assertSame([], $payload['images'], 'a featured image must never be attached as media');
        } finally {
            unlink($file);
        }
    }

    /** A note is its own words: no link back, because it is not a trailer. */
    public function testANoteSyndicatesWithNoLinkBack(): void
    {
        $this->db->upsertSetting('site_url', 'https://example.com');

        $post = $this->savedPost();
        $post->post_kind    = 'aside';
        $post->content      = 'Just a thought.';
        $post->status       = 'published';
        $post->published_at = '2026-08-01 09:00:00';

        $payload = $this->payloadFor($post);

        $this->assertSame('', $payload['url']);
        $this->assertSame('Just a thought.', $payload['excerpt']);
        $this->assertSame([], $payload['links']);
    }

    /**
     * No network gets a video or audio file from us, so a note carrying one
     * links home to where it plays — and a note with nothing but the file is
     * a post, not an empty one to skip.
     */
    public function testANoteWithVideoLinksHomeToThePlayer(): void
    {
        $this->db->upsertSetting('site_url', 'https://example.com');

        $post = $this->savedPost();
        $post->post_kind    = 'aside';
        $post->content      = 'Look at this.';
        $post->status       = 'published';
        $post->published_at = '2026-08-01 09:00:00';
        $post->saveMedia([['kind' => 'video', 'url' => '/media/clip.mp4']]);

        $payload = $this->payloadFor($post);

        $this->assertSame('Look at this.', $payload['excerpt']);
        $this->assertSame(['https://example.com/2026/08/01/' . $post->slug . '/'], $payload['links']);
    }

    public function testANoteWithOnlyAudioIsStillSyndicated(): void
    {
        $this->db->upsertSetting('site_url', 'https://example.com');

        $post = $this->savedPost();
        $post->post_kind    = 'aside';
        $post->content      = '';
        $post->status       = 'published';
        $post->published_at = '2026-08-01 09:00:00';
        $post->saveMedia([['kind' => 'audio', 'url' => '/media/song.mp3']]);

        $payload = $this->payloadFor($post);

        $this->assertNotNull($payload);
        $this->assertSame(['https://example.com/2026/08/01/' . $post->slug . '/'], $payload['links']);
    }

    /**
     * The same for one written into the body, where a Micropub client puts a
     * movie dropped into the writing. The element itself says nothing as text.
     */
    public function testANoteWithVideoInItsBodyLinksHome(): void
    {
        $this->db->upsertSetting('site_url', 'https://example.com');

        $post = $this->savedPost();
        $post->post_kind    = 'aside';
        $post->content      = "Look at this.\n\n<video controls preload=\"metadata\" src=\"https://example.com/media/clip.mov\">\n</video>\n\nNice.";
        $post->status       = 'published';
        $post->published_at = '2026-08-01 09:00:00';

        $payload = $this->payloadFor($post);

        $this->assertNotNull($payload);
        $this->assertStringNotContainsString('video', $payload['excerpt']);
        $this->assertStringContainsString('Look at this.', $payload['excerpt']);
        $this->assertSame(['https://example.com/2026/08/01/' . $post->slug . '/'], $payload['links']);
    }

    public function testANoteWithOnlyAudioInItsBodyIsStillSyndicated(): void
    {
        $this->db->upsertSetting('site_url', 'https://example.com');

        $post = $this->savedPost();
        $post->post_kind    = 'aside';
        $post->content      = "<audio controls preload=\"metadata\" src=\"https://example.com/media/memo.m4a\">\n</audio>";
        $post->status       = 'published';
        $post->published_at = '2026-08-01 09:00:00';

        $payload = $this->payloadFor($post);

        $this->assertNotNull($payload);
        $this->assertSame('', $payload['excerpt']);
        $this->assertSame(['https://example.com/2026/08/01/' . $post->slug . '/'], $payload['links']);
    }

    /**
     * A note that points somewhere has to carry the address, or the copy is a
     * sentence about a page the reader cannot reach.
     */
    public function testANoteTrailsTheUrlsItsLinksPointAt(): void
    {
        $this->db->upsertSetting('site_url', 'https://example.com');

        $post = $this->savedPost();
        $post->post_kind    = 'aside';
        $post->content      = 'Just read [this piece](https://example.org/piece) on type.';
        $post->status       = 'published';
        $post->published_at = '2026-08-01 09:00:00';

        $payload = $this->payloadFor($post);

        $this->assertSame('Just read this piece on type.', $payload['excerpt']);
        $this->assertSame(['https://example.org/piece'], $payload['links']);
    }

    /**
     * A bare URL survives flattening on its own, so trailing it would say the
     * same address twice — as would a link whose words *are* its URL.
     */
    public function testAUrlTheNoteAlreadyWritesOutIsNotRepeated(): void
    {
        $this->db->upsertSetting('site_url', 'https://example.com');

        $post = $this->savedPost();
        $post->post_kind    = 'aside';
        $post->content      = 'See https://example.org/bare and [https://example.org/same](https://example.org/same).';
        $post->status       = 'published';
        $post->published_at = '2026-08-01 09:00:00';

        $this->assertSame([], $this->payloadFor($post)['links']);
    }

    /**
     * A titled post links home, and the permalink carries the body's links as
     * links. Trailing them would say the same thing twice and crowd out the
     * excerpt to do it.
     */
    public function testATitledPostTrailsNothing(): void
    {
        $this->db->upsertSetting('site_url', 'https://example.com');

        $post = $this->savedPost();
        $post->title        = 'A proper post';
        $post->slug         = 'a-proper-post';
        $post->content      = 'With [a link](https://example.org/elsewhere) in the body.';
        $post->status       = 'published';
        $post->published_at = '2026-08-01 09:00:00';

        $this->assertSame([], $this->payloadFor($post)['links']);
    }

    /**
     * The trailer is fixed, like the context and the permalink: a note trimmed
     * to fit its link is still the note, and one that kept every word but lost
     * the thing it was pointing at is not.
     */
    public function testTheExcerptGivesGroundToTheTrailerRatherThanTheOtherWayRound(): void
    {
        $link = 'https://example.org/' . str_repeat('a', 40);
        $text = SyndicationText::compose('', '', str_repeat('word ', 60), '', 100, [$link]);

        $this->assertStringEndsWith("\n\n" . $link, $text);
        $this->assertStringStartsWith('word word', $text);
        $this->assertLessThanOrEqual(100, mb_strlen($text));
    }

    /**
     * Nothing on Bluesky linkifies a bare URL on the reader's behalf, so a
     * trailer with no facet over it is dead text — which is the whole reason
     * the links are carried as far as the client rather than left in a string.
     */
    public function testBlueskyFacetsTheTrailingLinks(): void
    {
        $links  = ['https://example.org/one', 'https://example.org/two'];
        $text   = SyndicationText::compose('', '', 'Two of them.', '', 300, $links);
        $client = new Bluesky('handle.example.com', 'app-password');

        $build = new \ReflectionMethod(Bluesky::class, 'buildFacets');
        $build->setAccessible(true);
        $facets = $build->invoke($client, $text, '', ...$links);

        $this->assertCount(2, $facets);
        foreach ($facets as $i => $facet) {
            $start = $facet['index']['byteStart'];
            $this->assertSame(
                $links[$i],
                substr($text, $start, $facet['index']['byteEnd'] - $start),
                'the facet must cover exactly its own URL'
            );
            $this->assertSame($links[$i], $facet['features'][0]['uri']);
        }
    }

    /**
     * A bare like, repost or bookmark has no words and no picture. Publishing
     * one used to be skipped by an inline check at each call site; the rule now
     * lives in one place, and applies to updates and deletes as well.
     */
    public function testAnInteractionPostWithNoWordsSaysNothing(): void
    {
        $post          = $this->savedPost();
        $post->content = '';
        $post->status  = 'published';

        $this->assertNull($this->payloadFor($post));
    }

    // ── Contexts: replies, likes, reposts, bookmarks ──────────────────────────

    /**
     * The whole point of a reply is what it is replying to. The page and both
     * feeds open with that line; the copies on Mastodon and Bluesky carried
     * only the words, so a reply arrived there as a remark about nothing.
     */
    public function testAReplySyndicatesWhatItIsReplyingTo(): void
    {
        $post = $this->savedPost();
        $post->post_kind = 'aside';
        $post->content   = 'Quite right.';
        $post->status    = 'published';
        $post->saveContexts([['kind' => 'in-reply-to', 'url' => 'https://example.com/a-thought']]);

        $payload = $this->payloadFor($post);

        $this->assertSame('↩ In reply to https://example.com/a-thought', $payload['context']);
        $this->assertSame('Quite right.', $payload['excerpt']);
    }

    /**
     * Contexts hang off the post id, and syndication runs from paths that never
     * hydrated them — Micropub updates, the scheduler, the admin. Reading them
     * back is what stops the copy silently losing its reply line.
     */
    public function testContextsAreReadBackWhenTheyAreNotOnTheObject(): void
    {
        $this->db->upsertSetting('site_url', 'https://example.com');

        $post = $this->savedPost();
        $post->status       = 'published';
        $post->published_at = '2026-08-01 09:00:00';
        $post->save();
        $post->saveContexts([['kind' => 'like-of', 'url' => 'https://example.com/nice']]);

        $unhydrated = Post::findById($this->db, (int) $post->id);
        $unhydrated->contexts = [];

        $this->assertSame('♥ Liked https://example.com/nice', $this->payloadFor($unhydrated)['context']);
    }

    /** Display order is the page's order — repost, like, reply, bookmark. */
    public function testContextsTextKeepsTheDisplayOrderAndFullUrls(): void
    {
        $text = Post::contextsText([
            ['kind' => 'bookmark-of', 'url' => 'https://example.com/keep'],
            ['kind' => 'in-reply-to', 'url' => 'https://example.com/said'],
            ['kind' => 'repost-of',   'url' => 'https://example.com/boost'],
        ]);

        $this->assertSame(
            "♺ Reposted https://example.com/boost\n"
            . "↩ In reply to https://example.com/said\n"
            . '🔖 Bookmarked https://example.com/keep',
            $text
        );
    }

    /** An unknown kind, or a context with no target, is not a line. */
    public function testContextsTextSkipsWhatItCannotAnnounce(): void
    {
        $this->assertSame('', Post::contextsText([
            ['kind' => 'in-reply-to', 'url' => '  '],
            ['kind' => 'rsvp',        'url' => 'https://example.com/party'],
        ]));
    }

    // ── Laying out the words ──────────────────────────────────────────────────

    /** Context first, then title, excerpt and the way home — as on the page. */
    public function testComposeOpensWithTheContextLine(): void
    {
        $text = SyndicationText::compose(
            '↩ In reply to https://example.com/said',
            'A proper post',
            'The short version.',
            'https://example.com/2026/08/01/a-proper-post/',
            500
        );

        $this->assertSame(
            "↩ In reply to https://example.com/said\n\n"
            . "A proper post\n\n"
            . "The short version.\n\n"
            . 'https://example.com/2026/08/01/a-proper-post/',
            $text
        );
    }

    /**
     * Only the excerpt gives ground: a reply that dropped the line saying what
     * it replies to, to keep a few more of its own words, would be worse.
     */
    public function testComposeTrimsTheExcerptToFitAroundTheContext(): void
    {
        $context = '↩ In reply to https://example.com/said';
        $text    = SyndicationText::compose($context, '', str_repeat('word ', 100), '', 100);

        $this->assertLessThanOrEqual(100, mb_strlen($text));
        $this->assertStringStartsWith($context . "\n\n", $text);
        $this->assertStringEndsWith('…', $text);
    }

    /**
     * A long enough context and URL can leave no room at all. One character and
     * an ellipsis is not an excerpt — send the rest rather than a bare '…'.
     */
    public function testComposeDropsAnExcerptThatCannotFitAtAll(): void
    {
        $context = '↩ In reply to https://example.com/' . str_repeat('a', 60);

        $this->assertSame($context, SyndicationText::compose($context, '', 'Some words.', '', 80));
    }

    // ── Making the links clickable on Bluesky ─────────────────────────────────

    /**
     * Bluesky renders no link unless a facet points at one, by byte offset. A
     * reply now carries two URLs, and the ↩ ahead of the first is three bytes
     * where mb_strlen counts one — measure in the wrong units and the link
     * lands on the wrong text.
     */
    public function testBlueskyLinksBothTheReplyTargetAndThePostUrl(): void
    {
        $context  = '↩ In reply to https://example.com/said';
        $postUrl  = 'https://example.com/2026/08/01/a-reply/';
        $text     = SyndicationText::compose($context, '', 'Quite right.', $postUrl, 300);

        $facets = $this->facetsFor($text, $postUrl, ...SyndicationText::urlsIn($context));

        $this->assertCount(2, $facets);
        foreach ($facets as $facet) {
            $uri   = $facet['features'][0]['uri'];
            $start = $facet['index']['byteStart'];
            $this->assertSame($uri, substr($text, $start, $facet['index']['byteEnd'] - $start));
        }
        // In the order they appear: the reply target opens the post.
        $this->assertSame('https://example.com/said', $facets[0]['features'][0]['uri']);
        $this->assertSame($postUrl, $facets[1]['features'][0]['uri']);
    }

    /**
     * A bookmark of a site whose address is the opening of the post's own URL
     * would, matched shortest-first, take the longer one's bytes and leave the
     * post URL linking to somewhere else entirely.
     */
    public function testBlueskyLinksAUrlThatOpensAnotherOne(): void
    {
        $context = '🔖 Bookmarked https://example.com/';
        $postUrl = 'https://example.com/2026/08/01/a-bookmark/';
        $text    = SyndicationText::compose($context, '', 'Worth keeping.', $postUrl, 300);

        $facets = $this->facetsFor($text, $postUrl, ...SyndicationText::urlsIn($context));

        $this->assertCount(2, $facets);
        foreach ($facets as $facet) {
            $start = $facet['index']['byteStart'];
            $this->assertSame(
                $facet['features'][0]['uri'],
                substr($text, $start, $facet['index']['byteEnd'] - $start)
            );
        }
    }

    public function testAPhotoPostWithNoCaptionAndNoPictureSaysNothing(): void
    {
        $post = $this->savedPost();
        $post->post_kind = 'photo';
        // A picture that is not in the media library cannot be attached, which
        // leaves an untitled photo post with nothing at all to send.
        $post->content   = '<img src="https://elsewhere.example/flower.jpg" alt="A flower">';
        $post->status    = 'published';

        $this->assertNull($this->payloadFor($post));
    }

    // ── Pixelfed: what is allowed through ─────────────────────────────────────

    /**
     * The whole point of the Pixelfed copy: a photo post, and only a photo post.
     */
    public function testPixelfedTakesAPhotoPostWithAPicture(): void
    {
        $this->configurePixelfed();

        $post            = $this->savedPost();
        $post->post_kind = 'photo';

        $this->assertTrue($this->wantsPixelfed($post, [self::AN_IMAGE]));
    }

    /**
     * A titled post carrying images is an `article` here (Post::micropubType()),
     * and an article with a screenshot in it is not a photo post.
     */
    public function testPixelfedRefusesAnArticleEvenWhenItHasImages(): void
    {
        $this->configurePixelfed();

        $post            = $this->savedPost();
        $post->post_kind = 'standard';

        $this->assertFalse($this->wantsPixelfed($post, [self::AN_IMAGE]));
    }

    /**
     * A photo post whose pictures live outside the media library resolves to no
     * attachments, and Pixelfed answers a status with no media with a 403.
     */
    public function testPixelfedRefusesAPhotoPostWithNothingToAttach(): void
    {
        $this->configurePixelfed();

        $post            = $this->savedPost();
        $post->post_kind = 'photo';

        $this->assertFalse($this->wantsPixelfed($post, []));
    }

    public function testPixelfedRespectsTheOptOut(): void
    {
        $this->configurePixelfed();

        $post                = $this->savedPost();
        $post->post_kind     = 'photo';
        $post->pixelfed_skip = 1;

        $this->assertFalse($this->wantsPixelfed($post, [self::AN_IMAGE]));
    }

    /** No instance, no token, no copy — however photographic the post is. */
    public function testPixelfedIsSkippedWhenItIsNotConfigured(): void
    {
        $post            = $this->savedPost();
        $post->post_kind = 'photo';

        $this->assertFalse($this->wantsPixelfed($post, [self::AN_IMAGE]));
    }

    // ── Pixelfed: reading a caption back ──────────────────────────────────────

    /**
     * Pixelfed does not route /api/v1/statuses/{id}/source, so the caption has
     * to be recovered from the status's rendered HTML. Markup that separates
     * words must become whitespace on the way, or every save looks like a
     * change — and a status can only be edited ten times, ever.
     */
    public function testPixelfedReadsTheCaptionOutOfTheRenderedStatus(): void
    {
        $sourceText = new \ReflectionMethod(Pixelfed::class, 'sourceText');

        $text = $sourceText->invoke(
            new Pixelfed('https://pixelfed.social', 'token'),
            '123',
            ['content' => '<p>Low tide<br>at dawn &amp; alone</p>']
        );

        $this->assertSame('Low tide at dawn & alone', trim((string) $text));
    }

    /**
     * The recovered caption has been through a renderer, so the comparison that
     * decides whether to spend one of ten edits ignores whitespace.
     */
    public function testPixelfedRecognisesACaptionItAlreadyPosted(): void
    {
        $sameText = new \ReflectionMethod(Pixelfed::class, 'sameText');
        $pixelfed = new Pixelfed('https://pixelfed.social', 'token');

        $this->assertTrue($sameText->invoke($pixelfed, "Low tide\nat dawn", 'Low tide at dawn'));
        $this->assertFalse($sameText->invoke($pixelfed, 'Low tide at dusk', 'Low tide at dawn'));
        $this->assertFalse($sameText->invoke($pixelfed, 'Low tide at dawn', null));
    }

    /** Pixelfed rejects a status with no media, so there is no post to make. */
    public function testPixelfedDoesNotPostACaptionOnItsOwn(): void
    {
        $pixelfed = new Pixelfed('https://pixelfed.social', 'token');

        $this->assertNull($pixelfed->tootPost('', '', 'Just words', '', []));
    }

    // ── Bluesky link cards ────────────────────────────────────────────────────

    /**
     * Bluesky fetches nothing. A link with no embed on the record renders as
     * bare text, which is what every titled post looked like before 1.21.1.
     */
    public function testATitledPostCarriesItsOwnLinkCard(): void
    {
        $embed = $this->externalEmbedFor(
            'https://example.com/2026/08/14/a-post/',
            'A Post',
            'What it says.'
        );

        $this->assertSame('app.bsky.embed.external', $embed['$type']);
        $this->assertSame('https://example.com/2026/08/14/a-post/', $embed['external']['uri']);
        $this->assertSame('A Post', $embed['external']['title']);
        $this->assertSame('What it says.', $embed['external']['description']);
    }

    /** A card with no words on it reads as broken; fall back to the link. */
    public function testAnUntitledCardFallsBackToTheUrl(): void
    {
        $embed = $this->externalEmbedFor('https://example.com/a/', '', '');

        $this->assertSame('https://example.com/a/', $embed['external']['title']);
    }

    /** The thumbnail is optional — a card still renders without a picture. */
    public function testACardSurvivesAMissingThumbnail(): void
    {
        $embed = $this->externalEmbedFor('https://example.com/a/', 'A Post', 'Words.', '/no/such/og.png');

        $this->assertArrayNotHasKey('thumb', $embed['external']);
    }

    /** The client shows a couple of lines; the rest is dead weight on the wire. */
    public function testALongDescriptionIsClipped(): void
    {
        $embed = $this->externalEmbedFor('https://example.com/a/', 'A Post', str_repeat('word ', 200));

        $this->assertLessThanOrEqual(301, mb_strlen($embed['external']['description']));
    }

    /**
     * A note carries no permalink and no OG image, so there is nothing to card
     * — postToBluesky() keys the whole decision off the payload URL.
     */
    public function testANoteOffersNothingToCard(): void
    {
        $post               = $this->savedPost();
        $post->post_kind    = 'aside';
        $post->content      = 'Just a thought.';
        $post->status       = 'published';
        $post->published_at = '2026-08-01 09:00:00';

        $payload = $this->payloadFor($post);

        $this->assertSame('', $payload['url']);
        $this->assertNull($payload['og_image']);
    }

    /** Nothing on disk means no thumbnail, not a fatal. */
    public function testAMissingOgImageResolvesToNull(): void
    {
        $post               = $this->savedPost();
        $post->status       = 'published';
        $post->published_at = '2026-08-01 09:00:00';

        $this->assertNull($this->payloadFor($post)['og_image']);
    }

    /** The build wrote it moments ago; the card uploads that file, not a URL. */
    public function testTheOgImageOnDiskIsHandedToTheClient(): void
    {
        $post               = $this->savedPost();
        $post->slug         = 'a-proper-post';
        $post->status       = 'published';
        $post->published_at = '2026-08-01 09:00:00';

        $root   = sys_get_temp_dir() . '/clodd_og_' . bin2hex(random_bytes(6));
        $ogPath = $root . '/posts/2026/08/01/a-proper-post/og.png';
        mkdir(dirname($ogPath), 0775, true);
        file_put_contents($ogPath, 'stands in for the card image');

        $syndication = new Syndication($this->db, ['paths' => ['content' => sys_get_temp_dir(), 'output' => $root]]);
        $payload     = (new \ReflectionMethod(Syndication::class, 'payload'))->invoke($syndication, $post);

        $this->assertSame($ogPath, $payload['og_image']);

        unlink($ogPath);
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    /** Stands in for a resolved attachment; nothing here reads the file. */
    private const AN_IMAGE = ['path' => '/tmp/photo.jpg', 'mime' => 'image/jpeg', 'alt' => ''];

    private function configurePixelfed(): void
    {
        $this->db->upsertSetting('pixelfed_instance', 'https://pixelfed.social');
        $this->db->upsertSetting('pixelfed_token', 'a-token');
    }

    /** @param array<array{path:string,mime:string,alt:string}> $images */
    private function wantsPixelfed(Post $post, array $images): bool
    {
        $syndication = new Syndication($this->db, ['paths' => ['content' => sys_get_temp_dir()]]);
        $wants       = new \ReflectionMethod(Syndication::class, 'wantsPixelfed');

        return (bool) $wants->invoke($syndication, $post, $images);
    }

    private function savedPost(): Post
    {
        $post          = new Post($this->db);
        $post->title   = 'Test post';
        $post->slug    = 'test-post';
        $post->content = 'Some words.';
        $post->save();

        return $post;
    }

    /** @return array<array<string,mixed>> */
    private function facetsFor(string $text, string ...$urls): array
    {
        $buildFacets = new \ReflectionMethod(Bluesky::class, 'buildFacets');

        return $buildFacets->invoke(new Bluesky('jim.example', 'app-password'), $text, ...$urls);
    }

    /**
     * Build a link card without a session. Only a real thumbnail path would
     * reach the network, so every case here stays offline.
     *
     * @return array<string,mixed>
     */
    private function externalEmbedFor(string $url, string $title, string $description, ?string $thumb = null): array
    {
        $build = new \ReflectionMethod(Bluesky::class, 'buildExternalEmbed');

        return $build->invoke(new Bluesky('jim.example', 'app-password'), 'jwt', $url, $title, $description, $thumb);
    }

    /** @return array<string,mixed>|null */
    private function payloadFor(Post $post): ?array
    {
        $syndication = new Syndication($this->db, ['paths' => ['content' => sys_get_temp_dir()]]);
        $payload     = new \ReflectionMethod(Syndication::class, 'payload');

        return $payload->invoke($syndication, $post);
    }
}
