#!/usr/bin/env python3
"""Conservative HTML anti-glyph icon check; no third-party dependencies.

This is a heuristic static lint, NOT an accessibility audit.
"""
from __future__ import annotations
import argparse
import html
import re
from html.parser import HTMLParser
from pathlib import Path

# Exclude valid typography such as currency signs, punctuation, quotes, arithmetic operators.
# These are distinctive symbols routinely substituted for icons in AI-designed UI.
BAD_UI_SYMBOLS = frozenset(
    '✳✦✧★☆✩✪✫✬✭✮✯✰✴✵✶✷✸✹✺✻✼✽✾❋❖❥❤♥♡✓✔☑☒☀☁☂☃☄☕☛☞☜☝☟✌✍✎✏✐✑✒'
    '↗↘↖↙↔↕↑↓←→↚↛↜↝↞↟↠↡↢↣↤↥↦↧↩↪↫↬↭↮↯↰↱↲↳↴↵'
    '➜➝➞➟➠➡➢➣➤➥➦➧➨➩➪➫➬➭➮➯➰➱➲➳➴➵➶➷➸➹➺➻➼➽➾'
)
# Supplementary plane emoji ranges, excluding basic ASCII or language punctuation.
def is_emoji(ch: str) -> bool:
    x = ord(ch)
    return 0x1F000 <= x <= 0x1FAFF or x in (0x263A, 0x2639, 0x2665, 0x2764, 0x2705, 0x2714, 0x2728, 0x23E9, 0x23EA, 0x23EB, 0x23EC)


def suspicious(text: str) -> list[str]:
    # Decode entities twice so `&amp;#x2197;` does not avoid inspection.
    decoded = html.unescape(html.unescape(text))
    out = []
    for ch in decoded:
        if ch in BAD_UI_SYMBOLS or is_emoji(ch):
            if ch not in out:
                out.append(ch)
    return out


class IconGlyphDetector(HTMLParser):
    def __init__(self):
        super().__init__(convert_charrefs=True)
        self.stack: list[str] = []
        self.failures: list[str] = []
        self.svg_count = 0

    def handle_starttag(self, tag, attrs):
        self.stack.append(tag)
        if tag == 'svg':
            self.svg_count += 1
        # Inline event attributes can generate icon-like content.
        for name, val in attrs:
            if name in ('title', 'value', 'aria-label', 'data-icon', 'data-label') and val:
                self._report(val, f'<{tag}> {name}')

    def handle_startendtag(self, tag, attrs):
        self.handle_starttag(tag, attrs)
        self.handle_endtag(tag)

    def handle_endtag(self, tag):
        if tag in self.stack:
            ix = len(self.stack) - 1 - self.stack[::-1].index(tag)
            del self.stack[ix:]

    def _report(self, content: str, context: str):
        chars = suspicious(content)
        if chars:
            self.failures.append(f'{context}: decorative glyph(s) {" ".join(repr(x) for x in chars)}')

    def handle_data(self, data):
        if any(s in self.stack for s in ('style', 'script')):
            # Text-based icon markup in JS templates and CSS pseudo-element content also forbidden.
            self._report(data, 'CSS/JavaScript raw text')
        elif 'svg' in self.stack and 'text' not in self.stack:
            # Valid SVG paths and geometry can contain letters, numbers and URL fragments.
            return
        else:
            self._report(data, 'visible text/SVG text')


def validate_file(path: Path) -> tuple[list[str], int]:
    source = path.read_text(encoding='utf-8')
    parser = IconGlyphDetector()
    parser.feed(source)
    parser.close()
    return parser.failures, parser.svg_count


def main() -> int:
    ap = argparse.ArgumentParser(description='Detect emoji/symbol glyph shortcuts in user-facing HTML/CSS/JS')
    ap.add_argument('html_files', nargs='+', type=Path)
    args = ap.parse_args()
    total = 0
    for path in args.html_files:
        failures, svg_count = validate_file(path)
        if failures:
            total += len(failures)
            print(f'FAIL {path}: {len(failures)} possible UI glyph shortcut(s), {svg_count} inline SVG(s)')
            for failure in failures[:30]:
                print('  - ' + failure)
        else:
            print(f'PASS {path}: no common emoji/decorative Unicode glyphs; inline SVG count={svg_count}')
    if total:
        print('Use original small SVG icons with accessible names/aria-hidden as appropriate.')
        return 1
    return 0


if __name__ == '__main__':
    raise SystemExit(main())
