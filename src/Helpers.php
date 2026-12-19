<?php

declare(strict_types=1);

namespace CMS;

class Helpers
{
    /**
     * Convert a string into a URL-safe slug.
     * e.g. "Hello, World! It's Alive" → "hello-world-its-alive"
     */
    public static function slugify(string $text): string
    {
        // Transliterate non-ASCII characters to ASCII equivalents (requires intl).
        if (function_exists('transliterator_transliterate')) {
            $text = transliterator_transliterate('Any-Latin; Latin-ASCII', $text) ?? $text;
        }

        $text = strtolower($text);
        $text = preg_replace('/[\'\"]+/', '', $text);         // strip quotes
        $text = preg_replace('/[^a-z0-9]+/', '-', $text);    // non-alnum → hyphen
        $text = trim($text, '-');

        return $text !== '' ? $text : 'untitled';
    }

    /**
     * Format a datetime string for display.
     *
     * When $locale is provided and the intl extension is available, uses
     * IntlDateFormatter::FULL for a fully localised date (e.g. "vendredi
     * 28 février 2026" for fr_FR).  Falls back to PHP date() otherwise.
     */
    public static function formatDate(string $datetime, string $format = 'F j, Y', string $locale = '', string $timezone = ''): string
    {
        $ts = strtotime($datetime);
        if ($ts === false) {
            return $datetime;
        }

        $tz = $timezone !== '' ? @timezone_open($timezone) : false;

        if ($locale !== '' && class_exists('IntlDateFormatter')) {
            $fmt = new \IntlDateFormatter(
                $locale,
                \IntlDateFormatter::LONG,
                \IntlDateFormatter::NONE,
                $tz ?: null
            );
            $result = $fmt->format($ts);
            if ($result !== false) {
                return $result;
            }
        }

        if ($tz) {
            $dt = new \DateTime('@' . $ts);
            $dt->setTimezone($tz);
            return $dt->format($format);
        }

        return date($format, $ts);
    }

    /**
     * Turn HTML entities into the characters they stand for, once the tags are
     * already gone. Everything that prints plain text escapes it, so an entity
     * left in shows up on the page as a literal "&#8217;".
     *
     * Always the last step: decoded first, "&lt;video&gt;" becomes a tag for
     * strip_tags() to eat. A non-breaking space becomes an ordinary one, so
     * that whitespace still collapses and a body of nothing but "&nbsp;" is
     * still empty.
     */
    public static function decodeEntities(string $text): string
    {
        $text = preg_replace('/&(?:nbsp|#160|#x0*a0);/i', ' ', $text) ?? $text;

        return html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }

    /**
     * Reduce HTML to plain text and truncate it to $length characters,
     * appending an ellipsis if truncated.
     */
    public static function truncate(string $html, int $length = 200): string
    {
        return self::truncateText(self::decodeEntities(strip_tags($html)), $length);
    }

    /**
     * truncate() for text that is already plain. A "<" in it is a character
     * the author wrote, so nothing here strips tags.
     */
    public static function truncateText(string $text, int $length = 200): string
    {
        $text = preg_replace('/\s+/', ' ', trim($text));

        if (mb_strlen($text) <= $length) {
            return $text;
        }

        // Break at the last word boundary within the limit.
        $truncated = mb_substr($text, 0, $length);
        $lastSpace = mb_strrpos($truncated, ' ');
        if ($lastSpace !== false) {
            $truncated = mb_substr($truncated, 0, $lastSpace);
        }

        return rtrim($truncated) . '…';
    }

    /**
     * Estimate reading time in minutes for rendered HTML.
     * Strips tags, counts words, divides by $wpm. Returns at least 1.
     */
    public static function readingTime(string $html, int $wpm = 200): int
    {
        // Not str_word_count(): it is byte-oriented and locale-dependent, so it
        // undercounts any non-ASCII text (accented words split, CJK ignored).
        $text  = trim((string) preg_replace('/\s+/u', ' ', strip_tags($html)));
        $words = $text === '' ? 0 : count(preg_split('/\s+/u', $text) ?: []);

        return max(1, (int) ceil($words / max(1, $wpm)));
    }

    /**
     * Escape a string for safe HTML output.
     */
    public static function e(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /**
     * Hold a URL to the two shapes a URL in this CMS can legitimately take:
     * absolute http(s), or a path rooted on this site. Returns '' for anything
     * else, so callers can fall back rather than emit it.
     *
     * e() stops attribute breakout but says nothing about the scheme, and a
     * `javascript:` value in an href is a working XSS the moment someone clicks
     * it. Escaping and scheme-checking are separate jobs; this is the second
     * one, and the result still needs e() before it reaches markup.
     *
     * The leading-`/` form deliberately requires a second character that is not
     * a slash: `//evil.example` is protocol-relative, which a browser resolves
     * to a foreign origin, not to a path on this site.
     */
    public static function safeUrl(?string $url): string
    {
        $url = trim((string) $url);

        return preg_match('#^(https?://|/[^/])#i', $url) === 1 ? $url : '';
    }

    /**
     * Text as it should be stored: valid UTF-8, with no control characters
     * beyond tab, LF and CR.
     *
     * CommonMark throws on invalid UTF-8, so one such post stopped every full
     * build, and neither character set has any form an XML feed can carry.
     */
    public static function cleanText(string $value): string
    {
        $value = mb_scrub($value, 'UTF-8');

        return preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $value) ?? $value;
    }

