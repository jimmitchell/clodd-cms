<?php

declare(strict_types=1);

namespace CMS;

use RuntimeException;

/**
 * Removes what a camera writes about the person holding it.
 *
 * A phone photo carries the coordinates it was taken at, the time, and the
 * device. The library serves originals, so an upload stored as it arrived
 * published all of that: three photos did, until 1.72.0.
 *
 * The picture itself is never re-encoded. These are container edits: the
 * metadata is left out and every byte of image data is copied as it was, so
 * there is no quality loss and no need for GD or the exif extension.
 *
 * Kept, because dropping them changes how the picture looks: the color profile,
 * and the orientation flag, which is written back on its own when a photo
 * relies on it.
 *
 * Not covered: GIF and audio files, which do not carry coordinates in practice,
 * and telemetry recorded as a *track* of a movie, as some action cameras do.
 */
final class MediaMetadata
{
    private const CHUNK = 65536;

    /**
     * The optional chunks that affect how a picture is drawn. Anything else a
     * writer added is dropped: both formats let software invent its own, so a
     * list of what to remove would always be missing one.
     */
    private const PNG_KEEP  = [
        'tRNS', 'cHRM', 'gAMA', 'iCCP', 'sBIT', 'sRGB', 'cICP', 'mDCV', 'cLLI',
        'bKGD', 'hIST', 'pHYs', 'sPLT', 'acTL', 'fcTL', 'fdAT',
    ];
    private const WEBP_KEEP = ['VP8 ', 'VP8L', 'ICCP', 'ANIM', 'ANMF', 'ALPH'];

    /** The uuid box Adobe's XMP travels in inside an MPEG-4 file. */
    private const XMP_UUID = "\xBE\x7A\xCF\xCB\x97\xA9\x42\xE8\x9C\x71\x99\x94\x91\xE3\xAF\xAC";

    /**
     * Strip $path in place. Returns true when the file changed.
     *
     * @throws RuntimeException when the file is too malformed to be sure of.
     *         Callers refuse the upload: a file whose metadata cannot be found
     *         cannot be said to have none.
     */
    public static function strip(string $path, string $mime): bool
    {
        return match ($mime) {
            'image/jpeg' => self::rewrite($path, self::stripJpeg(...)),
            'image/png'  => self::rewrite($path, self::stripPng(...)),
            'image/webp' => self::rewrite($path, self::stripWebp(...)),
            'video/mp4', 'video/quicktime' => self::blankMovieMetadata($path),
            default      => false,
        };
    }

    /**
     * Run $strip into a sibling file and swap it in only if something went.
     *
     * A sibling, so the rename is atomic and a failure part-way leaves the
     * original whole. The leading dot keeps nginx from serving it meanwhile.
     *
     * @param callable(resource, resource): bool $strip true when it dropped anything
     */
    private static function rewrite(string $path, callable $strip): bool
    {
        $in  = @fopen($path, 'rb');
        $tmp = dirname($path) . '/.strip_' . bin2hex(random_bytes(6));
        $out = $in === false ? false : @fopen($tmp, 'xb');
        if ($in === false || $out === false) {
            if ($in !== false) {
                fclose($in);
            }
            throw new RuntimeException('Could not open the file to remove its metadata.');
        }

        try {
            $changed = $strip($in, $out);
            $flushed = fflush($out);
        } catch (RuntimeException $e) {
            fclose($in);
            fclose($out);
            @unlink($tmp);
            throw $e;
        }
        fclose($in);
        fclose($out);

        if (!$changed) {
            @unlink($tmp);
            return false;
        }

        $mode = @fileperms($path);
        if (!$flushed || ($mode !== false && !@chmod($tmp, $mode & 0777)) || !@rename($tmp, $path)) {
            @unlink($tmp);
            throw new RuntimeException('Could not save the file without its metadata.');
        }
        clearstatcache(true, $path);

        return true;
    }

    // ── JPEG ──────────────────────────────────────────────────────────────────

