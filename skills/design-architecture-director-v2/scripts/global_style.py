#!/usr/bin/env python3
"""Global AI-style check (STAR/ANDROMEDA 1.0.2): does a built site look like the world's AI default?

Compares built HTML/CSS/JS with the sourced baseline of recurring AI-website defaults
(references/studio/GLOBAL_AI_STYLE_BASELINE_*.json): the first wave (Inter, purple
gradients, three cards) and the second, "tasteful" wave that appears when the first is
banned (cream paper, serif display, clay accent, tracked labels, tickers, 01/02 markers).
One trait is a choice; a stack of them is the tell, so the rule counts distinct traits.

  python3 scripts/global_style.py list
  python3 scripts/global_style.py check --site PROJECT/site [--plan PROJECT/design-plan.json]

Source analysis only. It cannot see rendered images or judge beauty, and the baseline is
a dated, researched snapshot, not a crawl of every AI site on the web.
"""
import argparse
import colorsys
import json
import re
import sys
from pathlib import Path

import anti_generic
import house_style
from text_quality import is_placeholder

BASE = Path(__file__).resolve().parents[1]
BASELINE = sorted((BASE / "references/studio").glob("GLOBAL_AI_STYLE_BASELINE_*.json"))[-1]
FAIL_TOTAL, FAIL_WAVE, REVIEW_TOTAL = 6, 4, 3
DEFAULT_SANS = ("inter", "geist", "roboto", "open sans", "lato", "poppins", "plus jakarta", "dm sans", "manrope",
                "space grotesk", "outfit", "arial", "helvetica", "system-ui")
PAIR_SANS = ("dm sans", "inter", "manrope", "space grotesk", "outfit", "geist")
TASTEFUL_SERIF = ("fraunces", "instrument serif", "playfair", "cormorant", "newsreader", "dm serif")
SKIP_DIRS = {".git", "node_modules", "visual-first", "dist", "build", "__pycache__"}


def baseline():
    return json.loads(BASELINE.read_text(encoding="utf-8"))


def read_site(path):
    """All HTML, CSS and JS text of a site folder (or one file)."""
    p = Path(path)
    files = [p] if p.is_file() else sorted(f for f in p.rglob("*") if f.suffix.lower() in (".html", ".htm", ".css", ".js")
                                            and not any(part in SKIP_DIRS for part in f.parts))
    return "\n".join(f.read_text(encoding="utf-8", errors="ignore") for f in files)


def _hsl(hexv):
    r, g, b = house_style._hex_to_rgb(hexv)
    h, l, s = colorsys.rgb_to_hls(r, g, b)
    return h * 360, l, s


def _colours(src):
    return [_hsl(c) for c in re.findall(r"#(?:[0-9a-fA-F]{6}|[0-9a-fA-F]{3})\b", src)]


def _gradients(src):
    return re.findall(r"linear-gradient\(([^;]*?)\)\s*[;,}]", src, re.I)


def _visible_text(src):
    body = re.sub(r"<(script|style)[^>]*>.*?</\1>", " ", src, flags=re.S | re.I)
    return re.sub(r"<[^>]+>", " ", body)


