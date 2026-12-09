<?php

declare(strict_types=1);

namespace CMS;

/**
 * Builds the markup for a single image, shared by the Markdown renderer and the
 * post templates.
 *
 * Photo posts used to emit a bare <img src> straight from post_photos: no
 * dimensions (so every photo card shifted the layout as it loaded) and no WebP
 * (so the original JPEG went over the wire at full size). The Markdown path had
 * done both properly for a long time via ImageRenderer; this is that logic
 * lifted out so there is one implementation instead of two.
 *
 * For a local /media/ file it produces:
 *   - width/height, to reserve the box before the bytes arrive
 *   - a <picture> with a WebP <source> when a sibling exists
 *   - a srcset when a narrow variant exists, so phones fetch the small one
 */
final class ImageTag
{
    /** Width of the narrow WebP variant written by Media::generateWebp(). */
    public const NARROW_WIDTH = 800;

    /**
     * getimagesize() reads from disk, and the same file is rendered many times
     * per build — once per post, again per feed, again per archive page. Keyed
     * by absolute path; a build is short enough that staleness is not a concern.
     *
     * @var array<string, array{0:int,1:int}|null>
     */
    private static array $dimensions = [];

    /**
     * @param array<string,string|int> $attrs extra attributes for the <img>
     */
    public static function render(string $mediaDir, string $url, string $alt, array $attrs = []): string
    {
        $img = array_merge([
            'src'      => $url,
            'alt'      => $alt,
            'loading'  => 'lazy',
            'decoding' => 'async',
        ], $attrs);

        // 'sizes' belongs on the <source>, not the <img>.
        $sizes = (string) ($img['sizes'] ?? '');
        unset($img['sizes']);

        if (!str_starts_with($url, '/media/')) {
            return self::img($img);
        }

        $filename = basename(rawurldecode($url));
        $path     = rtrim($mediaDir, '/\\') . '/' . $filename;

        if (!is_file($path)) {
            return self::img($img);
        }

        $size = self::dimensions($path);
        if ($size !== null) {
            $img['width']  = $size[0];
            $img['height'] = $size[1];
        }

        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        if (!in_array($ext, ['jpg', 'jpeg', 'png'], true)) {
            return self::img($img);
        }

        $webpPath = preg_replace('/\.[^.]+$/', '.webp', $path);
        $webpUrl  = preg_replace('/\.[^.]+$/', '.webp', $url);
        if ($webpPath === null || $webpUrl === null || !is_file($webpPath)) {
            return self::img($img);
        }

        return self::picture($webpPath, $webpUrl, $img, $sizes);
    }

    /**
     * Width over height for a picture in the media library, or null when it
     * cannot be read (a remote URL, a missing file, not an image).
     *
     * A photo post's own page lines its pictures up in a row at one shared
     * height without cropping any of them, and that only works if each takes
     * width in proportion to its shape. CSS cannot read an <img>'s width and
     * height attributes into a flex ratio everywhere yet, so the template
     * writes this as `--ar` on the figure. Shares the getimagesize() cache with
     * render(), so asking costs nothing the build was not already paying.
     */
    public static function aspectRatio(string $mediaDir, string $url): ?float
    {
        if (!str_starts_with($url, '/media/')) {
            return null;
        }

        $path = rtrim($mediaDir, '/\\') . '/' . basename(rawurldecode($url));
        if (!is_file($path)) {
            return null;
        }

        $size = self::dimensions($path);
        if ($size === null || $size[1] === 0) {
            return null;
        }

        return round($size[0] / $size[1], 4);
    }