    /**
     * Copy a JPEG segment by segment, leaving out the ones that describe it.
     *
     * Copying stops at the end-of-image marker. Phones append further pictures
     * after it (depth and brightness maps), each free to carry its own Exif.
     *
     * @param resource $in
     * @param resource $out
     */
    private static function stripJpeg($in, $out): bool
    {
        if (fread($in, 2) !== "\xFF\xD8") {
            throw new RuntimeException('The image is damaged: not a JPEG.');
        }

        $head        = "\xFF\xD8";
        $segments    = '';
        $orientation = 1;
        $changed     = false;
        $started     = false;

        $marker = self::nextMarker($in);
        while ($marker !== null) {
            if ($marker === 0xD9) {
                break;
            }
            // Markers with no payload.
            if ($marker === 0x01 || ($marker >= 0xD0 && $marker <= 0xD7)) {
                $marker = self::nextMarker($in);
                continue;
            }

            $sizeBytes = self::read($in, 2);
            $size      = unpack('n', $sizeBytes)[1];
            if ($size < 2) {
                throw new RuntimeException('The image is damaged: bad segment length.');
            }
            $body = $size > 2 ? self::read($in, $size - 2) : '';

            if (self::isDescriptiveJpegSegment($marker, $body)) {
                $changed = true;
                if ($marker === 0xE1 && str_starts_with($body, "Exif\0\0")) {
                    $orientation = self::orientation(substr($body, 6));
                }
                $marker = self::nextMarker($in);
                continue;
            }

            $segment = "\xFF" . chr($marker) . $sizeBytes . $body;
            if ($marker !== 0xDA) {
                // Held until the first scan, so the orientation flag can go in
                // front wherever the Exif turned up. Headers only: kilobytes.
                if ($started) {
                    self::write($out, $segment);
                } else {
                    $segments .= $segment;
                }
                $marker = self::nextMarker($in);
                continue;
            }

            if (!$started) {
                $flag = '';
                if ($orientation !== 1) {
                    $exif = "Exif\0\0" . self::orientationTiff($orientation);
                    $flag = "\xFF\xE1" . pack('n', strlen($exif) + 2) . $exif;
                }
                // JFIF, when present, has to stay the first segment.
                $at = str_starts_with($segments, "\xFF\xE0") ? 2 + unpack('n', substr($segments, 2, 2))[1] : 0;
                self::write($out, $head . substr($segments, 0, $at) . $flag . substr($segments, $at));
                $started = true;
            }
            self::write($out, $segment);
            $marker = self::copyScan($in, $out);
        }

        if (!$started) {
            throw new RuntimeException('The image is damaged: no picture in it.');
        }
        self::write($out, "\xFF\xD9");

        // Anything after the end marker was left behind.
        if ($marker === 0xD9 && fread($in, 1) !== '') {
            $changed = true;
        }

        // The flag this writes back is itself Exif, so a second pass finds it
        // and would call the file changed every time. Same length, same file.
        if ($changed && $orientation !== 1) {
            $changed = (int) (fstat($in)['size'] ?? 0) !== (int) ftell($out);
        }

        return $changed;
    }

    /** Segments that say something *about* the picture rather than draw it. */
    private static function isDescriptiveJpegSegment(int $marker, string $body): bool
    {
        if ($marker === 0xFE) {
            return true;                                 // comment
        }
        if ($marker < 0xE0 || $marker > 0xEF) {
            return false;                                // tables and frames
        }

        return match ($marker) {
            0xE0, 0xEE => false,                         // JFIF, Adobe color transform
            0xE2       => !str_starts_with($body, "ICC_PROFILE\0"),
            default    => true,                          // Exif, XMP, IPTC, maker blocks
        };
    }

    /**
     * The next marker byte, or null at the end of the file. Stray bytes before
     * it are passed over and not copied, as every decoder does.
     *
     * @param resource $in
     */
    private static function nextMarker($in): ?int
    {
        do {
            $byte = fread($in, 1);
            if ($byte === '' || $byte === false) {
                return null;
            }
        } while ($byte !== "\xFF");

        do {
            $byte = fread($in, 1);
        } while ($byte === "\xFF");

        return $byte === '' || $byte === false ? null : ord($byte);
    }

    /**
     * Copy one scan's compressed data and return the marker that ends it, or
     * null when the file stops first, as a truncated download does.
     *
     * @param resource $in
     * @param resource $out
     */
    private static function copyScan($in, $out): ?int
    {
        while (true) {
            $start = (int) ftell($in);
            $chunk = fread($in, self::CHUNK);
            if ($chunk === '' || $chunk === false) {
                return null;
            }

            // In scan data an 0xFF byte is followed by 0x00, or is a restart.
            if (preg_match('/\xFF+[^\x00\xD0-\xD7\xFF]/', $chunk, $m, PREG_OFFSET_CAPTURE) === 1) {
                self::write($out, substr($chunk, 0, $m[0][1]));
                fseek($in, $start + $m[0][1] + strlen($m[0][0]));
                return ord($m[0][0][-1]);
            }

            // A marker can straddle two reads: leave trailing 0xFFs for the next.
            $keep = strlen(rtrim($chunk, "\xFF"));
            if ($keep === 0 || $keep === strlen($chunk) || feof($in)) {
                self::write($out, $chunk);
                continue;
            }
            self::write($out, substr($chunk, 0, $keep));
            fseek($in, $start + $keep);
        }
    }

