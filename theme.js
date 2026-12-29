/*
 * Public theme behaviour: code-copy buttons, lightbox, mobile nav, search
 * overlay and theme toggle.
 *
 * Extracted from templates/base.php, where it was inlined into every
 * generated page — ~11.5 KB repeated across 860+ files that the browser
 * could never cache. Served as a file it is fetched once per visitor.
 */
(function () {
    var COPY_ICON  = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></svg>';
    var CHECK_ICON = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>';

    // A list page writes "Dec 14" for a post from the year it was built in. One
    // not rebuilt since New Year would leave last year's dates reading as this
    // year's, so the year goes on here.
    var thisYear = String(new Date().getFullYear());
    document.querySelectorAll('.entry__date time[data-year]').forEach(function (time) {
        if (time.dataset.year !== thisYear && time.textContent.indexOf(time.dataset.year) === -1) {
            time.textContent += ', ' + time.dataset.year;
        }
    });

    document.querySelectorAll('.prose pre').forEach(function (pre) {
        // The copy button lives outside the scroll container so it stays fixed
        // at the top-right corner, which means the <pre> needs a positioned
        // wrapper. Fenced code arrives with one already (see
        // HighlightFencedCodeRenderer) — wrapping it here instead reflowed the
        // page as soon as this ran. Anything else — an indented block, a <pre>
        // written as raw HTML in a post body — still gets wrapped on the fly.
        var wrap = pre.parentNode;
        if (!wrap.classList.contains('code-block')) {
            wrap = document.createElement('div');
            wrap.className = 'code-block' + (pre.classList.contains('syntax-hl') ? ' code-block--dark' : '');
            pre.parentNode.insertBefore(wrap, pre);
            wrap.appendChild(pre);
        }

        var btn = document.createElement('button');
        btn.className = 'code-copy';
        btn.setAttribute('aria-label', 'Copy code');
        btn.innerHTML = COPY_ICON;
        wrap.appendChild(btn);

        btn.addEventListener('click', function () {
            var code = pre.querySelector('code');
            var text = (code || pre).textContent;
            navigator.clipboard.writeText(text).then(function () {
                btn.innerHTML = CHECK_ICON;
                btn.classList.add('code-copy--copied');
                setTimeout(function () {
                    btn.innerHTML = COPY_ICON;
                    btn.classList.remove('code-copy--copied');
                }, 2000);
            });
        });
    });

    // ── Lightbox ────────────────────────────────────────────────────────────
    // One lightbox for every picture on the site. Three things open into it:
    // a tiled [gallery]'s items and a photo post's attached u-photo rows, both
    // of which the templates mark with data-gallery-item, and an image written
    // into a post's body, which has no wrapper of its own. Those were two
    // separate implementations, and the body image got the poorer one: no way
    // to step to the next picture. So a photo post written in the admin, where
    // the picture goes in the body, behaved differently from one sent by
    // Micropub, where it arrives as an attachment — a distinction no reader can
    // see, since both are the same picture on the same kind of post.
    //
    // Items group by the post they belong to, so the arrows walk that post's
    // own pictures and stop there. On an archive page each card is its own
    // group; a gallery the server split into sibling chunks stays one, because
    // the chunks share an article.
    var lbGroups = new Map();

    // One pass in document order over both kinds, so a post's attached photos
    // and its body images fall into one sequence in the order they are read.
    document.querySelectorAll('[data-gallery-item], .prose img').forEach(function (el) {
        var item;

        if (el.matches('[data-gallery-item]')) {
            var inner = el.querySelector('img');
            item = { href: el.href, alt: (inner && inner.alt) || '', link: true };
        } else {
            // The anchor above already collected this one.
            if (el.closest('[data-gallery-item]')) { return; }
            // An image the author linked somewhere: that link is the intent.
            if (el.closest('a')) { return; }
            item = { href: el.src, alt: el.alt, link: false };
        }

        var owner = el.closest('article') || document.body;
        var group = lbGroups.get(owner);
        if (!group) { group = []; lbGroups.set(owner, group); }

        var index = group.length;
        group.push(item);

        el.addEventListener('click', function (e) {
            if (item.link) { e.preventDefault(); }
            lbOpen(group, index);
        });
    });

    var lbItems   = [];
    var lbCursor  = 0;
    var lbOverlay = null;
    var lbImg, lbClose, lbPrev, lbNext;

    function lbBuild() {
        lbOverlay = document.createElement('div');
        lbOverlay.className = 'gallery-lightbox';
        lbOverlay.setAttribute('role', 'dialog');
        lbOverlay.setAttribute('aria-modal', 'true');
        lbOverlay.setAttribute('aria-label', 'Image lightbox');

        lbImg = document.createElement('img');
        lbImg.className = 'gallery-lightbox__img';
        lbImg.setAttribute('alt', '');

        lbClose = document.createElement('button');
        lbClose.className = 'gallery-lightbox__btn gallery-lightbox__close';
        lbClose.setAttribute('aria-label', 'Close');
        lbClose.innerHTML = '&times;';

        lbPrev = document.createElement('button');
        lbPrev.className = 'gallery-lightbox__btn gallery-lightbox__prev';
        lbPrev.setAttribute('aria-label', 'Previous image');
        lbPrev.innerHTML = '&#8249;';

        lbNext = document.createElement('button');
        lbNext.className = 'gallery-lightbox__btn gallery-lightbox__next';
        lbNext.setAttribute('aria-label', 'Next image');
        lbNext.innerHTML = '&#8250;';

        lbOverlay.appendChild(lbImg);
        lbOverlay.appendChild(lbClose);
        lbOverlay.appendChild(lbPrev);
        lbOverlay.appendChild(lbNext);
        document.body.appendChild(lbOverlay);

        lbClose.addEventListener('click', lbHide);
        lbPrev.addEventListener('click', function () { lbShow(lbCursor - 1); });
        lbNext.addEventListener('click', function () { lbShow(lbCursor + 1); });

        lbOverlay.addEventListener('click', function (e) {
            if (e.target === lbOverlay) { lbHide(); }
        });

        document.addEventListener('keydown', function (e) {
            if (!lbOverlay.classList.contains('is-open')) { return; }
            if (e.key === 'Escape')     { lbHide(); }
            if (e.key === 'ArrowLeft')  { lbShow(lbCursor - 1); }
            if (e.key === 'ArrowRight') { lbShow(lbCursor + 1); }
        });
    }

    function lbOpen(group, index) {
        if (!lbOverlay) { lbBuild(); }
        lbItems = group;
        // A post with a single picture has nowhere to step to, so the arrows
        // would only lead back to it. Each group answers this for itself.
        lbPrev.hidden = lbNext.hidden = group.length < 2;
        lbShow(index);
        lbOverlay.classList.add('is-open');
        document.body.style.overflow = 'hidden';
        lbClose.focus();
    }

    function lbShow(index) {
        lbCursor  = (index + lbItems.length) % lbItems.length;
        lbImg.src = lbItems[lbCursor].href;
        lbImg.alt = lbItems[lbCursor].alt;
    }

    function lbHide() {
        lbOverlay.classList.remove('is-open');
        document.body.style.overflow = '';
        lbImg.src = '';
    }

    // ── Mobile nav toggle ────────────────────────────────────────────────────
    var navToggle = document.getElementById('nav-toggle');
    var siteNav   = document.getElementById('site-nav');

    function closeNav() {
        if (!siteNav) return;
        siteNav.classList.remove('is-open');
        if (navToggle) {
            navToggle.classList.remove('is-open');
            navToggle.setAttribute('aria-expanded', 'false');
            navToggle.setAttribute('aria-label', 'Open navigation');
        }
    }

    if (navToggle && siteNav) {
        navToggle.addEventListener('click', function (e) {
            e.stopPropagation();
            var open = siteNav.classList.toggle('is-open');
            navToggle.classList.toggle('is-open', open);
            navToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            navToggle.setAttribute('aria-label', open ? 'Close navigation' : 'Open navigation');
        });
        siteNav.addEventListener('click', function (e) {
            if (e.target.tagName === 'A') { closeNav(); }
        });
        document.addEventListener('click', function (e) {
            if (siteNav.classList.contains('is-open') && !e.target.closest('.site-header')) {
                closeNav();
            }
        });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') { closeNav(); }
        });
    }

    // ── Search overlay ───────────────────────────────────────────────────────
    // The header magnifier stays an <a href="/search/">; this only intercepts
    // the click. With JS off the link still works, and the overlay's form
    // submits natively, so Enter needs no handler here.
    var searchToggle  = document.getElementById('search-toggle');
    var searchOverlay = document.getElementById('search-overlay');
    var searchInput   = document.getElementById('search-overlay-q');

    if (searchToggle && searchOverlay && searchInput) {
        // Everything outside the dialog goes inert while it is open, which
        // keeps Tab inside the field without a hand-rolled focus trap.
        var pageRegions = document.querySelectorAll('.site-header, .site-main, .site-footer');

        function openSearch() {
            closeNav();
            // On a results page, start from the query already being viewed.
            var current = new URLSearchParams(window.location.search).get('q');
            if (current && !searchInput.value) { searchInput.value = current; }

            searchOverlay.classList.add('is-open');
            document.body.style.overflow = 'hidden';
            pageRegions.forEach(function (el) { el.inert = true; });
            searchInput.focus();
            searchInput.select();
        }

        function closeSearch() {
            if (!searchOverlay.classList.contains('is-open')) { return; }
            searchOverlay.classList.remove('is-open');
            document.body.style.overflow = '';
            pageRegions.forEach(function (el) { el.inert = false; });
            searchToggle.focus();
        }

        searchToggle.addEventListener('click', function (e) {
            e.preventDefault();
            openSearch();
        });

        // Clicking the blurred backdrop dismisses; clicking the panel does not.
        searchOverlay.addEventListener('click', function (e) {
            if (e.target === searchOverlay) { closeSearch(); }
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') { closeSearch(); }
        });
    }

    /* Theme toggle, retired in 1.60.1. The site follows the system appearance
       through theme.css's prefers-color-scheme block alone, so none of this runs.
       Kept for a return, together with the head script and button in
       templates/base.php and the toggle rules in theme.css.

    // ── Theme toggle (three-way: light → dark → system → light) ─────────────
    // The three glyphs ship in the page markup and the head script stamps
    // data-theme-pref on <html> before first paint, so CSS shows the right one
    // with no work here. This file only keeps that attribute in sync on click
    // and sets the aria-label, which CSS cannot do.

    // Returns the stored preference: 'light', 'dark', or 'system' (default).
    function _storedTheme() {
        return localStorage.getItem('theme') || 'system';
    }

    // Apply a theme preference and persist it.
    // Icon convention: shows the CURRENT active mode.
    //   light  → sun     icon → "Switch to dark mode"
    //   dark   → moon    icon → "Switch to system theme"
    //   system → monitor icon → "Switch to light mode"
    function _applyTheme(theme) {
        var dark;
        if (theme === 'dark') {
            dark = true;
        } else if (theme === 'light') {
            dark = false;
        } else {
            dark = window.matchMedia('(prefers-color-scheme:dark)').matches;
        }
        document.documentElement.setAttribute('data-theme', dark ? 'dark' : 'light');
        document.documentElement.setAttribute('data-theme-pref', theme);
        localStorage.setItem('theme', theme);
        _updateToggleLabel(theme);
    }

    function _updateToggleLabel(theme) {
        var tb = document.getElementById('theme-toggle');
        if (!tb) { return; }
        if (theme === 'light') {
            tb.setAttribute('aria-label', 'Switch to dark mode');
        } else if (theme === 'dark') {
            tb.setAttribute('aria-label', 'Switch to system theme');
        } else {
            tb.setAttribute('aria-label', 'Switch to light mode');
        }
    }

    // While in system mode, track OS-level preference changes in real time.
    window.matchMedia('(prefers-color-scheme:dark)').addEventListener('change', function (e) {
        if (_storedTheme() === 'system') {
            document.documentElement.setAttribute('data-theme', e.matches ? 'dark' : 'light');
        }
    });

    // The glyph is already correct (head script + CSS); only the label is left.
    _updateToggleLabel(_storedTheme());

    var themeBtn = document.getElementById('theme-toggle');
    if (themeBtn) {
        themeBtn.addEventListener('click', function () {
            var next = { light: 'dark', dark: 'system', system: 'light' };
            _applyTheme(next[_storedTheme()] || 'light');
        });
    }
    */

}());

