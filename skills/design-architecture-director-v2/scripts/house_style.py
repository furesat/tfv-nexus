#!/usr/bin/env python3
"""House-style detector: finds the formula a portfolio keeps repeating and flags new work that repeats it.

Works on real HTML/CSS (not declared plans). It extracts observable traits from each design
(headline mechanism, label system, type pairing, palette family, display scale, hero and ending
patterns), computes which traits the portfolio shares (the "house style"), and compares a
candidate build against both the house style and its nearest neighbours.

  python3 scripts/house_style.py scan  --root PORTFOLIO/tasarimlar --output PROJECT/evidence/house-style.json
  python3 scripts/house_style.py check --root PORTFOLIO/tasarimlar --html PROJECT/index.html [--exclude self-folder]
  python3 scripts/house_style.py check --root references/studio/HOUSE_STYLE_BASELINE_2026_11_19.json --html PROJECT/index.html

Source analysis only: it cannot see rendered composition, image content or quality. A trait
is a review trigger; a deliberate, brand-justified trait is allowed (record the reason).
"""
import argparse
import colorsys
import json
import re
import sys
from pathlib import Path

SERIF_DISPLAY = ['cormorant', 'bodoni', 'fraunces', 'italiana', 'italianno', 'newsreader', 'playfair', 'marcellus', 'lora', 'libre caslon',
                 'dm serif', 'gilda', 'prata', 'eb garamond', 'garamond', 'cinzel', 'instrument serif', 'gloock', 'young serif', 'noto serif display']
SANS = ['dm sans', 'outfit', 'manrope', 'inter', 'barlow', 'work sans', 'jost', 'figtree', 'plus jakarta', 'source sans', 'karla', 'urbanist', 'sora', 'commissioner', 'archivo']
MONO = ['mono', 'courier']
TRAITS = {
    'split-italic-headline': 'Headlines broken into two lines with an italic/em second half',
    'two-sentence-aphorism': 'Headlines as short two-sentence aphorisms ("X. Y.")',
    'eyebrow-labels': 'Small eyebrow/kicker labels above headings',
    'numbered-section-labels': 'Numbered or Roman-numeral section labels (01 /, II., [06])',
    'uppercase-tracked-labels': 'Uppercase, letter-spaced micro labels',
    'mono-micro-type': 'Monospace micro typography',
    'serif-display-sans-body': 'Elegant serif display paired with a clean sans body',
    'warm-paper-ink-palette': 'Cream/paper background, dark ink and a warm accent',
    'giant-fluid-display': 'Very large clamp() display type (max 6rem or more)',
    'full-viewport-hero': 'Full-viewport hero (100vh/svh)',
    'emotional-sign-off': 'A closing "sign-off" scene at the end of the page',
    'marquee-or-ticker': 'Marquee/ticker strip',
}


def read_design(folder):
    src = ''
    for p in sorted(Path(folder).glob('*.html')) + sorted(Path(folder).glob('*.css')):
        if 'source' in p.name or 'credit' in p.name.lower():
            continue
        src += p.read_text(encoding='utf-8', errors='ignore') + '\n'
    return src


def _hex_to_rgb(h):
    h = h.lstrip('#')
    if len(h) == 3:
        h = ''.join(c * 2 for c in h)
    return tuple(int(h[i:i + 2], 16) / 255 for i in (0, 2, 4))


def palette(src):
    cols = re.findall(r'--[\w-]+:\s*(#[0-9a-fA-F]{6}|#[0-9a-fA-F]{3})\b', src)[:24]
    out = []
    for c in cols:
        r, g, b = _hex_to_rgb(c)
        h, l, s = colorsys.rgb_to_hls(r, g, b)
        out.append({'hex': c.lower(), 'h': round(h * 360), 'l': round(l, 2), 's': round(s, 2)})
    return out


def page_background(src):
    """Resolve body/html background to a colour when declared via hex or a custom property."""
    m = re.search(r'(?:^|[\s}])(?:body|html)\s*\{[^}]*?background(?:-color)?:\s*(var\(--([\w-]+)\)|#[0-9a-fA-F]{3,6})', src)
    if not m:
        return None
    value = m.group(1)
    if value.startswith('var('):
        d = re.search(r'--' + re.escape(m.group(2)) + r':\s*(#[0-9a-fA-F]{6}|#[0-9a-fA-F]{3})\b', src)
        if not d:
            return None
        value = d.group(1)
    r, g, b = _hex_to_rgb(value)
    h, l, s_ = colorsys.rgb_to_hls(r, g, b)
    return {'hex': value.lower(), 'h': round(h * 360), 'l': round(l, 2)}


def fonts(src):
    names = {n.replace('+', ' ').casefold() for n in re.findall(r'family=([A-Za-z+]+)', src)}
    names |= {m.strip().strip('"\'').casefold() for m in re.findall(r'font-family:\s*["\']?([A-Za-z][A-Za-z \-]+)', src) if not m.strip().startswith('var')}
    return sorted(n for n in names if n and n not in ('inherit', 'system-ui', 'sans-serif', 'serif', 'monospace'))