    /**
     * Escape a value for XML text or a quoted XML attribute. Bytes and control
     * characters XML cannot hold become U+FFFD rather than breaking the file.
     */
    public static function xml(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES | ENT_SUBSTITUTE | ENT_DISALLOWED, 'UTF-8');
    }

    /**
     * Wrap a value in a CDATA section, safely.
     *
     * CDATA has exactly one escape concern: the section ends at the first `]]>`,
     * so content containing that sequence — a post about CDATA, or any code
     * block with `]]>` in it — would terminate the section early and leave the
     * remainder as markup. The fix is to split across two sections at that point.
     *
     * Content inside CDATA must NOT be HTML-escaped: `&` and `<` are already
     * literal there, so escaping would round-trip `&` back as `&amp;`.
     *
     * Also strips characters that are illegal in XML 1.0 (control characters
     * other than tab/LF/CR), which no amount of escaping can represent.
     */
    public static function cdata(?string $value): string
    {
        $value = (string) $value;
        $value = (string) preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', $value);

        return '<![CDATA[' . str_replace(']]>', ']]]]><![CDATA[>', $value) . ']]>';
    }

    /**
     * Build a Mastodon profile URL from a handle in the form "@user@instance".
     * Returns null if the handle is empty or malformed.
     */
    public static function mastodonProfileUrl(string $handle): ?string
    {
        $stripped = ltrim($handle, '@');
        if ($stripped === '' || substr_count($stripped, '@') !== 1) {
            return null;
        }
        [$user, $instance] = explode('@', $stripped, 2);
        if ($user === '' || $instance === '') {
            return null;
        }
        return 'https://' . $instance . '/@' . $user;
    }

    /**
     * The status id in a Mastodon post URL, e.g.
     * https://mastodon.social/@user/113456789 → "113456789".
     *
     * This is what the API addresses a toot by when editing or deleting it.
     * Returns null when the URL is not shaped like a status permalink.
     */
    public static function mastodonStatusId(string $url): ?string
    {
        return self::trailingSegment($url, '/^\d+$/');
    }

    /**
     * The status id in a Pixelfed post URL, e.g.
     * https://pixelfed.social/p/username/812345678901234567 → the number.
     *
     * The same shape as a Mastodon status id — Pixelfed puts the id last too —
     * but named for the caller, since the two are stored in different columns
     * and nothing says the shapes must stay alike.
     */
    public static function pixelfedStatusId(string $url): ?string
    {
        return self::trailingSegment($url, '/^\d+$/');
    }

    /**
     * The record key in a Bluesky post URL, e.g.
     * https://bsky.app/profile/me.example/post/3kabc123 → "3kabc123".
     *
     * Returns null when the URL is not shaped like a post permalink.
     */
    public static function blueskyRkey(string $url): ?string
    {
        return self::trailingSegment($url, '/^[a-z0-9]+$/');
    }

    /**
     * The query suffixes other sites append to links pointing here, one per line,
     * cleaned into a list: "ref=blog.example.com", "utm_source=news".
     *
     * webmention.io verifies a mention against the *exact* target it was given and
     * stores it verbatim, so a blog that tags its outbound links files its mention
     * under a URL no page of this site ever queries — it is accepted and invisible.
     * (Ghost does this by default.) These are the variants webmentions.js asks about
     * alongside the canonical, in the same request.
     *
     * A leading "?" or "&" is tolerated, since that is how the parameter looks when
     * copied out of a browser's address bar. The character filter is deliberately
     * narrow: this ends up inside a URL that the page then fetches, and while the
     * caller encodes it, a suffix carrying a "#" or a space is a mistake rather than
     * something to pass along.
     *
     * @return list<string>
     */
    public static function linkTagVariants(string $raw): array
    {
        $out = [];
        foreach (preg_split('/\R/', $raw) ?: [] as $line) {
            $line = ltrim(trim($line), '?&');
            if ($line === '' || !preg_match('/^[A-Za-z0-9._~%+-]+=[A-Za-z0-9._~%+-]*$/', $line)) {
                continue;
            }
            $out[$line] = true;
        }

        return array_keys($out);
    }

    /**
     * The last path segment of a URL, when it matches $pattern. Null otherwise.
     * Query strings and trailing slashes are ignored.
     */
    private static function trailingSegment(string $url, string $pattern): ?string
    {
        $path = parse_url($url, PHP_URL_PATH);
        if (!is_string($path)) {
            return null;
        }
        $segment = basename(rtrim($path, '/'));
        return preg_match($pattern, $segment) === 1 ? $segment : null;
    }
}