/*
 * A page's section index (templates/page.php): mark the section being read.
 *
 * The current section is the last heading to have reached a line just below
 * where a heading lands when its index entry is clicked (`scroll-margin-top`
 * in theme.css). The line sits that high on purpose: a third of the way down,
 * as it was in 1.68.1, a short section put the *next* heading over the line as
 * well, so clicking CacheOut on /projects/ lit Yasu. Above the first heading —
 * the intro — nothing is marked. At the very end of the page the last section
 * is marked whatever its heading's position, because a short final section can
 * never scroll up as far as the line.
 *
 * A section the reader asked for, by clicking its entry or arriving on its
 * #fragment, stays marked until they scroll themselves. Near the end of a page
 * the browser cannot bring that heading to the top, so the position rule alone
 * would mark a neighbor — or the last section — instead. The jump's own scroll
 * events are not the reader's, so the hold is let go on wheel, touch, keys or a
 * press (a scrollbar drag), never on `scroll`.
 *
 * aria-current="location" is both the hook for the style and what a screen
 * reader announces. Nothing here runs unless the index is on the page, and the
 * work is skipped while the list is closed, as it starts below 1100px. There,
 * following an entry closes the list again.
 */
(function () {
    var index = document.querySelector('.page__index');
    if (!index) return;

    var list    = index.querySelector('.page__index-list');
    var toggle  = index.querySelector('.page__index-checkbox');
    var entries = [];
    index.querySelectorAll('a[href^="#"]').forEach(function (link) {
        var id      = decodeURIComponent(link.getAttribute('href').slice(1));
        var heading = document.getElementById(id);
        if (heading) entries.push({ id: id, link: link, heading: heading });
    });
    if (entries.length === 0) return;

    var current = null;
    var held    = null;
    var queued  = false;

    function mark(entry) {
        if (entry === current) return;
        if (current) current.link.removeAttribute('aria-current');
        if (entry) entry.link.setAttribute('aria-current', 'location');
        current = entry;
    }

    function entryFor(hash) {
        var id = decodeURIComponent((hash || '').replace(/^#/, ''));
        for (var i = 0; i < entries.length; i++) {
            if (entries[i].id === id) return entries[i];
        }
        return null;
    }

    function update() {
        queued = false;
        if (list.offsetParent === null) return;
        if (held) { mark(held); return; }

        var doc = document.documentElement;
        if (window.innerHeight + window.scrollY >= doc.scrollHeight - 2) {
            mark(entries[entries.length - 1]);
            return;
        }

        // About 5rem: where a clicked heading lands, plus room for rounding.
        var line  = parseFloat(getComputedStyle(doc).fontSize) * 5;
        var found = null;
        for (var i = 0; i < entries.length; i++) {
            if (entries[i].heading.getBoundingClientRect().top > line) break;
            found = entries[i];
        }
        mark(found);
    }

    function queue() {
        if (!queued) {
            queued = true;
            window.requestAnimationFrame(update);
        }
    }

    function hold(entry) {
        held = entry;
        queue();
    }

    function release() {
        if (held) { held = null; queue(); }
    }

    // A click fires after its own pointerdown, so the release below never
    // undoes the hold this sets.
    index.addEventListener('click', function (e) {
        var link = e.target.closest('a[href^="#"]');
        if (!link) return;
        hold(entryFor(link.getAttribute('href')));
        // Before the browser follows the link, so it measures the jump on the
        // page as it will be with the list closed.
        toggle.checked = false;
    });
    toggle.addEventListener('change', queue);
    window.addEventListener('hashchange', function () {
        var entry = entryFor(location.hash);
        if (entry) hold(entry);
    });

    ['wheel', 'touchmove', 'keydown', 'pointerdown'].forEach(function (type) {
        window.addEventListener(type, release, { passive: true, capture: true });
    });
    window.addEventListener('scroll', queue, { passive: true });
    window.addEventListener('resize', queue);

    held = entryFor(location.hash);
    update();
}());

/*
 * Newsletter signup: answer inline instead of leaving the page.
 *
 * The form works without this — a native POST lands on subscribe.php's own
 * reply page. Asking for JSON is what tells subscribe.php to answer in a form
 * this can show under the field. Everything reaches the page through
 * textContent, so the server's message is inert.
 */
(function () {
    var form = document.getElementById('subscribe');
    if (!form || !window.fetch || !window.FormData) return;

    var status = form.querySelector('.subscribe__status');
    var button = form.querySelector('.subscribe__send');
    if (!status || !button) return;

    function say(text) {
        status.textContent = text;
        status.hidden = false;
    }

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        button.disabled = true;
        button.textContent = 'Subscribing…';

        fetch(form.action, {
            method: 'POST',
            body: new FormData(form),
            headers: { 'Accept': 'application/json' },
            credentials: 'same-origin'
        }).then(function (res) {
            return res.json().catch(function () { return { ok: false }; });
        }).then(function (data) {
            if (data && data.ok) {
                form.classList.add('is-sent');
                say(data.message);
                return;
            }
            // A failure leaves the address in the field, so fixing a typo does
            // not mean typing it all again.
            button.disabled = false;
            button.textContent = 'Subscribe';
            say((data && data.message) || 'That didn’t go through. Please try again.');
        }).catch(function () {
            button.disabled = false;
            button.textContent = 'Subscribe';
            say('That didn’t go through. Check your connection and try again.');
        });
    });
}());