def traits(src):
    low = src.casefold()
    heads = re.findall(r'<h[12][^>]*>(.*?)</h[12]>', src, re.S)
    plain = [re.sub(r'<[^>]+>', ' ', h) for h in heads]
    t = set()
    if heads:
        split = sum(bool(re.search(r'(<br\s*/?>|</span>\s*<(em|i)\b)', h)) and bool(re.search(r'<(em|i)\b', h)) for h in heads)
        if split >= 2 and split / len(heads) >= 0.3:
            t.add('split-italic-headline')
        aph = sum(bool(re.match(r'^\s*[^.!?]{2,40}[.!?,]\s+[^.!?]{2,50}[.!?]\s*$', re.sub(r'\s+', ' ', p))) for p in plain)
        if aph >= 2:
            t.add('two-sentence-aphorism')
    if len(re.findall(r'class="[^"]*\b(eyebrow|kicker|overline|kicker-line|pretitle)\b', low)) >= 2:
        t.add('eyebrow-labels')
    if len(re.findall(r'>\s*(0\d\s*[/·—.]|[ivx]{1,4}\s*[./]\s|\[0\d\])', low)) >= 2:
        t.add('numbered-section-labels')
    if re.search(r'text-transform:\s*uppercase[^}]*letter-spacing:\s*\.?[1-9]|letter-spacing:\s*\.?[1-9][^}]*text-transform:\s*uppercase', low):
        t.add('uppercase-tracked-labels')
    fs = fonts(src)
    if any(any(m in f for m in MONO) for f in fs):
        t.add('mono-micro-type')
    if any(any(s in f for s in SERIF_DISPLAY) for f in fs) and any(any(s in f for s in SANS) for f in fs):
        t.add('serif-display-sans-body')
    pal = palette(src)
    bg = page_background(src)
    light_warm = any(c['l'] >= 0.82 and (c['h'] <= 60 or c['h'] >= 330) and c['s'] >= 0.15 for c in pal)
    accent_warm = any(0.3 <= c['l'] <= 0.7 and c['s'] >= 0.35 and (c['h'] <= 45 or c['h'] >= 340) for c in pal)
    dark_ink = any(c['l'] <= 0.2 for c in pal)
    bg_ok = bg is None or (bg['l'] >= 0.8 and (bg['h'] <= 60 or bg['h'] >= 330))
    if light_warm and accent_warm and dark_ink and bg_ok:
        t.add('warm-paper-ink-palette')
    maxes = [float(m.group(1)) * (16 if m.group(2) == 'rem' else 1) for m in re.finditer(r'font-size:\s*clamp\([^,]+,[^,]+,\s*([\d.]+)(rem|px)\)', low)]
    if maxes and max(maxes) >= 96:
        t.add('giant-fluid-display')
    if re.search(r'\.hero[^{]*\{[^}]*min-height:\s*100(s|d)?vh', low) or re.search(r'class="hero[^"]*"[^>]*style="[^"]*100(s|d)?vh', low):
        t.add('full-viewport-hero')
    secs = re.findall(r'<section[^>]*class="([^"]+)"', low)
    if secs and re.search(r'closing|\bend\b|outro|finale|farewell|sign-?off|closing-muse', ' '.join(secs[-2:])):
        t.add('emotional-sign-off')
    if 'marquee' in low or 'ticker' in low:
        t.add('marquee-or-ticker')
    return sorted(t)


def fingerprint(folder):
    src = read_design(folder)
    return {'design': Path(folder).name, 'traits': traits(src), 'fonts': fonts(src), 'palette': palette(src)[:10], 'bytes': len(src)}


def jaccard(a, b):
    a, b = set(a), set(b)
    return round(len(a & b) / len(a | b), 2) if a | b else 0.0


def scan(root, exclude=()):
    designs = [d for d in sorted(Path(root).iterdir()) if d.is_dir() and (d / 'index.html').is_file() and d.name not in exclude]
    fps = [fingerprint(d) for d in designs]
    n = len(fps)
    freq = {k: sum(k in f['traits'] for f in fps) for k in TRAITS}
    font_freq = {}
    for f in fps:
        for name in f['fonts']:
            font_freq[name] = font_freq.get(name, 0) + 1
    house = sorted([k for k, c in freq.items() if n and c / n >= 0.5], key=lambda k: -freq[k])
    return {'root': str(root), 'designs': n, 'trait_frequency': {k: f'{c}/{n}' for k, c in sorted(freq.items(), key=lambda x: -x[1])},
            'house_traits': house, 'house_trait_descriptions': {k: TRAITS[k] for k in house},
            'frequent_fonts': sorted(((k, v) for k, v in font_freq.items() if v >= 2), key=lambda x: -x[1])[:12],
            'fingerprints': fps,
            'limits': 'Source-observed traits only; not rendered composition, imagery or quality. Snapshot of the folder at scan time.'}


