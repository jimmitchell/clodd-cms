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

    public function testThreeOrFewerPhotosShareOneRow(): void
    {
        $this->assertSame([], ImageTag::photoRows([]));
        $this->assertSame([[0]], ImageTag::photoRows([0.75]));
        $this->assertSame([[0, 1, 2]], ImageTag::photoRows([1.5, 0.75, 1.3333]));
    }

    /**
     * The post that prompted this: four landscapes and a portrait fourth. Three
     * then two would put the portrait beside one landscape, in a row almost
     * twice as tall as the first; two then three shares its height across three.
     */
    public function testAPortraitIsPlacedWhereItEvensTheRows(): void
    {
        $this->assertSame(
            [[0, 1], [2, 3, 4]],
            ImageTag::photoRows([1.3333, 1.3333, 1.3333, 0.75, 1.3333])
        );
    }

    public function testMorePhotosBreakIntoRowsOfTwoOrThreeInOrder(): void
    {
        $this->assertSame([[0, 1], [2, 3]], ImageTag::photoRows(array_fill(0, 4, 1.5)));
        $this->assertSame([[0, 1, 2], [3, 4, 5]], ImageTag::photoRows(array_fill(0, 6, 1.5)));

        foreach (range(4, 12) as $n) {
            $rows = ImageTag::photoRows(array_fill(0, $n, 1.3333));
            $this->assertSame(range(0, $n - 1), array_merge(...$rows), "$n photos keep their order, each once");
            $this->assertCount((int) ceil($n / 3), $rows, "$n photos make ceil(n/3) rows");
            foreach ($rows as $row) {
                $this->assertContains(count($row), [2, 3], "$n photos: no row of one, none past three");
            }
        }
    }

    public function testAPhotoOfUnknownShapeCountsAsSquare(): void
    {
        $this->assertSame(
            ImageTag::photoRows([1.0, 1.0, 1.0, 1.0, 1.0]),
            ImageTag::photoRows([null, 1.0, null, 1.0, null])
        );
    }
}
