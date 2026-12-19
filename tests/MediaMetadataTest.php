<?php

declare(strict_types=1);

namespace CMS\Tests;

use CMS\Media;
use CMS\MediaMetadata;
use PHPUnit\Framework\TestCase;

/**
 * Nothing an upload says about where it was taken may reach the public site.
 *
 * The files are built here a byte at a time: the code under test edits
 * containers and never looks at a pixel, and this way each one holds exactly
 * the part a test is about. SECRET stands in for the coordinates.
 */
final class MediaMetadataTest extends TestCase
{
    private const SECRET = '51.5007N-0.1246W';

    private string $path = '';

    protected function setUp(): void
    {
        $this->path = (string) tempnam(sys_get_temp_dir(), 'clodd_meta_');
    }

    protected function tearDown(): void
    {
        @unlink($this->path);
    }

    private function strip(string $bytes, string $mime, bool $expectChange = true): string
    {
        file_put_contents($this->path, $bytes);
        $this->assertSame($expectChange, MediaMetadata::strip($this->path, $mime));
        $result = (string) file_get_contents($this->path);

        $this->assertStringNotContainsString(self::SECRET, $result);
        $this->assertFalse(MediaMetadata::strip($this->path, $mime), 'a second pass finds nothing');
        $this->assertSame([], glob(dirname($this->path) . '/.strip_*'), 'no temp file left behind');

        return $result;
    }

    /** Exif holding an orientation and the secret. */
    private function tiff(int $orientation, bool $little = false): string
    {
        return $little
            ? "II*\0" . pack('V', 8) . pack('v', 1) . pack('vvVvv', 0x0112, 3, 1, $orientation, 0) . pack('V', 0) . self::SECRET
            : "MM\0*" . pack('N', 8) . pack('n', 1) . pack('nnNnn', 0x0112, 3, 1, $orientation, 0) . pack('N', 0) . self::SECRET;
    }

    // ── JPEG ──────────────────────────────────────────────────────────────────

    private function segment(int $marker, string $body): string
    {
        return "\xFF" . chr($marker) . pack('n', strlen($body) + 2) . $body;
    }

    public function testJpeg(): void
    {
        $jfif  = $this->segment(0xE0, "JFIF\0\1\1\0\0\1\0\1\0\0");
        $icc   = $this->segment(0xE2, "ICC_PROFILE\0\1\1colors");
        $adobe = $this->segment(0xEE, "Adobe\0d\0\0\0\0\1");
        $table = $this->segment(0xDB, str_repeat("\x10", 65));
        // Stuffed and restart bytes are data; the second scan is progressive.
        $scan1 = $this->segment(0xDA, "\1\1\0\0\x3F\0") . "ab\xFF\x00cd\xFF\xD0ef";
        $scan2 = $this->segment(0xC4, 'huffman') . $this->segment(0xDA, "\1\1\0\0\x3F\0") . "gh\xFF\x00";

        $clean = "\xFF\xD8" . $jfif . $icc . $adobe . $table . $scan1 . $scan2 . "\xFF\xD9";
        $this->strip($clean, 'image/jpeg', false);

        $result = $this->strip(
            "\xFF\xD8" . $jfif
            . $this->segment(0xE1, "Exif\0\0" . $this->tiff(1))
            . $this->segment(0xE1, "http://ns.adobe.com/xap/1.0/\0" . self::SECRET)
            . $icc
            . $this->segment(0xE2, "MPF\0" . self::SECRET)
            . $this->segment(0xED, 'Photoshop 3.0' . self::SECRET)
            . $this->segment(0xFE, self::SECRET)
            . $adobe . $table . $scan1 . $scan2 . "\xFF\xD9"
            // What a phone appends: another whole picture, with its own Exif.
            . "\xFF\xD8" . $this->segment(0xE1, "Exif\0\0" . $this->tiff(1)) . "\xFF\xD9",
            'image/jpeg'
        );

        $this->assertSame($clean, $result);
    }

