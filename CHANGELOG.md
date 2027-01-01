# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

---

## [1.76.5] — 2027-01-01

No schema change. Run a full `php bin/build.php`.

### Changed

- **The social links in the home page intro are gray**, the same color as the dates in the post list, instead of link blue. Each still takes its network's color on hover.

---

## [1.76.4] — 2027-01-01

No schema change. Run a full `php bin/build.php`.

### Changed

- **Labels are no longer forced to lowercase.** The header links, tags and categories, post labels, side column, syndication links and search hint now appear as they are written. The post type above a title is capitalized to match: "Article", "RSVP", "Page".
- **The footer's copyright line is set in the monospace typeface**, at the same size as the header links.

---

## [1.76.3] — 2026-12-31

No schema change. Run a full `php bin/build.php`.

### Changed

- **Corners are a little softer.** Photos, cards, tags, buttons and form fields go from a 2px radius to 4px, and the keyboard focus ring now follows the same setting. Avatars are still circles.
- **Code blocks have rounded corners too.** They were square before. Quotes still are.

---

## [1.76.2] — 2026-12-31

No schema change. Run a full `php bin/build.php`.

### Fixed

- **Footnotes work in the feeds.** The Atom, RSS and JSON feeds, and the category and tag feeds, printed `[^1]` as plain text and ran the notes together at the end. They now carry the same linked footnotes as the post page.
- **Shortcodes work in the feeds.** A `[gallery]` or `[youtube]` used to show up there as plain text. Galleries are now plain pictures, YouTube and Vimeo keep their player with a link under it, and the other embeds become a link. The `[subscribe]` form is left out.

---

## [1.76.1] — 2026-12-31

No schema change. Run a full `php bin/build.php`.

### Changed

- **The social links in the home page intro are icons only on phones.** The icons are a little larger there and easier to tap, and screen readers still read each name.

---

## [1.76.0] — 2026-12-30

No schema change. Run a full `php bin/build.php`.

### Changed

- **The site is set in the reader's system font**: SF Pro on Apple devices, Segoe UI on Windows, Roboto on Android. Pages no longer download or preload a web font.
- **Large titles are spaced a little looser**, because SF Pro already sets tight at those sizes.
- **Post titles are smaller on wide screens.** The shortest titles stop at 6rem instead of 9rem, and the three longer steps come down with them. Phones are unchanged.
- **Social cards stay in Inter**, which is close to SF Pro. They have not changed, so none are redrawn.

### Removed

- **`fonts/InterVariable.woff2` and `fonts/InterVariable-Italic.woff2`.** If your Custom CSS names `'Inter'`, add your own copy.

---

## [1.75.4] — 2026-12-29

No schema change. Run `composer install`, then a full `php bin/build.php`.

### Security

- **`league/commonmark` 2.12.2 and `nette/utils` 4.1.7** clear two published advisories. Neither was reachable here: one is in an extension this project does not load, the other in functions nothing calls.

### Fixed

- **An apostrophe right after a link** curls the right way, as in `[@sod](…)'s`.
- **Footnotes no longer carry `role="doc-endnote"`**, which is deprecated because it is not valid inside a list.

---

## [1.75.3] — 2026-12-29

No schema change and no rebuild. Only the nginx config changes: carry the edits to `nginx.conf.example` over to your own server config, then reload nginx.

### Fixed

- **HSTS is sent on every page.** The header was set once for the whole server, but nginx drops inherited headers in any `location` that sets its own, so the home page, posts, feeds and admin went out without it. It is now repeated in each of those blocks, and a test checks that it stays there.

### Changed

- **HSTS no longer includes `preload`.** Add it back only if you mean to submit your domain to the browsers' preload list, which is slow to leave.
- **nginx no longer reports its version**, in the `Server` header or on its error pages.

### Removed

- **The `X-XSS-Protection` header**, which browsers have dropped. The Content-Security-Policy does that job.

---

## [1.75.2] — 2026-12-29

No schema change. Only the stylesheet changes, so `php bin/build.php --css` is enough.

### Changed

- **The dates in a list of posts are set in the monospace typeface**, matching the header's links.

---

## [1.75.1] — 2026-12-29

No schema change. Only the stylesheet changes, so `php bin/build.php --css` is enough.

### Changed

- **The header's links are set in the monospace typeface again**, in lowercase, as they were before 1.75.0. Search matches them.

---

## [1.75.0] — 2026-12-29

No schema change. Every list page and social card changes, so run a full `php bin/build.php`.

### Changed

- **Posts are listed in one column.** The home page, category and tag pages, and search results drop the card grid for a single column, newest first, with each post's date in the left margin. Posts from earlier years show the year. On a phone the date sits above the post.
- **An icon beside each date shows the post's type:** article, note, photo, reply, bookmark and so on. Search results have them too.
- **New colors.** Neutral gray pages with one blue, `#236383`, for the band across an article or page and the block over a reply or bookmark. Links are blue in both schemes. The sand, sea glass and navy are gone.
- **Photos in a list are no longer cropped.** They use the same rows as the post's own page.
- **Articles in a list end with a "Keep reading" link**, and their titles are all one size there.
- **The home intro** is one paragraph at the top of the column, with the social links named under it.
- **The header** uses plain links in the site's own typeface. The blinking cursor, the boxed search button and the ring around the avatar are gone.
- **The site is set in Inter again**, in place of DM Sans.
- **The social cards** are drawn in Inter, with the new dark background, title and label colors.

---

## [1.74.0] — 2026-12-24

No schema change. The social cards change color too, so run a full `php bin/build.php`: it redraws every card.

### Changed

- **The coastline palette leans bluer.** Article blocks and photo strips move from teal to a blue-green, and the light scheme's page goes from a green tint to pale sea foam with ocean blue links. Links in the dark scheme and the block over a reply or bookmark keep their sea glass green.
- **The cursor after the site name is sand** in the dark scheme and dune in the light one, instead of green. The light scheme's focus ring and the page links' hover color follow it, a shade deeper.
- **The social cards** take the new dark background, title and label colors.

---

## [1.73.4] — 2026-12-24

No schema change. Run `composer install` when you update: the Markdown library moves with this release.

### Security

- **The Markdown library is updated** to `league/commonmark` 2.11.3, which closes an advisory (GHSA-3jp3-hwvj-8g9p): a small, crafted Markdown table could use up PHP's memory.

---

## [1.73.3] — 2026-12-24

No schema change. Styles only, so `php bin/build.php --css` is enough to apply it.

### Changed

- **Notes and single-photo posts are 46rem wide** on desktop, up from 45.5rem and 42rem. The newer and older links and the webmentions below them match. Posts with two or more photos still fill the grid.

---

## [1.73.2] — 2026-12-19

No schema change. Styles only, so `php bin/build.php --css` is enough to apply it.

### Changed

- **The home intro sits in a tile** on desktop and tablet, with the same border, corners and padding as the cards beside it. It has no fill, so the page's background shows through. On a phone it stays unframed.

---

## [1.73.1] — 2026-12-19

From a second security read, of the site builder, the feeds and syndication. No schema change. Run `composer install` when you update: the Markdown library moves with this release.

### Security

- **A post can no longer break out of its feed entry.** A body whose raw HTML contained `]]>` ended its entry early in the Atom and RSS feeds, which broke the feed or let the rest of the post pass as entries of its own.
- **Feeds drop `javascript:` links**, as the pages already did.

### Fixed

- **One malformed post no longer stops the whole site from building.** Invalid UTF-8 in a post made every full build fail. It is now cleaned when a post or page is saved, along with control characters, which left the XML feeds unreadable.
- **Nor does a very large one.** A code block or an unbroken run of text of about 1 MB failed the build the same way.

### Changed

- `league/commonmark` is updated from 2.10.12 to 2.10.15.

---

## [1.73.0] — 2026-12-19

No schema change. A rebuild only moves the version number the feeds carry.

### Added

- **The REST API can be turned off** in Settings → Account. While it is off, every request to `/admin/api/` is refused before any password is checked. It stays on unless you turn it off. MarsEdit and Micropub apps do not use it.

### Fixed

- **The first sign-in after a session ends no longer fails.** Opening `/admin/` directly after a timeout, or after the password was changed in another browser, showed a login form that answered "CSRF token mismatch" until you reloaded the page.

---

## [1.72.0] — 2026-12-19

A security release, from a review of the whole CMS. No schema change.

**Before you update:**

- **MarsEdit and anything using the REST API stop working until you give them an app password.** Create one in Settings → Account, then enter it in each app in place of your account password. The username stays the same. Micropub and IndieAuth apps are not affected.
- **You will be signed out of the admin once.**
- **Run `php bin/strip-media-metadata.php`** to see which files already in the library carry location or camera details, and again with `--force` to clean them. Both as the web server's user.
- **Copy the changed deny rule from `nginx.conf.example`** into your own configuration.

### Added

- **An app password** for XML-RPC and the REST API. Neither can ask for a two-factor code, so while they accepted the account password, that password alone was enough to publish. They now accept only this one, which can be replaced or revoked by itself. Only a digest of it is stored.
- **`bin/strip-media-metadata.php`** cleans files uploaded before this release.

### Security

- **Uploads no longer publish where they were taken.** Originals were stored exactly as they arrived, GPS coordinates included. Location, time, device details and captions are now removed from JPEG, PNG, WebP, MP4 and QuickTime files on every upload path. Nothing is re-encoded, and the color profile and rotation are kept. A file too damaged to check is refused. HDR brightness and depth maps that phones append to a photo go too.
- **Changing the password, or turning two-factor on or off, signs out every other browser.** It used to leave them signed in.
- **Lockouts count a whole IPv6 network as one visitor.** Counting single addresses let one connection guess without limit. Wrong two-factor codes also have a limit across all networks together.
- **Setting up two-factor authentication asks for the password**, and is refused while it is already on. Setup could be run over the top of a working one, replacing it.
- **A two-factor code works once.**
- **Wrong guesses at the password prompts in Settings → Account are limited**, like those on the login page.
- **The login page no longer reveals whether a username exists** by how long it takes to answer.
- **XML-RPC lockouts work in every timezone.** They never took effect when PHP was set to one west of UTC.
- **Pictures over 50 megapixels are stored but not opened**, so a small file that unpacks to gigabytes cannot exhaust the server's memory. They are served without WebP versions.
- **The app authorization page cannot be shown inside another site's frame.**
- **Requests to other sites refuse more non-public IPv6 ranges**, including 6to4 and Teredo, and the documentation ranges.
- **`phpstan.neon` and `phpstan-baseline.neon` are no longer downloadable**, once the nginx rule is in place.

### Fixed

- **Changing the password in Settings → Account works again.** It looked for `config.php` in the wrong folder, so every attempt failed with a message about file permissions.

---

## [1.71.1] — 2026-12-19

No schema change. Needs a full rebuild.

### Fixed

- **HTML entities no longer show up as code.** A post holding `&#8217;`, as many from the WordPress import do, showed it literally wherever its words were reused as plain text: the newer/older links, card excerpts, the share description, the search index, and copies sent to other networks. `Post::plaintextFromMarkdown()` and `Helpers::truncate()` now decode entities as their last step, and the editor's character counter does the same.
- **Quotes in an image's alt text are no longer escaped twice**, so a screen reader hears a quotation mark and not `&quot;`.
- **An excerpt about an HTML tag keeps it.** "Use the `&lt;video&gt;` tag" stays whole, because callers of `Post::effectiveExcerpt()` no longer strip tags from text that is already plain.

---

## [1.71.0] — 2026-12-19

No schema change. Needs a full rebuild, which redraws every post's share card.

### Changed

- **The site is set in DM Sans again**, pages and share cards alike, in place of Inter. The font files are the ones 1.60.0 shipped. The looser tracking on display type from 1.67.0 stays. `OgImage::DESIGN_VERSION` goes to 27.

---

## [1.70.0] — 2026-12-19

No schema change. Needs a full rebuild; `--css` is not enough, because the home page itself changes.

### Changed

- **The home intro is the first cell of the grid, not a headline above it.** The greeting was the largest type on the page, under a header that already says whose site it is, and it pushed the newest post almost halfway down a laptop window. It is now about a third of the size, without the thick underline or the accent rule, and the newest post starts beside it. On a tablet, where an article or a multi-photo post takes the full width, the intro takes the row above it so the newest post still comes first. `Builder::greetingFit()`, which measured the greeting to keep it on one line on a phone, is gone: at this size it fits.

---

## [1.69.3] — 2026-12-19

No schema change. A rebuild only moves the version number the feeds carry.

### Fixed

- **Saving a post while its copies are still being made now reaches them.** Publishing sends the Mastodon, Bluesky and Pixelfed copies after the editor has come back, which can take half a minute for a photo post. An edit saved in that time was never sent on, unpublishing or deleting left the copies up, and the publish could finish by putting the old words back on the post's page. Each request now records its own change and then re-reads the other's, so neither has to wait. An edit saved before sending starts goes out as the original, which leaves Bluesky's one edit unspent.

---

## [1.69.2] — 2026-12-19

No schema change. A rebuild only moves the version number the feeds carry.

### Fixed

- **Editing a post right after publishing it no longer loses its Mastodon, Bluesky and Pixelfed copies.** Publishing returns you to the editor before the copies are made, so the URL fields on that page are empty. Saving an edit from it was read as clearing them: the links were dropped from the post, the edit was never sent, and deleting the post would have left the copies up. A URL field now counts only if you changed it.

---

## [1.69.1] — 2026-12-19

No schema change. A rebuild only moves the version number the feeds carry.

### Changed

- **The editor says what Bluesky does with an edit.** Bluesky launched post editing on 2026-12-17, so the note that it never re-indexes an edited post is out of date. bsky.app now shows one edit per post, made within five minutes of sharing, if it changes only the words or the alt text. The Bluesky panel says so before you save, and the "Bluesky behind" warning now says the edit was not accepted. The check behind that warning is unchanged.

### Fixed

- **Correcting only a photo's alt text now reaches Bluesky.** An edit reuses the pictures already there, and it was reusing their old alt text with them, so an alt-only fix was never sent. The new text is matched to each picture by its content, so a swapped or reordered photo cannot end up with another one's description.

---

## [1.69.0] — 2026-12-17

No schema change. Needs a full rebuild; `--css` is not enough, because the pages themselves change.

### Changed

- **A static page opens on the same block as an article.** The title was plain text above the page. It now sits on the full-width block an article has, with the label "page" above it, set at the same four sizes by length: "About" is as large as a one-word article title, and a longer one steps down. There is no author, date and reading time row, so the block ends under the title.
- **The "On this page" index now shows on windows under 1100px**, where it was hidden. It is one closed row between the title and the text. Pressing it lists the sections in place, and following one closes the list again. It opens without JavaScript; only the closing needs it. The column on a wide window is unchanged.
- **Article titles, and now page titles, are about 14% smaller on a desktop window**, at all four sizes. They come down a little on a tablet too. On a phone they are the size they were.

---

## [1.68.2] — 2026-12-17

No schema change. Needs a full rebuild, which moves `theme.js` to a new `?v=` stamp past the cached 1.68.1 script.

### Fixed

- **A page's section index no longer marks the section after the one you clicked.** Clicking CacheOut on `/projects/` lit Yasu. A section counted as current once its heading passed a line a third of the way down the window, and CacheOut is short enough that Yasu's heading was over that line too. The line now sits about 5rem from the top, just below where a clicked heading lands, so no section is short enough for the next one to pass it as well.
- **A section you click, or arrive on through its link (`/projects/#wordpress`), stays marked until you scroll yourself.** Near the end of a page the browser cannot bring that heading to the top, so going by position alone marked a neighbor or the last section instead. The mark is let go on the wheel, touch, a key or a press, never on the jump's own scroll. Tested on the live Projects page with the new script swapped in: each of the eight entries marks itself when clicked, both direct links mark the right section, and scrolling afterward goes back to following the scroll position.

---

## [1.68.1] — 2026-12-17

No schema change. Needs a full rebuild, which also moves `theme.js` to a new `?v=` stamp: a reader who visited since 1.68.0 still has that version's script cached.

### Added

- **A page's section index marks the section being read.** As the page scrolls, the current entry gets a short bar in the gutter to its left and the brighter text color; the other entries stay soft. A section becomes current once its heading passes a line a third of the way down the window, so nothing is marked in the intro. At the very bottom of the page the last section is marked whatever its position, because a short final section, like "The Future" on `/yasu/`, can never scroll far enough up to reach the line. The mark is `aria-current="location"`, so a screen reader announces it as well. The script is a few lines in `theme.js` and does nothing on a page without an index, or on a window too narrow to show one.

---

## [1.68.0] — 2026-12-17

No schema change. Needs a full rebuild; `--css` is not enough, because the pages themselves change.

### Added

- **A static page with two or more sections lists them beside the text.** The column to the right of a page was empty. It now holds an "On this page" index of the page's `##` headings, and each entry scrolls to its section. It uses the same 14rem column, label and sticky behavior as an article's side column, so it stays in view as the page scrolls. It shows on windows 1100px and wider only: below that the page is a single column, and an index above the text would push the writing down a screen. Pages with fewer than two sections are unchanged.
- **Every `##` heading on a page gets an `id`**, so a section can be linked to directly (`/yasu/#the-future`). `HeadingAnchors` adds them to the rendered HTML rather than as a CommonMark extension, because the converter is shared with posts and the feeds and only pages want this. A heading written as raw HTML with an `id` of its own keeps it, and repeated headings get `-2`, `-3` and so on.

---

## [1.67.2] — 2026-12-17

No schema change, and no rebuild needed: the output is byte-for-byte what 1.67.1 builds.

### Changed

- **Publishing does about half the work it did in 1.67.1.** Measured on a copy of the site, an article now takes 0.65s instead of 1.55s and an aside 0.54s instead of 1.24s. Unpublishing each one, then publishing it through the new path, leaves all 1,372 generated files identical to a full rebuild's. Two changes did it:
  - **The posts either side of a publish rebuild only their own page.** They change only to gain the new post as their next or previous link, which nothing else shows, but each went through the whole of `buildPost()`, archives and related-posts pass included. Both neighbours of an article are usually asides, so that rebuilt the 686-post Notes archive twice, about 500ms. The rebuild after syndication, which adds the Mastodon, Bluesky and Pixelfed links, is the same case and now takes 3ms instead of 250ms. Both use the new `Builder::buildPostPage()`. On a post that is not published it does the full `buildPost()`, because taking a post down has to take it out of its archives.
  - **Each note's body is rendered once per build.** Every note is printed whole on its cards, so publishing an aside rendered the same ~700 bodies for the home page and again for the Notes archive. That was about a third of `buildIndex()`. The cache is keyed by the body as well as the post, so a body edited during the build is never served its earlier rendering.

`buildIndex()` itself was the other candidate, at about 300ms. Most of what's left is unavoidable: a new post shifts every home page by one, so all 84 pages really do change.

---

## [1.67.1] — 2026-12-17

No schema change, and no rebuild needed: the output is byte-for-byte what 1.67.0 builds.

### Fixed

- **Publishing a post no longer leaves the site unresponsive for half a minute.** With Related posts on, saving a post re-renders every titled post that shares a category or tag with it, since any of their related lists may have changed. Each of those went through the whole of `buildPost()`, so it also rebuilt every one of its own category and tag archives, every page and every term feed, though no archive shows a related list. An article in Posts re-rendered 92 posts and rebuilt 257 archives, and then did it all again in the rebuild after syndication. That was about 30 seconds of a core on prod, inside the PHP-FPM worker handling the save. `rebuildRelatedNeighbours()` now holds back the archive rebuilds for its pass. Measured on a copy of the site, publishing an article went from 11.7s of CPU to 1.65s. Unpublishing it, then publishing it through the new path, left all 1,372 generated files identical to a full rebuild's.

---

## [1.67.0] — 2026-12-17

No schema change. Run a full build after deploying: it redraws every OG card.

### Changed

- **The site is set in Inter again**, on the pages and on the OG card, in place of Mona Sans. The two variable `.woff2` files and the card's static cut in `fonts/og/` are byte-for-byte the ones 1.58.0 shipped, under the same `InterVariable` names. The Clodd Sans files and `fonts/og/build-fonts.py`, which only built Mona Sans, are gone. `OgImage::DESIGN_VERSION` is 26.
- **Display type is tracked a little looser.** Every heading, title and pull quote that was set at −0.025em or tighter opens by 0.01em: article titles from −0.06em to −0.05em, the home page greeting from −0.045em to −0.035em, and so on down. Body copy and the smaller headings keep their tracking.
- **The home page greeting stays on one line on a phone**, at whatever size fits the screen. CSS cannot measure text, so the build measures the greeting in the pinned Inter Bold (`Builder::greetingFit()`) and writes the width onto the element, and `theme.css` divides the column's width by it. Tablets in the one-column layout keep the usual size wherever it already fits; the two-column layout above 960px is unchanged.

---

## [1.66.3] — 2026-12-13

No schema change. Styles only.

### Changed

- **The bio beside the home page greeting lines up with the top of it**, where it used to sit level with the bottom. Nothing changes at 960px and narrower, where the two are stacked.

---

## [1.66.2] — 2026-12-12

No schema change. Styles only.

### Changed

- **The blinking cursor after the site name is sea glass in the dark scheme**, in place of sand. It stays green in the light one. It has its own color variable now, `--color-cursor`, so it can change without moving the focus ring or the rule beside the intro.

---

## [1.66.1] — 2026-12-12

No schema change. Styles only.

### Changed

- **Articles are ocean blue in the light scheme.** They stay teal in the dark one, where the blue sat too close to the navy of the note cards.
- **The strip under a photo is teal** in both schemes, in place of ocean. Its date is a shade lighter, to stay readable on the new color.

---

## [1.66.0] — 2026-12-12

No schema change. Needs a full rebuild, which redraws every link preview card.

### Changed

- **The site takes its colors from the coastline.** Deep water for the page in place of midnight blue, sea glass for links and buttons, and sand for article titles. Each kind of post has its own shade: notes are navy, the strip under a photo is ocean, an article's block is teal, and the block naming what a reply or bookmark is about is sea glass. The color follows the kind of post, so it does not change as newer posts push a card down the page.
- The light scheme follows: a sea-foam page, white notes and deep teal links. The photo, article and reply colors are the same in both schemes.
- The link preview card uses the new dark palette. `OgImage::DESIGN_VERSION` is 25.

### Fixed

- **The "Bookmarked" or "In reply to" line on an article's card is readable.** It used the page's gray and link color on the solid block, which was faint in dark mode and fainter in light. It now takes the title's color.

---

## [1.65.1] — 2026-12-12

No schema change. Styles only.

### Changed

- **A note's text sits evenly in its card.** The space under the date row, and the space between a longer note's last line and the foot, were each two margins added together. Both are now one. Photo posts keep the space between the date row and the caption or picture.

---

## [1.65.0] — 2026-12-12

No schema change. Needs a full rebuild.

### Changed

- **A reply, like, repost, bookmark or RSVP opens on what it is about.** On a note's page the target is now a slab across the top of the card, the same block an article's title sits on: the verb as a small label, the site's name set large, and the rest of the address beneath it. The whole slab is the link. It used to be one small gray line above the text. On a titled post, whose title already has the slab, the target is a panel at the head of the article.
- The target is shown without `www.` and without a lone trailing slash, on the site and in the feeds. The link itself is unchanged.

---

## [1.64.2] — 2026-12-12

No schema change.

### Fixed

- **`php bin/build.php --css` updates existing pages again.** Since 1.31.2 put a version stamp on the stylesheet link, the command matched no page, patched nothing and still reported success. It now patches the inlined critical CSS and moves the stamp too, without which a returning browser keeps the old stylesheet for up to a week. It checks every page on every run, and says so when it recognizes none.
- **Two-factor setup works with any site title.** A title containing a colon, or an empty one, made the account settings page fail, and keep failing until the session ended. The colon is now dropped from the name shown in the authenticator app. An authenticator that is already set up is not affected.

---

## [1.64.1] — 2026-12-12

No schema change. **Dependencies changed:** run `composer install` before the rebuild.

### Security

- **league/commonmark 2.10.3 → 2.10.12**, closing three advisories where crafted Markdown could tie up the parser (GHSA-jj45-w5cj-2hc8, GHSA-h4px-59g8-q37c, GHSA-8q9g-2c37-97xp).
- **spomky-labs/otphp 11.5.0 → 11.6.0**, closing three advisories about malformed provisioning URIs and labels (GHSA-526c-px8p-72x8, GHSA-4v5c-4hwq-6f6m, GHSA-h38w-h2gf-6qv2). Two-factor codes and existing secrets work as before.

### Fixed

- **Inch marks get the right curly quote.** `27"` renders as 27” where it used to come out as 27“. This is commonmark's own fix; the Markdown of a post is unchanged.

---

## [1.64.0] — 2026-12-12

No schema change. Needs a full rebuild: the article template changed, so `--css` is not enough.

### Changed

- **An article has a column beside its body.** The space to the right of the text, empty since 1.61.0, now holds what the article is filed under and the ways to answer it (email, Mastodon, Bluesky, Pixelfed, webmention, kudos). It sits on the grid's right edge and stays in view as the article scrolls. The body keeps its place under the title. Below 1100px the column follows the article instead.
- **Tags and categories left the article's title block**, whose meta row is now author, date and reading time. With nothing left to span the row, the rule above it is gone too.
- **Notes and single-photo posts are centered on their own pages**, along with the newer/older links and any webmentions under them, which now match the card's width. Posts with two or more photos still fill the grid.
- On a wide window an article's first paragraph or picture starts level with the column, rather than keeping a top margin of its own.
- The syndication links and the webmention form's closed state moved into the critical CSS, since an article now has them in first paint.

---

## [1.63.1] — 2026-12-09

No schema change.

### Fixed

- **Four or more photos on a photo post's page now line up.** They used to fall into a two-column grid where each picture kept its own height, so a portrait among landscapes left a hole beside it and an odd count left one picture alone at the bottom. They are now broken into rows of two or three, in order, each row at one shared height with nothing cropped — the treatment one to three photos already had. `ImageTag::photoRows()` picks the row breaks at build time, choosing the split that brings the rows closest to the same height. On a phone the photos still stack in one column.

---

## [1.63.0] — 2026-12-09

No schema change. **Every share card redraws** on the next full build (`OgImage::DESIGN_VERSION` 24).

### Changed

- **The site is set in Mona Sans**, GitHub's grotesque, on the pages and on the OG card, replacing DM Sans. The pages load two variable `.woff2` files (roman 57 KB, italic 59 KB, up from 42 and 47 KB): subset to the same Latin set DM Sans covered, weight axis clamped to 200–800, width axis pinned at 100. The card gets static 400 and 700 cuts in `fonts/og/`.
- **The files and the CSS family are named "Clodd Sans".** Mona Sans's OFL license reserves the name "Mona", and a subset or a static instance is a modified version that may not use it. The letterforms are Mona Sans unchanged.
- A handful of rare characters DM Sans had and Mona Sans lacks (µ, †, ‡, ə, Ŏ, Ǽ) now come from the system face.

### Added

- `fonts/og/build-fonts.py` rebuilds all four font files from the upstream Mona Sans variable fonts, reproducibly. It lives in `fonts/og/`, which nginx already denies.

---

## [1.62.1] — 2026-12-09

No schema change.

### Fixed

- **An empty newer/older box no longer draws a frame under the pointer.** At the first or last post, one side of the post navigation is a blank space with no frame, but hovering it brought the blue frame back: the hover rule outranked the one that clears the frame (`:hover` counts as two classes, `:not(:has(a))` as one class and one element). The hover now applies only to a box that holds a link.

---

## [1.62.0] — 2026-12-09

No schema change. Share cards are unchanged and do not redraw.

### Added

- **A light scheme for the midnight design**, used when the reader's system appearance is set to light. Dark stays the default, including for browsers that state no preference. There is still no toggle. Light: page `#F2F5FB`, panels `#FFFFFF`, text `#0E1730`, running copy `#34405C`, labels `#5B6785`, borders `#D3DBEC` (hover `#9FB0D6`), inline code `#E6ECF7`, links `#2450C4`, accent `#2F5FE8`. Every text color clears WCAG AA on the page, the panels and the inline-code fill.
- **The article slab does not change between schemes.** It stays navy `#172A52` with `#CFE0FF` type, so an article looks the same in both; on the light page it is the darkest surface instead of the lightest.

