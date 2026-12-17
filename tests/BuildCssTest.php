<?php

declare(strict_types=1);

namespace CMS\Tests;

use CMS\Builder;

/**
 * `bin/build.php --css`: new styles reach pages that are already on disk.
 *
 * Rendered through the real templates on purpose. The patching finds its place
 * by matching markup templates/base.php writes, and when the two drifted apart
 * the command went on reporting success while patching nothing.
 */
final class BuildCssTest extends TempSiteTestCase
{
    private const PAGE = 'posts/2026/01/01/styled/index.html';

    protected function setUp(): void
    {
        parent::setUp();
        $this->config['paths']['templates'] = dirname(__DIR__) . '/templates';

        $this->writeTheme('red', 'red');
        $this->builder('1.0.0')->buildPost($this->publishedPost('styled'));

        $html = $this->page();
        $this->assertStringContainsString('<style>.first{color:red}</style>', $html, 'precondition');
        $this->assertStringContainsString('/theme.deferred.css?v=1.0.0"', $html, 'precondition');
    }

    public function testTheInlinedStylesAndEveryStampArePatched(): void
    {
        $this->writeTheme('blue', 'blue');
        $result = $this->builder('1.0.1')->rebuildCss();

        $this->assertSame(['updated' => 1, 'current' => 0], $result);

        $html = $this->page();
        $this->assertStringContainsString('<style>.first{color:blue}</style>', $html);
        $this->assertStringNotContainsString('color:red', $html);
        // The preload, and the <noscript> copy of it.
        $this->assertSame(2, substr_count($html, '/theme.deferred.css?v=1.0.1"'));
        $this->assertStringNotContainsString('theme.deferred.css?v=1.0.0', $html);
        $this->assertStringContainsString('Body of styled.', $html, 'the rest of the page is untouched');
    }

    public function testADeferredOnlyChangeStillMovesTheStamp(): void
    {
        // Nothing inlined changes here, so the stamp is the only thing that can
        // tell a browser the file behind the link is new.
        $this->writeTheme('red', 'blue');
        $this->builder('1.0.1')->rebuildCss();

        $this->assertStringContainsString('/theme.deferred.css?v=1.0.1"', $this->page());
    }

    public function testPagesArePatchedWhenTheStylesheetsWereAlreadyRewritten(): void
    {
        // What the admin does when theme.css is newer: files yes, pages no.
        $this->writeTheme('blue', 'blue');
        $this->builder('1.0.1')->buildCss();

        $this->assertSame(1, $this->builder('1.0.1')->rebuildCss()['updated']);
        $this->assertStringContainsString('.first{color:blue}', $this->page());
    }

    public function testASecondRunFindsEverythingCurrent(): void
    {
        $this->writeTheme('blue', 'blue');
        $this->builder('1.0.1')->rebuildCss();

        $this->assertSame(['updated' => 0, 'current' => 1], $this->builder('1.0.1')->rebuildCss());
    }

    public function testMarkupQuotedInAPostIsLeftAlone(): void
    {
        $quoted = '<a href="/theme.min.css?v=0.1">the old one</a>';
        $this->builder('1.0.0')->buildPost($this->publishedPost('quoting', content: $quoted));

        $this->writeTheme('blue', 'blue');
        $this->builder('1.0.1')->rebuildCss();

        $html = (string) file_get_contents($this->outputPath('posts/2026/01/01/quoting/index.html'));
        $this->assertStringContainsString('.first{color:blue}', $html, 'precondition: the page was patched');
        $this->assertStringContainsString('href="/theme.min.css?v=0.1"', $html);
    }

    private function writeTheme(string $critical, string $deferred): void
    {
        file_put_contents(
            $this->outputPath('theme.css'),
            ".first { color: {$critical}; }\n/* =END CRITICAL= */\n.later { color: {$deferred}; }\n"
        );
    }

    /**
     * Arithmetic inside a CSS function keeps its spaces at any depth of
     * nesting. The minifier's pattern once allowed a single level; two made
     * PCRE give up, and the null it returned took the whole build down.
     */
    public function testNestedCssFunctionsSurviveMinification(): void
    {
        $minify = new \ReflectionMethod(Builder::class, 'minifyCss');
        $out    = $minify->invoke(
            new Builder($this->config, $this->db),
            "p {\n    font-size: min(\n        clamp(2rem, 6vw, 4rem),\n        97cqi / (var(--a) + var(--n) * var(--ls))\n    );\n}"
        );

        $this->assertSame('p{font-size:min( clamp(2rem, 6vw, 4rem), 97cqi / (var(--a) + var(--n) * var(--ls)) )}', $out);
    }

    /** The shipped stylesheet builds: both halves come out non-empty. */
    public function testTheRealThemeMinifies(): void
    {
        copy(dirname(__DIR__) . '/theme.css', $this->outputPath('theme.css'));
        (new Builder($this->config, $this->db))->buildCss();

        $this->assertStringContainsString('.home-intro__hello', (string) file_get_contents($this->outputPath('theme.critical.css')));
        $this->assertNotSame('', trim((string) file_get_contents($this->outputPath('theme.deferred.css'))));
    }

    /** A builder as a fresh process would see it, at a given release. */
    private function builder(string $version): Builder
    {
        $builder = new Builder($this->config, $this->db);
        (new \ReflectionProperty(Builder::class, 'assetVersion'))->setValue($builder, $version);
        if (!is_file($this->outputPath('theme.critical.css'))) {
            $builder->buildCss();
        }

        return $builder;
    }

    private function page(): string
    {
        return (string) file_get_contents($this->outputPath(self::PAGE));
    }
}
