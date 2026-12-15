"""
Builds resources/fonts/material-symbols-outlined.woff2: the icon font with only the icons Dlinic
can show (about 150 KB instead of about 4 MB).

Run it again after adding a new icon name anywhere in the code:

    python scripts/build_icon_font.py

Needs Python 3 with: pip install fonttools brotli

How it picks the icons: every word in the code (views, JS, PHP, lang, config, seeders) that is
also an icon name, plus resources/fonts/source/icons-from-database.txt (icon names saved in the
database, for example by the landing page editor). Taking every word keeps icons whose names
are built in code or stored in settings; a few extra icons cost little.
The font keeps its FILL and wght settings; GRAD is fixed at 0 and opsz at 24 (all the app uses).
"""

import os
import re
import sys

from fontTools import subset
from fontTools.ttLib import TTFont
from fontTools.varLib import instancer

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
SOURCE = os.path.join(ROOT, 'resources', 'fonts', 'source', 'material-symbols-outlined-full.woff2')
FROM_DATABASE = os.path.join(ROOT, 'resources', 'fonts', 'source', 'icons-from-database.txt')
OUTPUT = os.path.join(ROOT, 'resources', 'fonts', 'material-symbols-outlined.woff2')

SCAN_DIRS = ['resources/views', 'resources/js', 'app', 'routes', 'config', 'lang', 'database/seeders', 'Modules']
SCAN_EXT = ('.php', '.js', '.mjs', '.json', '.vue')
WORD = re.compile(r'[a-z0-9][a-z0-9_]{1,40}')


def icon_ligatures(font):
    """Icon name -> glyph, read from the font's ligature rules."""
    reverse = {glyph: chr(code) for code, glyph in font.getBestCmap().items()}
    names = {}
    for lookup in font['GSUB'].table.LookupList.Lookup:
        for table in lookup.SubTable:
            if table.LookupType == 7:
                table = table.ExtSubTable
            if getattr(table, 'LookupType', None) != 4:
                continue
            for first, ligatures in table.ligatures.items():
                for ligature in ligatures:
                    parts = [first] + list(ligature.Component)
                    if all(p in reverse for p in parts):
                        names[''.join(reverse[p] for p in parts)] = ligature.LigGlyph
    return names


def words_in_code():
    words = set()
    for folder in SCAN_DIRS:
        for base, dirs, files in os.walk(os.path.join(ROOT, folder)):
            dirs[:] = [d for d in dirs if d not in ('node_modules', 'vendor', '.git')]
            for name in files:
                if name.endswith(SCAN_EXT):
                    with open(os.path.join(base, name), encoding='utf-8', errors='ignore') as handle:
                        words.update(WORD.findall(handle.read()))
    if os.path.exists(FROM_DATABASE):
        with open(FROM_DATABASE, encoding='utf-8') as handle:
            words.update(line.strip() for line in handle if line.strip())
    return words


def main():
    font = TTFont(SOURCE)
    ligatures = icon_ligatures(font)
    keep = {name for name in words_in_code() if name in ligatures}
    glyphs = {ligatures[name] for name in keep}
    letters = set('abcdefghijklmnopqrstuvwxyz0123456789_ ')
    glyphs |= {glyph for code, glyph in font.getBestCmap().items() if chr(code) in letters}

    options = subset.Options()
    options.layout_closure = False  # otherwise the letters pull every icon back in
    options.layout_features = ['*']
    options.notdef_outline = True
    options.name_IDs = ['*']
    subsetter = subset.Subsetter(options=options)
    subsetter.populate(glyphs=sorted(glyphs))
    subsetter.subset(font)

    font = instancer.instantiateVariableFont(font, {'GRAD': 0, 'opsz': 24})
    font.flavor = 'woff2'
    font.save(OUTPUT)
    print(f'{len(keep)} icons, {os.path.getsize(OUTPUT) // 1024} KB -> {os.path.relpath(OUTPUT, ROOT)}')


if __name__ == '__main__':
    sys.exit(main())