### Changed

- Highlighted code blocks take a new `--color-syntax-bg` token instead of `--color-code-bg`, so they stay dark in light mode while inline code and table heads go pale. The copy button's hover on those blocks uses fixed dark values for the same reason.
- The 404 page's number is set in the slab navy in light mode; the pale slab ink would vanish on the light page.
- The OG card keeps the dark palette. `BuilderOutputTest` still reads the first `:root` block, which is the dark one.

---

## [1.61.0] — 2026-12-08

No schema change. **Every share card redraws** on the next full build.

### Changed

- **The public site is always dark**, in one midnight-blue scheme: page `#0B1020`, panels `#121A2D`, article blocks `#172A52` with `#CFE0FF` type, links `#8DB5FF`, accent `#5E8EFF`. This reverses 1.60.1's follow-the-system behavior. `theme.css` now has a single `:root` token block with `color-scheme: dark`. The light tokens, the `prefers-color-scheme` block and the `[data-theme="dark"]` copy are gone. The admin is unchanged.
- **Crisp and flat.** No shadows on cards, the nav dropdown or the featured image. `--radius` is 2px.
- **The home page is a mixed-size grid**: three columns at 1180px, two on a tablet, one on a phone. Articles and multi-photo posts span two columns; notes and single photos take one. The grid is `dense`, so a note can back-fill a gap and land a card or two out of strict date order. Cards in a row stretch to the tallest.
- **Articles are solid blocks.** In the grid, an article is a slab with its title set low over the excerpt. On its own page the same slab runs full width as the header, carrying the kind, title, byline, date, reading time and tags.
- **Article titles are sized by length.** `Post::titleSize()` sorts a title into one of four steps by character count (≤12, 13–28, 29–50, longer). The template writes the step as `data-title-size`, and the card and page header each scale from it. The cut points come from the site's 121 titles.
- **A note's page is its card, scaled up.** A note of 160 characters or fewer is set larger, as a pull quote (`Post::noteSize()` → `data-note-size="short"`). Photos sit edge to edge at the top of the card. Each row shares one height and nothing is cropped: the template writes each picture's `--ar` from `ImageTag::aspectRatio()`.
- **Mono labels.** Dates (now ISO, `2026-12-08`), post kinds, nav, tags, pagination, the syndication row and the footer use the system monospace face. Tags are bordered lowercase pills. Syndication links drop their pills and become a row of plain links; the webmention toggle and kudos button match.
- **The home intro is a headline**, "Hey, I'm Jim Mitchell.", with the bio beside it on an accent rule. The h-feed's hidden `p-name` no longer takes a grid cell.
- **The header search button is labeled "search"** instead of being an icon alone, and the nav items are mono lowercase.
- **The search overlay is a framed panel** on the card surface, with an outline that turns link blue while the field has focus, over a denser scrim (84%, up from 55%). The bare underlined field it replaces got lost over an article's slab and its poster-sized title. The hint is set in mono.
- **Newer/older navigation names a note by its opening words** instead of its timestamp, and falls back to the date only for an uncaptioned photo.
- **Related posts** are three panels with ISO dates. **Search results** render as the same cards as the grid: `search.json` now carries ISO dates and a `title_size` for each article.

### OG card

- **The card follows the new palette**: `BG_COLOR` `#0B1020`, `TITLE_COLOR` `#E8EEFB`, `META_COLOR` `#8592B2`. `DESIGN_VERSION` is **23**, so the next full build redraws every card. `testTheOgCardUsesTheThemesDarkPalette()` now reads the `:root` block.

---

## [1.60.1] — 2026-11-29

No schema change.

### Changed

- **The site follows the system appearance, and the theme toggle is gone.** The header button, the head script that applied a saved choice before first paint, and the toggle half of `theme.js` are commented out rather than deleted. None of them ship in the page. With no `data-theme` on `<html>`, the `prefers-color-scheme` block in `theme.css` does the work in CSS alone, including a live switch in the OS. A choice a reader saved under the old toggle is still in their `localStorage`, but nothing reads it, so everyone now gets their system's appearance. The toggle's rules in `theme.css` are commented out alongside; the `[data-theme="dark"]` token block stays, because `testTheOgCardUsesTheThemesDarkPalette()` reads the card palette from it.
- **Light mode's page is `#FCFCFC`**, up from `#F8F8F8`. Cards are still `#FFFFFF`, so their border and shadow now do nearly all the work of separating them from the page. Dark mode is unchanged, and so is the OG card.
- **`--radius` is 8px**, up from 6px, which applies to every rounded box but the avatar.
- **The measure is 740px**, down from 780px (`--max-content`). `--max-wide` stays at 780px.
- **The nav dropdown casts a shadow** (`0 2px 10px`, at 15% of `--shadow-rgb`). The mobile menu, where the submenu sits inline, turns it off.
- **A horizontal rule in a post spans the measure** instead of stopping at 100px.

---

## [1.60.0] — 2026-11-28

No schema change.

### Changed

- **The site is set in DM Sans again**, reversing the typeface half of 1.58.0. The two variable `.woff2` files and the card's static cut in `fonts/og/` come back byte-for-byte as 1.56.0 shipped them, and the Inter files are gone. `--font-sans`, both `@font-face` rules, the `templates/base.php` preload, `fonts/OFL.txt` and the docs all name DM Sans.
- **The OG card is set in DM Sans too.** `OgImage::DESIGN_VERSION` is **22** — moved forward rather than back to 20 — so the next full build redraws every card.
- The rest of 1.58.0 stays: the measure is still 780px, and `.site-header__inner` still follows `var(--max-content)`.

---

## [1.59.2] — 2026-11-22

No schema change. **Server settings to change with it** — see below.

### Changed

- **Uploads may be up to 200 MB**, up from 50 MB: `Media::DEFAULT_MAX_BYTES`, which every upload path now falls back to instead of a number of its own, unless `config.php` sets `media.max_bytes`. Enough for a minute or two of 1080p video; an 11-second iPhone clip in 4K was already over the old limit.
- **XML-RPC stays at 50 MB** (`XmlRpcServer::XMLRPC_MAX_BYTES`). Its file arrives as base64 inside the XML, so the body, the decoded file and the parse are all in memory at once under PHP's 128 MB `memory_limit`.
- `nginx.conf.example`, `docker/nginx.conf`, `docker/php.ini` and INSTALL.md now say `client_max_body_size 205M`, `upload_max_filesize = 200M` and `post_max_size = 205M`. A new `UploadLimitsTest` keeps the four in step.

### Upgrading

The limit is the smallest of four, so raise the server's two along with this:

- nginx: `client_max_body_size 205M;` in the site's server block, then `sudo nginx -t && sudo systemctl reload nginx`.
- PHP-FPM: `upload_max_filesize = 200M` and `post_max_size = 205M` in `/etc/php/8.3/fpm/php.ini`, then `sudo systemctl reload php8.3-fpm`.
- If `config.php` sets `media.max_bytes`, raise or remove it.

---

## [1.59.1] — 2026-11-22

No schema change.

### Changed

- **Syndication links a note home for a video or sound in its body**, as it already did for one carried as a property. Micropub clients such as OutPost now write a movie or a sound dropped into the writing as a `<video>` or `<audio>` element in the Markdown, where the site already plays it (raw HTML is allowed, and `.prose video`/`.prose audio` are styled). The element says nothing as text, so without the link a syndicated copy lost it silently. `Post::bodyHasMedia()` reads the source for either tag.

---

## [1.59.0] — 2026-11-21

**Schema v34**, applied automatically on the next page load: a new `post_media` table. Nothing existing is changed or migrated.

### Added

- **Micropub `video` and `audio`.** A post can carry either, by URL — normally one this site's media endpoint just returned. Each is a `post_media` row, a table of its own beside `post_photos` so nothing that reads photos can start drawing a movie as a picture. They're drawn as players (`u-video`, `u-audio`) after any photos and before the body: on the post's page, on a note's card, and in the Atom, RSS and JSON feeds. `replace`, `add` and `delete` updates work on both, `q=source` reports them back so a client's round trip keeps them, and `q=config` now advertises the Video and Audio post types. The rules are `Post::saveMedia()` and `Post::mediaHtml()`; URLs are normalised and allowlisted exactly as photo URLs are.
- **Post Type Discovery knows them.** `Post::micropubType()` and the `post-type` filter's SQL agree, as before: below the interactions, a video makes a `video`, above `photo`, and audio makes an `audio`, below it, title or not.
- **The media endpoint and library take `.mov` and `.m4a`** — `video/quicktime`, `audio/x-m4a` and `audio/mp4`, as fileinfo reads them. They are what an iPhone's Photos and Voice Memos hand over, so without them a video from the phone was refused on upload. A QuickTime movie in HEVC plays in Safari but not every browser; that is the file, not the site.
- **Syndication links a note home** when it carries video or audio, since no network gets the file from us. A note with only a video is no longer skipped as empty.

### Not included

- Alt text for either, feed enclosures, and `video`/`audio` files sent as multipart with the post itself — upload them to the media endpoint first.
- The admin editor can't attach or remove them. A post that has them edits as the note or article it otherwise is, and keeps them.

---

## [1.58.4] — 2026-11-21

No schema change.

### Fixed

- **A scheduled create over Micropub answers `202 Accepted`, not a redirect.** `micropub.php` set 202 and then sent the `Location` header, and PHP turns any response with a `Location` into a `302` unless its status is already 201 or a 3xx. Clients followed the redirect to the scheduled post's page, which 404s until the post goes live, and reported the create as failed although the post had been saved. OutPost kept its local draft, and a second try made a second post. The status now goes in the same `header()` call as the `Location`.

---

## [1.58.3] — 2026-11-21

No schema change.

### Fixed

- **A scheduled post reports `post-status: published` over Micropub**, not `draft`. It is going to be published and needs nothing more done to it, but OutPost, which lists a site's drafts apart from its posts, filed it with the drafts. `post-status=draft` in a post list now returns only drafts, and `published` returns scheduled posts too, so each filter still agrees with what its items report. The rule is `Post::micropubStatus()`.
- **An update setting `post-status: published` on a post dated in the future schedules it**, as a create with a future date already did. Before, it went live at once with its date still to come. That matters now that scheduled posts report as `published`: obsidian-micropub sends back the status it was given on every update. Before this release, the same round trip turned a scheduled post into a draft. The rule is `Post::markPublished()`.

---

## [1.58.2] — 2026-11-20

No schema change.

### Changed

- **The header's dropdown menu is set at .85rem**, down from .9rem. The size is on `.site-nav__sub a`, because `.site-nav a` sets its own and would override one on the list. The mobile menu keeps its .925rem.

---

## [1.58.1] — 2026-11-20

No schema change. No change to output: a full build before and after produced byte-identical feeds, sitemap, search index, HTML and OG cards.

### Changed

- **`Builder` hands three jobs to their own classes.** `FeedGenerator` renders the Atom, JSON and RSS feeds for the site and for every term. `SitemapGenerator` renders `sitemap.xml`. `OgImageGenerator` decides whether a post's title card needs redrawing and which image its `og:image` advertises; `OgImage` still does the drawing. The feed and sitemap generators return strings, and Builder writes them, so `writeFile()` is still the one place that writes output. Builder's public methods (`buildFeed()`, `buildSitemap()` and the rest) are unchanged.
- **Per-term feeds no longer construct three feed classes per term.** One `FeedGenerator` serves the whole build, and is rebuilt whenever Builder reloads settings.
- **A deleted term's feeds are cleaned up from `FeedGenerator::FILES`** rather than from filenames listed by hand twice, so a new feed format cannot be written without also being removed.
- `BuilderOutputTest::testTheOgHashCoversTheCardDesign()` now reads `src/OgImageGenerator.php`, where the redraw hash lives.

---

## [1.58.0] — 2026-11-20

No schema change.

### Changed

- **The site is set in Inter again**, reversing 1.56.0. The two variable `.woff2` files and the card's static cut in `fonts/og/` come back byte-for-byte as 1.55.x shipped them, under the same `InterVariable` names, and the DM Sans files are gone. `--font-sans`, both `@font-face` rules, the `templates/base.php` preload, `fonts/OFL.txt` and the docs all name Inter.
- **The OG card is set in Inter too.** `OgImage::DESIGN_VERSION` is **21** — moved forward rather than back to 19 — so the next full build redraws every card.
- **The measure is 780px**, up from 740px (`--max-content`), which now equals `--max-wide`.
- **The header lines up with the measure.** `.site-header__inner` was a fixed 900px; it now takes `var(--max-content)`, so it follows any future change to the measure.

---

## [1.57.1] — 2026-11-06

No schema change.

### Fixed

- **The feed tracking pixel is sized by attribute as well as by style**: `width="1" height="1"`, as Tinylytics' pixel docs give it. Feed readers sanitise entry HTML and usually strip `style`, which left the size to the image alone. The URL is unchanged (`/pixel/<id>.gif?path=<entry path>`) and still goes into every Atom, RSS and JSON feed, per-category and per-tag included. The newsletter gets no pixel: its email is built from an EmailOctopus template, and EmailOctopus already counts opens.

---

## [1.57.0] — 2026-11-06

No schema change.

### Changed

- **Tinylytics loads from its current embed**: `<script defer src="https://tinylytics.app/js/script.js" data-site="…">`, one shared script keyed by the site ID, in place of the legacy `/embed/<id>.js?kudos=…&events&auto` tag. The old form still works but now shows a migration notice on the Tinylytics Overview. The existing CSP already allows `https://tinylytics.app` in `script-src` and `connect-src`, so no nginx change is needed. The feed pixel (`/pixel/<id>.gif`) is unchanged.
- **Kudos and event tracking are set in the Tinylytics dashboard now**, under Settings → Tracking, because the new tag takes no parameters. *Tinylytics Kudos emoji* stays in Settings → General, but it now only decides whether the Kudos button appears under a post. Tinylytics draws the symbol itself. The tagged pills and the Subscribe button keep their `data-tinylytics-event` attributes and report as soon as events are on in the dashboard.

### Removed

- **The *Track Tinylytics events* checkbox** (1.48.0). With no query string left for it to write to, it would have been a control that did nothing. The stored `tinylytics_events` row is left in place and no longer read, and it is gone from the API's public settings.

---

## [1.56.0] — 2026-10-21

No schema change.

### Changed

- **The site is set in DM Sans again**, reversing 1.55.0. The two variable `.woff2` files come back to `fonts/` byte-for-byte as 1.52.x shipped them, under the same `DMSans-Variable.woff2` names, and the Inter files are gone. `--font-sans`, both `@font-face` rules, the `templates/base.php` preload, `fonts/OFL.txt` and the docs all name DM Sans. The leading, type scale, measure and newsletter label stay where they are.
- **The OG card is set in DM Sans too**, from the static cut restored at `fonts/og/og-regular.ttf` and `og-bold.ttf`. `OgImage::DESIGN_VERSION` is **20** — moved forward rather than back to 18 — so the next full build redraws every card.

---

## [1.55.0] — 2026-10-19

No schema change.

### Changed

- **The site is set in Inter again**, reversing 1.52.0. The two variable `.woff2` files come back to `fonts/` byte-for-byte as 1.50.x shipped them, under the same `InterVariable.woff2` names, and the DM Sans files are gone. `--font-sans`, both `@font-face` rules, the `templates/base.php` preload, `fonts/OFL.txt` and the docs all name Inter. The leading, type scale, measure and newsletter label stay where they are.
- **The OG card is set in Inter too**, from the static cut restored at `fonts/og/og-regular.ttf` and `og-bold.ttf`. `OgImage::DESIGN_VERSION` is **19** — moved forward rather than back to 17 — so the next full build redraws every card.

---

## [1.54.1] — 2026-10-19

No schema change.

### Changed

- **Note cards take the surface fill.** A note card used to stay at page tone (`--color-card-tint`) while articles lifted off it on white. Notes now use `--color-surface`, the same as every other card, so the two are told apart by their gutters alone. `--color-card-tint` is still used behind gallery images while they load.
- **The home intro's social marks sit closer together**, with a 1.5rem gap instead of 2rem.

---

## [1.54.0] — 2026-10-11

No schema change.

### Added

- **The post editor offers OutPost's eight types.** The "Post kind" select (Standard / Aside / Photo) is now **Type**: Article, Note, Photo, Reply, Like, Repost, Bookmark, RSVP. Before this, the editor could not create a reply, like, repost, bookmark or RSVP, and could not show which one a post was. Those five take a target URL, whose label follows the type ("In reply to", "Event URL" and so on), and an RSVP also takes its answer. Nothing new is stored: a type is saved as the `post_kind`, `post_contexts` row and `posts.rsvp` that Micropub already writes. A response with a title is stored as `standard`, and one without as a note, which is the rule `micropub.php` applies. Likes and reposts hide the body, as OutPost does. Hiding a field doesn't clear it, so an existing body is kept.
- **A published response keeps its type and target.** Its copies and the webmention to its target are already out, and both say what it answers. The editor shows them read-only and the server ignores any change. A published Article, Note or Photo can still switch between those three, but it cannot become a response. Unpublishing lifts the lock.
- **Type badges and a type filter on the posts list.** Every type except Article gets a badge. "Aside" is now called "Note", which is OutPost's word for it. Paging, the status tabs and clearing the search all keep the filter.
- **`Post::postKindForType()` and `Post::editorType()`**, the two halves of the mapping. `editorType()` is deliberately not `micropubType()`. Post Type Discovery calls any titled post without photos an article, so a titled note would reopen as an Article and be saved as `standard`. `PostEditorTypeTest` round-trips all eight types, with and without a title, through both. It also checks that `micropubType()` and its SQL predicate agree everywhere PTD can tell.

### Security

- **`league/commonmark` 2.10.0 → 2.10.3**, for GHSA-3q6v-r5mr-hxv8 (high: a GFM table can take quadratic time to parse) and GHSA-97jj-33gv-5xf9 (medium: a disallowed raw-HTML tag can slip past the filter). Neither was reachable by the public here. Only the author and trusted Micropub tokens supply Markdown, and `html_input` is `allow` on purpose. A full build before and after the upgrade produced byte-identical output across all 1,381 generated files.

## [1.53.0] — 2026-10-04

**Schema v33.** Adds `posts.rsvp`, nullable, limited by a CHECK to `yes`, `no`, `maybe` and `interested`. Every existing post reads NULL, which is "not an RSVP".

### Added

- **Micropub `rsvp` posts.** An RSVP is a reply to an event plus an answer, so the event is stored as the post's `in-reply-to`, exactly as a reply's target is, and the answer goes in the new column. Create reads `rsvp` (case-insensitive) and refuses a value outside the four, or an `rsvp` with no `in-reply-to`, with a 400. Dropping the answer would leave a post saying something other than what was sent. Update supports `replace`, `add` (single-valued, so the same as replace) and `delete`, which turns the post back into a plain reply. An update that would leave an answer with no event is refused too. `q=source` reports the value back, `post-type=rsvp` filters the post list, and `q=config` now advertises `rsvp`.
- **Post Type Discovery puts `rsvp` above `reply`**, in both `Post::micropubType()` and `Post::micropubTypePredicate()`. `PostMicropubQueryTest` seeds an RSVP among the one-of-each fixtures, plus a titled RSVP that also carries a like, so the PHP and SQL ladders are checked against each other for the new rung.
- **The reply line says the answer.** "✓ Going to", "✗ Not going to", "? Maybe going to" or "☆ Interested in", replacing "↩ In reply to", on the page, the list card, all three feeds and the Mastodon/Bluesky text. The words sit in `<data class="p-rsvp" value="…">`, so an mf2 parser reads `yes` rather than the label. The link keeps `u-in-reply-to`, which is what sends the event its webmention. Only the first reply target is relabelled: an RSVP answers one event. The symbols are characters with no emoji presentation, for the same reason the bookmark is drawn rather than typed.

## [1.52.2] — 2026-10-03

No schema change.

### Fixed

- **A post's `dateModified` was always one edit behind.** `Post::save()` wrote the new `updated_at` to the row but left the old one on the object, and every save path — the admin editor, Micropub, XML-RPC — builds the page from that object rather than a fresh read. So the JSON-LD on each edited post carried the time of the edit *before*: a Micropub edit on 2026-10-03 published a page saying it was last modified 2026-10-02. `save()` now sets `updated_at` on the object too. A full rebuild reads every post from the database, so it corrects the pages already out there.

## [1.52.1] — 2026-10-03

No schema change.

### Changed

- **The home intro's greeting is centred**, matching the row of social marks beneath it since 1.51.1.

## [1.52.0] — 2026-10-03

No schema change.

### Changed

- **The site is set in DM Sans again**, reversing 1.50.0. The two variable `.woff2` files come back to `fonts/` byte-for-byte as 1.47.x shipped them, under the same `DMSans-Variable.woff2` names, and the Inter files are gone. `--font-sans`, both `@font-face` rules, the `templates/base.php` preload, `fonts/OFL.txt` and the docs all name DM Sans. The leading, type scale, measure and newsletter label stay where they are.
- **The OG card is set in DM Sans too**, from the static cut restored at `fonts/og/og-regular.ttf` and `og-bold.ttf`. `OgImage::DESIGN_VERSION` is **18** — moved forward rather than back to 16 — so the next full build redraws every card.

## [1.51.1] — 2026-10-03

No schema change.

### Changed

- **The home intro's social marks are centred**, with 2rem between them instead of 1rem. The greeting above them stays left-aligned.

## [1.51.0] — 2026-10-03

No schema change.

### Changed

- **Photo posts are cards again.** In the feed a photo post now has the same border, radius, surface and hover lift as an article, with the gallery running to the frame's top and sides and the caption and date in a padded block beneath it. The order inside is unchanged — photos, caption, date. Frameless, a long caption read as loose on the page, detached from both its picture and the cards around it. The gallery no longer carries its own radius; the card clips it.

## [1.50.1] — 2026-10-03

No schema change.

### Changed

- **The home intro is no longer a panel.** `.home-intro` loses its padding, border, border radius and background at every width, so the greeting and its social marks sit directly on the page above the feed. Its margins are unchanged, so page one's first card still lines up with page two's.

## [1.50.0] — 2026-09-30

No schema change.

### Changed

- **The site is set in Inter again**, reversing 1.47.0. The two variable `.woff2` files come back to `fonts/` byte-for-byte as 1.46.0 shipped them — Inter 4.1, weight axis 200–800, optical size pinned at the text cut, Latin-1 + Latin Extended-A — so a reader who cached `InterVariable.woff2` during its first day has the right file under the right name. `--font-sans`, both `@font-face` rules, the `templates/base.php` preload and `fonts/OFL.txt` all name Inter, and the DM Sans files are gone.

  The leading and type scale do not move: Inter's taller x-height (.546em against .504) wants no less leading. The measure (740px) and the newsletter label (`.8375rem`) are left where 1.47.x put them.

- **The OG card is set in Inter too**, from the static cut restored at `fonts/og/og-regular.ttf` and `og-bold.ttf`. `OgImage::DESIGN_VERSION` is **17**, so the next full build redraws every card.

## [1.49.0] — 2026-09-29

No schema change.

### Changed

- **The colour scheme is neutral grey instead of warm.** Light mode's page is `#F8F8F8` and dark mode's is `#1E1E1E`; every related token moved to a matching grey. Light: text `#1C1C1C`, muted `#6B6B6B`, border `#D6D6D6` (hover `#BDBDBD`), inline code `#EEEEEE`. Dark: text `#E8E8E8`, muted `#9E9E9E`, border `#3D3D3D` (hover `#505050`), card surface `#272727`, inline code `#2F2F2F`. Highlighted code blocks are `#232323` in light mode and `#2B2B2B` in dark, the gallery lightbox scrim is neutral, and the card shadow is a dark grey rather than brown. Links, callouts and syntax colours are unchanged.
- **The OG card follows the dark tokens** — ground `#1E1E1E`, title `#E8E8E8`, meta `#9E9E9E`. `OgImage::DESIGN_VERSION` is 16, so the next build redraws every card.

## [1.48.2] — 2026-09-29

No schema change.

### Changed

- **Dark mode's backgrounds are 2% darker.** Each one drops two points of lightness with its hue and saturation kept: the page `#1A1715` → `#141110`, the card surface `#211D1A` → `#1D1916`, inline code `#2A2521` → `#25211D`, and highlighted code blocks with their copy button's hover `#26211D` → `#201C18`. Text, borders and links are unchanged.
- **The OG card's ground follows to `#141110`**, since it is drawn in the dark `--color-bg` and a test pins the two together. `OgImage::DESIGN_VERSION` is 15, so the next build redraws every card.

## [1.48.1] — 2026-09-27

No schema change.

### Changed

- **The home page intro is a panel at every width again.** Phones had shown it unframed while the post cards below kept their borders, so it read as the one loose block on the page. The border, radius, tinted background and padding now apply everywhere, the gap under it is 1.5rem on phones as on desktop, and the social marks are 1rem apart at every width.

## [1.48.0] — 2026-09-23

No schema change. The new setting is a row in `settings`, off until ticked.

### Added

- **Tinylytics event tracking, behind a checkbox in Settings → General → Analytics.** Ticking *Track Tinylytics events* adds `events&auto` to the embed script's query, alongside `kudos=` when that is set. `auto` counts outbound links as `link.outbound` (host as the value) and downloads as `file.download` (filename as the value) with no markup. On top of that, the site's own controls are tagged explicitly:

  | Element | Event | Value |
  |---|---|---|
  | Email pill under a post | `reply.email` | — |
  | Mastodon / Bluesky / Pixelfed pills | `syndication.open` | `mastodon` / `bluesky` / `pixelfed` |
  | Webmention pill | `webmention.open` | — |
  | Newsletter *Subscribe* button | `newsletter.subscribe` | — |

  The syndication pills are outbound links, so `auto` would count them anyway, but only by host. Tinylytics leaves a tagged element to its attribute rather than counting it twice, so tagging them groups all three under one event. The attributes are always in the markup and do nothing unless the script was loaded with `events`. Tinylytics counts clicks and nothing else, so `newsletter.subscribe` counts presses of the button, not confirmed signups; EmailOctopus is where those are recorded.

---

## [1.47.2] — 2026-09-20

No schema change.

### Changed

- **The newsletter signup's label sets at `.8375rem` after all.** 1.47.0 put it back to `.9375rem` on the reasoning that the step down in 1.46.2 was owed to Inter's taller x-height, and that the reason left with the typeface. Seen on the page in DM Sans, the smaller size is still the right one: the label is the panel's secondary line and at `.9375rem` it competes with the control row it is meant to introduce. So the value stands on its own merit now rather than on a font metric. `--max-content` stays at the 740px 1.47.0 restored.

---

## [1.47.1] — 2026-09-20

No schema change.

### Changed

- **The last three `3px` corners now take `--radius` with everything else.** The nav dropdown (`.site-nav__sub`), the theme and menu icon buttons (`.theme-toggle`, `.nav-toggle`) and the search toggle each hard-coded their own radius, so the site rounded its corners at two values depending on which part of the header you looked at. All three read the token now, which makes `--radius` the single knob it was meant to be: the avatar is the only exception left, and it says why above `.site-header__avatar` — a face is not a panel.

  Visible mostly on the dropdown, which carries a border and a fill and now matches the cards below it. The icon buttons have no resting background, so their corner only shows on the keyboard focus ring.

- **The admin's inline `code` chip takes `--radius` too.** `admin/assets/admin.css` declares the same 6px token and was the one place still at 3px; the public theme's `.prose code` has been on the token all along, so this is the admin catching up with the site.

- **Two comments that described the old arrangement are corrected.** The `--radius` docblock claimed small chrome kept a tighter radius, which is no longer true of anything; and the webmention/subscribe field still said it matched `.search-page__form` "down to the 4px radius small chrome keeps instead of `--radius`", which stopped being true when those controls moved onto the token.

---

## [1.47.0] — 2026-09-20

No schema change.

### Changed