    /**
     * Split a photo post's pictures into rows for its own page, in order.
     *
     * Each row shares one height and nothing in it is cropped (see
     * .post__photos in theme.css), so a row's height is the column width over
     * the sum of its pictures' ratios. Three or fewer pictures are one row. Past
     * that, a single row would make each picture too small to see, so they are
     * broken into ceil(n / 3) rows of two or three. Of the ways to do that
     * without reordering anything, this picks the one whose rows come out
     * closest to the same height. A portrait among landscapes then lands in a
     * row of three, where its height is shared, rather than beside one other
     * picture, where it would make that row twice as tall as the rest.
     *
     * The two-column grid this replaced put each picture in a cell of its own
     * height, so a portrait left a hole beside it and an odd count left one
     * alone at the bottom.
     *
     * @param list<?float> $ratios width over height per picture, null if unknown
     * @return list<list<int>> rows of indexes into $ratios
     */
    public static function photoRows(array $ratios): array
    {
        $n = count($ratios);
        if ($n <= 3) {
            return $n === 0 ? [] : [range(0, $n - 1)];
        }

        // An unknown shape is treated as square, as the stylesheet does.
        $ar   = array_map(static fn (?float $r): float => ($r !== null && $r > 0) ? $r : 1.0, $ratios);
        $rows = (int) ceil($n / 3);

        $best = null;
        $bestCost = INF;
        foreach (self::rowSizes($n, $rows) as $sizes) {
            $heights = [];
            $start   = 0;
            foreach ($sizes as $size) {
                $heights[] = 1 / array_sum(array_slice($ar, $start, $size));
                $start    += $size;
            }
            $mean = array_sum($heights) / $rows;
            $cost = 0.0;
            foreach ($heights as $h) {
                $cost += ($h - $mean) ** 2;
            }
            // Strictly less: on a tie the first found wins, and rowSizes()
            // yields the fuller rows first, so the bigger rows lead.
            if ($cost < $bestCost) {
                $bestCost = $cost;
                $best     = $sizes;
            }
        }

        $out   = [];
        $start = 0;
        foreach ($best ?? [] as $size) {
            $out[] = range($start, $start + $size - 1);
            $start += $size;
        }
        return $out;
    }

    /**
     * Every way to write $n as $rows ordered parts of two or three, fuller rows
     * first. A caller with n >= 4 and rows = ceil(n / 3) always gets at least
     * one: 2 * rows <= n <= 3 * rows holds for every such n.
     *
     * @return \Generator<int, list<int>>
     */
    private static function rowSizes(int $n, int $rows): \Generator
    {
        if ($rows === 1) {
            if ($n >= 2 && $n <= 3) {
                yield [$n];
            }
            return;
        }
        foreach ([3, 2] as $size) {
            $rest = $n - $size;
            if ($rest >= 2 * ($rows - 1) && $rest <= 3 * ($rows - 1)) {
                foreach (self::rowSizes($rest, $rows - 1) as $tail) {
                    yield [$size, ...$tail];
                }
            }
        }
    }

    /** <picture> with a WebP <source>, plus a narrow variant when one exists. */
    private static function picture(string $webpPath, string $webpUrl, array $img, string $sizes): string
    {
        $narrowPath = preg_replace('/\.webp$/', '-' . self::NARROW_WIDTH . '.webp', $webpPath);
        $narrowUrl  = preg_replace('/\.webp$/', '-' . self::NARROW_WIDTH . '.webp', $webpUrl);

        $srcset   = [];
        $webpSize = self::dimensions($webpPath);

        if ($narrowPath !== null && $narrowUrl !== null && is_file($narrowPath)) {
            $srcset[] = self::esc($narrowUrl) . ' ' . self::NARROW_WIDTH . 'w';
        }
        if ($webpSize !== null) {
            $srcset[] = self::esc($webpUrl) . ' ' . $webpSize[0] . 'w';
        }

        // With a single candidate there is nothing to choose between, so emit a
        // plain srcset and skip the sizes hint entirely.
        if (count($srcset) < 2) {
            $source = '<source srcset="' . self::esc($webpUrl) . '" type="image/webp">';
        } else {
            $source = '<source srcset="' . implode(', ', $srcset) . '"'
                . ($sizes !== '' ? ' sizes="' . self::esc($sizes) . '"' : '')
                . ' type="image/webp">';
        }

        return '<picture>' . $source . self::img($img) . '</picture>';
    }

    /** @return array{0:int,1:int}|null */
    private static function dimensions(string $path): ?array
    {
        if (array_key_exists($path, self::$dimensions)) {
            return self::$dimensions[$path];
        }

        $size = @getimagesize($path);

        return self::$dimensions[$path] = $size === false ? null : [$size[0], $size[1]];
    }

    /** @param array<string,string|int> $attrs */
    private static function img(array $attrs): string
    {
        $html = '<img';
        foreach ($attrs as $name => $value) {
            $html .= ' ' . $name . '="' . self::esc((string) $value) . '"';
        }
        return $html . '>';
    }

    private static function esc(string $s): string
    {
        return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
