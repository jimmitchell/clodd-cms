<?php
declare(strict_types=1);

namespace CMS;

/**
 * Gives each <h2> in a rendered body an id, and lists them, so a static page can
 * offer an index of its sections in the column beside it.
 *
 * Works on the HTML CommonMark has already produced rather than as a CommonMark
 * extension: the converter is shared with posts and the feeds, and only pages
 * want this. A heading written as raw HTML with an id of its own keeps it, so a
 * link someone already made to that section still lands.
 */
final class HeadingAnchors
{
    /**
     * @return array{html: string, headings: list<array{id: string, text: string}>}
     */
    public static function apply(string $html): array
    {
        $headings = [];
        $taken    = [];

        $html = preg_replace_callback(
            '~<h2\b([^>]*)>(.*?)</h2>~is',
            static function (array $m) use (&$headings, &$taken): string {
                $text = html_entity_decode(strip_tags($m[2]), ENT_QUOTES | ENT_HTML5, 'UTF-8');
                $text = trim((string) preg_replace('/\s+/u', ' ', $text));
                if ($text === '') {
                    return $m[0];
                }

                if (preg_match('~\bid\s*=\s*(["\'])(.*?)\1~i', $m[1], $idMatch)) {
                    $id = html_entity_decode($idMatch[2], ENT_QUOTES | ENT_HTML5, 'UTF-8');
                    $taken[$id] = true;
                    $headings[] = ['id' => $id, 'text' => $text];
                    return $m[0];
                }

                $base = Helpers::slugify($text);
                $id   = $base;
                for ($n = 2; isset($taken[$id]); $n++) {
                    $id = $base . '-' . $n;
                }
                $taken[$id] = true;
                $headings[] = ['id' => $id, 'text' => $text];

                return '<h2 id="' . Helpers::e($id) . '"' . $m[1] . '>' . $m[2] . '</h2>';
            },
            $html
        ) ?? $html;

        return ['html' => $html, 'headings' => $headings];
    }
}