def detect(src):
    """Return the sorted list of baseline trait ids observed in the source."""
    low = src.casefold()
    t = set()
    cols = _colours(src)
    fonts = house_style.fonts(src)
    display = [f for f in fonts if "mono" not in f and "courier" not in f]
    # Wave 1
    purple = [c for c in cols if 245 <= c[0] <= 290 and c[2] >= 0.45 and 0.35 <= c[1] <= 0.72]
    if len(purple) >= 2 or re.search(r"\b(?:bg|text|from|to|via|border)-(?:indigo|violet|purple)-[4-7]00\b", low):
        t.add("ai-purple-primary")
    for g in _gradients(src):
        hues = [_hsl(c)[0] for c in re.findall(r"#(?:[0-9a-fA-F]{6}|[0-9a-fA-F]{3})\b", g)]
        if any(245 <= h <= 290 for h in hues) and any(190 <= h < 245 for h in hues):
            t.add("purple-blue-gradient")
    if re.search(r"from-(?:purple|violet|indigo|fuchsia)-\d00[^\"']*to-(?:blue|indigo|cyan|sky)-\d00", low):
        t.add("purple-blue-gradient")
    if re.search(r"background-clip:\s*text|bg-clip-text", low):
        t.add("gradient-text")
    if display and all(any(d in f for d in DEFAULT_SANS) for f in display):
        t.add("default-sans-only")
    radii = [float(v) * (16 if u == "rem" else 1) for v, u in re.findall(r"border-radius:\s*([\d.]+)(px|rem)\b", low)]
    if sum(r >= 16 for r in radii) >= 4 or len(re.findall(r"border-radius:\s*(?:9999px|999px|100vmax)", low)) >= 2 \
            or len(re.findall(r"\brounded-(?:2xl|3xl|full)\b", low)) >= 4:
        t.add("uniform-large-rounding")
    glow = False
    for shadow in re.findall(r"box-shadow:\s*0\s+0\s+\d{2,}px[^;}]*", low):  # only coloured glow, not a soft grey shadow
        for col in re.findall(r"#(?:[0-9a-f]{6}|[0-9a-f]{3})\b", shadow):
            glow |= _hsl(col)[2] >= 0.45
        for r, g, b in re.findall(r"rgba?\(\s*(\d+)\D+(\d+)\D+(\d+)", shadow):
            glow |= max(int(r), int(g), int(b)) - min(int(r), int(g), int(b)) >= 60
    if re.search(r"backdrop-filter:\s*blur|backdrop-blur", low) or glow:
        t.add("glass-or-glow")
    if re.search(r'class="[^"]*\b(?:pill|badge|chip|tag)\b[^"]*"[^>]*>\s*(?:<[^>]+>\s*)*(?:new|beta|neu|yeni|now with|introducing)', low):
        t.add("pill-badge")
    if len(re.findall(r"data-aos=|\b(?:fade-up|fade-in-up|reveal-on-scroll|animate-on-scroll)\b", low)) >= 3:
        t.add("scroll-fade-everywhere")
    if re.search(r"count-?up|data-count(?:er)?=|data-target=\"\d", low):
        t.add("count-up-stats")
    if re.search(r"rounded-lg border bg-card|bg-card[^\"]*shadow-sm|lucide", low) or len(re.findall(r"\bbg-slate-\d00\b", low)) >= 3:
        t.add("shadcn-lucide-stock")
    form = anti_generic.html_formula(src)
    if form["formula_similarity"] >= anti_generic.FORMULA_THRESHOLD and len(form["formula_elements"]) >= 4:
        t.add("landing-formula")
    # Wave 2
    bg = house_style.page_background(src)
    # 1.0.3: when body/html has no resolvable colour, only colours actually used as a
    # background (background declarations, --bg/--paper/--canvas/--surface/--cream vars)
    # count. A cream *text* colour on a dark page is not a cream page.
    bg_cols = [_hsl(c) for c in re.findall(r"background(?:-color)?\s*:\s*(#(?:[0-9a-fA-F]{6}|[0-9a-fA-F]{3}))\b", src)]
    bg_cols += [_hsl(c) for c in re.findall(r"--[\w-]*(?:bg|background|paper|canvas|surface|page|cream|base)[\w-]*\s*:\s*(#(?:[0-9a-fA-F]{6}|[0-9a-fA-F]{3}))\b", src, re.I)]
    light_bg = [c for c in bg_cols if c[1] >= 0.86 and 20 <= c[0] <= 60 and 0.12 <= c[2] <= 0.8]
    dark_bg = [c for c in bg_cols if c[1] <= 0.15]
    if (bg and bg["l"] >= 0.86 and 20 <= bg["h"] <= 60) or (bg is None and light_bg and len(light_bg) >= len(dark_bg)) \
            or re.search(r"\bbg-(?:stone|amber|orange)-50\b", low):
        if bg is None or bg["l"] >= 0.86:
            t.add("cream-paper-background")
    if any(8 <= c[0] <= 32 and c[2] >= 0.35 and 0.38 <= c[1] <= 0.68 for c in cols):
        t.add("clay-rust-accent")
    if any(110 <= c[0] <= 170 and 0.12 <= c[1] <= 0.35 and 0.2 <= c[2] <= 0.7 for c in cols) and "cream-paper-background" in t:
        t.add("forest-green-primary")
    if any(any(s in f for s in TASTEFUL_SERIF) for f in fonts):
        t.add("tasteful-serif-display")
        if any(any(s in f for s in PAIR_SANS) for f in fonts):
            t.add("ai-favourite-pairing")
    heads = re.findall(r"<h[12][^>]*>(.*?)</h[12]>", src, re.S | re.I)
    js_heads = re.findall(r"(?:headline|title)\w*\s*:\s*['\"][^'\"]*<(?:em|i)>", src)
    if any(re.search(r"<(?:em|i)\b", h) for h in heads) or js_heads:
        t.add("italic-accent-headline")
    hs = set(house_style.traits(src))
    for src_trait, trait in (("uppercase-tracked-labels", "tracked-uppercase-labels"), ("eyebrow-labels", "eyebrow-labels"),
                             ("marquee-or-ticker", "ticker-bar"), ("numbered-section-labels", "numbered-markers"),
                             ("mono-micro-type", "mono-micro-labels")):
        if src_trait in hs:
            t.add(trait)
    if re.search(r"class=\"[^\"]*\bticker\b", low):
        t.add("ticker-bar")
    text = _visible_text(src) + " " + " ".join(re.findall(r":\s*'([^']{6,120})'", src))
    if len(re.findall(r"\b[\w’']+(?:\s[\w’']+)?\s·\s[\w’']+(?:\s[\w’']+)?\s·\s[\w’']+", text)) >= 2:
        t.add("dot-meta-strings")
    if len(re.findall(r"(?:→|↗|->|&rarr;|&#8599;)\s*</(?:a|button|span)>", src)) >= 3:
        t.add("arrow-on-links")
    if bg and bg["l"] <= 0.12 and any((70 <= c[0] <= 150 or c[0] <= 12) and c[2] >= 0.7 and 0.4 <= c[1] <= 0.65 for c in cols):
        t.add("dark-signal")
    return sorted(t)


