<?php

declare(strict_types=1);

namespace CMS\Tests;

use CMS\Builder;
use CMS\HeadingAnchors;
use CMS\Page;

final class HeadingAnchorsTest extends TempSiteTestCase
{
    public function testEachSectionHeadingGetsAnIdItsIndexEntryLinksTo(): void
    {
        $result = HeadingAnchors::apply("<p>Intro</p>\n<h2>The History</h2>\n<p>a</p>\n<h2>The Future</h2>");

        $this->assertStringContainsString('<h2 id="the-history">The History</h2>', $result['html']);
        $this->assertStringContainsString('<h2 id="the-future">The Future</h2>', $result['html']);
        $this->assertSame([
            ['id' => 'the-history', 'text' => 'The History'],
            ['id' => 'the-future', 'text' => 'The Future'],
        ], $result['headings']);
    }

    public function testRepeatedHeadingsGetDistinctIds(): void
    {
        $result = HeadingAnchors::apply('<h2>Notes</h2><h2>Notes</h2><h2>Notes</h2>');

        $this->assertSame(['notes', 'notes-2', 'notes-3'], array_column($result['headings'], 'id'));
    }

    /** A link someone already made to a raw-HTML heading's own id must still land. */
    public function testAHeadingWithItsOwnIdKeepsIt(): void
    {
        $html   = '<h2 id="custom" class="x">Setup</h2><h2>Custom</h2>';
        $result = HeadingAnchors::apply($html);

        $this->assertStringContainsString('<h2 id="custom" class="x">Setup</h2>', $result['html']);
        $this->assertSame(['custom', 'custom-2'], array_column($result['headings'], 'id'));
    }

    /** The index shows words, not markup, and SmartPunct's entities read as text. */
    public function testTheIndexTextIsTheHeadingsPlainText(): void
    {
        $result = HeadingAnchors::apply('<h2>What&rsquo;s <em>next</em></h2>');

        $this->assertSame('What’s next', $result['headings'][0]['text']);
        $this->assertSame('whats-next', $result['headings'][0]['id']);
    }

    /** Only sections: the title is the page's h1, and h3s are inside a section. */
    public function testOnlyH2sAreIndexed(): void
    {
        $result = HeadingAnchors::apply('<h1>T</h1><h3>Sub</h3><h2>One</h2>');

        $this->assertSame(['One'], array_column($result['headings'], 'text'));
        $this->assertStringContainsString('<h3>Sub</h3>', $result['html']);
    }

    public function testAPageWithTwoSectionsIsBuiltWithAnIndexBesideIt(): void
    {
        $page = $this->buildPageFrom("Intro.\n\n## The History\n\nThen.\n\n## The Future\n\nNext.");

        $this->assertStringContainsString('class="page page--indexed"', $page);
        $this->assertStringContainsString('<h2 id="the-history">The History</h2>', $page);
        $this->assertStringContainsString('<a href="#the-history">The History</a>', $page);
        $this->assertStringContainsString('<a href="#the-future">The Future</a>', $page);
    }

    /** One heading is not an index; the page stays a single column. */
    public function testAPageWithOneSectionHasNoIndex(): void
    {
        $page = $this->buildPageFrom("Intro.\n\n## Only\n\nText.");

        $this->assertStringContainsString('<section class="page">', $page);
        $this->assertStringNotContainsString('page__index', $page);
    }

    private function buildPageFrom(string $markdown): string
    {
        copy(dirname(__DIR__) . '/templates/page.php', $this->root . '/templates/page.php');
        $this->stubTemplate('base.php', '<?= $bodyContent ?>');

        $page = new Page($this->db);
        $page->title   = 'Yasu';
        $page->slug    = 'yasu';
        $page->content = $markdown;
        $page->status  = 'published';
        $page->save();

        (new Builder($this->config, $this->db))->buildPage($page);

        return (string) file_get_contents($this->root . '/output/pages/yasu/index.html');
    }
}