    // ── PNG ───────────────────────────────────────────────────────────────────

    /**
     * @param resource $in
     * @param resource $out
     */
    private static function stripPng($in, $out): bool
    {
        $signature = "\x89PNG\r\n\x1a\n";
        if (fread($in, 8) !== $signature) {
            throw new RuntimeException('The image is damaged: not a PNG.');
        }
        self::write($out, $signature);

        $changed = false;
        while (true) {
            $header = fread($in, 8);
            if ($header === '' || $header === false) {
                return $changed;                         // truncated, but nothing hidden
            }
            if (strlen($header) < 8) {
                return true;
            }
            $size = unpack('N', $header)[1];
            $type = substr($header, 4, 4);

            if ($type === 'eXIf') {
                $tiff = self::read($in, $size);
                self::read($in, 4);
                $flag = self::orientation($tiff);
                $keep = $flag === 1 ? '' : self::orientationTiff($flag);
                if ($keep !== '') {
                    self::write($out, pack('N', strlen($keep)) . 'eXIf' . $keep . pack('N', crc32('eXIf' . $keep)));
                }
                $changed = $changed || $keep !== $tiff;
                continue;
            }
            // A capital first letter marks a chunk the picture cannot do without.
            if (!ctype_upper($type[0]) && !in_array($type, self::PNG_KEEP, true)) {
                if (fseek($in, $size + 4, SEEK_CUR) !== 0) {
                    throw new RuntimeException('The image is damaged: bad chunk length.');
                }
                $changed = true;
                continue;
            }

            self::write($out, $header);
            self::copy($in, $out, $size + 4);

            if ($type === 'IEND') {
                return fread($in, 1) !== '' || $changed;
            }
        }
    }

    // ── WebP ──────────────────────────────────────────────────────────────────

    /**
     * @param resource $in
     * @param resource $out
     */
    private static function stripWebp($in, $out): bool
    {
        $header = self::read($in, 12);
        if (!str_starts_with($header, 'RIFF') || substr($header, 8) !== 'WEBP') {
            throw new RuntimeException('The image is damaged: not a WebP.');
        }
        $end = 8 + unpack('V', substr($header, 4, 4))[1];
        self::write($out, $header);

        $changed   = false;
        $flagsAt   = null;
        $flags     = 0;
        $keptExif  = false;

        while ((int) ftell($in) + 8 <= $end) {
            $chunk = fread($in, 8);
            if ($chunk === false || strlen($chunk) < 8) {
                break;
            }
            $type = substr($chunk, 0, 4);
            $size = unpack('V', substr($chunk, 4, 4))[1];
            $pad  = $size + ($size & 1);

            if ($type === 'EXIF') {
                $raw  = substr(self::read($in, $pad), 0, $size);
                $tiff = str_starts_with($raw, "Exif\0\0") ? substr($raw, 6) : $raw;
                $flag = self::orientation($tiff);
                $keep = $flag === 1 ? '' : self::orientationTiff($flag);
                if ($keep !== '') {
                    self::write($out, 'EXIF' . pack('V', strlen($keep)) . $keep);
                    $keptExif = true;
                }
                $changed = $changed || $keep !== $raw;
                continue;
            }
            if ($type === 'VP8X') {
                $body    = self::read($in, $pad);
                $flags   = ord($body[0] ?? "\0");
                $flagsAt = (int) ftell($out) + 8;
                self::write($out, $chunk . $body);
                continue;
            }

            if (!in_array($type, self::WEBP_KEEP, true)) {
                fseek($in, $pad, SEEK_CUR);
                $changed = true;
                continue;
            }

            self::write($out, $chunk);
            self::copy($in, $out, $pad);
        }

        if (fread($in, 1) !== '') {
            $changed = true;
        }

        $size = (int) ftell($out);
        fseek($out, 4);
        self::write($out, pack('V', $size - 8));
        if ($flagsAt !== null) {
            fseek($out, $flagsAt);
            self::write($out, chr(($flags & ~0x0C) | ($keptExif ? 0x08 : 0)));
        }

        return $changed;
    }

    // ── MPEG-4 and QuickTime ──────────────────────────────────────────────────

