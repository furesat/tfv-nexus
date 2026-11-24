#!/usr/bin/env python3
"""MARS 1.0.3 craft floor: a page that only avoids AI defaults is not finished design.

Every other MARS gate checks what must NOT be on the page. A bare five-section page passes
all of them, and in practice agents started shipping exactly that. Measured on the 38-design
FuresArt portfolio (2026-11-24), the MARS-era designs fell below the lower quartile of the
earlier work on almost every axis (Nachklang: 4.8 screens deep, type ratio 6.4, one layered
section, nothing drawn, 280 words).

This gate measures the rendered desktop page (browser_probe.js -> craft) on seven axes.
Below the floor on 3+ axes: FAIL (UNDERDESIGNED). On 2: REVIEW. The floors sit at or under
the lower quartile of the earlier portfolio, so they ask for ordinary studio depth, not
spectacle. Exceptions need the owner's own words, never the agent's:
- plan.craft = {"mode": "art_piece", "source": "USER_GIVEN: <quote>"} for a song study, poster or
  manifesto: length, sections and word count drop out; type range, layering and drawing still count.
- plan.craft.minimal_by_owner = {"source": "USER_GIVEN: <quote>"} turns FAIL into REVIEW.

The plan must also name a signature moment (plan.signature_moment = {"idea", "selector"}):
the one thing on the page a visitor would remember. The selector must exist on the page.
"""
from __future__ import annotations

import argparse
import json
import sys

FLOORS = {
    "depth": (6.0, "page depth in desktop screens", "build out the story: what a guest would ask, see and compare before booking"),
    "sections": (7, "distinct sections", "add the missing chapters (proof, detail, place, people, practicalities), not repeats"),
    "type_sizes": (14, "distinct text sizes in use", "build a real type system: display, sub-display, lead, body, caption, label, data"),
    "type_ratio": (10.0, "largest / smallest text size", "let the display type be genuinely large against small annotations"),
    "layered": (3, "sections with overlap, depth or sticky layers", "compose in depth: overlap image and type, pin, offset, crop across the grid"),
    "drawn": (4, "hand-made SVG, canvas or video pieces (48px+)", "draw your own: maps, diagrams, marks, illustrations, data (the icon ban is not an illustration ban)"),
    "words": (350, "words of real content", "write specifics: names, numbers, times, prices, materials, routes; fictive is fine when labelled"),
}
FAIL_AXES, REVIEW_AXES = 3, 2
# A song study, poster or manifesto may be short. Its craft still has to show in type, depth and drawing.
ART_AXES = ("type_sizes", "type_ratio", "layered", "drawn")
ART_FAIL, ART_REVIEW = 3, 2


def measure(craft):
    fs = craft.get("font_sizes") or [1]
    return {
        "depth": round(craft.get("page_height", 0) / max(craft.get("viewport_height", 1), 1), 1),
        "sections": len(craft.get("sections") or []),
        "type_sizes": len(fs),
        "type_ratio": round(fs[-1] / max(fs[0], 1), 1),
        "layered": sum(1 for s in craft.get("sections") or [] if s.get("layered")),
        "drawn": craft.get("drawn", 0),
        "words": craft.get("words", 0),
    }


def check(craft, plan=None, signature_found=None):
    m = measure(craft)
    cfg = (plan or {}).get("craft") or {}
    art = cfg.get("mode") == "art_piece" and str(cfg.get("source", "")).startswith("USER_GIVEN")
    axes = ART_AXES if art else tuple(FLOORS)
    low = [k for k in axes if m[k] < FLOORS[k][0]]
    findings = [{"axis": k, "value": m[k], "floor": FLOORS[k][0], "what": FLOORS[k][1], "fix": FLOORS[k][2]} for k in low]
    fail_at, review_at = (ART_FAIL, ART_REVIEW) if art else (FAIL_AXES, REVIEW_AXES)
    status = "FAIL" if len(low) >= fail_at else "REVIEW" if len(low) >= review_at else "PASS"
    owner = cfg.get("minimal_by_owner") or {}
    if status == "FAIL" and str(owner.get("source", "")).startswith("USER_GIVEN"):
        status = "REVIEW"
    sig = (plan or {}).get("signature_moment") or {}
    sig_error = None
    if plan is not None:
        if not str(sig.get("idea", "")).strip() or not str(sig.get("selector", "")).strip():
            sig_error = "plan.signature_moment needs an idea and the CSS selector where it lives"
        elif signature_found is False:
            sig_error = f"signature moment selector {sig['selector']!r} is not on the page"
    return {"status": status, "mode": "art_piece" if art else "site", "metrics": m, "below_floor": findings, "signature_error": sig_error}


def main(argv=None):
    ap = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    ap.add_argument("--probe", required=True, help="desktop browser_probe.js JSON")
    ap.add_argument("--plan")
    a = ap.parse_args(argv)
    probe = json.load(open(a.probe, encoding="utf-8"))
    plan = json.load(open(a.plan, encoding="utf-8")) if a.plan else None
    out = check(probe.get("craft") or probe, plan, probe.get("signature_found"))
    print(json.dumps(out, ensure_ascii=False, indent=2))
    return 0 if out["status"] == "PASS" and not out["signature_error"] else 1


if __name__ == "__main__":
    sys.exit(main())
