<?php

declare(strict_types=1);

namespace CMS\Tests;

use CMS\ImageTag;
use CMS\Post;

/**
 * The sizes the build stamps for theme.css to read: an article title's step
 * (data-title-size), whether a note sets as a pull quote (data-note-size), and
 * a photo's shape (--ar). CSS cannot measure any of them, so if these drift the
 * page is merely the wrong size — nothing fails but the look of it.
 */
final class PostDisplaySizeTest extends TempSiteTestCase
{
    private function titled(string $title): Post
    {
        $post        = new Post($this->db);
        $post->title = $title;

        return $post;
    }

    public function testATitleIsSteppedByItsLength(): void
    {
        $this->assertSame('xl', $this->titled('Valley')->titleSize());
        $this->assertSame('xl', $this->titled('Twelve chars')->titleSize(), '12 characters is still a poster');
        $this->assertSame('l', $this->titled('Thirteen char')->titleSize());
        $this->assertSame('l', $this->titled('My App Defaults 2023')->titleSize());
        $this->assertSame('m', $this->titled('Walmart+ Membership is Half Off')->titleSize());
        $this->assertSame('s', $this->titled('Why I Built Cache Out, a macOS App for Clearing Browser Caches')->titleSize());
    }

    /** Characters, not bytes: a title with accents or emoji is no longer than it reads. */
    public function testATitleIsMeasuredInCharacters(): void
    {
        $this->assertSame('xl', $this->titled('Café déjà vu')->titleSize());
    }

    public function testAShortNoteSetsAsAPullQuote(): void
    {
        $this->assertSame('short', Post::noteSize('<p>Apple sure makes this stuff confusing&hellip;</p>'));
        $this->assertSame('short', Post::noteSize('<p>' . str_repeat('a', 160) . '</p>'));
    }

    public function testALongerNoteDoesNot(): void
    {
        $this->assertSame('', Post::noteSize('<p>' . str_repeat('a', 161) . '</p>'));
        $this->assertSame('', Post::noteSize('<p>' . str_repeat('word ', 20) . '</p><p>' . str_repeat('more ', 20) . '</p>'));
    }

    /** A photo post's body is only its picture, which has no words to set large. */
    public function testANoteWithNoTextIsNotShort(): void
    {
        $this->assertSame('', Post::noteSize('<p><img src="/media/a.jpg" alt=""></p>'));
    }

    public function testAPhotosShapeIsReadFromTheFile(): void
    {
        $dir = sys_get_temp_dir() . '/clodd-ar-' . bin2hex(random_bytes(4));
        mkdir($dir);
        try {
            $img = imagecreatetruecolor(400, 300);
            $this->assertNotFalse($img);
            imagepng($img, $dir . '/wide.png');

            $this->assertSame(1.3333, ImageTag::aspectRatio($dir, '/media/wide.png'));
            $this->assertNull(ImageTag::aspectRatio($dir, '/media/missing.png'), 'A missing file has no shape.');
            $this->assertNull(ImageTag::aspectRatio($dir, 'https://example.com/a.png'), 'A remote picture is not measured.');
        } finally {
            @unlink($dir . '/wide.png');
            @rmdir($dir);
        }
    }
}
