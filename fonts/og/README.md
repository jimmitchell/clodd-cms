# OG card fonts

The social card in `src/OgImage.php` is set in **Mona Sans** — the same family
`theme.css` loads for the site, so a shared link and the page it opens are the
one typeface. Upstream is [github/mona-sans](https://github.com/github/mona-sans),
taken from the copy in [google/fonts](https://github.com/google/fonts/tree/main/ofl/monasans),
under the SIL Open Font License (`../OFL.txt`).

    og-regular.ttf   Mona Sans, static instance at wght 400, wdth 100
    og-bold.ttf      Mona Sans, static instance at wght 700, wdth 100

**Why the files say "Clodd Sans".** Mona Sans's license names "Mona" as a
Reserved Font Name, and a static instance or a subset is a Modified Version,
which may not use it. `build-fonts.py` rewrites every name record; the letter
shapes are unchanged. The same goes for the two `.woff2` files in `../`.

**Why a second copy of a font the site already ships.** The pages download a
variable `.woff2`; GD cannot read either of those things. It needs a static
instance in an outline format FreeType understands, so the family arrives here
as its own pair of files rather than as the assets in `../`. Keep the two in
step — a card set in a face the page does not use is the one mismatch nobody
here would ever see, since a card appears on no page of this site.

**Why pinned rather than resolved from the host.** 1.32.0 drew the card with
whatever sans the machine had installed, which made the typeface a property of
the server: a rebuild or a missing apt package would quietly restyle every card.
Pinned, a card drawn on a laptop and a card drawn in production are the same
picture.

**Rebuilding.** `build-fonts.py` writes all four files — the two page `.woff2`
files and the two card cuts — from the upstream variable fonts, and its
docstring says what it cuts and why. It is reproducible: the same upstream files
give the same bytes.

**Changing it.** Drop in a replacement pair under the same two names, in `.otf`
or `.ttf`, and bump `OgImage::DESIGN_VERSION` — without that bump every card
already on disk keeps its old face on a build that reports success. Nothing in
`OgImage` is tuned to a named face (`lineHeight()` measures the resolved font),
so no other change is needed. Both files must be present; a lone regular falls
through to `OgImage::SYSTEM_FONTS`, whose stack is grotesques — close enough to
Mona Sans that a fallback card is a near miss, which makes a missing pin easy to
overlook.

Nginx serves `/fonts/` but denies `/fonts/og/`, so the site's two `.woff2` files
are downloadable and nothing in here is, the build script included.