- **The site is set in DM Sans again**, reversing 1.46.0. Inter held the slot for a day; DM Sans is the face the site was designed around, in 1.40.0 and before that. The two variable `.woff2` files come back to `fonts/` byte-for-byte as they left — which matters, because nginx caches `/fonts/` immutable for a year: a reader still holding `DMSans-Variable.woff2` from before 1.46.0 has the right file, so the name is reused rather than fingerprinted. `--font-sans`, both `@font-face` rules, the `templates/base.php` preload and `fonts/OFL.txt` all name DM Sans, and the Inter files are gone.

  The leading and the type scale do not move. 1.46.0 left them alone on the way up — Inter's taller x-height (.546em against .504) wanted no *less* leading — so coming back down leaves nothing to undo. The `-0.02em` heading tracking stays: DM Sans sets a little loose above body size, which is the reason it was added in the first place.

- **The newsletter signup's label goes back to `.9375rem`, on a 740px measure.** Both values stepped in 1.46.2 because Inter read larger at the same `font-size`; with that gone, the reason is gone. The label's wording is untouched.

- **The OG card is set in DM Sans too**, from the static cut restored at `fonts/og/og-regular.ttf` and `og-bold.ttf`. `OgImage::DESIGN_VERSION` goes to **14** — forward, not back to 12 — so the next full build redraws every card. The `SYSTEM_FONTS` docblock returns to the truth it stated before: no stock host carries a geometric humanist, so a fallback card is a visibly different card rather than a near miss, and a missing pin is obvious by eye.

---

## [1.46.7] — 2026-09-20

No schema change.

### Fixed

