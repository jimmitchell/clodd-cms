<?php
/**
 * The icon beside a date in a post list, keyed by what Post::micropubType()
 * returns — the same word the post's own page prints as its label. Returned as
 * a map because the search page hands it to script (templates/search.php).
 *
 * Each carries its name, for a tooltip and for a screen reader.
 *
 * @return array<string,string>
 */

$paths = [
    'article'  => ['Article',  '<path d="M6 3h8l5 5v13H6z"/><path d="M14 3v5h5M9.5 13h6M9.5 17h6"/>'],
    'note'     => ['Note',     '<path d="M4 5h16v11.5h-8.5L7 20.5v-4H4z"/>'],
    'photo'    => ['Photo',    '<path d="M3 7.5h4.5L9 5h6l1.5 2.5H21V19H3z"/><circle cx="12" cy="13" r="3.5"/>'],
    'reply'    => ['Reply',    '<path d="M9 5L4 10l5 5"/><path d="M4 10h10a6 6 0 0 1 6 6v3"/>'],
    'rsvp'     => ['RSVP',     '<path d="M4 5.5h16V20H4zM4 10h16M8 3v4M16 3v4"/><path d="M9 15l2 2 4-4"/>'],
    'repost'   => ['Repost',   '<path d="M17 3l3 3-3 3"/><path d="M4 11V9a3 3 0 0 1 3-3h13M7 21l-3-3 3-3"/><path d="M20 13v2a3 3 0 0 1-3 3H4"/>'],
    'like'     => ['Like',     '<path d="M12 20l-7.7-7.7a4.7 4.7 0 0 1 6.7-6.6l1 1 1-1a4.7 4.7 0 0 1 6.7 6.6z"/>'],
    'bookmark' => ['Bookmark', '<path d="M6 3.5h12V21l-6-4.5L6 21z"/>'],
    'video'    => ['Video',    '<path d="M3 6h12v12H3zM15 10.5l6-3.5v10l-6-3.5"/>'],
    'audio'    => ['Audio',    '<path d="M4 9.5v5h3.5L12 19V5L7.5 9.5zM15.5 9a4.2 4.2 0 0 1 0 6M18 6.5a7.8 7.8 0 0 1 0 11"/>'],
];

return array_map(
    static fn (array $icon): string => '<svg class="entry__type" viewBox="0 0 24 24" width="16" height="16" fill="none"'
        . ' stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"'
        . ' role="img" aria-label="' . $icon[0] . '"><title>' . $icon[0] . '</title>' . $icon[1] . '</svg>',
    $paths
);