    /**
     * Turn a movie's descriptive boxes into empty space of the same size.
     *
     * Same size because a movie's index holds absolute offsets into the file:
     * removing a box would shift the footage out from under them. 'free' is the
     * format's own word for padding, so players step over it.
     */
    private static function blankMovieMetadata(string $path): bool
    {
        $file = @fopen($path, 'r+b');
        if ($file === false) {
            throw new RuntimeException('Could not open the file to remove its metadata.');
        }

        try {
            $size = (int) (fstat($file)['size'] ?? 0);
            return self::blankBoxes($file, 0, $size, '');
        } finally {
            fclose($file);
        }
    }

    /** @param resource $file */
    private static function blankBoxes($file, int $from, int $to, string $parent): bool
    {
        $changed = false;
        $indexed = false;

        for ($at = $from; $at + 8 <= $to; $at += $size) {
            fseek($file, $at);
            $header = self::read($file, 8);
            $size   = unpack('N', $header)[1];
            $type   = substr($header, 4, 4);
            $head   = 8;

            if ($size === 1) {
                $size = unpack('J', self::read($file, 8))[1];
                $head = 16;
            } elseif ($size === 0) {
                // To the end of the file. Inside a box it is a terminator.
                if ($parent !== '') {
                    break;
                }
                $size = $to - $at;
            }
            if ($size < $head || $size > $to - $at) {
                // Footage cut short, or junk after the index, has nothing left
                // to find. A bad length before that means it cannot be read.
                if ($parent === '' && ($type === 'mdat' || $indexed)) {
                    break;
                }
                throw new RuntimeException('The video is damaged: bad box length.');
            }

            $describes = in_array($type, ['udta', 'meta'], true);
            if ($type === 'uuid') {
                $describes = $size >= $head + 16 && self::read($file, 16) === self::XMP_UUID;
            }

            if ($describes) {
                fseek($file, $at + 4);
                self::write($file, 'free');
                fseek($file, $at + $head);
                for ($left = $size - $head; $left > 0; $left -= self::CHUNK) {
                    self::write($file, str_repeat("\0", min($left, self::CHUNK)));
                }
                $changed = true;
            } elseif ($type === 'moov' || $type === 'trak') {
                $changed = self::blankBoxes($file, $at + $head, $at + $size, $type) || $changed;
                $indexed = true;
            }
        }

        return $changed;
    }

    // ── Orientation ───────────────────────────────────────────────────────────

    /** The orientation flag in a block of Exif (1–8), or 1 when there is none. */
    private static function orientation(string $tiff): int
    {
        $little = str_starts_with($tiff, "II*\0");
        if (!$little && !str_starts_with($tiff, "MM\0*")) {
            return 1;
        }
        $short = $little ? 'v' : 'n';
        $long  = $little ? 'V' : 'N';

        $at = unpack($long, substr($tiff, 4, 4) . "\0\0\0\0")[1];
        if ($at + 2 > strlen($tiff)) {
            return 1;
        }
        $count = unpack($short, substr($tiff, $at, 2))[1];

        for ($i = 0; $i < $count; $i++) {
            $entry = substr($tiff, $at + 2 + $i * 12, 12);
            if (strlen($entry) < 12) {
                break;
            }
            if (unpack($short, $entry)[1] === 0x0112) {
                $value = unpack($short, substr($entry, 8, 2))[1];
                return $value >= 1 && $value <= 8 ? $value : 1;
            }
        }

        return 1;
    }

    /** The smallest Exif that can say which way up a picture goes, and nothing else. */
    private static function orientationTiff(int $orientation): string
    {
        return "MM\0*" . pack('N', 8)                    // header, first directory
            . pack('n', 1)                               // one entry
            . pack('nnNnn', 0x0112, 3, 1, $orientation, 0)
            . pack('N', 0);                              // no further directory
    }

    // ── Streams ───────────────────────────────────────────────────────────────

    /** @param resource $in */
    private static function read($in, int $bytes): string
    {
        $data = '';
        while (strlen($data) < $bytes) {
            $part = fread($in, $bytes - strlen($data));
            if ($part === '' || $part === false) {
                throw new RuntimeException('The file is damaged: it ends too soon.');
            }
            $data .= $part;
        }

        return $data;
    }

    /** @param resource $out */
    private static function write($out, string $data): void
    {
        if ($data !== '' && fwrite($out, $data) !== strlen($data)) {
            throw new RuntimeException('Could not write the file. The disk may be full.');
        }
    }

    /**
     * Copy up to $bytes, tolerating a file that stops short.
     *
     * @param resource $in
     * @param resource $out
     */
    private static function copy($in, $out, int $bytes): void
    {
        while ($bytes > 0) {
            $part = fread($in, min($bytes, self::CHUNK));
            if ($part === '' || $part === false) {
                return;
            }
            self::write($out, $part);
            $bytes -= strlen($part);
        }
    }
}