- **A Micropub `add` or a scoped `delete` on `category` destroyed the post's other terms.** Both update handlers read the post's current terms as `$post->categories` and wrote their result back over the whole set. But Micropub has one `category` namespace where this CMS has two tables, and an incoming name becomes a category only when one already holds that slug — everything else becomes a **tag**. So on a typical post `$post->categories` is empty: `add: {category: [gamma]}` merged `gamma` into nothing and left the post with `gamma` alone, and `delete: {category: [beta]}` diffed `beta` out of nothing and cleared every term. Measured on a post carrying `alpha, beta`: adding `gamma` gave `gamma`; removing `beta` gave nothing.

  Both now read `Post::micropubTermNames()`, which returns categories *and* tags as the one flat list Micropub means — the same list `q=source` already reported, which is why the source representation was right while the writes were wrong. `delete: [category]` still clears everything, which is a different operation and was never broken.

  `obsidian-micropub` is unaffected: it sends the full list as `replace`, never `add`/`delete`, so it always overwrote with the complete set. Any client that edits conservatively would have lost the post's tags on the first partial update.

  Found by running micropub.rocks tests 17 and 18 by hand against a throwaway instance — both failed. Test 21 (an update that moves the post's URL) passed in the same run: 201 with the new `Location`, and a `post_legacy_urls` row recorded, so the redirect machinery works through Micropub too.

---

## [1.46.6] — 2026-09-20

No schema change.

### Fixed

- **`q=source` no longer reports an empty `name` on a titleless post.** `mp_post_source_properties()` set `'name' => [$post->title]` unconditionally, where every optional property beside it — `summary`, `published`, `photo` — is guarded, so a note came back as `name: [""]`. That contradicted the site's own output: `templates/post.php` omits `p-name` for a note, which is the documented rule. Worse, the endpoint then refuses the value it just handed out — sending that empty name back in an update answers `400 invalid_request, "name cannot be empty"` — so a client that faithfully round-trips what `q=source` told it cannot save. `obsidian-micropub` escapes only because it happens to guard on `fm.title.trim() !== ""` before sending `name`; with the property absent it deletes its own title instead, which is the behaviour it should have had all along. The guard uses the same `title !== ''` predicate as `Post::micropubType()`, so a post cannot be a note to one and an article to the other, and `PostMicropubQueryTest` asserts that pairing.

  Found by running the micropub.rocks suite against a throwaway instance — its test 204 fixture is a titleless note, and the empty `name` only shows up when you read the source representation back.

---

## [1.46.5] — 2026-09-20

No schema change.

### Fixed

- **A Micropub request with an invalid token is refused as `invalid_token`, not `unauthorized`.** The rejection sent two things and they disagreed: the `WWW-Authenticate` header already carried `error="invalid_token"` while the JSON body said `"error":"unauthorized"`. RFC 6750 §3.1 reserves `invalid_token` for a token that was supplied and did not verify — expired, revoked, malformed — and Micropub's own `unauthorized` means none was sent at all, which is what the other branch still returns. Both carry 401, so a client reading either half alone saw something coherent and nobody reported it. `MicropubAuthTest` now asserts the two halves agree, from the source with comments stripped, because `MicropubAuth::error()` is `never` and the branch cannot be reached from a test.

### Notes

- **micropub.rocks test 802 fails here on purpose, and should keep failing.** Its harness sends the access token in the `Authorization` header *and* the form body on a request that exists to exercise the body method (micropub.rocks issues #103/#124). RFC 6750 §2 says a client "MUST NOT use more than one method to transmit the token", and names that case in `invalid_request` with "SHOULD respond with the HTTP 400" — which is what `MicropubAuth::extractBearerToken()` does, and what their own test 805 requires. Passing 802 would mean breaking the RFC. Verified again on 2026-09-20 against a local instance; the reasoning was already in the source at `src/MicropubAuth.php:90` and is repeated here because the next run of that suite will raise it again.

---

## [1.46.4] — 2026-09-20

No schema change.

### Fixed

- **`bin/setup.php` now creates `config.php` instead of requiring one that is not there.** A fresh clone could not complete INSTALL.md step 3: the script `require`s `config.php` on line one, but that file is gitignored — it holds the admin bcrypt hash — and no template ships in the repo, so a new install fataled with *"Failed opening required 'config.php'"*. Everything below that line rewrites the file rather than writing it, which is why the gap went unnoticed: it only ever ran where a config already existed. The script now writes the shipped defaults first when the file is missing, with `fopen($path, 'x')` so a racing second setup cannot clobber a config the first already put a hash into, and at 0640 to match what the rewrite settles on. INSTALL.md's description of step 3 was already correct; the script has caught up with it.
- **`composer.lock` matches `composer.json` again.** The version bumps earlier in 1.46.x moved `composer.json` without regenerating the lock, so its `content-hash` went stale and every `composer install` — including the one on prod — printed *"The lock file is not up to date."* Only the hash changed; no dependency moved.

---

## [1.46.3] — 2026-09-20

No schema change.

### Changed

- **The newsletter signup's label reads "Subscribe to get new articles delivered to your inbox".** The form renders at the foot of an article and from the `[subscribe]` shortcode, and the reader is deciding whether there will be more — so the label names what arrives ("new articles") and says a mail is sent ("delivered to"), rather than only naming where it ends up. The RSS link beside it is unchanged.
- **The label sets a little smaller, on a slightly wider measure.** `.subscribe__label` drops from `.9375rem` to `.8375rem`, and `--max-content` goes from 740px to 760px. Inter's taller x-height (1.46.0) reads larger at the same `font-size`, so the panel's secondary line takes the step down to sit back under the button row.

---

## [1.46.2] — 2026-09-20

No schema change.

### Changed

- **The newsletter signup's field row runs to 32rem.** `.subscribe__row` matched the label's 30rem measure, which drew the field and button at exactly the width of the text explaining them. The row is now 2rem wider than the label, so the control reads as the panel's subject rather than another line of it. The gap between field and button is untouched — that stays on the rule `.wm-submit__row` shares (1.46.1).

---

## [1.46.1] — 2026-09-19

No schema change.

### Changed

- **The newsletter signup's field and button sit at the webmention form's gap.** `.wm-submit__row` and `.subscribe__row` share one flex rule so the site has a single text-and-send control, but `.subscribe__row` then re-declared `gap: .625rem` alongside the width and centring it actually needed, putting the two forms 10px and 6px apart on the same page. The override is gone and the shared `.375rem` stands; the width and `margin: 0 auto` stay, since those are the panel's own business.

---

## [1.46.0] — 2026-09-19

No schema change.

### Changed

- **The site is set in Inter**, replacing DM Sans across UI, prose and headings. Two self-hosted variable `.woff2` files take over in `fonts/`, roman and italic, built from the upstream Inter 4.1 variable fonts with the same treatment DM Sans had: weight axis clamped to 200–800 and optical size pinned at 14, the text cut. Hinting is stripped. `--font-sans` and the two `@font-face` rules name the new family, and the `templates/base.php` preload follows the roman's new filename. That URL is new rather than overwritten because nginx caches `/fonts/` immutable for a year. `fonts/OFL.txt` now carries Inter's copyright line.

  The subset is narrower than DM Sans's: Latin-1 + Latin Extended-A, general punctuation and the arrows block (the `↗` on outbound prose links), not the full latin-ext range. Inter covers that range three times as thoroughly as DM Sans did, so the wide cut came to 105 KB on the preloaded critical path. This one is 49 KB (italic 53 KB), against DM Sans's 42 KB. Every character outside it in the published archive is an emoji, which no text face draws anyway.

  Inter's x-height is .546em against DM Sans's .504, on a slightly taller cap height (.728 vs .700), so lowercase reads visibly larger at the same `font-size`. The type scale and the 1.6667 body leading are left as they were. A taller x-height wants more leading, not less, so the leading holds. The `-0.02em` heading tracking stays for the same reason it was added: Inter is spaced for text and sets loose above it.

- **The OG card is set in Inter too**, from its static text cut (`Inter-Regular` / `Inter-Bold`, subset to the same range) pinned at `fonts/og/og-regular.ttf` and `og-bold.ttf`. `OgImage::DESIGN_VERSION` goes to 13, so the next full build redraws every card. Nothing else in `OgImage` moves, because the title's line height is measured from the resolved bold. The `SYSTEM_FONTS` docblock is corrected: Inter is a grotesque like the fallback stack, so a fallback card is now a near miss rather than a visibly different card, which makes a missing pin easier to overlook.

---

## [1.45.0] — 2026-09-18

**Schema v32.** Adds `posts.newsletter_skip`, `posts.newsletter_at` and a
`newsletter_deliveries` table. New public endpoint (`subscribe.php`) and new cron script
(`bin/send-newsletter.php`). **Deploy note:** all three nginx configs gain a `subscribe`
rate-limit zone and a `/subscribe.php` location, and `jimmitchell.org.nginx.conf` is
gitignored, so it has to be copied up by hand. A full rebuild follows the settings save
automatically.

### Added

- **Email subscriptions for articles, through EmailOctopus.** A signup form sits under every article (titled posts only: never notes, photos or replies), and `[subscribe]` in a page body puts the same form anywhere else, which is what a `/subscribe` page is written around. Readers are added to the list as *pending*, so EmailOctopus sends the double opt-in confirmation and no mail server runs here.

  EmailOctopus's API cannot create or send a campaign, so an article goes out through an automation instead. For each confirmed subscriber, `bin/send-newsletter.php` writes the article into contact fields (`ArticleTitle`, `ArticleUrl`, `ArticleExcerpt`, `ArticleImage`) and then starts a *Started via API* automation whose single email uses them as merge tags. Each subscriber queued gets a `newsletter_deliveries` row, so a run that dies halfway picks up where it stopped and never emails anyone twice.

  What is never sent: anything published before the feature was first configured (`newsletter_enabled_from`, stamped once, which is what stops the first run emailing the archive); anything older than three days; anything still in its ten-minute grace period after publishing; and anything with **Email to subscribers** unticked in the editor. One article goes out per run, and a new one waits an hour behind the last, because the contact fields hold one article at a time. See `CMS\Newsletter`.

- **`subscribe.php`** follows the public-endpoint invariants: `display_errors` off, POST only, an Origin check, a honeypot, the same reply whether the address was new or already listed, and a new `Auth::SCOPE_SUBSCRIBE` checked before EmailOctopus is called. nginx meters it with its own `subscribe` zone. It works without JavaScript by rendering its own small reply page; `theme.js` upgrades it to an inline reply.

- **Settings → General → Newsletter** takes the API key (stored like the other tokens: blank keeps it), the list ID and the automation ID, and checks the key and list against EmailOctopus on save.

---

## [1.44.1] — 2026-09-01

No schema change, no CSS change: one line of markup in `src/Post.php`, plus the test
that pins it. A full rebuild is needed — the bookmark icon is baked into every post
page and all three feeds.

### Fixed

- **The bookmark icon filled the column in a feed reader.** `Post::contextsHtml()` is shared by the page and the RSS, Atom and JSON feeds, and the bookmark symbol is the one context marker drawn as inline SVG rather than typed as a character. Its size lived entirely in `theme.css`, which a feed reader does not load — and an `<svg>` with no intrinsic size falls back to the SVG default of 100% wide by 150px tall, so a bookmarked post arrived with a bookmark the width of the reading column above it.

  The markup now carries `width=".64em" height=".85em"`. Both axes are needed: a height alone still leaves the width at 100%, which trades a huge icon for a small one centred in a column-wide gap. They are **`em`, not pixels**, so the rule the icon was already written to follow — track the line it sits on, .875rem on a post page and .8rem on a card — holds in a reader too, where the line is whatever size that reader sets. And they are **attributes, not a `style=`**, because a presentation attribute is the lowest-priority sizing there is: `.post__context-icon` still wins wherever theme.css is loaded, so nothing about the site changes.

  `BuilderOutputTest` gains `testTheDrawnSymbolCarriesItsOwnSizeForFeedReaders()`, and the existing test that forbade a size on the icon is narrowed to what it actually meant — no *pixel* size — rather than no size at all.

---

## [1.44.0] — 2026-08-27

No schema change, no PHP change: `theme.css` only, plus the hand-written markup on
`/friends/`. **Deploy note:** the friends page body is content, not code — `git pull`
ships the styling, but the cards themselves have to be pasted into the page in the
admin.

### Added

- **Friend cards on `/friends/`.** The blogroll was a two-column Markdown table, which is a fine way to store the data and a poor way to read it: a table row gives a person the same weight as a cell, and the second column had to be labelled "Elsewhere" because nothing about a bare `<td>` says what it is. These are cards instead — two columns on desktop, one on a phone.

  They are built **on** `.post-card` rather than beside it. The surface, border, radius, hover lift and stretched-anchor click target all come from the rules the feed's cards already use, so a friend card cannot drift from a post card; only what a person has and a post does not is defined in the new block. The other addresses take `.post-card__meta` — the article footer's hairline slot, which on a post means there is further to go and here means the same thing, only literally.

  Three things are deliberate. The grid keeps **both columns inside the 740px measure** where the feed runs one-up: a post needs the measure, a person needs a name and two addresses. It folds at the same 640px breakpoint `.post-list` uses, shared in the responsive block rather than restated. The **domain is set in `--font-mono`**, because on a page whose whole subject is where people live the address is data rather than a subtitle — it is the one new note in the design and the one thing that tells a friend card from a post card at a glance. And the **face is a circle at 50%, not `--radius`**, on the reasoning already written above `.site-header__avatar`: a person is not a panel. A friend with no photo to hand gets the initial in the same circle, identical to `.wm-avatar--fallback`.

  The disc is **48px**, which is neither the header's 32 nor a webmention's 40. Those are a byline and a reaction; here the person is the subject of the card.

  Markup is `h-card` — `p-name`, `u-url u-uid`, `u-photo`, `rel="friend"` — so a blogroll that is a list of people is machine-readable as one.

### Fixed

- **The friend block sits above `=END CRITICAL=`, unlike the rest of the page-type CSS, and the avatar's selector is three classes deep.** Both are the same fact: these cards render inside `.post__content.prose`, and `.prose`'s descendant selectors outrank an unqualified class. `.prose img:not(.gallery img)` is (0,2,2) and would otherwise make every avatar a full-bleed picture with a drop shadow, so the override has to beat it. Deferring the block would flash exactly that, on the only content the page has.

  The stretched anchor is on `::before` where every other card uses `::after`, because inside `.prose` the `::after` of an outbound link already belongs to the ↗ marker. The two fought and the marker won: the overlay's `content` became an arrow, drawn at the card's top-left corner. The marker is then suppressed inside the cards outright — every link on a friends page leaves the site, so a glyph that means "this one leaves the site" marks nothing.

---

## [1.43.0] — 2026-08-27

Schema v31: new `post_legacy_urls` table. New scripts: `bin/reslug-numeric-asides.php`,
`bin/build-redirects.php`. **Deploy note:** `jimmitchell.org.nginx.conf` gains an
`include`, so the redirect snippet has to be generated and nginx reloaded.

### Added

- **A post remembers the addresses it has moved away from.** A permalink here is derived and never stored — `Post::datePath()` rebuilds it from `published_at` + `slug` every time — which is what makes a rename internally consistent: the feeds, the sitemap, the search index and the neighbour links all follow at once. The outside world does not. Someone's bookmark, another blog's link and a search engine's index all still name the old URL, and since 1.13.1 the builder correctly *deletes* the directory that used to answer it, so the old address goes from serving the post to serving `404.html`.

  `post_legacy_urls` keeps the vacated address. `PostPublisher::rebuildAfterSave()` records it, immediately beside the `removeVacatedPostOutput()` call it is the other half of — one clears what we serve there, the other remembers that we used to. Putting it there rather than at any one caller is the whole point: six entry points reach that method, and CLAUDE.md already records this exact class of bug being fixed at one entry point and missed at the rest, twice.

  The full `datePath` is stored rather than the bare slug, because the publication date is the other half of a permalink and moving it moves the URL just as a rename does. `UNIQUE` on the path is what lets one address belong to one post. A post moved *back* onto an address it once held has that row dropped, or the redirect below would point at itself, which nginx answers as a loop.

- **`bin/build-redirects.php` turns those into real 301s.** It emits exact-match `location` blocks — both the slashed and slashless forms, since the dated-post block rewrites either — included into the server block from `/etc/nginx/snippets/`. Exact locations beat the regex, so there is no ordering to get right, and they need no `http`-level context the way a `map` would. Only published, undeleted posts are emitted: a 301 to a page that also 404s is worse than the 404.

  The `include` is wildcarded on purpose. nginx refuses to start on an include naming a file that is not there, and a fresh checkout has generated nothing yet — a missing snippet should cost the redirects, not the site. The line is in **both** `jimmitchell.org.nginx.conf` and `nginx.conf.example`, which previously had no redirects section at all.

- **The post page asks webmention.io about its old addresses too.** webmention.io matches and stores a target *verbatim* — the fact 1.31.0 was built around — so a mention sent before a rename stays filed under the URL it was sent to. Asking only about the canonical would make it vanish from the page it belongs to, silently and permanently, since nothing here stores a webmention and there is no local copy to re-point.

  `data-legacy-urls` on `#webmentions` carries them, and `webmentions.js` appends one `target[]` per address to the request it already makes — the same one-request, many-targets shape the link-tag variants use, and the existing `wm-source|wm-property` dedupe already collapses a mention returned under two of them. The submit target stays the canonical and only the canonical: the query wants every address the post has ever had, the form wants the one that still resolves, and a new mention accepted against a dead URL is invisible forever. `BuilderOutputTest` pins both halves.

### Changed

- **The 635 legacy numeric asides get readable slugs.** A titleless note had nothing to slugify before 1.11.0, so it took the autoincrement id and published at `/2026/06/30/783/`. 1.11.0 started deriving one from the body and deliberately left the backlog alone, because re-slugging would have broken every URL already out in the world; the two additions above are what make it affordable now. `bin/reslug-numeric-asides.php` is read-only until `--apply`, and prints the whole old → new table first — a slug is a URL, and this rewrites hundreds at once.

  The new slug comes from the last segment of `import_guid`, the post's original micro.blog permalink: micro.blog derived it from the same body, better truncated than a fresh five-word cut, and it is the address these posts were actually read at for years. `Post::slugFromContent()` is the fallback for a note written here rather than imported. A note with no words to name it — a bare `like-of`, a photo-only post — keeps its id, which is the case that fallback exists for.

  Two things it has to get right that are invisible until they fail. `Post::resolveUniqueSlug()` only knows what is in the database, and nothing is written until the transaction, so two posts whose bodies open the same way would both be handed the same free slug and the second `UPDATE` would hit the `UNIQUE` constraint — the script tracks in-flight claims as well. Not hypothetical: seven of the 635 collide, one of them three ways. And the outbound webmention clock is held still, because `bin/send-webmentions.php` re-sends when `updated_at > webmentions_sent_at` and a bulk rename would otherwise re-ping every site these posts link to. Only our source URL moved; a second ping would just file a duplicate on someone else's page under two addresses.

## [1.42.0] — 2026-08-27

No schema change.

### Changed

- **Avatars are circles again.** `.site-header__avatar`, `.wm-avatar` and its link wrapper, the admin's avatar preview and the OG card all go back to a full round, undoing the rounded square 1.35.0 gave them. They are now written as `50%` rather than `var(--radius)`, which is the point of the change as much as the shape is: every panel on the site is cornered with that token, and a face is not a panel — sharing the token made a person read as one more card. `--radius` and the avatars are now free to move separately.

  The card followed, because it has to be told to: `OgImage::AVATAR_RADIUS_RATIO` is 0.5 and `DESIGN_VERSION` is bumped to 12, without which every card already on disk would keep its rounded square forever on a build that reports success. The mask needed no code — its rounded-box distance field collapses to a circle at 0.5 on its own, which is why the shape lives in a constant. `drawRoundedSquare()` is renamed `drawAvatarMask()` to stop the name asserting a shape it no longer draws.

  `OgImageTest::testTheAvatarIsDrawnAsACircle()` replaces the rounded-square test and still samples three pixels, since the two failures pull opposite ways: a point out on the diagonal catches both a bare square crop and a reversion to the rounded corner, and a point just inside the circle catches a mask cut too small.

---

## [1.41.0] — 2026-08-26

No schema change.

### Added

- **An external link in a post body trails a small arrow.** `.prose a[href^="http"]::after` sets a muted `↗`, so a link that leaves the site says so before it is clicked rather than after. Scoped to `.prose` on purpose: the header and the syndication row are chrome and already name where they go. A note card carries `.prose` too, so the arrows appear on the index as well — a note is its own body, published whole.

  Three things the selector has to get right, and each one was a wrong arrow. `[href^="http"]` alone flags *internal* absolute links, which a couple of imported posts still carry — so the rule excludes `//jimmitchell.org`, written against the authority rather than as a bare substring, since `*=` would also swallow `https://bsky.app/profile/jimmitchell.org` while this form covers either scheme and leaves `micro.` and `social.` external, which is what they are. `:not(:has(img))` keeps the arrow off the ~140 pictures in the archive that are wrapped in a link, where it would read as part of the photo. And the space is `\00a0`, because an ordinary one is a break opportunity and a link ending a line would drop its arrow alone onto the next.

  `content` is declared twice — plain, then with `/ ""` — so a screen reader is not left announcing "north east arrow" after every link, while an engine that does not parse the two-value syntax keeps the arrow and loses only the muting. The colour is `--color-muted`, not `--color-border-hover`: a border token set as text measures 1.9:1 against the light card and 1.8:1 against the dark one, which is not a faint arrow but an absent one. Hovering the link takes the arrow to `--color-link` along with it, from a rule that needs no selector beyond `.prose a:hover::after` — an `::after` with no `content` generates no box, so it reaches exactly the links the rule above drew.

  It sits above `=END CRITICAL=`, which is the whole placement question: the rule adds a glyph to running body copy, so from the deferred sheet it would reflow an article's paragraphs after first paint. It costs ~230 bytes on the inlined critical block.

---

## [1.40.0] — 2026-08-26

No schema change.

### Changed

- **The site is set in DM Sans again**, replacing the `system-ui` stack 1.32.0 moved to. Two self-hosted variable `.woff2` files come back to `fonts/` — roman and italic, built from the upstream OFL sources, subset to latin + latin-ext, weight axis clamped to 200–800 and the optical-size axis pinned at 14 — and `--font-sans` names the family in front of the old stack, so every rule that already reached for the token follows without being touched. `fonts/OFL.txt` returns with them, since the licence requires it to travel alongside.

  Self-hosted rather than linked from fonts.googleapis.com, for the reason it was the first time: every CSP in the repo is `font-src 'self'`, so the CDN would mean loosening the policy in three nginx configs and putting a third-party request in front of first paint. `templates/base.php` preloads the roman only — it sets essentially every glyph on a page, while the italic's 46 KB is for the occasional `<em>` and preloading it competed for the bandwidth that paints. That preload URL is deliberately *not* `?v=` stamped like the four theme assets beside it: it has to match the `src` in `theme.css` character for character or the browser fetches the face twice, and a stylesheet cannot write `$assetVersion` into a `url()`. A replacement face ships under a new filename instead.

  Two things the rollback deliberately does not restore. The body leading stays at 1.6667 — DM Sans sets a .504em x-height, within a hair of the system faces it replaces, so the value needs no move; only Walsheim's .461em ever justified 1.5556. And the ten rules 1.26.0 flattened from 500/600 to 400/700 stay flat: that started as a limit of a two-cut family, but it outlived the face that forced it — `system-ui` could have rendered the in-between steps and was never asked to. The axis is live again, so a 500 written below will now be honoured — ask for one only on purpose.

- **`/fonts/` is served again, and `/fonts/og/` is denied in its place.** 1.32.0 put the whole directory behind a deny rule because the family in it then was a licensed retail face reachable over the web. DM Sans is OFL and is *meant* to be downloaded by the reader's browser, but the card's static cut still has no business being fetched by anyone, so `fonts/og` takes the denied slot in all three nginx configs — a regex location beats the `/fonts/` prefix one, so the deny holds inside the directory the prefix serves. The files are cached `immutable` for a year, which is the other half of shipping a replacement under a new name.

- **The OG card is set in DM Sans again too**, from the static cut pinned at `fonts/og/og-regular.ttf` and `og-bold.ttf` — the Nimbus Sans pair 1.33.0 pinned there is gone. The card and the page it opens are one typeface again, which is what the pin was originally for: GD cannot read the variable `.woff2` a browser downloads, so the family has to arrive server-side as a second copy rather than as the same asset.

  `OgImage::DESIGN_VERSION` goes to 11, so the next full build redraws every card. Nothing else in `OgImage` moves: the title's line height is still measured from the resolved bold rather than written down, which is exactly what makes swapping the pin a one-directory job. `SYSTEM_FONTS` stays as the fallback, with its docblock corrected — its stack is grotesques, and none of them is a geometric humanist, so a card drawn from the fallback is now a visibly different card rather than a near miss. The Dockerfile keeps `fonts-urw-base35` for that case; no apt package carries DM Sans.

---

## [1.39.0] — 2026-08-26

No schema change.

### Changed

- **The bookmark context line is drawn rather than typed.** A linked post opens with "Bookmarked example.com/…", and the symbol beside it was 🔖 — the only emoji in a set of three characters. ♺, ♥ and ↩ are drawn by the reader's own font, so they arrive in `--color-muted` at the size of the line; an emoji arrives as whatever full-colour picture the platform ships, at emoji weight, and in dark mode it is the one thing on the line that does not invert. Unicode has no plain bookmark glyph to swap it for, so `Post::CONTEXT_ICONS` now carries Font Awesome Free 6.7.2's solid bookmark as inline SVG, filled with `currentColor` and sized in `em` by `.post__context-icon`. It follows the line onto a list card, which sets .8rem where the post page sets .875rem.

  Only the HTML rendering changed. `Post::contextsText()` still takes 🔖 from `CONTEXT_LABELS`, because Mastodon and Bluesky are handed characters and markup would arrive there as literal angle brackets — `BuilderOutputTest::testTheBookmarkSymbolIsDrawnInHtmlAndTypedInText()` pins both halves, since either one alone reads as a leftover. A feed reader that strips SVG leaves the line reading "Bookmarked example.com/…", which is the whole meaning: the symbol is `aria-hidden` on the site for the same reason.

---

## [1.38.2] — 2026-08-26

No schema change.

### Fixed

- **`symfony/polyfill-php80` v1.33.0 → v1.37.0**, the last of the dependencies production had moved ahead on. 1.38.1 caught three of them because the diff was read forty lines at a time and this one was below the cut; `composer install` on prod then reported it as a *downgrade*, which is how it surfaced. `composer outdated` now shows nothing but major-version bumps, which are a separate decision.

- **`composer.lock`'s content hash matches `composer.json` again.** The hash covers the `version` field, and 1.38.1 bumped that with `sed` *after* composer had written the lock — so every `composer install` warned that the lock was out of date and offered to update dependencies that were in fact correct. Bump the version first, then run `composer update --lock`; doing it the other way round invalidates the hash every time.

---

## [1.38.1] — 2026-08-26

No schema change.

### Changed

- **Three transitive dependencies brought up to the versions production was already running**: `nette/schema` v1.3.5 → v1.3.6, `nette/utils` v4.1.3 → v4.1.5, `symfony/deprecation-contracts` v3.6.0 → v3.7.1. All runtime, not dev — they arrive through `league/commonmark` and `spomky-labs/otphp`.

  This surfaced as a failed `git pull` on the 1.38.0 deploy: prod's `composer.lock` had local changes, because a `composer update` had been run there at some point rather than here. The lock file only does its job when the repo is the one place it is written, so the fix is this direction — the repo catches up — rather than discarding prod's copy, which would have rolled those three back.

---

## [1.38.0] — 2026-08-26

No schema change.

### Changed

- **`webmentions.js` is a post-page script again.** `templates/base.php` emitted it on every page whenever a webmention domain was set, but the script's first act is to look for `#webmentions` and return if it is absent — and `templates/post.php` is the only template that renders it. So the home page, all 115 paginated index pages, every taxonomy archive, the search page and the 404 each fetched **18 KB (6.1 KB gzipped)** to do nothing. On the home page that was about as much again as the page's own HTML, on the one URL most first visits land on. 154 pages stop asking for it; the 693 post pages are unchanged.

- **The admin has a shared `<head>`.** Twelve pages hand-rolled their own, which is exactly why they had drifted: Font Awesome was linked from inside `<body>` by `partials/nav.php` *and* again in `<head>` by three of them, and none of the twelve carried a cache-busting stamp while `nginx.conf.example` serves `/admin/assets/` with `expires 7d` — so an edit to `admin.css` could take a week to reach the browser, the exact failure the public theme fixed in 1.31.0. `admin/partials/head.php` now stamps `admin.css` and `admin.js` with `CMS_VERSION`, links Font Awesome once, from `<head>`, and skips it entirely on the login screen, which has no nav and so no icons — 31 KB of CSS and a 98 KB woff2 it never needed.

  The vendored files are deliberately *not* stamped. They do not change between releases, and re-fetching Font Awesome every time the version ticks over would cost more than the stamp is worth.

- **Static analysis, baselined.** PHPStan at level 5 over `src`, `admin`, `bin`, `tests` and the root endpoints, with the 475 pre-existing findings in `phpstan-baseline.neon`. The point is not a clean tree today — it is that anything written from here has to pass on its own. `php composer analyse` to check, `php composer lint` for a syntax pass over everything. It earned its place immediately: it caught two docblocks left stranded by the test refactor below.

- **The test suite has a base class.** `CMS\Tests\TempSiteTestCase` gives every test a throwaway database and output tree. `rmTree()` had been written five times in two dialects, the temp-database teardown loop twelve times, the `$config['paths']` literal five times — `RelatedPostsTest` even carried a comment reading *"See BuilderOutputTest"*, which is the tell that a thing wants to live in one place. Those are now 1, 1 and 2. The schema is migrated once per process and copied per test instead of being rebuilt 248 times (6.65 ms → 2.57 ms per database), which is most of why **25 more tests now run in the same wall time**.

  Four classes keep their own `makePost()`. Those take the post *body* first, because what they vary is the content; the shared helper is `publishedPost()` and varies slug and date. Different question, different helper.

### Removed

- **`Auth::isAuthenticated()`**, which had no callers and should not have had any. `sessionIsLive()`'s own docblock records it as the trap: endpoints that answer differently when signed out reached for it and skipped the idle timeout entirely, and `indieauth.php` did exactly that on the consent render and the approval POST — the two requests that mint `create`-scope tokens. Leaving a correct-looking shortcut next to the correct method is an invitation.

- `Post::needsRebuild()`, `Page::needsRebuild()` and `Page::findChildren()` — no callers anywhere, tests included. `Builder` does the hash comparison inline and always has.

- `Builder::buildSearchIndex()`, `buildSearchPage()` and `build404()` become private; so do `Byline::personId()`/`orgId()`, `MicropubAuth::extractBearerToken()` and `Scheduler::anythingDue()`. None had a caller outside its own class. `buildRssFeed()` stays public — `PostPublisher` calls it as of 1.37.0.

- A stale 6.5 MB git worktree under `.claude/worktrees/`, detached at a commit already contained in `main`. Its copies of `Builder.php` and `Post.php` had been turning up in every `grep` of the repo.

### Not done, and why

- **The critical-CSS block keeps the search overlay.** Moving it below the marker looked like an easy 2.9 KB, until the comment at `theme.css:1276` — the overlay markup ships on every page, so the rules that *hide* it must be inlined or the bare form flashes at the foot of the document before the async stylesheet lands. Same reasoning rules out the search results page and the footer. With one global critical block, any rule that is above the fold on *any* page has to be critical on *every* page; the version that would actually pay is a per-template split (measured: 8.7 KB of listing-only rules inlined into 693 post pages, 9.3 KB of post-only rules inlined into 156 listing pages, ≈1 KB gzip per page), and that is a separate piece of work with a tested invariant to keep.

---

## [1.37.0] — 2026-08-25

No schema change.

### Changed

- **One publish pipeline, six callers.** `CMS\PostPublisher` now owns what a save entails: build the post, rebuild both neighbour positions, rebuild the archives it joined and left, refresh the index and all three feeds, and only then syndicate. `micropub.php`, `admin/post-edit.php`, `admin/posts.php`, `admin/api.php`, `XmlRpcServer` and `Scheduler` call it instead of assembling that sequence by hand.

  This is the fix behind the fixes. Every bug in 1.36.0 was one entry point holding a piece of correctness the other five lacked, and `CLAUDE.md` already recorded the build-then-syndicate ordering being got wrong twice by exactly that route — fix one endpoint, miss the others. The four-times-restated paragraph explaining why Mastodon's preview card depends on the ordering is now one docblock on `syndicateAfterBuild()`, next to the code it describes.

  **502 lines out of the callers, 118 back in.** `admin/post-edit.php` loses 200 lines; its save handler goes from about 110 lines of build-and-syndicate to three calls.

  A test now walks every PHP file in the repo and fails on any call to `Syndication::publish()` outside `PostPublisher`, so a seventh write path cannot quietly reintroduce the divergence.

- **Three paths gained the syndication check the editor already had.** `Syndication::update()` was called unconditionally by Micropub, the REST API and XML-RPC, and the three clients each no-op only *after* fetching the remote copy to compare against it — four HTTP round-trips on an ordinary typo-fix save whose answers are all thrown away. It mattered most for Pixelfed, which allows a status ten edits in its entire lifetime. The seven-field comparison the editor used since 1.21.1 now applies to all of them.

- **Every MarsEdit save no longer rebuilds the whole index.** `XmlRpcServer::rebuildPost()` called `rebuildSharedResources()` unconditionally. It now takes the same "did anything the index displays actually change" path as the editor, and falls back to the three feeds when it did not.

- **Deleting a post is one method.** The block was copied into six places with two divergences worth naming. `admin/api.php` had the ordering inverted — it built the post *before* deleting the row rather than after. And the copies are now always taken down while the row still carries their ids, which is the whole reason the order matters. Micropub keeps its soft delete so `action=undelete` still works; that is a `bool $soft` parameter rather than something unified away, because the admin's Delete and Micropub's delete genuinely mean different things.

- **`admin/posts.php`, `admin/api.php` and XML-RPC now write to the activity log** on delete, which they never did. `Scheduler`'s comment claiming scheduled publishes were the only untraced route was three routes out of date.

### Fixed

- **A Micropub or REST-API recategorise left the vacated archive stale**, and **a date change over XML-RPC or the REST API left the old-position neighbours stale** — both the 1.36.0 fixes, now reaching the two paths that release did not touch, because there is only one path left.

---

## [1.36.0] — 2026-08-25

No schema change.

### Fixed

- **`feed.rss` went stale on ordinary edits.** The post editor skips the full shared rebuild when nothing the index displays has changed and builds the feeds directly instead — because every feed carries the whole body, so a body-only edit still changes all of them. It built two of the three. A typo fix refreshed `feed.xml` and `feed.json` and left `feed.rss` serving the pre-edit text until something else triggered a full rebuild, which is the kind of staleness nobody reports because the other two feeds look right. That branch is the only place in the codebase that calls the feed builders individually, and `BuildFanoutTest` now reads it back from source and requires all three.

- **Moving a post in time left the posts it moved away from pointing at it.** Change a published date or a slug and *two* pairs of prev/next links are wrong, not one: the pair the post now sits between, and the pair it used to sit between. `micropub.php` has snapshotted the old-position neighbours since it was written; the admin editor and both XML-RPC edit paths rebuilt only the new pair, so the origin kept a "Next →" link to a post that had moved months away. All three now rebuild both positions, de-duplicated by id so an edit that moves nothing still builds each neighbour once.

- **Recategorising a post left the archive it came out of showing its card.** `Builder::buildPost()` rebuilds the archives of the terms a post holds *now*, so the term it was just removed from is precisely the one nothing covers. Micropub never handled it. XML-RPC did try — but it read `$post->categories` for the "old" ids *after* `Post::saveTerms()` had already refreshed them in memory, so it was diffing the new set against itself and the loop could never fire. Both paths now snapshot the term ids before the write and rebuild the difference.

  The XML-RPC half of this is why `rebuildPost()` now takes one `$before` array from a new `xmlrpc_snapshot()` rather than a growing tail of optional parameters — the old directory, the old neighbours and the old term ids are all the same fact, captured at the same moment, and passing them separately is what let one of them drift out of date without anything noticing.

- **`Builder::rebuildPosts()` was missing the `deferTaxonomy` guard.** `buildAll()` has set both guards since the quadratic archive rebuild was found; the fix never reached `rebuildPosts()`, which is the path the settings screen and both importers actually call. Without it `buildPost()`'s per-post archive loop runs for every post, so the 105-post Photos archive — 18 pagination pages plus three feeds — was rebuilt 105 times and then thrown away by the `buildAllTaxonomyArchives()` call that follows. **Measured over the real 693-post corpus: 7.68 s → 4.37 s**, a 43% cut on every settings save and every import.

  The guard is only safe because each caller covers the terms itself afterwards, and `admin/partials/tools/import-media.handler.php` did not — it rewrites post *bodies*, so deferring without adding the pass there would have traded a slow correct rebuild for a fast stale one. A test now walks `admin/` and fails on any caller of `rebuildPosts()` that does not follow it with `buildAllTaxonomyArchives()`.

- **Only the main Atom feed counted its readers.** The Tinylytics pixel was written inline in `Feed::render()` and nowhere else, so a reader on `feed.rss`, on `feed.json`, or on any per-category or per-tag Atom feed was invisible, while a reader on `feed.xml` was counted. Partial numbers are worse than no numbers, because they look like numbers. It moves to `FeedMarkdown::trackingPixel()` — the same home as the shared converter, and for the same reason: that class exists so the three feeds cannot drift apart.

### Removed

- A duplicated `wp.getPosts` case header in `XmlRpcServer::dispatch()`, sitting above `wp.newCategory`. The real one repeats a few cases later.

---

## [1.34.0] — 2026-08-25

No schema change.

### Changed

- **The site name on the OG card is bold, matching `.site-header__title`.** The page sets the name at 700; the card set it at 400, so the header of a card read as a caption on the post rather than as the site signing its own work — the one place that lockup appears to someone who has never been to the site.

  It stays `META_COLOR` rather than following the page all the way to `--color-text`. The page can afford two elements at full strength because it is read at reading distance; a card is scanned at about a third of its width in a timeline, where the post title is the only line that survives, and a full-strength name beside it would compete for the single glance the card gets. Weight matches the page, value keeps the card's hierarchy. The page's `letter-spacing: -0.02em` has no equivalent here — GD draws a run of glyphs with no tracking control.

  This leaves `OgImage::$fontRegular` resolved and drawn nowhere. It is kept, and a pin is still required to be a complete pair, because `fonts/og/` holds a *family*: accepting a lone bold would let a half-installed pin pass as a whole one, and the next text element the card grows is the one that will want that cut.

  **`OgImage::DESIGN_VERSION` goes to 9, so the next full build redraws every card.**

---

## [1.33.0] — 2026-08-25

No schema change.

### Changed

- **The OG card is set in Nimbus Sans, pinned in `fonts/og/`.** 1.32.0 resolved the card's face from whatever sans the host had installed, and that was wrong in a specific way: it made the typeface a property of the machine. A rebuilt server, a different base image, or a missing apt package would each silently restyle every card — on the one artefact this CMS produces that appears on no page of the site and would never be noticed from here. `og-regular.otf` and `og-bold.otf` now travel with the repo, so a card drawn on a laptop and a card drawn in production are the same picture.

  Nimbus Sans is URW's Helvetica clone, drawn as the PostScript substitute for it and freely redistributable (AFPL/GPL with font exception) — upstream is [ArtifexSoftware/urw-base35-fonts](https://github.com/ArtifexSoftware/urw-base35-fonts), which is what Debian packages as `fonts-urw-base35`. A card is read in a timeline beside everyone else's, where a neutral grotesque is the closest a single fixed face gets to "whatever that reader's system font is".

  **Liberation Sans, which 1.32.0 preferred, is the wrong grotesque.** It is metrically Arial and it is Arial's *letterforms* too: angled terminals on `C` and `t`, a spurred `G`, a curled `R` leg where Helvetica cuts all three flat. Metric compatibility is not resemblance, and the difference is plainly visible at the 61pt the card's title is set at.

  The override accepts `.otf` as well as `.ttf` — GD reads CFF outlines as happily as TrueType, and several of the free grotesques worth pinning ship only as OTF. `OgImage::SYSTEM_FONTS` survives as the fallback for a checkout that has lost the pin, now led by Nimbus so a degraded host lands on the nearest thing rather than something else entirely.

  **`OgImage::DESIGN_VERSION` goes to 8, so the next full build redraws every card.** The Docker image installs `fonts-urw-base35` rather than `fonts-liberation` for the same reason the fallback list was reordered: if the safety net is ever reached, it should catch the card in the face it was designed in.

---

## [1.32.0] — 2026-08-25

No schema change.

### Changed

- **The site drops GT Walsheim and is set in the reader's own system font.** Walsheim is a licensed retail typeface, and self-hosting it put four WOFF2 cuts and two TTFs on a public path — `/fonts/` was cached `public, immutable` for a year, so anyone could download the family off the site. All six files are gone, and `theme.css` now asks for `system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif`: San Francisco on Apple, Segoe UI on Windows, the desktop's UI face on Linux. The two font preloads come out of `<head>`, and with them 96 KB and a render-blocking hop before first paint.

  The stack is named once, as `--font-sans` in `:root`, because eight copies of it is eight places for it to drift; the monospace stack gets `--font-mono` alongside it for the same reason. `/fonts/` joins the denied directories in all three nginx configs, so nothing dropped there later is reachable over the web.

  **Body leading goes back up to 1.6667, and not by taste.** Leading is set against the x-height rather than the em. 1.5556 was tuned for Walsheim's short lowercase (.461em); SF and Roboto both set nearer .52, and at the tighter value that taller lowercase fills the line and a paragraph closes up into a grey slab. 1.6667 is 30px on the 18px root, the value that stood before Walsheim arrived.

  Font weights are left exactly as they are. The ten rules that state 400 or 700 were rounded to those values in 1.26.0 because Walsheim had nothing in between; the system faces mostly do, so 500 and 600 are available again — but nothing on the page is asking for them today, and changing them would be a redesign rather than a removal.

- **The OG card follows, but it cannot follow literally.** `system-ui` resolves in the *reader's* browser; `OgImage` draws on the server, where GD needs an actual file and knows nothing about CSS keywords. So the card is set in whatever sans the host provides, resolved at run time from `OgImage::SYSTEM_FONTS` — Liberation Sans first because it is the neo-grotesque `system-ui` actually resolves to for most readers, DejaVu behind it as the near-universal floor, Noto after that, and Arial on macOS so a card can still be drawn in development. The Docker image installs `fonts-liberation`; a server without one logs `[OgImage] No system sans font found` and skips the card, and the build still reports success as it did before.

  `fonts/og/` survives as the seam rather than the store: `og-regular.ttf` and `og-bold.ttf` dropped there pin the card to one face across hosts. Both must be present.

  **`TITLE_LINE_HEIGHT` is measured now, not written down.** The 1.3 that 1.26.0 set was Walsheim's ink plus air, and a value tuned for one face is a collision on the next — a line carrying both an ascender and a descender is a shade over 1.2em of ink in most faces, so anything at or under that overlaps. `lineHeight()` measures the resolved bold's real extent at the size it will be drawn and adds `LINE_AIR` (.09em) on top. On Arial that reproduces 1.311, which is where the hand-tuned constant already was.

  **`OgImage::DESIGN_VERSION` goes to 7, so the next full build redraws every card.** The font stamp in `Builder`'s OG hash changes with it: it was the mtime of a fixed filename, and is now the resolved font's path *and* mtime, so moving to a host with a different default sans redraws the set instead of leaving a mix of two faces.

---

## [1.31.2] — 2026-08-23

No schema change.

### Fixed

- **Theme asset edits no longer take up to a week to reach a returning reader.** Nginx serves `theme.js`, `theme.min.css`, `theme.deferred.css` and `webmentions.js` with `expires 7d, must-revalidate`, and inside that window a browser does not ask whether they changed. So an edit landed on a deploy that reported success while returning visitors went on running the previous file — which is exactly what happened with the 1.31.0 webmention change: live and correct on the server, invisible in a browser holding yesterday's script.

  All four now carry `?v=<version>`. `$uri` excludes the query string, so nginx's asset regex still matches and no config change is needed.

  The stamp comes from `Builder::assetVersion()` and is injected by the render closure, not added to each template's `compact()` list — `base.php` is reached from six templates, and one that forgot it would silently reintroduce the problem for every page it renders. Builder reads the `VERSION` file rather than trusting the `CMS_VERSION` constant alone, because that constant is defined by the CLI and admin entry points but not by `micropub.php`, and a page built by one path must not disagree with a page built by the other.

  `BuilderOutputTest` pins both halves: that a template receives an `assetVersion` at all, and that no reference to one of the four files appears in `base.php` without the stamp.

## [1.31.1] — 2026-08-23

No schema change.

### Changed

- **A mention from a page with no h-card is named by its site, not "Anonymous".** webmention.io returns an empty author for a page that carries no author markup — which is most of the web — and "Anonymous" told a reader nothing about a mention that plainly came from somewhere. The fallback is now the source's hostname, `www.` trimmed: `blog.agilebuckle.com` rather than a blank. The avatar's letter follows it.

  The author's own URL is preferred over the mention permalink when deriving it, or a Bridgy-relayed reply with no name would introduce itself as "brid.gy". A real author name still wins over both, and "Anonymous" survives for the case where nothing parses as a URL at all.

## [1.31.0] — 2026-08-23

No schema change. New setting: `webmention_link_tags`.

### Added

- **Mentions from blogs that tag their outbound links now show up.** webmention.io matches and stores a target verbatim, so when Ghost appends `?ref=its-own-domain` to a link, the mention it produces is filed under an address no page of this site ever queried — accepted, and invisible. That is not theoretical: it is why the first real submission here never appeared.

  Two halves, and both are needed, because verification and display want different URLs. Verification needs the target to equal the href on the source page; display needs it to equal what the post asks about.

  **Settings → IndieWeb → Link-tag parameters** takes one `name=value` per line (`ref=blog.example.com`). Each post then asks about the canonical *and* every listed variant, in a single request — `target[]` accepts several. `Helpers::linkTagVariants()` cleans the setting on save and on render, tolerating a pasted leading `?` or `&` and dropping anything that is not a plain query pair. Results are deduplicated by source and property, since one page verified against two addresses comes back twice.

  **The form retries once by itself.** On `no_link_found` it derives the tag from the URL the reader typed — it is their own hostname — and resubmits against the tagged address. This matters because the target is a hidden field: without it, a Ghost user is told their page does not link here and has no way to act on it. If the resulting tag is one the site already asks about, the confirmation offers a reload; if it is not, the mention is real but will not appear until the tag is listed, so it says only "Accepted — thanks for the link" rather than promising something untrue.

## [1.30.0] — 2026-08-23

No schema change.

### Changed

- **The submission form now reports what actually happened.** 1.29.0 posted the mention and said "Sent", on the belief that the endpoint sent no CORS headers and the reply could not be read. That belief came from probing `GET` and `OPTIONS`, which indeed send none. The `POST` sends `access-control-allow-origin: *`, and so does the per-mention status URL it returns — every outcome was readable all along.

  So the form reads them. A `201` hands back a status URL, which is polled every two seconds for about twenty until webmention.io finishes verifying; a `4xx` carries an `error_description` shown as-is. The outcomes:

  - **success** — "Accepted. Reload the page and it'll be here."
  - **no_link_found** — the source does not link to the target. The form stays up with the URL still in it so a typo can be corrected, and the message names the usual culprit: a Ghost blog tags outbound links with `?ref=`, so a page can link to a post and still not link to the URL being submitted.
  - **still queued after twenty seconds** — said plainly, rather than claimed as either.

  This is not hypothetical: the first real submission failed exactly this way and reported "Sent", because fire-and-forget could not tell anyone. Every response reaches the page through `textContent`, so webmention.io's own error strings are inert.

  The request stays CORS-simple — `URLSearchParams` sets the form encoding and `Accept` is safelisted. That is load-bearing: the endpoint 404s on `OPTIONS`, so anything provoking a preflight fails before it is sent.

## [1.29.1] — 2026-08-23

No schema change.

### Changed

- **The Webmention pill stays in the row when its form opens.** A `<details>` is one box, so its summary could sit among Email/Mastodon/Bluesky or its content could span the measure — never both, and the pill dropped to a line of its own the moment it was clicked. The disclosure is now a clipped checkbox before the row and a `<label>` pill inside it, with the form a sibling after: the pill holds its place and the form still lines up with the article.

  `display: contents` on the `<details>` is the other way to do this and is a trap — where it is not honoured the content stops hiding when closed, leaving the URL field permanently on show, which is the one thing the disclosure exists to avoid. The checkbox costs the free `aria-expanded` that `<summary>` carried; it keeps Tab, Space, and a form that works with no JavaScript. The focus ring is forwarded from the clipped input to the pill, or tabbing to it would show nothing.

  The form restates its `.75rem` muted type, which it used to inherit from `.post__syndication` before it moved out of that element.

## [1.29.0] — 2026-08-23

No schema change.

### Added

- **Anyone can hand a webmention to a post now.** webmention.io receives; it never goes looking. A response written on a site that does not send webmentions itself — a hand-rolled blog, a Substack, most of the web — produced silence here no matter how squarely it linked back. webmention.io does host a manual form, but it prefills nothing, so a reader sent there has to copy the post's URL across by hand.

  The syndication footer gains a **Webmention** pill that opens a drawer asking for one thing: the URL of the page they wrote. The target is filled in already, because the page knows it — the same `$canonical` the `#webmentions` section fetches, which `BuilderOutputTest` now pins, since a form and a display looking at different URLs would accept a mention and then never show it.

  It is a real `<form>` posting straight to the endpoint, with no server code behind it and nothing new exposed on this host: webmention.io fetches the source page and verifies the link before storing anything, so there is nothing here to abuse. `webmentions.js` upgrades submission to `fetch()` so the reader stays on the page; with JavaScript off, or running a cached copy of the script from before this release, the native POST still lands and the browser ends up on webmention.io's own confirmation. The confirmation says "Sent", never "Accepted", because the reply was believed unreadable. (It is not — see 1.30.0.)

### Fixed

- **The two filled buttons on the public site were unreadable in dark mode.** `--color-link` is a deep navy on paper but a pale sky against the dark palette, and both `.search-page__form button` and `.button-link` painted their label `#fff` on it — around 1.9:1, well under the 4.5:1 floor. The search magnifier strokes with `currentColor`, so it went too.

  Both now take `var(--color-bg)`, which inverts with the theme and clears 7:1 either way. Found while giving the new Send button the same treatment; nothing else on the site hardcodes white on a themed fill.

## [1.28.1] — 2026-08-22

No schema change.

### Fixed

- **Reference-style links resolve, and their definition lines stop leaking into plain text.** 1.28.0 read the three forms a link can take inline and left the reference shapes alone, so a note written as `[this piece][piece]` still lost its address — and worse, the `[piece]: https://…` line at the foot of the body had never been stripped when flattening, so it reached `og:description`, the search index and every syndicated status verbatim.

  `Post::linkUrls()` now resolves `[text][label]`, `[text][]` and the bare `[label]` shortcut through the body's definitions, and `Post::plaintextFromMarkdown()` drops the definition lines and unwraps a resolved shortcut. Labels compare as CommonMark compares them — trimmed, inner whitespace collapsed, case folded — and a label is only a link once something defines it, which is what keeps an ordinary bracketed aside like `[sic]` intact and an unused definition silent.

  Definitions are read and removed from the *raw* source, before `strip_tags()`: that eats an angle-bracketed target whole, and the bare `[label]:` it leaves behind no longer looks like a definition to anything.

  Two things that only show up in the corners: a `[^1]` label is a GFM footnote rather than a link and is left alone; and a reference image needed a guard of its own, because the rule that keeps `![alt][x]` off the list leaves `[x]` sitting there looking exactly like a shortcut — the status trailed the file it had just attached.

  The admin's character counter mirrors all of it. The two implementations were diffed across twelve bodies and agree exactly.

---

## [1.28.0] — 2026-08-22

No schema change.

### Added

- **A note now trails the URLs its links point at.** Flattening Markdown to plain text keeps a link's words and drops the address they point at — right for an excerpt sitting next to the real thing, wrong for a note. A note syndicates with no permalink beside it, so `Just read [this piece](https://example.org/piece) on type.` reached Mastodon and Bluesky as a sentence about a page the reader had no way to get to.

  `Post::linkUrls()` reads the three forms a body can carry — `[text](url)`, a raw `<a href>`, and an autolink `<url>`, the last because `strip_tags()` eats those whole — in document order, without repeats, http(s) only. Images are skipped; a status trailing the file it just attached would be noise. `Post::noteLinks()` reads them from whichever of the caption and the body `noteText()` read, so the links a status trails are the links in the words it carries.

  They arrive as a block on the end, one per line, and `SyndicationText::compose()` treats them as fixed for the same reason the context and the permalink are fixed: a note trimmed to fit its link is still the note, and one that kept every word but lost the thing it was pointing at is not. A URL the body already writes out in full — a bare one, or a link whose words are its own address — is left alone rather than said twice.

  Mastodon and Pixelfed linkify a bare URL themselves. Bluesky does not, so `Bluesky::buildFacets()` now covers the trailer as well as the permalink and the context lines; an unfacetted URL there is dead text.

  A titled post trails nothing: it links home, and the permalink carries its links as links.

  The admin's Bluesky/Mastodon character counter mirrors the trailer, so what it counts is still what gets sent.

---

## [1.27.0] — 2026-08-22

No schema change.

### Fixed

- **Line breaks in a note now survive syndication.** `Post::plaintextFromMarkdown()` finished with `preg_replace('/\s+/', ' ', $text)`, which is right for the two things it was written for — a slug and a one-line excerpt — and wrong for the third. A note (an aside or a photo post) syndicates as its *whole* body, so every paragraph the author typed arrived at Mastodon, Bluesky and Pixelfed as a single unbroken run of text, reading as a different post than the one on the site.

  The method now takes `$keepBreaks`, and `Post::noteText()` passes it through. Spaces and tabs still collapse and every line is still trimmed; only the newlines stay, with a run of three or more cut back to one blank line — the site renders any run of them as a single paragraph break, so anything more would be a gap no reader of the post would see.

  `Syndication::payload()` is the one caller that asks for it. `Builder::buildSearchIndex()` keeps the flattened text it always had: that JSON is matched against, never read, and its entries render as one-line result cards. A titled post is unaffected either way — it syndicates its excerpt, and a stored one has always kept its breaks.

  The admin's Bluesky/Mastodon character counter mirrors the new normalisation, so what it counts is still what gets sent.

---

## [1.26.2] — 2026-08-20

No schema change.

### Fixed

- **The home intro now starts where page two's first card does.** `.post-list` opens with the h-feed's `<data class="p-name">`, which renders nothing but still takes a grid cell, so the first card on every page sits one `gap` — 1rem — below the top of the list. Page one is the only page with anything above that list, and the intro was not carrying the same 1rem, so the feed appeared to shift up as you paged.

  The margin it needed could not simply be written on `.home-intro`: `.site-main` has no top padding or border, so a first child's top margin collapses into the wrapper's and the larger of the two wins — which is why the intro's top margin was `0` at ≥640px and made no difference either way. `.site-main:has(.home-intro)` is now a block formatting context, which stops the collapse and lets `.home-intro { margin-top: 1rem }` mean 1rem *added* to whatever margin the breakpoint sets. Verified equal at 1280px, 620px and 500px — 45px, 45px and 48px, page one against page two.

  Scoped with `:has()` so the post and page templates keep collapsing as they did; `.page, .post { margin-top: .7rem }` is swallowed on purpose. A browser without `:has()` gets the old collapsed spacing.

---

## [1.26.1] — 2026-08-20

No schema change.

### Changed

- **Body leading tightens from 1.6667 to 1.5556** — 28px on the 18px root where it was 30. Leading is read against the x-height rather than the em, and 1.26.0 swapped in a face whose x-height is .461em against the .504 the old value was tuned for; at the old setting the lines of a paragraph read as separate objects rather than a block. The new value keeps the same whole-pixel logic the old one had: 28/18, where 1.6667 was 30/18.

---

## [1.26.0] — 2026-08-20

No schema change.

### Changed

- **The site is set in GT Walsheim**, replacing DM Sans across UI, prose and headings. Four self-hosted static cuts — roman and oblique at 400 and 700 — take over from the two variable files, and `fonts/` holds only those; the DM Sans WOFF2s and the OFL notice that covered them are gone.

  **The family has exactly two weights.** Where the variable font offered a live 200–800 axis, Walsheim here is 400 or 700 and nothing between, so the ten rules that asked for 500 or 600 now state what the browser was going to round them to anyway: the tag chip and the syndication link drop to 400, and `strong`, table headings, footnote references, the related-post and post-nav links, the 404 message, and the webmention labels go to 700. Nothing moves on the page — the point is that the stylesheet no longer says one thing and renders another.

  **The obliques are declared rather than synthesised.** Walsheim's slanted cuts are true obliques, not a separate italic design, but they are still what `font-style: italic` has to resolve to; without the two `@font-face` rules the browser would skew the roman instead.

  Walsheim sets a shorter x-height than DM Sans did — .461em against .504 — on an identical cap height, so lowercase reads a touch smaller at the same `font-size` while headings and the lettered UI land where they always did. The type scale is left as it was rather than scaled to compensate.

- **Both romans are preloaded now, not one.** The variable font put every weight in a single file; four static cuts put the bold in its own request, and the first screen is mostly bold — the site name, every card title, the post title. Discovering it from the stylesheet cost a second hop and a visible reflow on the largest text on the page, so `templates/base.php` pulls the regular and the bold forward together (96 KB). The obliques stay behind, for the reason the roman-only preload was written: they set the occasional `<em>`, and preloading them competes for bandwidth with the faces actually needed to paint.

- **The generated OG card follows the site into Walsheim.** `fonts/og/` now holds the TTF cut of it, because GD still cannot read the `.woff2` the pages load. `OgImage::DESIGN_VERSION` goes to 6, so **the next full build redraws every card** — without that bump the hash would not have moved and every card already on disk would have kept its old face on a build reporting success.

- **The OG title's leading opens from 1.2 to 1.3**, and not by taste. A line of GT Walsheim Bold carrying both an ascender and a descender measures about 1.21em of ink, so the old value set lines that physically overlapped — the "p" of *swapping* into the "t" of *typeface* on the line below. Walsheim's extenders are long against its x-height, which is why the value tuned for the previous face does not survive the swap. There is still room for `TITLE_LINES_MAX` lines at `TITLE_MAX` with the avatar drawn, and no more.

---

## [1.24.0] — 2026-08-19

No schema change.

### Added

- **The author avatar now sits on the generated OG card**, in a lockup with the site name: a 76px circle at the top-left with the name centred beside it. It is deliberately *not* the header's proportions — `.site-header__avatar` is 32px against a 1rem name, and scaling that ratio onto a 1200×630 card puts the face at a size that reads as a smudge in a timeline rather than a likeness.

  Only a local upload is drawn. The path comes from `author_avatar_url` through `Builder::localMediaPath()`, which already refuses anything outside the media root, and a remote URL is skipped for the reason `headerAvatar()` gives — it would mean fetching an arbitrary URL on the build path. The centre-crop matches `Media::squareWebpDataUri()`, so the face on the card is framed like the face on the page, and a transparent PNG is composited onto the card ground rather than arriving as a black box.

  **An unreadable avatar is skipped, never raised.** A missing file, a non-image, a directory — each falls back to exactly the card that would have been drawn without one. A card is worth more than a face on it.

  The avatar joins the OG hash by path *and* mtime, so replacing the picture behind an unchanged setting still redraws the set. `OgImage::DESIGN_VERSION` goes to 5, so **the next full build redraws every card.**

### Tests

- New `OgImageTest` reads the drawn pixels back, because the card is the one artefact here that nobody sees from the admin, the site or the feeds — it renders on someone else's timeline, so a card that came out wrong would be invisible. It pins the 1200×630 PNG, the dark ground, that the avatar lands at the lockup position, that its corners are *empty* (a square crop would fill them), that the site name moves aside for it, that every unreadable-avatar path reproduces the plain card byte for byte, and that a full-length title still clears the taller lockup. Each was verified to fail against a deliberately broken renderer.
- `testTheOgHashCoversTheCardDesign()` now also requires the avatar stamp, and requires it to carry the mtime.

---

## [1.23.2] — 2026-08-19

No schema change.

### Changed

- **The OG card's site name goes back up to 36pt.** 1.23.0 dropped it to 26 on the reasoning that only the title survives at thumbnail size; the name has to stay legible there too, and against the now-smaller 61pt title it reads as a byline rather than a footnote. The clearance guard absorbs it — a four-line title still sets at 52pt and clears the name.

  `OgImage::DESIGN_VERSION` goes to 4, so **the next full build redraws every card again.**

---

## [1.23.1] — 2026-08-19

No schema change.

### Changed

- **The OG card's post title is set about 20% smaller** — the fit range drops from 76 down to 61, with the 32 floor unchanged. 76 crowded the frame on the one- and two-line titles that are the common case. Long titles that the fit loop was already setting below 61 are unaffected.

  `OgImage::DESIGN_VERSION` goes to 3, so **the next full build redraws every card again.**

---

## [1.23.0] — 2026-08-19

No schema change.

### Changed

- **The generated OG card now wears the site's own colours and type.** The title card drawn for a titled post with no featured image was a leftover default — near-black `#121212`, pure white, and a grey `#999` — which is not a palette that appears anywhere on the site. It is now the dark scheme verbatim: `#1A1715` behind, `#EDE6DC` for the post title, `#A39A8E` for the site name, all three read straight off the dark-mode tokens in `theme.css`. The typeface was already DM Sans and stays DM Sans; `fonts/og/` holds the static TTF cut of it because GD cannot read the variable `.woff2` the pages load.

  The type scale changed with it. The site name drops from 36 to 26 and the title rises to a 76-down-to-32 fit, because a preview is read at thumbnail size in a timeline where only the title survives. The title block is hung off the foot of the card rather than centred, so a two-word title and a four-line one share a baseline and a run of cards reads as a set.

  `OgImage::DESIGN_VERSION` is now part of the hash `Builder::buildOgImage()` stamps. Nothing else in that hash moves when only the palette or the type scale does, so without it every post already on disk would have kept its old card — **the next full build redraws the whole set.**

### Fixed

- **A long title no longer runs off the OG card.** Two overflows were reachable: a title still too long at the smallest size grew upwards through the site name and off the top, and a single unbreakable word — a URL, a hashtag — ran off the right edge at any size, because the wrapper never breaks inside a word. Both are now trimmed to fit with an ellipsis.

### Tests

- Two structural tests, both verified to fail when the thing they guard is undone: `OgImage`'s three colour constants must still equal the dark-mode `--color-bg` / `--color-text` / `--color-muted` declared in `theme.css`, and the OG hash must still include `OgImage::DESIGN_VERSION`.

---

## [1.22.0] — 2026-08-18

Schema v30: `posts.featured_image_url` and `posts.featured_image_alt`, both added by `ALTER TABLE` with no backfill.

### Added

- **Featured images for titled posts.** A titled post can now carry a lead picture as real data rather than as the first paragraph of its body. It renders between the post header and the words — where the picture on an imported post already sits — and, because the CMS now knows what it is, it becomes the post's image everywhere else too: `og:image` on the permalink, the thumbnail on home-page and archive cards, the related-posts thumbnail, JSON Feed's `item.image`, and the preview card on Mastodon and Bluesky.

  Settable from four places. The admin editor gets a **Featured image** panel that reuses the existing media grid — Choose puts the grid into a pick mode instead of adding a second browser — with its own alt-text field. Over XML-RPC it reads WordPress's `wp_post_thumbnail` (and `post_thumbnail`), accepting an attachment id, a bare media id, or a URL, and writes the value back out on both outgoing structs so a client can read back what it set. Over Micropub it is the mf2 `featured` property, handled in create, in `replace`/`add`/`delete`, and reported by `q=source`. The admin REST API carries it as `featured_image_url`/`featured_image_alt` in both directions, so the Obsidian client can see it.

  It is styled by *sharing* the body image's rules rather than restating them — same shadow, radius, width and wide-viewport bleed — so the two cannot drift apart. Those rules moved from the deferred half of `theme.css` into the critical half to do it, which also stops body images near the top of a post restyling after first paint, as they used to. Two tests pin it: no rule may target `.post__featured img` without also targeting `.prose img`, and that styling must sit above `=END CRITICAL=`, because the featured image is the Largest Contentful Paint element on a post that has one.

  The markup is `u-featured`, deliberately not `u-photo`: an article's lead picture is not its photo property, and saying otherwise changes how a Micropub client reads the post's type. `Post::save()` clears both columns for a note, so flipping an article to an aside or a photo cannot leave a picture that nothing renders.

- **A derived fallback, so nothing had to change to benefit.** `Post::effectiveFeaturedImage()` returns the stored image, or — on a titled post with none — the body's leading image, mirroring the `effectivePhotos()` pair that already solves this for photo posts. Every post written before the field existed therefore advertises its lead picture immediately, with no migration and no client support: MarsEdit works today whether or not it offers a thumbnail field, because putting the image at the top of the post is enough.

  The contract is the same one `photosOrBodyImages()` carries and is load-bearing in the same way: the helper is for consumers that *report* the image as data. Anything that renders it beside the body reads `featured_image_url` directly, or a derived picture is drawn twice — once in the featured figure and once in the content it was parsed out of. `templates/post.php` reads the raw column; the cards and the related list, which never render a titled post's body, use the helper. `BuilderOutputTest` asserts that from the template source, comments stripped, because the failure is silent and only visible on the page.

- **The picture cannot be drawn twice, whatever a client sends.** Setting a featured image that is *also* the body's leading image is reachable two ordinary ways — a Micropub client round-tripping `q=source` reads back the derived `featured` and may send it as a stored one, and an author can pick a featured image they had already pasted at the top of the post. `Post::contentForRender()` drops the body's copy on an exact URL match, so the featured figure is the only one. It is applied in `Builder` (page and preview) and in all three feeds, so no write path has to know the rule and the page and feeds cannot disagree. A *different* picture at the top of the body is left alone — that is a legitimate thing to have below a lead image. Nothing stored is rewritten; only what is rendered.

- **`bin/promote-featured-images.php`** converts derived to stored: for each titled post whose body begins with an image it moves the picture into the field and out of the content, and clears `content_hash` so the next build rewrites the page. Output is unchanged — the image moves from a `<p>` into the featured figure. Dry run by default, since it rewrites post bodies; `--force` writes, `--limit=N` caps a first pass.

### Fixed

- **Images uploaded from MarsEdit never got their WebP companions.** `xmlrpc_save_media()` wrote the file and the `media` row by hand and skipped `Media::generateWebp()`, which every other upload path calls — so `ImageTag::render()` fell back to a bare `<img>` for anything posted from MarsEdit, and the whole responsive pipeline quietly missed an entire upload route. It now generates them like the rest.

- **The upload response carried no id.** `metaWeblog.newMediaObject` and `wp.uploadFile` answered with a URL alone, which left a WordPress client nothing to put in `wp_post_thumbnail` — the featured-image field was unreachable by construction. Both now return `id`/`attachment_id`, offset the same way `wp.getMediaLibrary` reports them, plus `file` and `type`.

- **The `hidden` attribute did nothing to any button in the admin.** The browser's `[hidden] { display: none }` comes from the UA stylesheet, which any author rule setting `display` outranks — so `.btn { display: inline-flex }` had quietly made the attribute inert on every button on every admin page. (The lone `.tag-autocomplete[hidden]` rule was a local patch for the same thing.) One `[hidden] { display: none !important }` in the reset fixes it everywhere.

- **A card image described a slot eight times too small.** `templates/partials/post-card.php` asked for `sizes="160px"` while `.post-card__photo--thumb` caps the *height* and crops at the card's full width. It was harmless only because a titled post needed a Micropub photo row to have a card image at all; featured images make it the common case, so it now describes the real slot and stops picking a soft candidate for retina screens.

### Notes

- **A featured image is a link card thumbnail, never an attachment.** `Syndication::payload()` uses it in place of the generated `og.png` for the Bluesky card, and the permalink's `og:image` gives Mastodon the same picture. It is deliberately kept out of `images`: a Bluesky record holds exactly one embed and an image embed outranks the external card, so attaching it would silently cost every titled post the link card 1.21.1 added. `SyndicationTest` pins that.

- The generated title card is still built and is still the fallback, so removing a featured image leaves something behind. A stored path whose file is missing is not advertised — an `og:image` is a URL a crawler fetches, and a 404 there is worse than the card that still works.

---

## [1.21.2] — 2026-08-18

No schema change. Finishes the job 1.21.1 started, one release too early.

### Fixed

- **The XML-RPC endpoint also syndicated before it built — in four places.** 1.21.1 fixed `admin/post-edit.php` on the reasoning that Mastodon fetches a permalink for its preview card exactly once and never retries. `XmlRpcServer` had the same inversion at all four of its publish paths (`metaWeblog.newPost`, `metaWeblog.editPost`, `wp.newPost`, `wp.editPost`), so a post filed from MarsEdit still went out ahead of its own page. Its `rebuildPost()` docblock says it "mirrors the logic in `admin/post-edit.php`", which it faithfully did, bug included.

  The first post published after the 1.21.1 deploy proved it: the status was created at 11:42:32.347Z and both `index.html` and `og.png` were written at 11:42:33 — a second late. Mastodon got its 404 and produced no card, and the new Bluesky card came out with no thumbnail, because `Syndication::payload()` looked for an OG image that had not been written yet.

  All four sites now build first. The second pass that picks up the syndication links moved into `syndicatePost()` itself rather than being repeated at each call site, since four copies of a rule is how this got missed twice.

- **A structural guard against the third recurrence.** `XmlRpcServer` builds its own `Builder` and `Syndication`, so there is no seam to observe call order through, and the ordering has no locally visible effect — the copies are only wrong on someone else's server. `XmlRpcTest` now asserts from the source that every `syndicatePost()` call is immediately preceded by `rebuildPost()`. Crude, but it fails on exactly the edit that caused this, which neither of the two previous fixes did.

  Audited repo-wide while here: `Syndication::publish()` has exactly four call sites — `micropub.php`, `src/Scheduler.php`, `admin/post-edit.php` and `src/XmlRpcServer.php` — and all four now build first.

---

## [1.21.1] — 2026-08-18

No schema change. Both fixes are to what leaves the site on first publish; nothing on the public site changes.

### Fixed

- **A post published from the admin editor reached Mastodon before its page existed.** Mastodon fetches the permalink to build its preview card exactly once, seconds after the status is created, and never retries a fetch that failed. `admin/post-edit.php` syndicated at the top of the save handler and did not call `buildPost()` until fifty lines later, so a first publish from a draft — which by the handler's own comment "has nothing on disk" — handed Mastodon a URL that 404'd. The card was then lost for good, on a status that reads correctly and links correctly, which is what made this look like a theming problem rather than an ordering one.

  `micropub.php` and `Scheduler` have run build-then-syndicate since 1.13.3 for exactly this reason; that commit touched neither this handler nor its tests, so the editor path kept the old order for sixteen releases. Posts published from Obsidian got their cards and posts published from the editor did not.

  Syndication now runs after the build, and re-renders the post once when a copy was actually made, so the page still picks up the syndication links it lists. `remove()` and `update()` moved with it to keep the three calls in one place.

### Added

- **Bluesky link cards.** Unlike Mastodon, Bluesky fetches nothing: its AppView renders only what the record carries, so a link posted without an `app.bsky.embed.external` embed shows as bare text forever, no matter what the page's OpenGraph tags say. `Bluesky` only ever built `app.bsky.embed.images`, for photo posts, so every titled post this CMS has ever syndicated arrived as an unadorned URL.

  A titled post now carries its own card — title, excerpt and the OG image the build wrote moments earlier, uploaded as a blob rather than advertised as a URL. The thumbnail is read off local disk rather than fetched back over HTTP from our own web server, which also keeps the outbound-HTTP invariant out of it.

  A record holds exactly one embed, so a photo post's pictures still win; a note has no permalink and is untouched. A thumbnail that will not upload costs the picture and not the card.

  This does not backfill. Mastodon will not re-crawl a status it has already given up on, and a Bluesky card can only be added by a `putRecord` edit, which the AppView does not re-index — see the note in `CLAUDE.md`.

---

## [1.21.0] — 2026-08-18

No schema change. Adds one setting, `show_related_posts`, which defaults to **off** — the public site is unchanged until it is switched on in Settings → Content.

### Added

- **Related posts.** A titled post can now end with up to three others chosen by shared categories and tags, above the existing prev/next pair. Candidates are scored `2 × shared categories + 1 × shared tags`, ties broken by recency, so the closest match wins rather than the most recent one; a shared category counts double because tags are barely used here and tag overlap is the weaker signal. A post with nothing in common renders no block at all, not an empty heading.

  Notes and photo posts neither show the block nor appear in one — they carry no title to label a link with, which is the whole reason the feature is scoped to titled posts. Drafts, scheduled and soft-deleted posts are never candidates.

  The block deliberately carries no microformats classes. `partials/post-card.php` marks each card as an `h-entry` with `u-url` and `p-name`, which is right on a listing page and wrong on a permalink: a nested `h-entry` inside the page's own parses as a *child* entry, so a webmention consumer or Bridgy reading the post would see three phantom replies to it. Hence a separate `partials/related-posts.php` rather than a reuse.

  Visually the items stay at page tone instead of becoming white cards — the theme's rule is that an article lifts off the paper and a note recesses into it, and these are pointers to articles, not three more articles sitting on the page. Each carries its own top hairline, so a row mixing one thumbnail with two bare titles still shares a top edge; three rules abreast directly above `.post-nav`'s single one make the foot of a post one ruled system. One column below 600px.

### Fixed

- **A post's output can now depend on another post without going stale.** `Builder::buildPost()` hashes what it renders into `content_hash` and skips the write when it matches, which assumed a post's output depends only on that post. A related block breaks the assumption: publishing a new post in a shared category changes what every existing post in it should show, with no edit of their own to trigger a rebuild — the same shape as the photo-post bug fixed in 1.20.0.

  `buildPost()` now re-renders every post sharing a term with the one it just built, on the unpublish and soft-delete path as well as the publish path, guarded by a `deferRelated` flag that doubles as the recursion guard and is raised for the duration of `buildAll()` and `rebuildPosts()`. This lives inside `buildPost()` rather than at the call sites on purpose: the prev/next rebuild beside it is duplicated by hand across `admin/post-edit.php`, `admin/posts.php`, `admin/api.php`, `micropub.php`, `XmlRpcServer` and `bin/publish-scheduled.php`, and a rule that has to be remembered in eight places is a rule that will be missed in one.

  One gap is left deliberately: `saveTerms()` has already replaced the junction rows by the time the rebuild runs, so a post that *lost* a term is no longer connected to the posts under it and they keep a stale entry until the next full rebuild. Saving settings forces one, as does `bin/build.php`.

---

## [1.20.0] — 2026-08-16

Schema v29. Adds `posts.bluesky_verify_at` and `posts.bluesky_stale`; the migration runs on the first database open after deploy.

### Fixed

- **An edit sent to Bluesky is written but not shown, and now says so.** Editing an already-syndicated post updates the Mastodon and Pixelfed copies and appears to update the Bluesky one: `com.atproto.repo.putRecord` answers 200, `Bluesky::editPost()` returns true, nothing is logged. But atproto keeps the repo and the service that renders it apart, and Bluesky's AppView does not re-index a post record it has already seen — so bsky.app keeps serving the original text indefinitely. Four records confirmed stale on 2026-08-16, the oldest edited four days earlier; in each the PDS held the new words and the AppView the old ones.

  Nothing here can make Bluesky re-index. What changes is that the CMS stops reporting success it cannot see: a rewrite that lands schedules a check five minutes out, `Syndication::verifyBluesky()` runs from the existing every-minute cron and compares the AppView's cid against the PDS's, and a copy that came back behind is flagged. The post list grows a "Bluesky behind" badge and the editor's Bluesky panel explains what happened. If Bluesky ever starts re-indexing, the check passes and the warning stops appearing on its own — nothing needs unpicking.

  `editPost()` now returns `EDIT_WRITTEN` / `EDIT_UNCHANGED` / `EDIT_FAILED` rather than a bool, because an unchanged record has nothing to verify and must not be queued. Sessions are held for the life of the client, so an edit and the check that follows it sign in once.

- **A lost `swapRecord` race no longer breaks every later edit.** `putRecord` is sent with `swapRecord` set to the cid just read, so a rival write is refused rather than clobbered — but a cid that changed for a benign reason (a `langs` key or a label the PDS added of its own accord) failed the same way, permanently, with no retry. The edit now re-reads the record once and recomposes against what is actually there, which keeps the guard doing its job instead of dropping it.

- **Changing a post's kind left every syndicated copy stale.** `admin/post-edit.php` decides whether to re-syndicate by comparing five fields, and `post_kind` was not among them — yet it is what decides whether the copy links home at all, since a note syndicates as its own words with no trailer. Flipping a post to or from an aside or a photo therefore rewrote what Mastodon, Bluesky and Pixelfed should say while tripping none of the five, so none of them heard about it.

---

## [1.19.1] — 2026-08-15

### Fixed

- **Opening the database no longer strips group access, which took the site down on deploy.** 1.19.0 shipped `Database::restrictFilePermissions()` as a flat `chmod(0600)` on the database and its WAL sidecars. That assumed the file is owned by the PHP-FPM user; prod owns it `deploy:www-data` at `0660` and PHP-FPM reaches it through the **group** bit, so removing group access locked www-data out of the database entirely and every PHP endpoint returned 500 — `/admin/` included. The public site stayed up, being static HTML, which is the only reason it was not worse.

  The vulnerability being fixed was that the database was **world-readable** (`0644`), and clearing the world bits is the whole of it. Owner and group are now left exactly as the deployment set them, so `0644` becomes `0640`, `0664` becomes `0660`, and a mode the operator chose deliberately is preserved rather than normalised. Whether the web user arrives as owner or as group is the install's business; only world access was ever ours to remove. Two tests cover it, one asserting a `0660` deployment survives an open — the case that broke.

  `INSTALL.md` goes back to recommending `chmod 660` with group `www-data`, noting that `600` is correct only where www-data owns the file itself.

---

## [1.19.0] — 2026-08-15

A third security and performance pass over the whole project, following 1.13.0 in July and 1.14.0 in August. The 1.15–1.18 releases added about 2,500 lines — Pixelfed syndication, the Micropub post-list query, photo posts, the lightbox — and none of it had been reviewed.

### Security

- **`league/commonmark` upgraded to 2.10.0**, closing six advisories. Two reach this install: the quadratic-time parse in the core, and the duplicate-footnote denial of service, since `FootnoteExtension` is registered. `^2.4` already allowed the fix, so this is a lock bump with no constraint change. A full rebuild is byte-identical across all 692 posts, so the parser change is invisible in the output.
- **A photo URL could put a `javascript:` link on a public page.** `mp_parse_photo_values()` validated nothing, so a Micropub token with `create` could store any string and `templates/post.php` put it straight into an `href`. Until 1.15.2 that value only ever reached an `<img src>`, where a `javascript:` URI is inert — the lightbox link is what turned it into a live sink. `Helpers::safeUrl()` now holds a URL to absolute `http(s)` or a site-rooted path, Micropub refuses anything else at the boundary, and the post template falls back to an unlinked figure for rows stored before the check existed. The regex is the one `templates/base.php` already had inline for the header avatar, minus a hole: `//evil.example` is protocol-relative and was passing as a site path.
- **Registering a passkey needed no CSRF token and no password.** It was the only state-changing admin POST without a CSRF check, and `totp_disable` asked for the password while this did not — even though a passkey outranks TOTP by signing you in past it. Registration now takes both, tied to the completion step by a short-lived session flag so one password check authorises one registration, and the options call moved to POST so the password stays out of the query string. Removing a passkey is gated the same way. `userVerification` goes from `preferred` to `required` at all three points, so an authenticator that declines to ask for a PIN or biometric no longer yields an admin session from possession alone.
- **The IndieAuth consent screen ignored the idle timeout.** That rule lived only inside `Auth::check()`, which redirects, so the endpoints that answer differently when signed out called `isAuthenticated()` and got no timeout at all — on both the consent render and the approval POST, the two requests that mint `create`-scope tokens. `Auth::sessionIsLive()` is now the shared rule and destroys the session it rejects.
- **`data/cms.db` was world-readable.** It holds `totp_secret` in plaintext along with the Mastodon, Bluesky and Pixelfed tokens, while `config.php` and `data/analytics_salt` had been `0600` for months — the database was simply missed, leaving an nginx deny rule standing in for file permissions. Opening it now takes group and other off it and off its `-wal`/`-shm` sidecars. Best-effort: where PHP does not own the file the chmod fails and the CMS still opens a database it can read.
- **Outbound responses are bounded.** `SafeHttp::request()` buffers a whole response in memory from a host we did not choose, and the cap was left to each caller — `Webmention::sendPing()` set none at all. `CURLOPT_MAXFILESIZE` now has a 5 MB default that callers still override.
- **`metaWeblog.newMediaObject` and `wp.uploadFile` had no size cap**, unlike every other upload path, so `client_max_body_size` was the only ceiling. They also kept a hand-copied MIME allowlist under a comment reading "mirrors Media.php"; both now read `Media::ALLOWED_MIME`.
- **The IndieAuth token endpoint is rate-limited.** Code redemption is unauthenticated and hands back a scoped bearer token, and neither of its two doors carried a lockout scope. `SCOPE_INDIEAUTH` is its own, so a broken client cannot lock the owner out of `/admin/`.
- **`POST /admin/api/media` refuses a cross-origin request.** The JSON routes were already safe — the body is parsed only for `application/json`, which a `<form>` cannot produce — but the media upload reads `$_FILES`, and `multipart/form-data` is a form encoding, so any page could POST to it with the browser attaching cached Basic credentials. Checking `Origin` rather than demanding a token keeps curl and the Obsidian plugin working, since they send none.
- **Settings → Logs shows which surface each login attempt hit.** It selected `ip`, `success` and `attempted_at`, dropping the column that tells an XML-RPC brute force apart from a mistyped admin password.

### Performance

- **Images: 207 MB down to 51 MB across the built site.** `ImageRenderer` is registered against CommonMark's Image *node*, so it only ever fired for Markdown `![]()` syntax — an image written as literal HTML, which is how the whole imported Micro.blog archive is written, went through with no dimensions, no WebP and no `srcset`. Nothing needed converting: the WebP companions already existed for every one of the 134 references. `ResponsiveImages::upgrade()` runs over the HTML after conversion so it catches both syntaxes, and leaves existing `<picture>` blocks alone. The worst page drops from 6.0 MB to under 2.
- **The image the reader is already looking at is no longer lazy-loaded.** `ImageTag` defers everything, which is right for a feed you scroll and wrong for the Largest Contentful Paint element. The lead card on page 1 and the first picture on a photo post now ask to be fetched early — including when the picture is written inline in the body rather than attached as a `u-photo` row, which is the case the homepage actually uses.
- **Saving a post returns the editor immediately.** Syndication and the rebuild ran inline, and a photo post's first publish is 7 to 17 HTTP round-trips at 10 to 30 second timeouts apiece plus a guaranteed five seconds of `sleep()` waiting on Mastodon — against this endpoint's default 60s `fastcgi_read_timeout`, which meant a 504 for the author with the post half-syndicated and the rebuild never run. The redirect now goes out first and the rest runs after `fastcgi_finish_request()`. A save that changes nothing the networks display no longer wakes them at all: they each no-op only *after* fetching the remote copy to compare, which was four round-trips whose answers were thrown away.
- **The stylesheet is no longer sent twice.** `base.php` inlines the critical CSS into every page and then linked `theme.min.css`, which *starts* with that same critical CSS — 4.6 KB of a 10.8 KB gzipped homepage, duplicated. Pages now link `theme.deferred.css`, which holds only what follows the marker. `theme.min.css` stays whole for anything wanting the stylesheet on its own. The cascade is unchanged: the duplicated block was byte-identical, so removing it cannot alter a computed style.
- **Two consecutive builds are now byte-identical.** Empty feeds stamped `date()` into `<updated>`, so five term feeds rewrote themselves on every build and defeated `writeFile()`'s content comparison.
- **`Mastodon::request()` uses `SafeHttp`'s resolver.** Its own guard was `gethostbyname()` plus two filter flags, which missed every range in `SafeHttp::BLOCKED_CIDRS` — `100.64.0.0/10` is carrier-grade NAT, and also Tailscale and several VPS providers' internal network — and saw only the first A record. It was IPv4-only, uncached and had no timeout. Pixelfed inherits the fix.

### Changed

- **Scheduled posts publish from cron.** `bin/publish-scheduled.php` runs every minute; the web entry points keep a fallback that does nothing while the heartbeat is fresh and flushes the response before building when it is not. The dashboard warns when the heartbeat goes stale and posts are waiting, because a fallback nobody notices is a fallback nobody fixes. See INSTALL.md for the crontab entry — it must belong to the PHP-FPM user.
- **`Post::promoteScheduled()` is atomic.** It read the due rows and updated them in two separate statements, so a cron run and a web request arriving together both returned the same ids and the post went out to Mastodon, Bluesky and Pixelfed twice. Now one `BEGIN IMMEDIATE` transaction, covered by a test that runs four real processes against one database behind a barrier file.
- **`renderNoteHtmlMap()` expands shortcodes.** It converted Markdown but never ran the shortcode pass, so a `[youtube]` in an aside rendered as an embed on its permalink and as literal text on the home page. The four body-rendering call sites now share one method.

### Notes

Two findings from the audit did not survive checking and are recorded rather than silently dropped. The webmention avatar `width`/`height` are **not** inverted — `.wm-avatar` is 32px and `.wm-avatar--sm` is 40px in `theme.css`, because the modifier names the reply avatar, which is larger than the reaction avatars around it. And a composite `page_views(timestamp, is_404, url)` index was written, benchmarked and removed: SQLite kept preferring the existing url index even at 200k rows after `ANALYZE`, at 142ms against 151ms, which is noise bought with another index to maintain on every analytics write. **No schema change ships in this release** — it stays at v28.

---

## [1.18.2] — 2026-08-14

### Fixed

- **A page with a code block no longer shifts as it loads.** `theme.js` wrapped every `<pre>` in a `.code-block` div to anchor the copy button, and doing that on load moved the `<pre>` a step down the tree. `.prose > * + *` sets its margins in `em`, so they stopped resolving against the `<pre>`'s `1.1rem` and started resolving against the wrapper's inherited `1rem` — 25.74px became 23.4px top and bottom, and everything below jumped up about 5px per block the moment the deferred script ran. Fenced code now ships with the wrapper already in place from `HighlightFencedCodeRenderer`, so there is nothing to mutate; `theme.js` reuses it and still wraps the cases the renderer does not cover — indented blocks and a `<pre>` written as raw HTML in a post body. `.prose > .code-block` is sized like the `<pre>` so either wrapper carries the same margins.

---

## [1.18.1] — 2026-08-13

### Changed

- **Headings are tracked in by `-0.02em`.** DM Sans sets a little loose above body size, and the gap was widest on the two titles that carry the most weight on a page — the post title and the card titles on the index. The rule sits on the elements (`h1`–`h6`), so the uppercase micro-labels that are headings — `.webmentions__title`, the taxonomy eyebrow — keep the positive tracking their own class sets, which is what uppercase at `.75rem` wants. `.post-card__title` was the one heading already carrying a negative value, at `-0.01em`, and now matches the rest. The site title in the header takes the same tracking by hand — it is an `<a>` rather than a heading, so the element rule does not reach it, but it reads as one.

---

## [1.18.0] — 2026-08-13

### Added

- **Photo posts now syndicate to Pixelfed.** A third POSSE target, set up in **Settings → Pixelfed** with an instance URL and an access token, and gated to one kind of post: `post_kind = photo`. Articles, asides and replies never go, and neither does a titled post that happens to carry images — that is an `article` here, and an article with a screenshot in it is not a photo post. A photo post whose pictures are not in the media library resolves to no attachments and is skipped as well, which is the same thing the server would have said: `statusCreate` refuses a status with no `media_ids` outright. The checkbox in the editor follows the **Post kind** select rather than waiting for a save to reveal itself, and `pixelfed` joins the `syndicate-to` targets Micropub advertises, so an Obsidian or Quill compose screen can pick it too.
- **`bin/pixelfed-token.php`** walks the OAuth flow: it registers the application, prints the authorize URL, exchanges the code you paste back, and verifies the token by naming the account it belongs to. Pixelfed's out-of-band screen answers with `{"code":"def502…","state":null}` rather than the bare string Mastodon displays, so the whole blob is what reaches the clipboard and the code is picked out of it — pasted verbatim it comes back as "Cannot validate the provided authorization code", which describes a wrong code rather than a malformed paste and leads nowhere. A refused exchange re-prompts against the same registered application instead of exiting, since a code is single use and lasts about ten minutes. It prints the token rather than saving it — a CLI writing to the database as the wrong user leaves SQLite's WAL sidecars owned by that user, which takes the site down, and that is not a trade worth making to save a copy-paste.

### Changed

- **`Mastodon` is now the shared client for Mastodon-API servers**, with `Pixelfed` extending it. Pixelfed implements every endpoint syndication uses, so the alternative was a second copy of the DNS-pinned request, the `media_ids[]` encoding quirk and the oversize-image re-encode — three things that have each been a bug once and are not worth having twice. Four hooks carry the differences: the caption limit, the image cap, how a status's text is read back, and how it is compared.
- **Every request to a Mastodon-API server now sends `Accept: application/json`.** Pixelfed is a Laravel application, and Laravel answers a failed validation with a redirect to the web UI unless the request asked for JSON — so a 422 naming the field that was wrong arrived as an opaque 302, in the one place where the log line is all there is to go on. Mastodon was already answering with JSON regardless.

### Fixed

- **A scheduled or Micropub-published post now rebuilds after syndication of any kind.** Both paths compare the syndication URLs before and after publishing to decide whether the page on disk is a version behind, and both compared a pair — Mastodon and Bluesky. A post whose only new copy was the Pixelfed one would have been left with a page that had no link to it until something else rebuilt the post. Found while adding the third network rather than after shipping it, but the pattern is the bug: the tuple has to grow with the list.

### Schema

- **v28** adds `pixelfed_at`, `pixelfed_url`, `pixelfed_status_id` and `pixelfed_skip` to `posts`, mirroring the Mastodon columns exactly — Pixelfed addresses a status the same way, so an edit or a delete follows the same id.

---

## [1.17.2] — 2026-08-13

### Fixed

- **The Bridgy Fed `rel="me"` pointed at a host that does not exist.** The head carried `<link rel="me" href="https://jimmitchell.org.web.brid.gy">`, and that hostname refuses to connect — curl gets no response at all. The string is real, but it is a *handle*: Bridgy Fed's translation table lists `[domain].web.brid.gy` as the atproto handle for a bridged web site, alongside `@[domain]@web.brid.gy` for the fediverse. Neither is addressable over HTTP, so the verification round-trip had nothing to fetch and the link had been doing nothing for as long as it had been there. It now points at the redirector Bridgy Fed actually documents, `https://web.brid.gy/r/<site>/`, which bounces back to the home page — that bounce is what proves the two ends belong to the same owner. The domain comes from `$siteUrl` rather than being written out again, matching the `micropub` and `indieauth-metadata` tags three lines below it, which have always been derived.

---

## [1.17.1] — 2026-08-13

### Fixed

- **The header avatar flashed on every page load.** The circle sat empty for a moment before the face appeared, and the reason was the file behind it: the Settings value points at the original upload — 768×768, 856KB as a PNG — and the header draws it at 32px. Every page was fetching most of a megabyte to fill a circle the width of a word, and the placeholder background was what the reader saw while it arrived. `Builder` now encodes a 64px square (2× for retina) as a WebP data URI and inlines it, so the avatar ships with the markup and there is no request to wait on: about 1.5KB a page, against 856KB fetched once and then cached but paid in full on a first visit. The crop is centred to match what `object-fit: cover` was doing to the original. Only local uploads are inlined — a remote avatar would mean fetching an arbitrary URL during a build — and anything that cannot be encoded falls back to the URL as written, so the setting keeps working when GD is missing.
- **Six templates had to be told about the new variable.** `base.php` reads what `Builder::render()` supplies, but each template forwards an explicit `compact()` list, so a variable not named there never arrives — the same trap that kept `criticalCss` from reaching the page for as long as it existed. The avatar would have silently fallen back to the full-size URL on every page, which is exactly the bug being fixed, and it would have looked like it worked.

---

## [1.17.0] — 2026-08-13

### Added

- **The author avatar now sits beside the site title.** The picture was already in Settings and already went out in feeds as `<byline:avatar>`, but the site itself never showed it — a reader arriving from a feed reader saw a face there and a bare line of text here. It renders inside the existing home link rather than next to it, so the avatar and the title are one target instead of two adjacent ones, and it carries an empty `alt` because the title names the link already; a second reading of the same words is noise to a screen reader. The treatment is the one the webmention avatars use — a 32px circle, cropped to fill, with the code background standing in until the image arrives — so a face in the header and a face under a post are recognisably the same kind of thing. Nothing appears when the setting is empty. The URL is held to absolute `http(s)` or a site-rooted path before it reaches `src`: Settings is owner-written, but this markup is on every public page, and the header is a poor place to discover that a value was never constrained.

### Changed

- **The site is set in DM Sans throughout**, replacing Figtree for the interface and Atkinson Hyperlegible Next for prose. Two families were doing the work of one and the seam showed wherever they met — a card's title in one face above an excerpt in the other. The OG image generator moves with it, so a shared link matches the page it opens.

---

## [1.16.0] — 2026-08-13

### Changed

- **One lightbox, for every picture on the site.** There were two, and which one a picture got depended on how it had been written rather than on anything a reader could see. An image typed into a post's body — how the admin writes a photo post — opened a bare overlay with no way to step to the next picture. Attached `u-photo` rows and the tiled `[gallery]` shortcode opened a second one with arrows and keyboard navigation. A post written in the admin and the same post sent by Micropub therefore behaved differently. The second implementation is now the only one: `theme.js` collects body images alongside the marked-up gallery items in a single pass, and `gallery.js` is gone. Items group by the article they sit in, so the arrows walk one post's pictures and stop there — on an archive page each card is its own group, and a gallery the server split into sibling chunks stays one sequence because the chunks share an article. An image the author wrapped in a link keeps the link: that was the intent, and the old code hijacked the click while following it anyway.
- **The lightbox no longer has to be asked for.** `gallery.js` was loaded only when `Builder` found `data-gallery` in the rendered Markdown, which is why a photo post's attached pictures had no lightbox at all — the template emits those, so the scan could never see them. The same gap was open wider than that: only `post.php` ever forwarded the flag, so a tiled gallery on a Page, a taxonomy archive or the homepage was equally inert. Folding the code into `theme.js`, which every page already loads, removes the detection instead of correcting it — a page's own markup decides what opens, and there is nothing left for the server to get wrong. `data-gallery` on the wrappers went with it; `data-gallery-item` is now the single attribute the lightbox binds to.

---

## [1.15.2] — 2026-08-13

### Fixed

- **A photo post's pictures could not be opened.** Click an image written into a post's body and it fills the screen; click one on a photo post from Micropub and nothing happened at all. The difference was never visible to a reader — both are the same picture on the same kind of post — but the two arrive by different routes. A body image lands inside `.prose`, which is what `theme.js` binds its lightbox to. Attached `u-photo` rows are emitted by `post.php` into `.post__photos` above the body, outside the reach of that selector and of the gallery lightbox too, which looks for `data-gallery-item`. Each photo is now a link to its full-size original carrying that attribute, so a photo post opens into the gallery lightbox rather than the single-image one: with several pictures — which is the case a photo post is for — the arrow keys step between them instead of making the reader close and click again. The link is real, so the picture still opens without JavaScript. `Builder` decides whether to load `gallery.js` by looking for `data-gallery`, and it looked only at the rendered Markdown; attached photos never appear there, so the script has to be asked for from the post's photo rows instead. The lightbox's arrows now hide themselves when there is only one picture on the page, since a lone photo — the common shape for these posts — had two controls that led back to itself.

---

## [1.15.1] — 2026-08-13

### Fixed

- **A photo post written in the admin said it had no photo.** Only Micropub ever wrote to `post_photos`, and the admin's convention is the opposite one — picture in the body, caption in the excerpt — so of the fourteen photo posts on the site, exactly one reported a `photo` property through `q=source`, and the other thirteen shipped no `image` in the JSON feed. A client offering a photo picker got one thumbnail out of fourteen. The photos a post reports are now read through `Post::effectivePhotos()`, which returns the attached rows and, for a photo post that has none, the images in its body — the rule syndication has used to find pictures for Mastodon and Bluesky all along, lifted out of `SyndicationMedia` so there is one definition of it rather than two drifting ones. Nothing was migrated and nothing about the stored posts changed. Only the two places that *report* photos as data moved over: the Micropub source representation and JSON Feed's `item.image`. Everything that renders photos beside the body still reads the raw rows, because a derived photo was parsed out of that body and would otherwise be drawn twice — once in the photos block and once in the content it came from. The fallback is deliberately limited to photo posts: an article with inline illustrations must not start advertising them as its photo property, which would change how a client reads its type.

---

## [1.15.0] — 2026-08-12

### Added

- **A Micropub client can list the posts it is allowed to edit, instead of asking for a URL.** `?q=source` with no `url` now returns `{items: […]}` — the [Query for Post List](https://indieweb.org/Micropub-extensions#Query_for_Post_List) extension, which IndiePass, Micro.blog and Together already consume — so a client can show a picker of recent posts. Until now the only way to reach an existing post through this endpoint was to paste its address in by hand, which meant the edit and delete actions were effectively unreachable from a phone. Each item is a full h-entry built by the same mapper the single-post response uses, so the two can never describe a post differently. The stable `limit` parameter is supported alongside `offset`, and `post-type` and `post-status` filter the list — the first by Post Type Discovery name, using the same seven names `q=config` already advertises. An unrecognised filter value is a `400` rather than the whole archive returned as though the filter matched everything: a typo that silently answers with every draft is worse than one that fails. Page size defaults to 20 and is capped at 100, because each item carries its post's full body. Ordering is newest first, falling back to the creation date for a draft with no publish date yet — SQLite sorts those last under a plain date sort, which would have buried exactly the posts a client opens the list to find — with a stable tiebreak so paging cannot repeat or skip a post. Soft-deleted posts never appear, and the list sits behind the same scope gate as every other query on this endpoint: a token holding only `profile` gets a `403`, not a directory of unpublished work.

### Changed

- **A draft's source now carries the URL a client needs to edit it.** `q=source` gave a post a `url` property only once it was published, on the reasoning that an unpublished post has no page. But `url` is also the handle a client sends back to identify a post, so a draft loaded into an editor could not be saved again — and the create response had already handed the client exactly such a handle in its `Location:` header. Both now come from `Post::addressablePath()`: the date permalink once there is a publish date, the bare slug before it. The URL still 404s for visitors until the post goes live; that is when it starts resolving, not a broken link.

---

## [1.14.4] — 2026-08-12

### Fixed

- **A reply syndicated to Mastodon and Bluesky as a remark about nothing.** The page and all three feeds open a reply, like, repost or bookmark with the line saying what it is about — "↩ In reply to …" — because they share `Post::contextsHtml()`. The two syndication clients composed their own text out of the title, excerpt and URL and never looked at the post's contexts, so that line reached every reader except the ones on the two networks. A reply from a Micropub client is titleless, which makes it an aside, and an aside syndicates with no link home either: the copy was the author's words with nothing to attach them to. `Post::contextsText()` is now the plain-text sibling of `contextsHtml()`, both reading one label table through one sort, so the symbol, the verb and the display order cannot drift apart again. The URL goes out in full rather than trimmed the way the page trims it, because Mastodon linkifies what it finds in the status text and a shortened URL would arrive as unclickable words. Contexts are read back from the database at syndication time: they hang off the post id, and the admin, the API, Micropub, XML-RPC and the scheduler do not all arrive with them hydrated. Re-saving an already-syndicated post rewrites its copies in place, so a reply posted before this can be given its missing line without losing the likes and replies hanging off it.

### Changed

- **One layout for a syndicated post, instead of one per network.** `Mastodon` and `Bluesky` each held a private copy of the same text builder, identical but for the character limit — which is how they came to agree with each other and disagree with the site. Both now call `SyndicationText::compose()`, which lays out any non-empty subset of context, title, excerpt and URL, and lets only the excerpt give ground: the line saying what a post replies to, the title naming it and the URL leading back to it are all worth more than a few more of its own words. That shared version also fixes a fault the duplicated one carried, now reachable because a long reply target eats the budget — with nothing left, the excerpt was cut to a negative length, dropping its last character instead of being dropped itself.
- **Bluesky links every URL in a post, not just the post's own.** A record renders a link only where a facet points at one by byte offset, so a reply carrying two URLs showed one of them as plain text. Facets are now built for the post URL and each context URL together, matched longest-first so a bookmark of a site root cannot claim the bytes of the post URL beneath it, and ordered by position so that rewriting a record whose links have not moved still compares equal and sends no write. They are built from named URLs rather than by scanning the finished text: the excerpt is truncated to fit, and a URL cut short by that would otherwise be linkified into a dead one.

---

## [1.14.3] — 2026-08-12

### Changed

- **The home page's social links are named, not icons alone.** Mastodon, Bluesky and GitHub now print their names beside their glyphs in the h-card above the feed, at a smaller size than before so the row reads as a caption under the greeting. The footer is unchanged — the shared partial takes a `$socialNames` flag, set only by the home intro. Where the name is visible it labels the link, so the `aria-label` is dropped rather than having a screen reader announce the network twice.

---

## [1.14.2] — 2026-08-12

### Changed

- **The radius and header width being run as custom CSS are now the theme's own values.** The site header's inner width goes from 652px to 800px, and the corner radius on content surfaces — cards, images, galleries, code, pills, embeds, webmentions — from 3px to 6px. Rather than nineteen literals, those rules now read a `--radius` token, so the next adjustment is one line. Small chrome keeps its tighter radius: the nav dropdown and the two icon buttons stay at 3px, the search inputs at 4px. Photo cards still zero their own radius, as they have since they stopped drawing a frame — the card there has no border, background or shadow for a radius to round, so it looks the same either way.

---

## [1.14.1] — 2026-08-12

### Fixed

- **The theme toggle appeared a moment after the rest of the header, on every page load.** Moving the public JavaScript out of the page and into a cached, deferred `theme.js` in 1.14.0 took the toggle's icon with it: the button shipped empty and stayed empty until that script ran, so the header painted with a hole in it where the icon belonged and then filled it in. The head script that sets the theme before first paint now also records the three-way preference on `<html>` as `data-theme-pref`; all three glyphs — sun, moon, monitor — ship in the markup, and CSS shows the one that matches. The icon is therefore correct in the first frame, and `theme.js` no longer touches the button's contents, only its `aria-label`. With JavaScript off the monitor icon shows, which is what the default preference has always been.

---

## [1.14.0] — 2026-08-09

A security and performance pass. Six of the security items are real bugs rather
than hardening, and two of those are controls that were designed and then never
wired up. On the performance side a full rebuild went from 12.4s to 1.1s and the
homepage from 1.8 MB of images to 110 KB on a phone.

### Security

- **A sign-in-only token could read every draft.** Every Micropub `POST` action
  checked its scope; the `GET` branch authenticated and then checked nothing. A
  token carrying only `profile` — what IndieAuth issues when you merely sign in
  to a third-party site — could therefore call `q=source` against any URL and
  get back the full body, excerpt, categories and syndication state of any post,
  including drafts and scheduled ones, because the post lookup never filtered on
  status. `q=` now requires a publishing scope.

- **Passkey authentication had no rate limit.** `Auth::SCOPE_PASSKEY` existed and
  failures were recorded under it, but nothing ever asked whether the scope was
  locked out — the constant was written and never read, while every other auth
  surface (`admin`, `totp`, `api`, `xmlrpc`, `micropub`) was wired up correctly.
  Both passkey endpoints are public, so this was an unmetered public-key
  verification anyone could trigger, and an unbounded `login_attempts` table that
  the admin-only pruner could not keep up with. A verification that threw also
  bypassed the counter entirely, so that path records a failure now too.

- **`admin/api.php` leaked filesystem paths to unauthenticated callers.** Alone
  among the public entry points it never turned off `display_errors`, and it
  built the database, the Builder and ran the Scheduler — a full build path —
  *before* authenticating. A database that would not open reported its absolute
  path to anyone who asked. Authentication now happens before that work, the
  connection failure is generic, and there is a shutdown guard for fatals.

- **Webmention author links could run script.** The client-side renderer escaped
  the URLs it received from webmention.io but never checked their scheme, so a
  mention whose `u-url` was `javascript:…` became a working XSS against any
  visitor who clicked the author link. Unlike raw HTML in post bodies — which is
  deliberate and documented — this is unauthenticated third-party input. URLs are
  now allowlisted to `http`/`https`.

- **`tests/` was served as source.** The web root is the project root, so
  `GET /tests/AuthTest.php` returned the file. Denied, along with `phpunit.xml`,
  in both nginx configs. (`apps/` and `docs/` are intentionally public and were
  left alone.)

- **SSRF: the public-IP check missed several ranges.** `100.64.0.0/10` — carrier
  grade NAT, which is also Tailscale's range and the internal network of a number
  of VPS providers — passed as public, as did `192.0.0.0/24`, `192.88.99.0/24`,
  `198.18.0.0/15` and NAT64 addresses, which can embed `127.0.0.1` in what looks
  like a public IPv6 address. Reachable from webmention discovery, IndieAuth
  client lookups and media ingestion. Now an explicit CIDR denylist, with tests
  covering each range and its boundaries.

- **The legacy Micropub token is stored hashed** (schema v27 rewrites an existing
  one in place, so clients keep working). It grants every scope and sat in the
  settings table verbatim while IndieAuth tokens were already hashed.

- **`GET /admin/api/settings` was leaking two secrets.** Its redaction was a
  denylist of four keys and had fallen behind the schema, exposing
  `micropub_token` and `analytics_salt` — the latter being what keeps stored
  visitor IPs unlinkable. Replaced with an allowlist, which fails closed.

- Changing the admin password can now revoke every app token with it, on by
  default. The password is also the REST and XML-RPC credential, so previously
  "change it, I may be compromised" left every issued token working.

- `session.use_strict_mode` is enabled; the 2FA completion regenerates its
  session id like the other two login paths; the admin username is compared with
  `hash_equals` rather than `===`, matching the API and XML-RPC paths; the API
  no longer sends `Access-Control-Allow-Origin: *` before setup; the configured
  upload cap is honoured on the Micropub and API paths instead of silently
  falling back to 50 MB; `config.php` keeps its permissions across a password
  change; and a username containing `$0` no longer corrupts `config.php`.

### Performance

- **A full rebuild spent most of its time rebuilding the same pages.** Building a
  post rebuilds the archives of every term it belongs to — right for a single
  edit, quadratic for a full build, and redundant besides because `buildAll()`
  sweeps every archive at the end anyway. A category holding 105 posts was
  rebuilt 105 times. Deferred during the post loop: **12.4s → 1.1s**, verified
  byte-identical across all 884 generated files.

- **Every build rewrote every file, unchanged or not.** Posts and pages were
  hash-guarded; the index, feeds, sitemap, search index and archives were not, so
  860+ files had their mtime moved on each build — wasted I/O, and enough to make
  rsync and CDN syncs treat the entire site as changed. `writeFile()` now
  compares before writing.

- **Schema v26 adds three indexes.** `posts(status, published_at)` — the separate
  status and date indexes meant SQLite could only use one, so every prev/next
  lookup sorted the whole table with a temp b-tree, ~1,400 times per rebuild.
  Plus term-first indexes on both junction tables. Prev/next across all posts:
  244ms → 49ms. Prev/next also no longer hydrate categories, tags, photos and
  contexts that the templates never read — four queries per call, twice per post.

- **Images: 102 MB of originals now have 30 MB of WebP companions.** WebP
  generation only ever ran on new uploads, so imported images never got one, and
  the companions that did exist were full-resolution re-encodes. Companions are
  now downscaled to a longest edge of 1600px with an 800px variant, and the
  templates emit `<picture>` with a `srcset` and `width`/`height`. The homepage
  went from 1835 KB of images to 279 KB, or 110 KB on a phone. `bin/optimise-media.php`
  backfills existing files; originals are never touched.

- **~11.5 KB of JavaScript was inlined into all 860 pages**, identical every time
  and therefore never cacheable. Split into `/theme.js`, `/gallery.js` and
  `/webmentions.js`, loaded with `defer` and cached — the latter two only on
  pages that need them. Only the two roman fonts are preloaded now; the italics
  were 57 KB competing with the faces actually needed to paint.

- `track.php` sets `busy_timeout` (a build holding the write lock made the beacon
  fail instantly and drop the view) and `synchronous=NORMAL`, removing an fsync
  per request, and caches the analytics salt instead of querying it every time.
  `Database` sets `busy_timeout` too.

- `GET /admin/api/posts` accepts `?page` / `?per_page`. Opt-in: without them it
  still returns everything, because existing clients depend on that.

- The three feed builders share one Markdown converter instead of constructing
  54 identical ones per rebuild, and image dimensions are cached per process
  rather than re-read from disk on every render.

### Changed

- **Retention pruning moved to `bin/prune.php` and needs a cron entry** — see
  INSTALL.md. It previously ran inline on ~1% of admin page loads, so it was tied
  to how often the owner logged in and never ran for the public endpoints that
  fill those tables.

---

## [1.13.3] — 2026-08-02

### Added

- **A syndicated copy now follows the post for the rest of its life.** Mastodon and Bluesky copies were made once, on first publish, and then forgotten: fixing a typo left the wrong words on two other networks, and deleting a post left both copies up, still linking to a page that had stopped existing. Editing a published post now rewrites its copies, and deleting or unpublishing it takes them down — from the posts list, the post editor, `DELETE /admin/api/posts/{id}`, `PUT /admin/api/posts/{id}`, and Micropub `action=update` / `action=delete` alike. A Micropub undelete restores the post here but cannot bring the copies back; the post returns unsyndicated.

  Mastodon is edited through its own edit endpoint. Bluesky has no edit operation, so the record is rewritten in place at the same key with `putRecord`, which keeps the `bsky.app` URL and the likes and replies hanging off it; the write is guarded by `swapRecord` so an edit made in the Bluesky app is not silently overwritten. Both clients read the copy back first and send nothing when it already says what the post says, so a save that only moved a post between categories does not mark the toot as edited. Reading a toot's text back needs `read:statuses`, which a token minted only to post does not carry — without it the edit is sent anyway and the instance decides, and the log line says which scope would quieten it. Photos are only re-uploaded when their number has changed — changing which photos a post carries without changing how many is not detected, and the copies keep the pictures they were published with.

  Schema v25 adds `posts.mastodon_status_id` and `posts.bluesky_rkey`, the handles the two APIs address a copy by. Posts syndicated before the columns existed have theirs recovered from the stored URLs on upgrade, so an old post is editable and deletable too. The **Toot URL** and **Bluesky post URL** fields in the post editor are what an edit or a delete follows, so pointing one at a different status re-points both.

### Changed

- **Composing a syndicated copy now happens in one place.** The admin post form and the Micropub endpoint each assembled their own payload — which words a note contributes, whether to send a link back, which photos ride along — and the two had already drifted once. `CMS\Syndication` now holds that decision, and the admin form, the REST API and Micropub all call through it. A network is only forgotten once its copy is actually gone, so a delete that failed against an instance that was down leaves the id in place rather than losing the only way back to it.
- **The home page h-card now links to the profiles instead of the /now page.** The "Here's what I'm up to" link has been replaced by the same Mastodon, Bluesky and GitHub icons the footer carries, a shade larger since they carry the line on their own. The feed is left out — the home page already advertises it through `<link rel="alternate">` and the footer. Both places render from one new partial, `templates/partials/social-links.php`, so the two link sets cannot drift apart, and the profiles' `rel="me"` now sits inside the representative h-card where an IndieAuth or mf2 parser looks first.

### Fixed

- **A post published over Micropub showed no syndication links until something else rebuilt it.** The endpoint wrote the post's page and then syndicated it, so the copies were made after the only page that links to them had already been written. The links appeared whenever something rebuilt that page next — most often publishing the following post, which rebuilds its neighbours — which put them a post behind. The build still comes first, because Mastodon and Bluesky both fetch the permalink to build their preview cards and a copy made before the page exists links to a 404; the page is now rebuilt once afterwards, and only when a copy was actually made. The admin editor and the MarsEdit endpoint already syndicated before building and were never affected.
- **A scheduled post went live with no copy on Mastodon or Bluesky, and sometimes with no page at all.** Nothing syndicated a post that published itself: promotion built the post and stopped there, so scheduling a post rather than publishing it meant silently opting out of both networks. Worse, of the three entry points that promote due posts, only the admin UI did anything with what it promoted — a REST API or Micropub request that happened to be the first one after the publication time flipped the post to published and built nothing. Because promotion only matches posts that are still scheduled, no later request would pick it up either: the post was live in the database, absent from the site, and stayed that way until it was edited. All three now run `CMS\Scheduler`, which promotes, builds the post and its neighbours, rebuilds the shared pages, and syndicates.
- **A photo post published over Micropub syndicated without its words.** A photo post keeps the picture in its content and the caption in its excerpt, so `Post::noteText()` — what Mastodon and Bluesky are handed, and what the search index stores — read the excerpt. But Micropub has no caption property: a client sends the words as `content` and the picture as `photo`, so a photo post arriving that way has an empty excerpt and its caption in the body. Bluesky got the picture with no text at all, and the search index stored a blank entry. `noteText()` now falls back to the body when a photo post has no excerpt, which still yields nothing for a post written in the admin whose body is only the image.
- **A photo post reached Mastodon with no picture, or not at all.** Attachment ids were form-encoded as `media_ids[0]`, `media_ids[1]` — what `http_build_query()` emits for an array — and Rails reads that as a hash, which `permit(media_ids: [])` then drops. The status posted with the photos missing; when the words were missing too, as they were for every Micropub photo post, the instance refused the empty status and nothing was posted. The ids now go as repeated `media_ids[]` keys.
- **A failed Mastodon syndication said nothing at all.** Syndication runs on the publish path, where an error cannot be shown to anybody and must not take the publish down with it, so every failure returned quietly and a copy that never arrived left nothing to read. Each one now logs what happened — the HTTP status and a trimmed body for a refused upload or status POST, the cURL error when the request never completed, the resolved address when the DNS guard rejects a host, and a count when a status posts with fewer attachments than were sent. `bin/check-mastodon-media.php` walks the same steps for one post and prints what the instance said, without posting anything.

### Documentation

- **The Mastodon token needs `write:media` as well as `write:statuses`.** Uploading an attachment is a scope of its own, so a token made before photo syndication existed toots the words and is refused the picture — which reads as a post that simply lost its images. Both the setup notes and the hint under the token field said `write:statuses` was all it took. Changing the scopes on an application already made means regenerating its token.

---

## [1.13.2] — 2026-07-31

### Fixed

- **A post re-published unchanged was never written back to disk.** To avoid rewriting files that have not changed, the builder compares a hash of the rendered page against the hash it stored on the last build — but that hash describes what was last rendered, not what is actually on disk, and unpublishing a post removes its page while leaving the hash behind. Re-publish with the same content and the same date, which the editor pre-fills, and the render comes out identical to the stored hash, so nothing was written: the post reappeared in the home page, feeds and sitemap, and every one of those links led to a 404. Both posts and pages now check that the file is actually there, the way the OG image generator already did. Anything generated that goes missing — deleted by hand, lost to a failed write — now comes back on the next build instead of needing the whole site rebuilt from scratch.
- **Putting a live post back on the schedule left it published.** Pushing a post's date into the future takes it off the site until that date comes round, but the admin editor decided whether to touch the generated files by looking at which button was pressed rather than at where the post ended up — and "publish, but later" fell through every branch. Nothing was rebuilt: the article kept answering its URL, and the home page, feeds and sitemap kept listing it, while the admin showed it as scheduled. It is reachable without doing anything unusual, because a scheduled post whose time arrives is promoted and built on the next admin request, so a post can go live in the moment between opening the editor and pressing Publish on a date you have since moved. The decision is now made on the post's status rather than the button, so anything that is public — or was public a moment ago — gets the same rebuild pass.

---

## [1.13.1] — 2026-07-30

### Fixed

- **Renaming a published post left the old URL serving the old copy.** The builder works out where to write a post from its current slug and date, so it had no way to know about a location the post had moved away from — changing either left the previous directory in place, still serving the previous version of the article indefinitely, and search engines and anyone holding the old link kept finding it. Only the Micropub endpoint cleaned up after itself; the same edit made in the admin, through the internal API, or over XML-RPC from MarsEdit did not. All four now clear the vacated directory, and the path formula they each need — along with the timezone it depends on — lives in one place rather than being spelled out again at every call site.
  - Existing strays are not swept up automatically. If a published post has been renamed at some point, the old directory is still on disk and still being served; removing it is a manual job.

---

## [1.13.0] — 2026-07-30

A full code and security review of the repository, plus the fixes and refactors
it turned up. **This release migrates the database to schema v24**, which happens
automatically on the first request after deploy. It also adds rules to
`nginx.conf.example` that have to be applied to the server config by hand — until
they are, the exposure described under Security below is still open.

### Security

- **A WordPress import could write files anywhere the web server could reach.** `<wp:post_name>` from a WXR file became a post's slug verbatim, skipping the `slugify()` the title branch alongside it already called. That slug is spliced into the output path, so an import item naming `../../../../var/www/evil` wrote its rendered HTML there — an arbitrary file write from an untrusted import file, in a directory tree that is also served. Both assignments now sanitise, and the import's private slug-dedupe helper was dropped for the canonical `Post::resolveUniqueSlug()`, which always has. `Builder`'s write and delete paths grew a containment check against the output root as a backstop, so no future slug can escape even if a sanitiser is missed.
- **Two places fetched attacker-supplied URLs with no SSRF guard**, while a careful one already existed elsewhere in the tree for IndieAuth client discovery. Importing media harvests URLs out of post `<img src>` attributes — content that can arrive from a WXR file or a Micropub client — and followed redirects with no private-address check, so it could be pointed at cloud metadata endpoints or anything else on the internal network. Webmention was worse, because the destination itself came from a remote page: `discoverEndpoint()` reads the target out of a *foreign* server's `Link:` header, then POSTs to it, so linking to a hostile site from any post was enough to get a blind POST to an arbitrary internal address. The existing guard is now `CMS\SafeHttp` and all three callers go through it: DNS pinned via `CURLOPT_RESOLVE` so the address checked is the address connected to, redirects followed manually with every hop revalidated, and the protocol allowlist fixed to HTTP and HTTPS.
- **The login form accepted a cross-site POST with no CSRF token at all.** `hash_equals('', '')` is `true`, and the login POST is verified before a session token exists, so a request carrying no cookie and an empty `csrf_token` compared empty against empty and passed. Both sides are now rejected when empty.
- **The IndieAuth consent screen validated the client on display but not on submit.** The GET path did the full job — scheme allowlist, fragment rejection, and a same-origin-or-registered check on `redirect_uri` against the client's published metadata. The POST path that actually mints the authorization code trusted its own hidden form fields, so a forged submission could carry any `redirect_uri` and have a valid code delivered to it. Both branches now run the same validation before anything is issued, and `client_name` is re-derived from discovery rather than read back from the form.
- **Anyone who knew the admin username could lock the account out from every address at once.** Failed logins recorded a per-user counter as well as a per-IP one, and the login gate honoured both, so five requests from anywhere denied the owner access from everywhere. The per-user counter is still recorded for the activity log but no longer gates login; IP lockout plus two-factor is the control.
- **Four authentication surfaces shared one rate-limit bucket** keyed only on IP — `/admin/`, Micropub, the internal API, and XML-RPC. A Micropub client looping on a stale token locked the owner out of the admin, and vice versa. `login_attempts` now carries a `scope` column (**schema v24**) and each surface counts independently. Existing rows migrate to `admin`; the two string-prefix schemes previously used for the same purpose are folded into the column so there is one mechanism.
- **An anonymous caller could make the server issue an HTTP GET to any public URL** by hitting the IndieAuth endpoint, which performed client discovery above the login gate. The fetch moved below it.
- **Micropub resolved post URLs by their last path segment alone**, ignoring scheme and host, so a URL on somebody else's domain that happened to end in a local slug resolved to the local post — for `q=source`, `action=update` and `action=delete` alike. Absolute URLs must now match the configured site origin.
- **The project root is web-servable, and only some of it was denied.** `composer.json`, `composer.lock`, `VERSION`, the `Dockerfile`, `docker-compose.yml`, `nginx.conf.example`, every `.md` file, the committed 3.2 MB composer PHAR, and — where present on the server — the production nginx config itself were all reachable. Everything under `admin/partials/` was directly executable too, running handler fragments with no bootstrap and so no authentication check; they fatal rather than doing anything useful, but they should not be reachable. Deny rules for both are in `nginx.conf.example`. **These need applying to the live server config manually.**
- `LIBXML_NONET` on the WXR import parser, matching the XML-RPC parser. `display_errors` is now switched off centrally rather than in three files, so a fatal in an admin page or a public endpoint no longer prints filesystem paths.
- Admin sessions now expire server-side against `admin.session_lifetime` on a sliding idle timeout. Previously the setting was only a cookie hint, which the client controls.
- The composer PHAR is no longer committed. The `.gitignore` entries meant to exclude it carried trailing `#` comments, which gitignore does not support, so they were literal patterns matching nothing.

### Added

- **A test suite** — PHPUnit, 140 tests, `php composer test`. It covers the places where a regression is silent and expensive: the slug-to-path chain end to end, `SafeHttp`'s address classification across loopback, RFC1918, link-local, multicast and IPv6 ULA, the IndieAuth PKCE and code-redemption guards, XML-RPC value round-tripping, WXR export escaping, and the CSRF comparison. Each test was validated by reintroducing the bug it covers and confirming it fails.
- `CMS\SafeHttp` — the single boundary for outbound HTTP to a URL the CMS did not choose.
- A **Security invariants** section in `CLAUDE.md` recording the five rules above that have each been a real bug here, and an explicit note on the accepted risk of allowing raw HTML in post bodies.

### Changed

- **`admin/xmlrpc.php` split from 1731 lines to 81.** The helpers and all 38 method handlers moved into `src/XmlRpcServer.php`, grouped by API family, with the `global $db, $auth, $config` usage replaced by constructor injection; what remains is a front controller that reads the body, parses, dispatches and emits. Verified against a recorded baseline of 42 XML-RPC calls captured before the move and byte-identical after — which caught one regression that no test would have, a file-scope constant becoming a class constant while its reference stayed unqualified, silently emptying `wp.getPostFormats`.
- Slug resolution consolidated on `Post::resolveUniqueSlug()`; `Page` gained the equivalent, and the two places that reimplemented it now call it.
- The "first of `file[]`" upload normalisation, duplicated between the Micropub and media endpoints, moved to `MicropubAuth::firstUploadedFile()`.

### Fixed

- **A post whose rendered HTML contained the literal `]]>` corrupted the WXR export.** Content was wrapped in CDATA without escaping the one sequence that terminates it, so a post about CDATA — or any code block containing it — ended its own section early and spilled markup into the document. Neighbouring fields had the inverse bug: titles and excerpts were HTML-escaped *inside* CDATA, so an `&` in a title came back as `&amp;` on reimport. One `Helpers::cdata()` helper now handles all of it.
- **A Micropub draft with no publication date was handed a URL its own endpoint could not resolve.** With `published_at` null there was no permalink to return, so the `Location` header carried the admin edit URL instead. Clients store that as the post's identity and send it back, and resolution takes the last path segment — `post-edit.php`, which is nobody's slug — so every later update or delete of that draft failed with a 404. A dateless post now reports its slug path, which resolves; publishing it later still returns the real permalink.
- **Unpublishing or deleting a post orphaned its OG image.** The removal path unlinked `index.html` but not the `og.png` generated beside it, and because the directory prune only fires on an empty directory, the directory survived too. The same leftover existed in the Micropub rename cleanup, which reached for raw `unlink`/`rmdir` and so also bypassed the new containment check; both now go through one guarded helper.
- `Database`'s settings cache was `static`, so it was shared across every instance in a process, and it cached misses — meaning a setting written through one instance was invisible to another that had already read it as absent. Harmless under PHP-FPM, wrong for the CLI builder.
- `Helpers::readingTime()` counted words with `str_word_count()`, which miscounts non-ASCII text.
- **The search form flashed unstyled at the foot of every page.** Its overlay markup ships on every document but the rules hiding it sat below the critical-CSS marker, so they arrived with the deferred stylesheet rather than the inlined head block. The search results page moved across too — that form is above the fold and autofocuses, so the reflow shifted the control the cursor was already in. 135 bytes gzipped.
- **The footer social icons rendered enormous before the stylesheet landed.** Same cause, and the inline SVGs carry a `viewBox` but no dimensions, so until the CSS arrived they drew at their intrinsic 300×150 — a giant Mastodon icon on every search submit. The block moved above the marker and the icons now carry explicit dimensions, so they cannot balloon even with no CSS at all.
- `color-scheme` is now declared, so the browser paints its own furniture to match: Chrome was drawing a light scrollbar under every dark code block. Syntax-highlighted blocks stay dark in light mode, so they declare it themselves.
- The header inner width sat at 750px while the content column below it was 632px, so the header ran wider than everything else on the page.
- Body leading set to 1.6667, which at the 18px root lands on a round 30px instead of 28.8.

---

## [1.12.2] — 2026-07-26

### Fixed

- **Photo posts now syndicate with their picture.** A photo post published to Mastodon or Bluesky arrived as a caption and a link with no image attached: the syndicators only ever sent text, so the one thing the post was about was the one thing that didn't travel. Both now attach the post's images, with alt text, up to the four each network allows. Pictures come from the `u-photo` rows a Micropub client attaches, falling back to the images in the body — Markdown or `<img>` — which is where a photo post written in the admin or in MarsEdit keeps them. Only files in the site's own media directory are attachable, so a body pointing at somebody else's server syndicates as text rather than turning a publish into an outbound fetch.
  - Bluesky caps an image blob at slightly under a megabyte, which most photos off a phone exceed, so an oversize image is re-encoded and progressively scaled down until it fits rather than being dropped. Transparency is flattened onto white, since the re-encode is JPEG. Mastodon takes the file as stored unless it is over the instance's own cap, which the media library here comfortably exceeds.
  - Uploads that Mastodon reports as still processing are now waited on before the status is posted, instead of being attached to a status the instance would reject.
  - A photo post with no caption used to be skipped as having nothing to say. It now syndicates on the strength of the picture alone — the check only skips a post with neither words nor images, which still covers a bare like or repost.

---

## [1.12.1] — 2026-07-26

### Security

- **`spomky-labs/otphp` upgraded from 11.4.2 to 11.5.0**, clearing two advisories against the TOTP library behind two-factor authentication: an uncaught `DivisionByZeroError` from an unbounded `digits` parameter (high), and a mass-assignment in `Factory::loadFromProvisioningUri` (medium). Neither was reachable here — both are entered by parsing a hostile provisioning URI, and this CMS only ever *generates* one for the enrolment QR code, building every TOTP object from a secret it generated itself. Existing enrolments are unaffected: secrets are stored as-is and still verify.

---

## [1.12.0] — 2026-07-26

### Added

- **`php bin/build.php --css`** (alias `--styles`) — rebuild the stylesheets without re-rendering the site. Editing `theme.css` previously meant a full rebuild, because the critical CSS subset is inlined into every page's `<head>` at render time and only a re-render could refresh it. The flag regenerates `theme.min.css` and `theme.critical.css`, then patches the inlined `<style>` block directly in the generated HTML — but only when the critical subset actually changed, so an edit below the marker touches no pages at all. It locates the block by the preload link that always follows it, leaving the separate Custom CSS `<style>` tag alone. On a site of 849 pages this is a sub-second operation against roughly eighteen seconds for the full rebuild.
- **`post-types` in the Micropub `q=config` response** — a Micropub extension that lets clients populate a type picker instead of guessing what the endpoint accepts. Advertises the seven types the server stores end-to-end: `note`, `article`, `photo`, `reply`, `repost`, `like`, and `bookmark`. Video, audio, RSVP, and check-in are deliberately left out, since those properties are currently dropped on create.
- **The Gallery and Link post formats over XML-RPC**, so MarsEdit can produce every kind of post the site can hold. Neither is a new `post_kind`; both map onto what was already there, which keeps a post built in MarsEdit identical to the same post built over Micropub.
  - **Gallery** is the `photo` kind carrying more than one picture. Pictures attached as `u-photo` rows and images written inline in the body both count, so a gallery reads as a gallery whichever client built it — MarsEdit embeds its uploads in the body rather than attaching them. A photo post travels as `gallery` when it holds two or more, `image` when it holds one.
  - **Link** is a post carrying a `bookmark-of` context, so a bookmark made in MarsEdit and one made over Micropub are the same object. Since no MetaWeblog or WordPress struct carries a URL field, the target is parsed from the first `http(s)` link in the body — HTML anchor, Markdown link, autolink, or bare URL — which is how WordPress derives it too. Switching a post off the Link format drops the bookmark; reply, like, and repost contexts are never touched, having no WordPress format to be edited through.
- **A gallery layout on post permalinks** — a post with two or more attached photos now pairs them into two columns instead of stacking them full width, collapsing to one column under 600px. The pictures are not cropped, unlike the card gallery: a card is a teaser and can crop to a tidy grid, but a reader who opened the post came to look at the pictures.

### Changed

- **Search opens over the page instead of navigating to it** — the header magnifier used to be a link that discarded whatever you were reading in exchange for an empty page holding a text field. It now opens an overlay: the page blurs behind a single field in the upper third, Enter takes you to `/search/?q=…` as before, and Esc returns you to exactly where you were. The field is set in Atkinson Hyperlegible Next, the site's reading face, so the query looks like the prose it searches. The results page is unchanged and keeps its own form for refining a search. Nothing here depends on JavaScript to reach results — the overlay is a plain `GET` form, and with scripting off the magnifier is still a link to `/search/`.

- **Less CSS inlined into every page** — the critical marker sat near the end of `theme.css`, making the inlined block 81% of the whole stylesheet. 490 lines that render below the fold, behind an interaction, or only on one page type — the search overlay and results page, syntax highlighting, notices, button links, pagination, footnotes, the syndication footer, post navigation, the site footer, and the 404 page — now sit after the marker and arrive with the linked stylesheet instead. The Responsive block deliberately stays critical: it is entirely above-the-fold, and media queries have to follow the rules they override. Sections keep their relative order, so no rule changed which one wins; the inlined block fell 35%, from 25,392 to 16,561 bytes.

### Fixed

- **Critical CSS never actually reached the page** — `base.php` has long had a branch to inline the above-the-fold styles and preload the rest, but every template that renders it passed an explicit `compact()` list that omitted `criticalCss`. The branch could therefore never fire: `theme.critical.css` was generated on every build and never used, and each page shipped a plain blocking stylesheet link. All six templates now forward it.
- **`composer.lock` was out of date with `composer.json`** — because `composer.json` carries a `version` field, every release bump changes its content hash and invalidates the lock, which `composer validate` reported as an error. The lock is regenerated here; no dependency versions changed.
- **XML-RPC now speaks WordPress's post-format vocabulary** — the `photo` post kind added in 1.11.0 was emitted to clients as `post_format: "photo"`, which is not a WordPress format, and `wp.getPostFormats` advertised only `standard` and `aside`. Photo posts were therefore invisible in MarsEdit's format picker and unidentifiable in its post list. The kind is now translated at the XML-RPC boundary, `wp.getPostFormats` advertises the full set, and `status` is accepted as an alias for `aside`. Storage is unchanged — the internal name is still `photo`.
- **Editing a post over XML-RPC no longer resets its kind** — the post format was applied unconditionally from the incoming struct, so any client that edited a post without restating its format silently demoted an aside or photo post to standard. An absent format now leaves the existing kind alone, matching Micropub update, which likewise never re-derives it.

---

## [1.11.0] — 2026-07-25

### Added

- **Full W3C Micropub compliance and a self-hosted IndieAuth server** — `indieauth.php` (authorization endpoint), `token.php` (token endpoint), and `indieauth-metadata.php` (metadata document) replace the dependency on an external IndieAuth provider. PKCE is supported, and PKCE-less authorization requests from legacy clients are still accepted. The Micropub endpoint advertises `q=config`, `q=source`, `q=syndicate-to`, and `q=category`.
- **Micropub context post kinds** — `in-reply-to`, `like-of`, `repost-of`, and `bookmark-of` are stored per post and rendered as a context line on cards and permalinks. `published` is updatable.
- **A `photo` post kind** — `post_kind` now accepts `photo` alongside `standard` and `aside`. No migration is needed; the column has no CHECK constraint, so the valid set was only ever enforced in PHP. Micropub assigns it automatically when an entry arrives with photos and no `name` (a titled post keeps its photos as illustration and stays `standard`), XML-RPC maps it from the WordPress `image` post format, and the admin editor offers it as a third option. Photo posts are notes: no `<h1>`, no byline, no reading time, and they syndicate to Mastodon and Bluesky as native notes with no link back. `Micropub update` does not re-derive the kind — adding a photo to an existing post leaves it alone, so a post can't silently change shape under an edit. The search index stores a photo post's excerpt as its body text, since its content strips to nothing and it would otherwise be unfindable.
- **A representative `h-card` on the home page** — the site previously had no h-card anywhere, so IndieAuth clients, webmention senders, and mf2 parsers had no author to discover for any entry on the page. A text-only introduction now sits above the feed on page 1, with `u-url` and `u-uid` both resolving to the home page (what makes an h-card *representative* rather than incidental) plus `rel="me author"`. Driven by a new **Home page intro** setting, falling back to the author bio; it renders nothing without an author name. The `/now` link appears only when a page with that slug exists.
- **`h-feed` on the home page and taxonomy archives**, each carrying a `p-name`.
- **A focus ring and a `prefers-reduced-motion` block in the public theme** — neither existed, so keyboard focus was invisible and `scroll-behavior: smooth` was ungated.
- **A `rel="me"` link for Bridgy Fed verification.**
- **Post cards are fully clickable**, and the prev/next post navigation shows the date and time of the target post.
- **A Micropub publisher app page**, describing the client used to post to this site.

### Changed

- **The three post kinds are now visually distinct in post lists** — asides, photo posts, and long-form posts previously rendered through a pixel-identical card, differing only in whether a title happened to be present. Asides and long-form posts stay one card family, told apart by fill, padding, and structure rather than colour: asides get a recessed tint and tighter gutters, long-form posts a larger title in the reading face plus a footer rule carrying the date and reading time. Photo posts drop the card entirely — no border, no fill — so the picture sits directly on the page and breaks the feed's card rhythm. Palette is unchanged.
- **A photo post's picture always leads, whichever way it was authored** — the image can come from attached `u-photo` rows (rendered as a gallery) or be written inline in the post body, and both produce the same reading order. Inline images on a photo post pick up the gallery's full width, radius, and 520px ceiling.
- **A photo post splits the picture from its words** — the content field holds only the image or gallery; the excerpt holds the caption. The home page card shows the picture and the date and nothing else, so a run of photo posts reads as a stream of images. The caption appears on the permalink beneath the picture (inside `e-content`, marked `p-summary`) and in the RSS, Atom, and JSON feeds, so subscribers get the same thing a visitor does.
- **Photo posts syndicate their excerpt** — POSSE builds a note's text from the plaintext of its content, and `Post::plaintextFromMarkdown()` strips images, so a photo post would have syndicated an empty status to Mastodon and Bluesky. `Post::noteText()` now supplies the excerpt for photo posts and the body for asides, and syndication is skipped outright when a note resolves to no text rather than publishing a blank. The photo itself is still not uploaded — neither integration supports media yet.
- **List card markup lives in one place** — `templates/partials/post-card.php` replaces the copy in `index.php` and `taxonomy.php`. `search.json` now carries `kind` instead of `is_aside` so the search page branches the same three ways the server does.

- **Every titleless Micropub post is now an aside** — previously a post became an aside only when it had both an empty `name` *and* a context property (`in-reply-to` / `like-of` / `repost-of` / `bookmark-of`). A plain titleless note fell through to a fallback that invented a title from the first 80 characters of the body — or literally `'Untitled'` — and published it as a standard post with an `<h1>`. In Micropub the absence of `name` *is* the note/article distinction, so the context requirement is gone and the title fallback is deleted.
- **Aside slugs derive from the post body instead of the post id** — asides now get readable URLs like `/2026/07/22/this-is-a-new-post/` rather than `/2026/07/22/234/`, built from the first five words of the body (capped at 60 characters, trimmed to a word boundary). `mp-slug` still wins when supplied. An aside with nothing to slug from — a bare `like-of` or a photo-only note — still falls back to the autoincrement id. Existing asides keep their numeric slugs; there is no retroactive migration, since re-slugging would break every already-syndicated URL. Digit-only slugs stay reserved so a new post can't land on a legacy aside's URL.
- **The aside slug is now editable in the admin post editor** — the slug field was `readonly` for asides and any non-numeric value was silently discarded on save. It now behaves like a standard post's: type one, or leave it blank to derive from the note body.

- **Theme refinements throughout** — content and header widths, body padding and line height, border radii, dark-mode link colour, and header/footer treatment (backgrounds matched to the page body, border rules and the sticky header removed) were all adjusted over the course of this release.

### Fixed

- **Saving an aside no longer destroys a non-numeric slug** — `admin/post-edit.php` and both XML-RPC struct handlers reset any aside slug that wasn't digit-only back to empty, which under the new slugs would have wiped a live URL the first time a note was opened in the editor or synced from MarsEdit.
- **IndieAuth authorization codes no longer expire instantly under a non-UTC PHP timezone.**
- **A `client_id` page title is no longer misparsed by IndieAuth servers.**
- **An access token sent in both the header and the request body is strictly rejected again**, per spec, after a period of tolerating the duplicate.
- **Generating or revoking a Micropub token no longer times out.**
- **Saving settings runs its site rebuild in the background** instead of blocking the response.
- **Orphaned `og.png` files in legacy flat post directories are cleaned up.**
- **Category and tag pills show on aside post pages.**
- **Feeds report the real version in their generator tag** — `bin/build.php` never defined `CMS_VERSION`, unlike every other entry point, so the static build fell through to the `'1.0.0'` default and every published feed advertised that regardless of the actual release.

### Internal

- Shortcode rendering is extracted into `ShortcodeRenderer`.
- Nginx gains gzip, `open_file_cache`, and a 7-day cache for theme and admin assets.
- Slug derivation and uniqueness resolution are centralized as `Post::slugFromContent()` and `Post::resolveUniqueSlug()`, replacing four near-identical implementations across `micropub.php`, `admin/post-edit.php`, `admin/xmlrpc.php`, and the WXR importer. Because a content-derived slug is known before insert, the two-phase "save, read the autoincrement id, save again" dance is gone from every path except the id fallback — including the importer's `__import_` random-placeholder workaround for `slug`'s `UNIQUE NOT NULL` constraint.

---

## [1.10.0] — 2026-05-11

### Added

- **Micropub `q=source` query** — `GET /micropub.php?q=source&url=<post URL>` returns the post as an h-entry source object (`{type:["h-entry"], properties:{…}}`), enabling round-trip editing in Micropub clients that load existing posts into their editor. Supports optional `properties[]=name&properties[]=content&…` filtering, in which case the response omits the `type` wrapper and returns only `{properties:{…}}` as the spec prescribes. Returned properties: `name`, `content`, `summary`, `mp-slug`, `post-status`, `published` (ISO 8601 in the site's timezone), `category` (flat list of category + tag names), and `url` for published posts.
- **Micropub `summary` property** — clients can now send `summary` on create and update; the value is stored as the post's `excerpt` so Mastodon/Bluesky syndication and feeds use it instead of auto-deriving via `effectiveExcerpt()`. Update supports `replace`, `add` (treated as replace since the field is single-valued), and `delete` (clears the excerpt). Also surfaced in `q=source` responses.

---

## [1.9.1] — 2026-05-11

### Fixed

- **Full site rebuild no longer times out** — the dashboard's **Rebuild entire site** button used to hold the FastCGI request open for the entire rebuild, which on larger sites exceeded the default `fastcgi_read_timeout` (60s) and surfaced as an nginx 504. The handler now flashes "Rebuild started", sends the redirect, and calls `ignore_user_abort(true); set_time_limit(0); session_write_close(); fastcgi_finish_request();` before invoking `Builder::buildAll()`, so nginx returns the response instantly while the build continues in the background. Completion is recorded in the activity log as before. The long-running regex location in both nginx configs now also matches `dashboard.php` with `fastcgi_read_timeout 3600s` as a safety net for SAPIs without `fastcgi_finish_request()`.

---

## [1.9.0] — 2026-05-11

### Changed

- **Admin nav consolidation** — left sidebar dropped from 14 items to 9. Three data-movement pages (`import`, `import-media`, `export`) now live as tabs under a new **Tools** entry at `/admin/tools.php`. Four admin/configuration pages (`settings`, `micropub`, `account`, `login-log`) are unified as tabs under **Settings** at `/admin/settings.php` (General / Micropub / Account / Logs). Categories, Tags, Analytics, and Dashboard remain separate.
- **Tabbed page pattern** — new `.page-tabs` style and `partials/page-tabs.php` partial provide an underlined, top-of-page tab strip distinct from the existing `.filter-tabs` used inside listing toolbars. Tabs use `?tab=<slug>` for deep-linking, bookmarks, and back-button support; the active sidebar entry highlights for any of its consolidated routes via a new `match` array in `nav.php`. Each tab partial splits into a `.handler.php` (POST handling + GET-side data prep that may exit early) and a `.view.php` (HTML body) so long-running POSTs like WXR import still send `header()` before any output.

### Deprecated

- **Legacy admin URLs** — the six absorbed paths (`/admin/import.php`, `/admin/import-media.php`, `/admin/export.php`, `/admin/micropub.php`, `/admin/account.php`, `/admin/login-log.php`) are replaced by three-line `Location` 301 redirect stubs that forward to the right tab on the new host. Existing bookmarks keep working.

---

## [1.8.1] — 2026-05-11

### Changed

- **Admin post listing** — aside posts now show a violet `Aside` badge before the title so post kind is visible at a glance; standard posts stay unbadged. Posts with an empty title (typical for asides published from MarsEdit or imported from Micro.blog) render the first ~80 characters of stripped content in italic muted text where the title would go, instead of an empty link.

---

## [1.8.0] — 2026-05-10

### Added

- **WordPress XML import** — new `/admin/import.php` accepts a WordPress eXtended RSS (WXR) file and inserts each `<item>` as a post. Built for migrating from Micro.blog (titleless short-form notes) but works with any WXR export. Per-import dropdown selects how items become posts: **Auto** (aside if `<title>` is empty, else standard), **All asides**, or **All standard**. Items with `<wp:status>` of `publish` map to `published`; `draft`/`future`/`pending`/`private` map to `draft`; `trash` is skipped. Non-`post` types (pages, attachments) are skipped. Categories and tags from `<category>` elements are auto-created (matched on `nicename` slug) and attached. Imported posts always set `mastodon_skip = 1` and `bluesky_skip = 1` so syndication never fires for backlog. Re-uploads are safe — items are deduped by `<guid>` against the new `posts.import_guid` column. The whole import runs in one SQLite transaction; site rebuild deferred to a single pass at the end. Schema bumped to v18.
- **Media re-hosting** — new `/admin/import-media.php` scans every post for external `<img>` URLs, downloads each into `content/media/`, and rewrites the post HTML to point at local `/media/` paths. Designed for the Micro.blog migration (`https://*.micro.blog/uploads/...` images keep loading even if the source goes away) but works on any externally-hosted images. Idempotent — re-runs only fetch what's missing, deduped via the new `media.source_url` column. WXR import gains a "Download remote images locally" checkbox that runs the same fetch/rewrite per imported post inline. cURL streams to a temp file (PHP RAM stays flat regardless of image size), MIME is validated via `finfo` against the existing media allowlist, and JPEG/PNG downloads get a WebP companion. Failures are logged and the original URL is left in place; re-running retries only those. Schema bumped to v19.
- **Long-running import nginx location** — `nginx.conf.example` adds a regex location for `/admin/(import|import-media).php` with `fastcgi_read_timeout` / `fastcgi_send_timeout` of 3600s, so a large media re-host run isn't cut off by the default 60s proxy timeout. Repeats the existing admin CSP and security headers (nginx does not inherit `add_header` into sibling locations).

---

## [1.7.0] — 2026-05-10

### Added

- **Aside notes** — new `post_kind` column (`'standard'` or `'aside'`) lets MarsEdit and other clients publish WordPress-style titleless notes. List views render the full Markdown body inside the existing `.post-card` frame; single-aside pages drop the title, byline, reading time, and term pills, keep the date and syndication links, and emit a proper IndieWeb h-entry without `p-name`. Slug stores the autoincrement id so URLs stay `/YYYY/MM/DD/{id}/`. Atom emits an empty `<title/>`; RSS and JSON Feed omit the title element entirely. OG image generation is skipped (nothing to render). Schema bumped to v17.
- **POSSE for asides** — asides syndicate to Mastodon and Bluesky as native-looking notes: full plaintext content, no title, no link back to the site. `buildText` joins any non-empty subset of {title, excerpt, url} so omitted parts don't leave stray newlines, and Bluesky skips facet construction when the URL is empty. The post editor gains a live counter under aside content showing Bluesky grapheme and Mastodon character counts, with a truncation warning when either limit is exceeded.
- **Wayback Machine 404 fallback** — the 404 page queries the Wayback availability API for the requested URL and reveals a link to the closest archived snapshot when one exists.
- **Byline spec in feeds** — new RSS 2.0 feed at `/feed.rss` with [Byline](https://bylinespec.org/1.0) elements at channel and item level; the same elements are injected into the existing Atom feed. Byline-aware readers can now render author name, bio, avatar, and verified Mastodon/Bluesky/GitHub links from any subscription. Adds optional `author_bio` and `author_avatar_url` settings; mirrors RSS to per-term taxonomy archives; updates nginx and HTML `<head>` for content-type and discovery.
- **Mondrian-style gallery** — the `[gallery ids="..."]` shortcode now emits curated CSS Grid templates per image count (1–7), with images cropped to fit cells via `object-fit: cover`. Galleries of 8+ images are chunked into sibling blocks (e.g. 11 → 6+5) that visually merge into one continuous tile field. The JS masonry layout is removed; the existing lightbox is unchanged.
- **Callout styles** — three callout classes (blue notice, yellow information, red warning) using `color-mix` to derive a soft tinted background from each border colour.
- **`.button-link` class** — style links as primary-action buttons matching the search form's blue fill, white text, and darken-on-hover behaviour.
- **Footer feed link** — RSS feed link in the site footer, styled to match the social icons.

### Changed

- **Theme** — theme-aware post-card hover border; rounded corners on webmention reply cards and post cards; gallery gaps 4px → 6px; image figure borders removed; tighter borders and margins on callouts and image figures; reduced mobile top margin on site main; tightened content spacing throughout.

### Fixed

- **Webmention cache** — render cached webmentions without a redundant `JSON.parse` that could double-decode already-parsed payloads.
- **Mobile nav** — submenu no longer blocks clicks on content below the header.
- **404 Wayback link** — hidden via inline style so the `.btn` class can't override its default state.

---

## [1.6.0] — 2026-05-04

### Added

- **Sub-pages in navigation** — pages can now be associated with a single top-level parent page via a new "Parent page" select in the page editor. On desktop, sub-pages appear in a CSS-only dropdown (`:hover` / `:focus-within`) below their parent in the header nav; on mobile, they appear indented below the parent inside the existing hamburger menu. URLs stay flat (`/{slug}/`) — `parent_id` only affects nav grouping, so reparenting never breaks links. One level of nesting only; pages with sub-pages cannot themselves become sub-pages. Deleting a parent that still has sub-pages is blocked. The pages list gains a "Parent" column. Schema bumped to v16 (adds `parent_id INTEGER` + index on `pages`).

---

## [1.5.3] — 2026-05-03

### Changed

- **Theme** — taxonomy archives (tag and category pages) now also render post tiles in the same single-column, post-width layout as the home and search pages. No template still uses the wide two-column post-list grid.

---

## [1.5.2] — 2026-05-03

### Changed

- **Theme** — home and search pages now render post tiles in a single column matching the post content width, instead of a wider two-column grid. Taxonomy archives keep the two-column wide layout. Container widths fine-tuned: `--max-content` 750px → 740px, `--max-wide` 900px → 820px.

---

## [1.5.1] — 2026-04-28

### Added

- **Micropub media endpoint** — multipart POSTs with a `file` field (and no h-entry / no action) are now treated as media-endpoint uploads. The file is stored via `Media::upload` and the response is `201 Created` with a `Location` header pointing at the stored URL, letting Micropub clients upload images independently of post creation and reference the returned URL in a subsequent JSON h-entry.

---

## [1.5.0] — 2026-04-28

### Added

- **Micropub update + delete actions** — `micropub.php` now dispatches on the spec's `action` field in addition to create. `action=delete` (form-encoded or JSON) accepts a post URL, removes the post, deletes its rendered output, and rebuilds neighbors and shared resources. `action=update` (JSON only) supports `replace`, `add`, and `delete` operations on `name`, `content`, `mp-slug`, `category`, and `post-status`; `published` is intentionally frozen on existing posts. Slug changes also clean up the stale rendered file under the old date-path. Both actions reuse the bearer-token auth and rate-limit flow already used for create.
- **Post URL → Post resolution** — new `mp_resolve_post_by_url()` parses an incoming post URL and looks the post up by its final path segment via `Post::findBySlug()`. Slugs are unique across posts so the date portion of the URL is informational only.

### Changed

- **Theme** — content column narrowed from 830px to 750px (`--max-content`). Site footer social icons shrunk from 1rem to 0.9rem. Removed extra spacing between adjacent prose list items.

---

## [1.4.0] — 2026-04-27

### Added

- **Micropub endpoint** — new public `/micropub.php` accepts new posts from any [W3C Micropub](https://www.w3.org/TR/micropub/) client (iA Writer, Quill, MarsEdit-via-Micropub, Drafts, etc.). Supports `application/x-www-form-urlencoded`, `application/json`, and `multipart/form-data` (with inline `photo` uploads routed through the existing `Media::upload()` validator). Maps Micropub `category[]` values to existing CMS categories by slug match, falling back to creating tags. Honors `published`, `post-status`, and `mp-slug`. Reuses the same publish flow as the admin UI — static page is built, neighbors and shared resources are rebuilt, and Mastodon/Bluesky syndication runs on first publish.
- **Micropub admin page** — new `/admin/micropub.php` (with sidebar nav link) generates, replaces, or revokes the bearer token; token operations trigger a full static rebuild so the discovery `<link rel="micropub">` propagates immediately. Includes iA Writer setup instructions and an explicit warning that the **site root URL** (not the endpoint URL) is what the client must be configured with.
- **Micropub discovery tag** — `templates/base.php` emits `<link rel="micropub" href="…">` in the `<head>` of every public page when a token is configured, so Micropub clients can auto-discover the endpoint from the site root.
- **Nginx `location = /micropub.php`** block in both `docker/nginx.conf` and `nginx.conf.example`: limited to `GET POST`, with `HTTP_AUTHORIZATION` explicitly forwarded to PHP-FPM (the default `fastcgi_params` does not pass it).

### Auth

- Single long-lived bearer token stored in `settings.micropub_token` (32 random bytes, base64url). Compared with `hash_equals()`. Failed-auth attempts share the existing `login_attempts` table so they're subject to the same per-IP rate limit and lockout window as the admin login.

---

## [1.3.2] — 2026-04-26

### Fixed

- **CSS minifier preserves `calc()` operator spacing** — `Builder::minifyCss()` was stripping the spaces around `+` (and would have corrupted `~`) inside `calc()`, `clamp()`, `min()`, and `max()` because `+~` are also selector combinators in the structural-character regex. These functions are now tokenised to `\0CSSFN<n>\0` placeholders before whitespace collapse and restored at the end via `strtr`, so expressions like `calc(100% + 4rem)` survive minification intact

### Changed

- **Theme polish** in `theme.css`: content column widened to 830px (`--max-content`); pill-shaped tag/syndication/kudos chips (15px radius, slightly wider padding, tighter row gap); square corners on prose images, code blocks, blockquotes, post cards, embedded videos, and webmention replies; new wide-bleed treatment for in-prose images at ≥880px (extends `2rem` past the column on each side via `calc(100% + 4rem)`); blockquote inner text gets a subtle background-coloured `text-shadow` and `font-style: normal`; taxonomy archive header collapsed (smaller title, no bottom margin); footer inner width derived from `--max-content`; mobile `.site-main` top margin bumped to 2.5rem

---

## [1.3.1] — 2026-04-26

### Removed

- **Newsletter signups** — entire feature removed before any prod deploy: `subscribe.php`, `templates/partials/newsletter-form.php`, `admin/subscribers.php`, the Settings → Newsletter panel, the `.newsletter*` CSS, and the Nginx `subscribe` rate-limit zone + `/subscribe.php` location (in `docker/nginx.conf`, `nginx.conf.example`, and `jimmitchell.org.nginx.conf`). The schema v15 slot is retained as a no-op tombstone so `SCHEMA_VERSION` stays monotonic; existing dev DBs keep the orphan `newsletter_subscribers` table (delete `data/cms.db` to drop it cleanly). Direction change: if newsletter signup is wanted later, an embedded SaaS form (e.g. EmailOctopus) avoids the operational cost of running a transactional mail sender.

---

## [1.3.0] — 2026-04-23

### Added

- **Newsletter signups** — new public `/subscribe.php` endpoint and a signup form partial rendered at the bottom of each post via `templates/partials/newsletter-form.php`; stores addresses in a new `newsletter_subscribers` table (schema v15) with honeypot, per-IP hourly rate limit, and HMAC-hashed IPs (reusing the analytics salt); admin page at `/admin/subscribers.php` lists subscribers with filter tabs (all / active / unsubscribed), unsubscribe/resubscribe/delete actions, and a CSV export that prefixes `'` to any cell starting with `=`, `+`, `-`, `@`, `\t`, or `\r` to prevent spreadsheet formula injection
- **Newsletter toggle** — Settings → Newsletter checkbox (`newsletter_enabled`) controls whether the form is emitted during site rebuild; when off, the form is omitted from regenerated posts and `/subscribe.php` returns 404; existing subscriber records are always preserved so the list can be paused and resumed without loss
- **Nginx hardening for `/subscribe.php`** — POST-only, dedicated rate-limit zone (`subscribe`, 1 r/m with burst 5), 4 KB request-body cap, `X-Content-Type-Options: nosniff`, and `Cache-Control: no-store`; mirrored in both `docker/nginx.conf` and `nginx.conf.example`

### Rollback

- **Pre-feature commit:** `dfa3b2647955a992810b5d376a80f58dfc14fa84` — checkout this commit to abandon the newsletter feature and return the tree to the state before it was added

---

## [1.2.23] — 2026-04-20

### Added

- **Draft preview** — a **Preview** button in the post editor sidebar opens any saved draft (or published post) rendered through the full public theme in a new tab; no publishing, no static file written to disk; the preview endpoint (`admin/post-preview.php`) is auth-gated and tagged `X-Robots-Tag: noindex, nofollow`
- **Email reply pill** — a new **Email Reply** panel in Settings accepts an optional reply-to address; when set, an **Email** pill appears at the bottom of each post with a `mailto:` link pre-filled with `Re: [post title]` as the subject
- **Post footer pill order** — reordered to Mastodon → Bluesky → Email → Kudo button

---

## [1.2.22] — 2026-04-19

### Added

- **Custom favicon** — Settings → Site identity now has a "Favicon URL" field; upload a PNG (or any image) to the Media Library, paste its URL, and the site favicon updates on next rebuild; MIME type is inferred from the file extension; falls back to the default `/favicon.svg` when left blank

### Fixed

- **PNG upload crash** — `Media::generateWebp()` now checks `function_exists('imagewebp')` before attempting WebP conversion; previously, environments where GD is loaded but built without WebP support threw an uncaught fatal error that corrupted the JSON upload response
- **Deprecated `imagedestroy()` call** removed from `Media::generateWebp()`; GD images are freed automatically in PHP 8

---

## [1.2.21] — 2026-04-19

### Added

- **Autosave drafts** — the post editor now saves title, slug, content, and excerpt to `localStorage` with a 2 s debounce after any change; a fading "Draft saved locally" indicator appears in the Publish panel; on re-open a banner offers to restore or discard the stored draft (with age in minutes); the draft is cleared automatically on form submit
- **Page search** — `admin/pages.php` now has a title search form matching the existing posts search; `?q=` is preserved across status-tab links and the empty-state message distinguishes "no results" from "no pages"
- **Timezone label on publish date picker** — the "Publish date" label in the post editor now shows the configured site timezone (e.g. `America/New_York`) so the user knows what "now" means; hidden when no timezone is set

### Changed

- **Pagination partial** — the pagination block in `admin/posts.php` extracted to `admin/partials/pagination.php`; the partial is generic (`$_paginTotal`, `$_paginLabel`) so `admin/pages.php` can include it when needed

---

## [1.2.20] — 2026-04-18

### Added

- **Keyboard shortcuts in post editor** — `Ctrl/Cmd+S` saves (draft or update depending on post status); `Ctrl/Cmd+Shift+P` publishes; shortcuts work both when the Markdown editor has focus (registered via CodeMirror keymap) and when any other field is active (registered via `document` keydown)
- **Real-time slug uniqueness check** — the slug field in the post and page editors now shows an inline ✓ / ✗ indicator after a 350 ms debounce; resolved via a new session-authenticated `admin/slug-check.php` endpoint; correctly treats the current record's own slug as available when editing

---

## [1.2.19] — 2026-04-18

### Added

- **Tag autocomplete** — the tag input in the post editor is now a pill-style picker; typing filters existing tags in a dropdown (keyboard navigable with ↑↓/Enter/Escape); new tags not in the list are still created on Enter or comma; existing tags are injected server-side as `window._existingTags` and never fetched asynchronously

### Changed

- **Named query placeholders** — all `?` positional placeholders in `src/` and `admin/` standardised to `:name` style (`src/Post.php`, `src/Builder.php`, `admin/post-edit.php`, `admin/tags.php`, `admin/categories.php`, `admin/xmlrpc.php`); dynamic `IN (…)` batch queries retain `?` as PDO has no named equivalent for variadic lists

---

## [1.2.18] — 2026-04-17

### Changed

- **Typography — Inter** — replaced Figtree (sans-serif) and Crimson Pro (serif) with [Inter](https://rsms.me/inter/) as the sole typeface; Inter is self-hosted as a variable font (`Inter-Variable.woff2` / `Inter-Variable-Italic.woff2`, OFL license) covering weight 100–900; prose content switches from serif to sans-serif at `1.1rem`
- **OG image font** — `src/OgImage.php` updated to use `Inter-Regular.ttf` / `Inter-Bold.ttf` for server-side PNG generation; existing OG images regenerate automatically on next build

---

## [1.2.17] — 2026-04-16

### Security

- **Custom CSS XSS fix** — `</style>` escape in `templates/base.php` changed from case-sensitive `str_replace` to `str_ireplace`; previously a payload using uppercase `</STYLE>` bypassed the filter and could break out of the style block on every public page

---

## [1.2.16] — 2026-04-16

### Security

- **API CORS restricted** — `Access-Control-Allow-Origin: *` replaced with an origin-matched header derived from the configured `site_url`; falls back to `*` only when `site_url` is unset (initial setup); `Vary: Origin` added alongside; native app clients (iOS, Xcode simulator) are unaffected as they do not send `Origin` headers
- **CSP `img-src` broadened** — changed from `https://avatars.webmention.io` to `https:` across all Nginx configs so external images embedded in post content (Markdown or raw HTML) are not silently blocked by the policy
- **Nginx `/fonts/` location hardened** — added explicit CSP (`default-src 'none'; font-src 'self'`) and security headers to the `/fonts/` location in `docker/nginx.conf`, syncing it with `nginx.conf.example`

---

## [1.2.12] — 2026-04-14

### Fixed

- **Post date slug** — posts published in the late evening (in negative-UTC-offset timezones) no longer get a slug one day ahead; `datePath()` now converts the stored UTC timestamp to the configured site timezone before extracting the `YYYY/MM/DD` path segment

---

## [1.2.11] — 2026-04-12

### Fixed

- **Code copy button** — button now turns green immediately on click and stays green (with white checkmark) regardless of mouse position until the 2-second reset; previously the green state was only visible after mousing away from the button

---

## [1.2.10] — 2026-04-12

### Added

- **WordPress XML export** — new Admin → Export page downloads all posts (published, and optionally drafts/scheduled) as a WXR 1.2 file; includes categories, tags, and post content rendered to HTML; importable into any WordPress site via Tools → Import

---

## [1.2.4] — 2026-03-30

### Changed

- **Analytics** — 404 errors now sorted by most recent first; default date range changed from 30 to 7 days; "Top pages" and "Device types" panels stack vertically on mobile; "Last seen" column is right-aligned

---

## [1.2.3] — 2026-03-29

### Changed

- **Code simplification** — migration loop, settings helpers, query patterns, slug generation, syndication logic, and build calls consolidated for clarity and consistency
- **Standardised output escaping** — `dashboard.php` and `analytics.php` now use `Helpers::e()` consistently with the rest of the admin
- **page-edit delete handler** — moved before save block so delete action is reachable (was previously unreachable)

### Fixed

- **XSS** — `$post->status` and `$page->status` now escaped with `Helpers::e()` in badge output
- **Session cookie `secure` flag** — now also set when behind a TLS-terminating reverse proxy via `HTTP_X_FORWARDED_PROTO`
- **WebAuthn rpId** — derived from canonical `site_url` setting instead of attacker-controllable `HTTP_HOST` header
- **Migration seed SQL injection** — settings seed now uses a prepared statement instead of string interpolation
- **DNS rebinding (Mastodon SSRF)** — hostname resolved immediately before curl connects and pinned via `CURLOPT_RESOLVE`

---

## [1.2.2] — 2026-03-28

### Fixed

- **Analytics timezone** — daily chart grouping, chart axis labels, and 404 "last seen" timestamps now respect the timezone configured in Settings instead of always using UTC

---

## [1.2.1] — 2026-03-28

### Added

- **Built-in analytics beacon** — `track.php` at the web root accepts `navigator.sendBeacon` POST requests with `{url, referrer, is404}` JSON; no cookies or third-party services used
- **`page_views` database table** (schema v13) — stores url, referrer, device_type, is_404, ip_hash, and timestamp; auto-migrates on boot
- **IP privacy** — client IP addresses are stored as HMAC-SHA256 hashes using a server-side salt; raw IPs are never persisted
- **Rate limiting** — PHP-level limit of 30 requests/minute per IP in `track.php`; Nginx `limit_req_zone` at 2 r/s with burst 20 in `location = /track.php`
- **Analytics dashboard** (`admin/analytics.php`) — Chart.js graphs for views/day, top pages, device breakdown, and referrers; 404 error table; 7/30/90-day range selector; owner opt-out URL shown
- **Chart.js 4.4.7** vendored locally at `admin/assets/chart.min.js` — no external CDN dependency
- **Beacon JS in public templates** — `templates/base.php` now includes a small inline script that fires `sendBeacon` on page load; visit `/?ti=exclude` to set a localStorage opt-out flag, `/?ti=include` to re-enable
- **404 tracking** — `templates/404.php` sets an `analyticsIs404` flag so 404 hits are recorded separately in the dashboard
- **Automatic data pruning** — `admin/bootstrap.php` deletes `page_views` rows older than 90 days on ~1% of admin requests
- **Nginx config for beacon** — `docker/nginx.conf` and `nginx.conf.example` both include a `location = /track.php` block with `limit_req`, `limit_except POST`, `client_max_body_size 4k`, and security headers

---

## [1.1.1] — 2025-xx-xx

### Changed

- Updated `league/commonmark` to v2.8.2

---

## [1.1.0] — 2025-xx-xx

### Added

- **Passkey (WebAuthn) authentication** — admin login now supports passkeys as an alternative to password + TOTP; manage passkeys from Admin → Account

---

## [1.0.0] — Initial release

### Added

- Static-output CMS with PHP/SQLite admin panel
- Markdown editor (EasyMDE) with GitHub-flavored Markdown, footnotes, and server-side syntax highlighting
- Posts and pages with draft, published, and scheduled statuses
- Date-based post URLs (`/YYYY/MM/DD/{slug}/`)
- Categories and tags taxonomy with archive pages
- Media library with drag-and-drop uploads
- Image galleries with masonry layout and lightbox
- Atom feed and JSON Feed 1.1
- Open Graph image generation (GD + FreeType)
- JSON-LD structured data (BlogPosting schema.org)
- Mastodon and Bluesky auto-syndication
- Incoming webmentions via webmention.io (client-side display)
- Outgoing webmentions CLI script (`bin/send-webmentions.php`)
- WordPress-compatible XML-RPC API (MarsEdit support)
- REST API with HTTP Basic Auth
- Client-side full-text search
- TOTP two-factor authentication
- Activity log and login attempt history
- Google Analytics GA4 integration (optional)
- Tinylytics integration (optional)
- Dark/light mode with system-preference detection
- Custom CSS via Settings panel
- Collapsible admin sidebar
- Docker local development setup
- Production Nginx configuration example with CSP headers and TLS
