<?php

declare(strict_types=1);

namespace CMS\Tests;

use CMS\Builder;
use CMS\FeedGenerator;
use CMS\Helpers;
use CMS\Page;
use CMS\Post;
use CMS\ShortcodeRenderer;

/**
 * One awkward post must not break a feed, forge an entry in it, or stop the
 * build for every other post.
 */
final class FeedSafetyTest extends TempSiteTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->db->upsertSetting('site_url', 'https://example.test');
        $this->db->upsertSetting('site_title', 'Example');
    }

    private function feeds(): FeedGenerator
    {
        return new FeedGenerator(
            $this->db,
            $this->db->getAllSettings(),
            new ShortcodeRenderer($this->db, $this->root . '/content/media')
        );
    }

    /** @return array<string,array{string}> */
    public static function awkwardBodies(): array
    {
        return [
            'script with a CDATA terminator' => ['<script>var a = b[c[0]]>1;</script>'],
            'a forged entry'                 => ['<div>]]></content></entry><entry><title>x</title><content><![CDATA[</div>'],
            'a forged item'                  => ['<div>]]></description></item><item><description><![CDATA[</div>'],
            'a control character'            => ["before \x0B after"],
            'invalid UTF-8'                  => ["before \xC3\x28 after"],
        ];
    }

    /** @dataProvider awkwardBodies */
    public function testEveryFeedStaysWellFormedWithOneEntryPerPost(string $body): void
    {
        $post  = $this->publishedPost('awkward', title: "Title \x08here", content: $body);
        $feeds = $this->feeds();
        $term  = ['id' => 1, 'name' => "Term \x08\xC3\x28", 'slug' => 'term'];

        $sets = [
            ['feed.xml' => $feeds->atom(), 'feed.rss' => $feeds->rss(), 'feed.json' => $feeds->json()],
            $feeds->forTerm('tag', $term, [$post]),
        ];

        foreach ($sets as $set) {
            foreach (['feed.xml' => 'entry', 'feed.rss' => 'item'] as $file => $element) {
                $doc = new \DOMDocument();
                $this->assertTrue(@$doc->loadXML($set[$file]), "{$file} is not well-formed");
                $this->assertSame(1, $doc->getElementsByTagName($element)->length, $file);
            }
            $this->assertCount(1, json_decode($set['feed.json'], true)['items'] ?? []);
        }
    }

    public function testFeedsDropTheLinkSchemesThePageDrops(): void
    {
        $this->publishedPost('link', content: '[x](javascript:alert(1)) [y](https://example.com/)');
        $feeds = $this->feeds();

        foreach ([$feeds->atom(), $feeds->rss(), $feeds->json()] as $feed) {
            $this->assertStringNotContainsString('javascript:', $feed);
            $this->assertStringContainsString('https://example.com/', $feed);
        }
    }

    public function testEveryFeedRendersFootnotes(): void
    {
        $post  = $this->publishedPost('notes', content: "| App |\n| --- |\n| Mail [^1] |\n\n[^1]: Why I use it.");
        $feeds = $this->feeds();
        $term  = ['id' => 1, 'name' => 'Term', 'slug' => 'term'];

        $sets = [
            ['feed.xml' => $feeds->atom(), 'feed.rss' => $feeds->rss(), 'feed.json' => $feeds->json()],
            $feeds->forTerm('tag', $term, [$post]),
        ];

        foreach ($sets as $set) {
            foreach (['feed.xml', 'feed.rss', 'feed.json'] as $file) {
                $html = $file === 'feed.json'
                    ? json_decode($set[$file], true)['items'][0]['content_html']
                    : $set[$file];
                $this->assertStringNotContainsString('[^1]', $html, $file);
                $this->assertStringContainsString('href="#fn:1"', $html, $file);
                $this->assertStringContainsString('id="fn:1"', $html, $file);
            }
        }
    }

    public function testEveryFeedExpandsShortcodesWithoutScriptsOrRelativeUrls(): void
    {
        $id = $this->db->insert('media', [
            'filename'      => 'pic_1234abcd.jpg',
            'original_name' => 'pic.jpg',
            'mime_type'     => 'image/jpeg',
            'size'          => 1,
        ]);
        $post = $this->publishedPost('embeds', content: implode("\n\n", [
            '[youtube id="dQw4w9WgXcQ"]',
            '[youtube id="bad"]',
            '[vimeo id="123456789"]',
            '[gist url="https://gist.github.com/user/abc123"]',
            '[mastodon url="https://mastodon.social/@user/123456789"]',
            '[instagram url="https://www.instagram.com/p/ABC123/"]',
            '[tweet url="https://x.com/user/status/123456789"]',
            '[linkedin urn="urn:li:share:1234567890"]',
            '[gallery ids="' . $id . '"]',
            '[subscribe]',
            '[unknown thing]',
        ]));
        $feeds = $this->feeds();
        $term  = ['id' => 1, 'name' => 'Term', 'slug' => 'term'];

        $sets = [
            ['feed.xml' => $feeds->atom(), 'feed.rss' => $feeds->rss(), 'feed.json' => $feeds->json()],
            $feeds->forTerm('tag', $term, [$post]),
        ];

        foreach ($sets as $set) {
            $set['feed.json'] = json_decode($set['feed.json'], true)['items'][0]['content_html'];
            foreach ($set as $file => $html) {
                foreach ([
                    'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ',
                    'href="https://www.youtube.com/watch?v=dQw4w9WgXcQ"',
                    'href="https://vimeo.com/123456789"',
                    'href="https://gist.github.com/user/abc123"',
                    'href="https://mastodon.social/@user/123456789"',
                    'href="https://www.instagram.com/p/ABC123/"',
                    'href="https://x.com/user/status/123456789"',
                    'href="https://www.linkedin.com/feed/update/urn:li:share:1234567890"',
                    'src="https://example.test/media/pic_1234abcd.jpg"',
                    '[unknown thing]',
                ] as $expected) {
                    $this->assertStringContainsString($expected, $html, $file);
                }
                $this->assertSame(1, substr_count($html, 'Watch on YouTube'), $file);
                $this->assertDoesNotMatchRegularExpression('/<script|<form|="\/media|\[(youtube|gallery|subscribe)/', $html, $file);
            }
        }
    }

    public function testSavingCleansTextAndLeavesOrdinaryTextAlone(): void
    {
        $fine = "Tabs\tand\r\nlines, café, 日本語, 🎉";
        $this->assertSame($fine, Helpers::cleanText($fine));

        $page          = new Page($this->db);
        $page->title   = "Pa\x08ge";
        $page->slug    = 'page';
        $page->content = "bo\xC3\x28dy";
        $page->save();

        $post    = $this->publishedPost('clean', title: "Po\x08st", content: "bo\xC3\x28dy");
        $stored  = Post::findById($this->db, (int) $post->id);
        $content = (string) $this->db->selectOne('SELECT content FROM pages')['content'];

        $this->assertNotNull($stored);
        $this->assertSame('Page', $page->title);
        $this->assertSame('Post', $stored->title);
        $this->assertTrue(mb_check_encoding($content, 'UTF-8'));
        $this->assertTrue(mb_check_encoding($stored->content, 'UTF-8'));
    }

    /** @return array<string,array{string}> */
    public static function oversizedBodies(): array
    {
        return [
            'one huge code block'  => ['<pre>' . str_repeat("a\n", 600_000) . '</pre>'],
            'an unclosed comment'  => ['<!--' . str_repeat('a ', 600_000)],
            'a stray underscore'   => ['a _b ' . str_repeat('word ', 300_000)],
        ];
    }

    /** @dataProvider oversizedBodies */
    public function testAnOversizedPostDoesNotStopTheBuild(string $body): void
    {
        $this->config['paths']['templates'] = dirname(__DIR__) . '/templates';
        $this->publishedPost('huge', '2026-01-02 09:00:00', content: $body);
        $this->publishedPost('after', '2026-01-01 09:00:00');

        (new Builder($this->config, $this->db))->buildAll();

        $this->assertFileExists($this->outputPath('posts/2026/01/01/after/index.html'));
        $this->assertStringContainsString(
            substr($body, 0, 20),
            (string) file_get_contents($this->outputPath('posts/2026/01/02/huge/index.html'))
        );
    }
}