    /** Drop the flag and every portrait photo is published on its side. */
    public function testARotatedPhotoStaysRotated(): void
    {
        foreach ([true, false] as $little) {
            $jfif   = $this->segment(0xE0, "JFIF\0\1\1\0\0\1\0\1\0\0");
            $scan   = $this->segment(0xDA, "\1\1\0\0\x3F\0") . "abc\xFF\xD9";
            $result = $this->strip(
                "\xFF\xD8" . $jfif . $this->segment(0xE1, "Exif\0\0" . $this->tiff(6, $little)) . $scan,
                'image/jpeg'
            );

            $flag = "Exif\0\0MM\0*" . pack('N', 8) . pack('n', 1) . pack('nnNnn', 0x0112, 3, 1, 6, 0) . pack('N', 0);
            $this->assertSame("\xFF\xD8" . $jfif . $this->segment(0xE1, $flag) . $scan, $result);
        }
    }

    /** The marker that ends a scan can fall either side of a read. */
    public function testAScanLongerThanOneRead(): void
    {
        foreach ([65533, 65534, 65535, 65536, 65537] as $length) {
            $head  = "\xFF\xD8" . $this->segment(0xDA, "\1\1\0\0\x3F\0");
            $data  = str_repeat('x', $length);
            $this->assertSame(
                $head . $data . "\xFF\xD9",
                $this->strip($head . $data . "\xFF" . substr($this->segment(0xFE, self::SECRET), 1) . "\xFF\xD9", 'image/jpeg'),
                (string) $length
            );
            $this->strip($head . $data . "\xFF\x00" . $data . "\xFF\xD9", 'image/jpeg', false);
        }
    }

    public function testADamagedPictureIsRefusedAndLeftAlone(): void
    {
        foreach (["not a jpeg", "\xFF\xD8\xFF\xE1\xFF\xFFshort", "\xFF\xD8\xFF\xD9"] as $bytes) {
            file_put_contents($this->path, $bytes);
            try {
                MediaMetadata::strip($this->path, 'image/jpeg');
                $this->fail('expected a refusal');
            } catch (\RuntimeException $e) {
                $this->assertStringContainsString('damaged', $e->getMessage());
            }
            $this->assertSame($bytes, file_get_contents($this->path));
        }
    }

    public function testPermissionsSurvive(): void
    {
        file_put_contents($this->path, "\xFF\xD8" . $this->segment(0xFE, 'x') . $this->segment(0xDA, 'y') . "z\xFF\xD9");
        chmod($this->path, 0664);
        MediaMetadata::strip($this->path, 'image/jpeg');
        clearstatcache();

        $this->assertSame(0664, fileperms($this->path) & 0777);
    }

    // ── PNG and WebP ──────────────────────────────────────────────────────────

    private function chunk(string $type, string $body): string
    {
        return pack('N', strlen($body)) . $type . $body . pack('N', crc32($type . $body));
    }

    public function testPng(): void
    {
        $start = "\x89PNG\r\n\x1a\n" . $this->chunk('IHDR', str_repeat("\1", 13)) . $this->chunk('iCCP', 'colors');
        $end   = $this->chunk('IDAT', 'pixels') . $this->chunk('IEND', '');
        $this->strip($start . $end, 'image/png', false);

        $noise = '';
        foreach (['tEXt', 'zTXt', 'iTXt', 'tIME', 'caBX', 'prVt'] as $type) {
            $noise .= $this->chunk($type, self::SECRET);
        }
        $this->assertSame(
            $start . $end,
            $this->strip($start . $noise . $this->chunk('eXIf', $this->tiff(1)) . $end . self::SECRET, 'image/png')
        );

        $rotated = $this->strip($start . $this->chunk('eXIf', $this->tiff(8)) . $end, 'image/png');
        $this->assertStringContainsString('eXIf', $rotated);
    }

    public function testWebp(): void
    {
        $riff = static function (array $chunks): string {
            $body = 'WEBP';
            foreach ($chunks as [$type, $data]) {
                $body .= $type . pack('V', strlen($data)) . $data . (strlen($data) % 2 ? "\0" : '');
            }
            return 'RIFF' . pack('V', strlen($body)) . $body;
        };
        $vp8x  = static fn (int $flags): array => ['VP8X', chr($flags) . str_repeat("\0", 9)];
        $image = ['VP8 ', 'odd'];

        $this->strip($riff([$image]), 'image/webp', false);
        $this->assertSame(
            $riff([$vp8x(0x20), ['ICCP', 'colors'], $image]),
            $this->strip($riff([$vp8x(0x2C), ['ICCP', 'colors'], $image, ['EXIF', $this->tiff(1)], ['XMP ', self::SECRET], ['C2PA', self::SECRET]]), 'image/webp')
        );

        $rotated = $this->strip($riff([$vp8x(0x0C), $image, ['EXIF', $this->tiff(3)], ['XMP ', self::SECRET]]), 'image/webp');
        $this->assertSame(0x08, ord($rotated[20]), 'it says it has Exif, and no longer XMP');
    }