def check(root, html, exclude=(), max_house_share=0.5, max_neighbour=0.7, owner_directed=(), max_font_share=0.3):
    cand_folder = Path(html).parent
    if str(root).endswith('.json'):
        memory = json.loads(Path(root).read_text(encoding='utf-8'))
        skip = set(exclude) | {cand_folder.name}
        memory['fingerprints'] = [f for f in memory['fingerprints'] if f['design'] not in skip]
    else:
        memory = scan(root, exclude=tuple(exclude) + (cand_folder.name,))
    src = read_design(cand_folder) if Path(html).name == 'index.html' else Path(html).read_text(encoding='utf-8', errors='ignore')
    cand = {'traits': traits(src), 'fonts': fonts(src)}
    house = memory['house_traits']
    owner = [t for t in owner_directed if t in house]
    shared = [t for t in cand['traits'] if t in house and t not in owner]
    share = round(len(shared) / len(house), 2) if house else 0.0
    neigh = sorted(({'design': f['design'], 'trait_similarity': jaccard(cand['traits'], f['traits']), 'shared_fonts': sorted(set(cand['fonts']) & set(f['fonts']))}
                    for f in memory['fingerprints']), key=lambda x: (-x['trait_similarity'], -len(x['shared_fonts'])))[:5]
    findings = []
    if house and share >= max_house_share:
        findings.append({'severity': 'FAIL', 'kind': 'house-style-repeat', 'detail': f'{len(shared)}/{len(house)} portfolio house traits repeated: {", ".join(shared)}'})
    if neigh and neigh[0]['trait_similarity'] >= max_neighbour:
        findings.append({'severity': 'FAIL', 'kind': 'near-neighbour', 'detail': f"trait similarity {neigh[0]['trait_similarity']} with {neigh[0]['design']}"})
    # 1.0.2: a font that a large share of the portfolio already uses is a house default.
    n_designs = len(memory['fingerprints']) or 1
    font_freq = {}
    for f in memory['fingerprints']:
        for name in set(f.get('fonts', [])):
            font_freq[name] = font_freq.get(name, 0) + 1
    overused = sorted(f for f in cand['fonts'] if font_freq.get(f, 0) / n_designs >= max_font_share and f'font:{f}' not in owner_directed
                      and not any(m in f for m in MONO))
    if overused:
        findings.append({'severity': 'FAIL', 'kind': 'portfolio-overused-font',
                         'detail': ', '.join(f"{f} in {font_freq[f]}/{n_designs} portfolio designs" for f in overused)})
    if neigh and len(neigh[0]['shared_fonts']) >= 2:
        findings.append({'severity': 'REVIEW', 'kind': 'same-font-pair', 'detail': f"same fonts as {neigh[0]['design']}: {', '.join(neigh[0]['shared_fonts'])}"})
    return {'candidate': str(html), 'owner_directed_traits': owner, 'candidate_traits': cand['traits'], 'candidate_fonts': cand['fonts'], 'house_traits': house,
            'house_traits_repeated': shared, 'house_share': share, 'nearest': neigh, 'findings': findings,
            'status': 'FAIL' if any(f['severity'] == 'FAIL' for f in findings) else 'PASS_WITH_REVIEW' if findings else 'PASS',
            'portfolio_designs': memory['designs'], 'note': memory['limits']}


def main(argv=None):
    p = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    sp = p.add_subparsers(dest='cmd', required=True)
    s = sp.add_parser('scan'); s.add_argument('--root', required=True); s.add_argument('--output'); s.add_argument('--exclude', action='append', default=[])
    c = sp.add_parser('check'); c.add_argument('--root', required=True); c.add_argument('--html', required=True); c.add_argument('--exclude', action='append', default=[])
    c.add_argument('--owner-directed', default='', help='comma-separated house traits the owner explicitly specified (recorded, not counted as repetition)'); c.add_argument('--max-house-share', type=float, default=0.5); c.add_argument('--max-neighbour', type=float, default=0.7)
    a = p.parse_args(argv)
    if a.cmd == 'scan':
        out = scan(a.root, a.exclude)
        text = json.dumps(out, indent=2, ensure_ascii=False)
        if a.output:
            Path(a.output).parent.mkdir(parents=True, exist_ok=True)
            Path(a.output).write_text(text + '\n', encoding='utf-8')
            print(json.dumps({k: out[k] for k in ('designs', 'house_traits', 'trait_frequency', 'frequent_fonts')}, indent=2, ensure_ascii=False))
        else:
            print(text)
        return 0
    out = check(a.root, a.html, a.exclude, a.max_house_share, a.max_neighbour, [t for t in a.owner_directed.split(',') if t])
    print(json.dumps(out, indent=2, ensure_ascii=False))
    return 1 if out['status'] == 'FAIL' else 0


if __name__ == '__main__':
    sys.exit(main())
