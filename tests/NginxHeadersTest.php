<?php

declare(strict_types=1);

namespace CMS\Tests;

use PHPUnit\Framework\TestCase;

/**
 * nginx drops every inherited add_header in a block that sets one of its own.
 * HSTS sat at the server level for months while almost no page sent it, and
 * nothing said so, because the config reads as if it applies everywhere.
 */
final class NginxHeadersTest extends TestCase
{
    public function testEveryBlockThatSetsAHeaderAlsoSetsHsts(): void
    {
        $root    = dirname(__DIR__);
        $checked = 0;

        // The production config is kept outside this repo, so it may be absent.
        foreach (['nginx.conf.example', 'jimmitchell.org.nginx.conf'] as $name) {
            if (!is_file("$root/$name")) {
                continue;
            }

            $stack = [];
            foreach (file("$root/$name", FILE_IGNORE_NEW_LINES) as $i => $line) {
                $line = trim($line);
                if (preg_match('/^(server|location\b.*)\s*\{$/', $line)) {
                    $stack[] = ['at' => "$name:" . ($i + 1) . " $line", 'headers' => false, 'hsts' => false];
                } elseif ($line === '}') {
                    $block = array_pop($stack);
                    $this->assertNotNull($block, "Unbalanced braces at $name:" . ($i + 1));
                    if ($block['headers']) {
                        $this->assertTrue($block['hsts'], "No Strict-Transport-Security in {$block['at']}");
                        $checked++;
                    }
                } elseif (str_starts_with($line, 'add_header ') && $stack !== []) {
                    $top = array_key_last($stack);
                    $stack[$top]['headers'] = true;
                    if (preg_match('/^add_header Strict-Transport-Security\s.*\salways;$/', $line)) {
                        $stack[$top]['hsts'] = true;
                    }
                }
            }
            $this->assertSame([], $stack, "Unclosed block in $name");
        }

        $this->assertGreaterThan(10, $checked);
    }
}
