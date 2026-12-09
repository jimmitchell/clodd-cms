#!/usr/bin/env python3
"""Build the site's typeface files from the upstream Mona Sans variable fonts.

Writes the four files the site uses:

    fonts/CloddSans-Variable.woff2          pages, roman   (preloaded)
    fonts/CloddSans-Variable-Italic.woff2   pages, italic
    fonts/og/og-regular.ttf                 OG card, static 400
    fonts/og/og-bold.ttf                    OG card, static 700

Usage, from the repo root, with fonttools, brotli and skia-pathops installed
(pip install fonttools brotli skia-pathops):

    python3 fonts/og/build-fonts.py <dir holding the upstream files>

The upstream files are MonaSans[wdth,wght].ttf and MonaSans-Italic[wdth,wght].ttf
from github.com/google/fonts (ofl/monasans), saved as MonaSans.ttf and
MonaSans-Italic.ttf.

Why "Clodd Sans": Mona Sans is licensed under the OFL with "Mona" as a Reserved
Font Name, and a subset or a static instance is a Modified Version, which may
not carry a reserved name. So every name record is rewritten here. The letter
shapes are untouched; only the character set, the axes and the names change.

What is cut, and why:
  * Characters: the set below, which is what the DM Sans files this replaced
    covered (Latin-1 plus most of Latin Extended-A, and typographic
    punctuation). Anything outside it falls back to the system face.
  * Width axis: pinned at 100. Nothing on the site asks for another width, and
    carrying it live costs bytes on the preloaded file.
  * Weight axis: clamped to 200-800, the range theme.css uses.
  * Hinting: dropped. Browsers on every platform the site targets ignore it.
"""
import sys
from fontTools.ttLib import TTFont
from fontTools.varLib.instancer import instantiateVariableFont, OverlapMode
from fontTools import subset
from fontTools.subset import parse_unicodes

UNICODES = parse_unicodes("U+0020-007E,U+00A0-00AC,U+00AE-0107,U+010A-011B,U+011E-0123,U+0126-0133,U+0136-0137,U+0139-0148,U+014A-015B,U+015E-0165,U+0168-017E,U+018F,U+0192,U+01FC-01FD,U+0218-021B,U+0237,U+0259,U+02C6-02C7,U+02DA,U+02DC-02DD,U+0304,U+0308,U+1E80-1E85,U+1E9E,U+1EF2-1EF3,U+1EF8-1EF9,U+2013-2014,U+2018-201A,U+201C-201E,U+2020-2022,U+2026,U+2030,U+2039-203A,U+2044,U+20A8,U+20AC,U+20B9-20BA,U+20BD,U+2113,U+2122,U+2191,U+2193,U+2212,U+2215")


def rename(font, italic=False, static_style=None):
    """Strip the Reserved Font Name from every name record."""
    for rec in font['name'].names:
        s = rec.toUnicode()
        n = s.replace('Mona Sans', 'Clodd Sans').replace('MonaSans', 'CloddSans').replace('Mona', 'Clodd')
        if n != s:
            rec.string = n
    if static_style is None:
        # The variable files keep their 200 default, which is smaller to store
        # than moving the default to 400, so name them by hand rather than
        # leave them called ExtraLight.
        style = 'Italic' if italic else 'Regular'
        for rec in font['name'].names:
            if rec.nameID == 1:
                rec.string = 'Clodd Sans'
            elif rec.nameID == 2:
                rec.string = style
            elif rec.nameID == 4:
                rec.string = 'Clodd Sans Italic' if italic else 'Clodd Sans'
            elif rec.nameID == 6:
                rec.string = 'CloddSans-' + style


def do_subset(font):
    opts = subset.Options()
    opts.layout_features = ['*']
    opts.name_IDs = ['*']
    opts.name_languages = ['*']
    opts.notdef_outline = True
    opts.hinting = False
    s = subset.Subsetter(opts)
    s.populate(unicodes=UNICODES)
    s.subset(font)


def save(font, path):
    # Keep upstream's head.modified rather than stamping today's date, so a
    # rebuild from the same sources writes the same bytes.
    font.recalcTimestamp = False
    font.save(path)


def main(src):
    # Subset before instancing: the instancer leaves gvar in a state the
    # subsetter trips over.
    for out, infile, italic in [
        ('fonts/CloddSans-Variable.woff2', 'MonaSans.ttf', False),
        ('fonts/CloddSans-Variable-Italic.woff2', 'MonaSans-Italic.ttf', True),
    ]:
        f = TTFont(f'{src}/{infile}', lazy=False)
        do_subset(f)
        f = instantiateVariableFont(f, {'wdth': 100, 'wght': (200, 800)})
        rename(f, italic=italic)
        f.flavor = 'woff2'
        save(f, out)

    # GD draws the card and cannot read a variable font, so the card gets two
    # static cuts. Overlaps are removed so FreeType has clean outlines.
    for out, weight in [('fonts/og/og-regular.ttf', 400), ('fonts/og/og-bold.ttf', 700)]:
        f = TTFont(f'{src}/MonaSans.ttf', lazy=False)
        do_subset(f)
        f = instantiateVariableFont(f, {'wdth': 100, 'wght': weight},
                                    overlap=OverlapMode.REMOVE, updateFontNames=True)
        rename(f, static_style=True)
        save(f, out)


if __name__ == '__main__':
    if len(sys.argv) != 2:
        sys.exit(__doc__)
    main(sys.argv[1])
