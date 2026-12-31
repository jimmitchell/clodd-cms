# OG card fonts

The social card in `src/OgImage.php` is set in **Inter**. Upstream is
[rsms/inter](https://github.com/rsms/inter) (4.1), under the SIL Open Font
License (`../OFL.txt`).

    og-regular.ttf   extras/ttf/Inter-Regular.ttf
    og-bold.ttf      extras/ttf/Inter-Bold.ttf

Both are the text cut (not Inter Display), subset to Latin-1 + Latin Extended-A
with hinting stripped.

**Why the card and the pages differ.** The pages are set in `system-ui`, which
resolves in the reader's browser. GD draws the card on the server and needs a
font file, and SF Pro's license does not allow shipping one. Inter is the free
face closest to it.

**Why pinned rather than resolved from the host.** 1.32.0 drew the card with
whatever sans the machine had installed, which made the typeface a property of
the server: a rebuild or a missing apt package would quietly restyle every card.
Pinned, a card drawn on a laptop and a card drawn in production are the same
picture.

**Changing it.** Drop in a replacement pair under the same two names, in `.otf`
or `.ttf`, and bump `OgImage::DESIGN_VERSION` — without that bump every card
already on disk keeps its old face on a build that reports success. Nothing in
`OgImage` is tuned to a named face (`lineHeight()` measures the resolved font),
so no other change is needed. Both files must be present; a lone regular falls
through to `OgImage::SYSTEM_FONTS`, whose stack is grotesques — none of them
Inter, and close enough to it that a fallback card is easy to miss by eye.

Nginx denies `/fonts/og/`, so nothing in here can be downloaded.
