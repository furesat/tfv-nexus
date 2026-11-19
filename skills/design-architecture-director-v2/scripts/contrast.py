#!/usr/bin/env python3
"""WCAG 2.x contrast ratio for any colour pairs (offline). Usable at PLAN stage for token checks.

  python3 scripts/contrast.py '#454B52' '#FFFFFF'
  python3 scripts/contrast.py --pairs tokens.json      # [{"fg": "#..", "bg": "#..", "use": "body|large|ui"}]

Thresholds: body text 4.5:1, large text 3:1, UI components and focus indicators 3:1 (WCAG 2.2 AA).
Token-level only: rendered contrast over images, gradients or transparency still needs a browser check.
"""
import argparse
import json
import sys
from pathlib import Path

NEEDS = {'body': 4.5, 'large': 3.0, 'ui': 3.0}


def _lin(c):
    c = c / 255
    return c / 12.92 if c <= 0.03928 else ((c + 0.055) / 1.055) ** 2.4


def luminance(hex_):
    h = hex_.lstrip('#')
    if len(h) == 3:
        h = ''.join(x * 2 for x in h)
    if len(h) != 6:
        raise ValueError('colour must be #rgb or #rrggbb: ' + hex_)
    r, g, b = (int(h[i:i + 2], 16) for i in (0, 2, 4))
    return 0.2126 * _lin(r) + 0.7152 * _lin(g) + 0.0722 * _lin(b)


def ratio(fg, bg):
    a, b = sorted((luminance(fg), luminance(bg)), reverse=True)
    return round((a + 0.05) / (b + 0.05), 2)


def main(argv=None):
    p = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    p.add_argument('colours', nargs='*')
    p.add_argument('--pairs')
    p.add_argument('--use', choices=sorted(NEEDS), default='body')
    a = p.parse_args(argv)
    pairs = json.loads(Path(a.pairs).read_text()) if a.pairs else ([{'fg': a.colours[0], 'bg': a.colours[1], 'use': a.use}] if len(a.colours) == 2 else None)
    if not pairs:
        p.error('give two colours or --pairs')
    out = []
    for x in pairs:
        r = ratio(x['fg'], x['bg'])
        need = NEEDS[x.get('use', 'body')]
        out.append(dict(x, ratio=r, required=need, status='PASS' if r >= need else 'FAIL'))
    print(json.dumps({'tool': 'scripts/contrast.py', 'results': out, 'note': 'Token-level AUTOMATED_CHECK; not a rendered-page check.'}, indent=2))
    return 0 if all(o['status'] == 'PASS' for o in out) else 1


if __name__ == '__main__':
    sys.exit(main())