def kept_reasons(plan):
    kept = ((plan or {}).get("originality") or {}).get("kept_common_traits") or {}
    return {k: v for k, v in kept.items() if isinstance(v, str) and len(v.strip()) >= 40 and not is_placeholder(v)}


def check(site, plan=None):
    data = baseline()
    found = detect(read_site(site))
    kept = kept_reasons(plan)
    counted = [x for x in found if x not in kept]
    waves = {}
    for x in counted:
        waves.setdefault(data["traits"][x]["wave"], []).append(x)
    worst_wave = max((len(v) for v in waves.values()), default=0)
    if len(counted) >= FAIL_TOTAL or worst_wave >= FAIL_WAVE:
        severity = "FAIL"
    elif len(counted) >= REVIEW_TOTAL:
        severity = "REVIEW"
    else:
        severity = None
    findings = []
    if severity:
        findings.append({"severity": severity, "kind": "global-ai-default",
                         "detail": f"{len(counted)} recurring AI-website defaults ({', '.join(f'wave {w}: ' + ', '.join(v) for w, v in sorted(waves.items()))}); "
                                   f"rule: FAIL at {FAIL_TOTAL}+ or {FAIL_WAVE}+ in one wave"})
    return {"site": str(site), "baseline": BASELINE.name, "traits": found, "kept_with_reason": sorted(kept), "counted": counted,
            "by_wave": waves, "sources": sorted({s for x in found for s in data["traits"][x]["sources"]}), "findings": findings,
            "status": "FAIL" if severity == "FAIL" else "PASS_WITH_REVIEW" if severity else "PASS",
            "limits": "Source-observed defaults against a dated, researched snapshot; not beauty, not a crawl, not visitor perception."}


def main(argv=None):
    ap = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    sub = ap.add_subparsers(dest="cmd", required=True)
    sub.add_parser("list")
    c = sub.add_parser("check")
    c.add_argument("--site", required=True, help="Site folder or HTML file")
    c.add_argument("--plan", help="design-plan.json (reads originality.kept_common_traits)")
    a = ap.parse_args(argv)
    if a.cmd == "list":
        d = baseline()
        print(json.dumps({"baseline": BASELINE.name, "rule": d["rule"],
                          "traits": {k: v["description"] for k, v in d["traits"].items()},
                          "sources": [{k: s[k] for k in ("id", "type", "title", "date", "url")} for s in d["sources"]]},
                         ensure_ascii=False, indent=2))
        return 0
    plan = json.loads(Path(a.plan).read_text(encoding="utf-8")) if a.plan else None
    rep = check(a.site, plan)
    print(json.dumps(rep, ensure_ascii=False, indent=2))
    return 1 if rep["status"] == "FAIL" else 0


if __name__ == "__main__":
    sys.exit(main())
