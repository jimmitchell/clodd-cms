<?php

declare(strict_types=1);

namespace CMS\Tests;

use CMS\Builder;
use CMS\FeedGenerator;
use CMS\Helpers;
use CMS\Page;
use CMS\Post;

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
        $feeds = new FeedGenerator($this->db, $this->db->getAllSettings());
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
        $feeds = new FeedGenerator($this->db, $this->db->getAllSettings());

        foreach ([$feeds->atom(), $feeds->rss(), $feeds->json()] as $feed) {
            $this->assertStringNotContainsString('javascript:', $feed);
            $this->assertStringContainsString('https://example.com/', $feed);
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