    // ── Movies ────────────────────────────────────────────────────────────────

    private function box(string $type, string $body): string
    {
        return pack('N', 8 + strlen($body)) . $type . $body;
    }

    /** The index holds absolute offsets, so not a byte of footage may move. */
    public function testMovieKeepsItsLayout(): void
    {
        $xmp   = "\xBE\x7A\xCF\xCB\x97\xA9\x42\xE8\x9C\x71\x99\x94\x91\xE3\xAF\xAC";
        $ftyp  = $this->box('ftyp', "qt  \0\0\0\0qt  ");
        $moov  = fn (string $type, string $inner): string => $this->box('moov',
            $this->box('mvhd', 'header')
            . $this->box('trak', $this->box('tkhd', 'track') . $this->box($type, $inner))
            . $this->box($type, $inner));
        $tail  = $this->box('uuid', 'sixteen bytes id' . 'kept');
        $mdat  = pack('N', 1) . 'mdat' . pack('J', 16 + 7) . 'footage';
        $blank = str_repeat("\0", strlen(self::SECRET));

        foreach (['udta', 'meta'] as $type) {
            $this->assertSame(
                $ftyp . $moov('free', $blank) . $this->box('free', str_repeat("\0", 16) . $blank) . $tail . $mdat,
                $this->strip(
                    $ftyp . $moov($type, self::SECRET) . $this->box('uuid', $xmp . self::SECRET) . $tail . $mdat,
                    'video/quicktime'
                )
            );
        }
        $this->strip($ftyp . $mdat . $this->box('moov', $this->box('mvhd', 'header')), 'video/mp4', false);
    }

    public function testADamagedMovieIndexIsRefused(): void
    {
        file_put_contents($this->path, $this->box('ftyp', 'mp42') . $this->box('moov', pack('N', 9999) . 'udta' . self::SECRET));
        $this->expectException(\RuntimeException::class);
        MediaMetadata::strip($this->path, 'video/mp4');
    }

    // ── Where it is called ────────────────────────────────────────────────────

    /** Three ways in, and the WebP copies must not be mistaken for the fix. */
    public function testEveryUploadPathStrips(): void
    {
        $media  = (string) file_get_contents(__DIR__ . '/../src/Media.php');
        $xmlrpc = (string) file_get_contents(__DIR__ . '/../src/XmlRpcServer.php');

        $this->assertSame(2, substr_count($media, '$this->stripMetadata($destPath, $mimeType);'));
        $this->assertStringContainsString('MediaMetadata::strip($path, $mimeType);', $xmlrpc);
    }

    // ── Pictures too big to open ──────────────────────────────────────────────

    public function testAHugePictureIsNotOpened(): void
    {
        $png = fn (int $w, int $h): string => "\x89PNG\r\n\x1a\n"
            . $this->chunk('IHDR', pack('NNCCCCC', $w, $h, 8, 2, 0, 0, 0)) . $this->chunk('IEND', '');

        file_put_contents($this->path, $png(8064, 6048));
        $this->assertTrue(Media::isSafeToDecode($this->path), 'a 48-megapixel phone photo');

        file_put_contents($this->path, $png(20000, 20000));
        $this->assertFalse(Media::isSafeToDecode($this->path));

        file_put_contents($this->path, 'not a picture');
        $this->assertFalse(Media::isSafeToDecode($this->path));
    }

    public function testEveryDecodeIsGuarded(): void
    {
        foreach (glob(__DIR__ . '/../src/*.php') ?: [] as $file) {
            $source = (string) file_get_contents($file);
            if (preg_match('/@imagecreatefrom\w+\(/', $source) === 1) {
                $this->assertStringContainsString('isSafeToDecode(', $source, basename($file));
            }
        }
    }
}
