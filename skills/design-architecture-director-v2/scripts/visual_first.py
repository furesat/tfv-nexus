#!/usr/bin/env python3
"""Visual-First 2.3.2 (STAR 1.0.1): optional intuition-first VIRE with sealed visual decision before coding.

The script validates evidence files and comparison provenance, not subjective beauty.
It cannot independently establish that a PNG actually came from an image tool or a
browser. 1.0.1 closes the cheapest fakes: blank or single-colour images, a
"screenshot" that is the artboard itself, filler review text, and a site that is
swapped after approval. Release also runs the dark-pattern and generic-template
scans on the reviewed site source.
"""
from __future__ import annotations

import argparse
import datetime
import hashlib
import json
import sys
from pathlib import Path

from art_direction import prompt as art_prompt, seed as seed_art, validate as validate_art
from no_stock_icons import check_text as icon_policy_findings
import vire
import anti_generic
import ethics_scan
import global_style
import house_style
from originality import broken_promises, originality_errors
from text_quality import evidence_text_errors

WEB_TEXT_EXT = frozenset((".html", ".htm", ".css", ".js", ".jsx", ".ts", ".tsx", ".vue", ".svelte"))
WEB_ASSET_EXT = frozenset((".svg", ".png", ".jpg", ".jpeg", ".webp", ".avif", ".woff", ".woff2"))
SOURCE_EXCLUDE = frozenset((".git", ".next", "node_modules", "dist", "build", "coverage", "visual-first", "__pycache__"))

def audit_sources(root):
    """Return stable site source fingerprint and obvious emoji/stock icon findings."""
    root = Path(root).resolve()
    if not root.exists():
        raise ValueError("Website source root not found: " + str(root))
    paths = [root] if root.is_file() else root.rglob("*")
    picked = []
    for item in paths:
        if not item.is_file() or item.suffix.lower() not in WEB_TEXT_EXT | WEB_ASSET_EXT:
            continue
        if any(part in SOURCE_EXCLUDE for part in item.parts):
            continue
        if item.name.lower().startswith(("screenshot-", "website-screenshot", "actual-", "diff-", "overlay-", "visual-reference", "first.png", "second.png")):
            continue
        picked.append(item)
    picked.sort()
    if not picked:
        raise ValueError("No website source files found under " + str(root))
    digest = hashlib.sha256()
    violations = []
    for path in picked:
        relative = path.relative_to(root).as_posix() if root.is_dir() else path.name
        digest.update(relative.encode("utf8") + b"\0" + sha(path).encode("ascii") + b"\n")
        if path.suffix.lower() in WEB_TEXT_EXT:
            for problem in icon_policy_findings(path.read_text(encoding="utf8"), html_source=path.suffix.lower() in (".html", ".htm")):
                violations.append(relative + ": " + problem)
    return digest.hexdigest(), violations, len(picked)



# Share of strong edge pixels below which an image shows no text, shapes or photo
# detail. A real artboard or browser capture with a single word of text measures
# ~7x above this; a flat colour or a smooth gradient measures 0.
BLANK_EDGE_SHARE = 0.00005
IDENTICAL_DELTA = 0.003


def image_content_errors(path, label):
    """Reject blank, single-colour or detail-free images (cheap fakes).

    A bounded check: it cannot tell a real artboard from any other detailed image.
    """
    from PIL import Image, ImageFilter
    with Image.open(path) as im:
        rgb = im.convert("RGB")
    grey = rgb.convert("L")
    edges = grey.filter(ImageFilter.FIND_EDGES)
    if edges.width > 16 and edges.height > 16:
        edges = edges.crop((4, 4, edges.width - 4, edges.height - 4))
    hist = edges.histogram()
    strong = sum(hist[24:]) / max(1, sum(hist))
    colours = len(rgb.resize((160, 100)).quantize(64).getcolors() or [])
    errors = []
    if colours <= 2 or strong < BLANK_EDGE_SHARE:
        errors.append(f"{label}_BLANK_OR_FLAT: the image has no visible text, shapes or photo detail (edge share {strong:.6f}, colours {colours}); attach the real generated artboard or browser capture")
    return errors


def site_html_errors(site_root, justification=""):
    """Dark-pattern BLOCKERs and generic-template FAILs in the site's HTML files."""
    root = Path(site_root).resolve()
    files = [root] if root.is_file() else sorted(p for p in root.rglob("*") if p.suffix.lower() in (".html", ".htm")
                                                and not any(part in SOURCE_EXCLUDE for part in p.parts))
    errors = []
    for path in files:
        html = path.read_text(encoding="utf8", errors="replace")
        rel = path.name if root.is_file() else path.relative_to(root).as_posix()
        for f in ethics_scan.scan_html(html):
            if f["severity"] == "BLOCKER":
                errors.append(f"DARK_PATTERN: {rel}:{f['line']}: {f['kind']} {f['match']!r}")
        for f in anti_generic.review_html(html, justification)["findings"]:
            if f["severity"] == "FAIL":
                errors.append(f"GENERIC_TEMPLATE: {rel}: {f['kind']}: {f['detail'][:200]}")
    return errors


HOUSE_BASELINE = Path(__file__).resolve().parents[1] / "references/studio/HOUSE_STYLE_BASELINE_2026_11_19.json"


def originality_gate_errors(plan, plan_path, site_root, portfolio=None):
    """1.0.2 release rules: global AI defaults, portfolio house style, promises, source motifs."""
    errors = []
    g = global_style.check(site_root, plan)
    errors.extend(f"GLOBAL_AI_STYLE: {f['detail']}" for f in g["findings"] if f["severity"] == "FAIL")
    dm = plan.get("design_memory") or {}
    root = portfolio or dm.get("portfolio_root")
    if root and not Path(root).is_absolute():
        root = str((Path(plan_path).parent / root).resolve())
    if not root or not Path(root).exists():
        root = str(HOUSE_BASELINE)
    site = Path(site_root)
    html = site / "index.html" if site.is_dir() else site
    od = dm.get("owner_directed") or {}
    owner = list(od.get("traits", [])) if str(od.get("source", "")).startswith("USER_GIVEN") else []
    h = house_style.check(root, html, owner_directed=owner)
    errors.extend(f"HOUSE_STYLE: {f['kind']}: {f['detail']}" for f in h["findings"] if f["severity"] == "FAIL")
    for trait in broken_promises(plan, h["candidate_traits"]):
        errors.append(f"BROKEN_PROMISE: design_memory.breaks says '{trait}' is removed, but the built site still shows it")
    errors.extend("SOURCE_MOTIF_MISSING: " + e for e in originality_errors(plan))
    return errors, {"global": g["status"], "house": h["status"], "portfolio": Path(root).name, "global_traits": g["counted"]}


def stamp():
    return datetime.datetime.now(datetime.timezone.utc).isoformat()


def sha(path):
    return hashlib.sha256(Path(path).read_bytes()).hexdigest()


def read(path):
    return json.loads(Path(path).read_text(encoding="utf8"))


def write(path, obj):
    path = Path(path)
    path.parent.mkdir(parents=True, exist_ok=True)
    path.write_text(json.dumps(obj, ensure_ascii=False, indent=2) + "\n", encoding="utf8")


def file(project):
    return Path(project).resolve() / "visual-first" / "visual-first.json"


def emit(out, rc=0):
    print(json.dumps(out, ensure_ascii=False, indent=2))
    return rc


def checked(project):
    p = file(project)
    if not p.is_file():
        raise ValueError("Visual-first manifest missing: run init after choosing direction.")
    m = read(p)
    plan_file = Path(m["plan"])
    if not plan_file.is_file() or sha(plan_file) != m["plan_sha256"]:
        raise ValueError("Design plan changed or missing: replan and regenerate reference.")
    if not any(d.get("id") == m["direction"] for d in read(plan_file).get("directions", [])):
        raise ValueError("Chosen direction changed.")
    return m


def art_errors(m):
    errors = []
    p = Path(m["art_direction"])
    if not p.is_file():
        return ["MISSING_ART_DIRECTION"]
    try:
        errors.extend(validate_art(read(p), read(m["plan"])))
    except (ValueError, TypeError, KeyError):
        return ["INVALID_ART_DIRECTION"]
    if not m.get("art_sha256"):
        errors.append("ART_DIRECTION_NOT_PREPARED")
    elif sha(p) != m["art_sha256"]:
        errors.append("ART_DIRECTION_CHANGED_REPREPARE")
    return errors


def reference_errors(m):
    errors = art_errors(m)
    p = m.get("reference")
    if not p or not Path(p).is_file():
        errors.append("MISSING_REAL_REFERENCE")
    elif sha(p) != m.get("reference_sha256"):
        errors.append("REFERENCE_CHANGED")
    return errors


def run(args):
    if args.action == "init":
        p = Path(args.plan).resolve()
        plan = read(p)
        from design_plan import validate
        errors, warnings = validate(plan)
        if errors:
            raise ValueError("Design plan invalid: " + "; ".join(errors[:6]))
        chosen = (plan.get("selection") or {}).get("chosen")
        if not any(d.get("id") == chosen for d in plan.get("directions", [])):
            raise ValueError("Choose a valid direction before rendering.")
        dest = file(args.project)
        if dest.exists():
            raise ValueError("Existing visual-first evidence cannot be silently overwritten.")
        art = seed_art(plan, args.project)
        if args.vire == "on":
            vire.init(args.project)
        write(dest, {
            "schema": "visual-first/1.2", "plan": str(p), "plan_sha256": sha(p),
            "vire_enabled": args.vire == "on",
            "direction": chosen, "art_direction": str(art), "art_sha256": None,
            "prompt": str(dest.parent / "generate-desktop.txt"), "reference": None,
            "reference_sha256": None, "reference_source": None,
            "actual": None, "audit": None, "audits": [],
            "review": None, "stage": "FIRST_INTUITION" if args.vire == "on" else "AWAITING_ART_DIRECTION", "created_at": stamp()
        })
        return emit({"status": "FIRST_INTUITION" if args.vire == "on" else "AWAITING_ART_DIRECTION",
                     "art_direction": str(art),
                     "first_intuition": str(vire.root(args.project) / "first-intuition.json") if args.vire == "on" else None,
                     "next": "Fill initial intuition, then prepare; write detailed art direction only AFTER visual reflection."
                         if args.vire == "on" else "Fill art-direction.json, then prepare.",
                     "plan_warnings": warnings})

    m = checked(args.project)
    dest = file(args.project)
    if args.action == "prepare":
        if m.get("reference"):
            raise ValueError("Reference already attached; redesign requires a deliberate REIMAGINE decision.")
        if m.get("vire_enabled"):
            output = vire.prepare(args.project, read(m["plan"]))
            m["stage"] = "RENDER_READY"
            write(dest, m)
            return emit({"status": "RENDER_READY", "prompt": output,
                         "note": "Intuition preserved without premature aesthetic rationalization."})
        art = read(m["art_direction"])
        problems = validate_art(art, read(m["plan"]))
        if problems:
            return emit({"status": "BLOCKED", "errors": problems}, 2)
        Path(m["prompt"]).write_text(art_prompt(art, read(m["plan"])), encoding="utf8")
        m["art_sha256"] = sha(m["art_direction"])
        m["stage"] = "RENDER_READY"
        write(dest, m)
        return emit({"status": "RENDER_READY", "prompt": m["prompt"],
                     "limits": "This does not prove the research was read or the art is beautiful."})

    if args.action == "finalize-art":
        if not m.get("vire_enabled"):
            raise ValueError("finalize-art is for VIRE mode; legacy completes art direction at prepare.")
        if not m.get("reference"):
            raise ValueError("Visual reference must be materialized before reasoned art-direction sign-off.")
        veto = vire.status_errors(args.project, m.get("reference_sha256"))
        if veto:
            return emit({"status": "BLOCKED", "errors": veto}, 2)
        problems = validate_art(read(m["art_direction"]), read(m["plan"]))
        if problems:
            return emit({"status": "BLOCKED", "errors": problems}, 2)
        m["art_sha256"] = sha(m["art_direction"])
        m["stage"] = "READY_TO_BUILD"
        write(dest, m)
        return emit({"status": "READY_TO_BUILD", "art_direction_sha256": m["art_sha256"]})

    if args.action == "gate":
        errors = (
            vire.render_errors(args.project) if m.get("vire_enabled") and args.phase == "render"
            else art_errors(m) if args.phase == "render"
            else reference_errors(m)
        )
        if m.get("vire_enabled") and args.phase != "render":
            errors.extend(vire.status_errors(args.project, m.get("reference_sha256")))
        if args.phase == "release":
            if not args.site_root:
                errors.append("MISSING_SOURCE_ICON_AUDIT")
            else:
                try:
                    site_hash, icon_issues, count = audit_sources(args.site_root)
                    errors.extend("FORBIDDEN_UI_ICON: " + issue for issue in icon_issues)
                    # 1.0.1: release is bound to the site that was compared and approved.
                    reviewed = (m.get("review") or {}).get("audited_site_sha256") or (m.get("audit") or {}).get("site_source_sha256")
                    if reviewed and site_hash != reviewed:
                        errors.append("SITE_CHANGED_AFTER_REVIEW: the site source differs from the one screenshotted and approved; capture, compare and review again")
                    plan = read(m["plan"])
                    reason = str(((plan.get("anti_generic") or {}).get("justifications") or {}).get(m.get("direction"), "") or "")
                    errors.extend(site_html_errors(args.site_root, reason))
                    more, originality_report = originality_gate_errors(plan, m["plan"], args.site_root, args.portfolio)
                    errors.extend(more)
                except ValueError as err:
                    errors.append("SOURCE_AUDIT_FAILED: " + str(err))
            audits = m.get("audits") or []
            if len(audits) < 2:
                errors.append("MISSING_VISUAL_REPAIR_ITERATION")
            if not m.get("audit"):
                errors.append("MISSING_BROWSER_SCREENSHOT_COMPARISON")
            elif not m["audit"].get("dimensions_match"):
                errors.append("VIEWPORT_MISMATCH")
            if not m.get("review") or m["review"].get("decision") != "approve":
                errors.append("MISSING_APPROVED_VISUAL_REVIEW")
            elif m["review"].get("audited_sha256") != m["audit"].get("actual_sha256"):
                errors.append("STALE_VISUAL_REVIEW")
            else:
                errors.extend(evidence_text_errors({"notes": m["review"].get("notes", ""),
                                                    "changes": m["review"].get("changes_since_previous_round", "")}, "review"))
            if m.get("audit") and m["audit"].get("suspicious_identical_files"):
                errors.append("SCREENSHOT_IS_THE_ARTBOARD")
            if args.require_human:
                errors.append("HUMAN_REVIEW_NOT_INDEPENDENTLY_VERIFIABLE")
        learning = None
        if args.phase == "release" and not errors and m.get("vire_enabled"):
            learning = vire.learn(args.project, m)
        return emit({"status": "BLOCKED" if errors else "PASS", "errors": errors,
                     "vire_learning": learning, "originality": locals().get("originality_report"),
                     "limits": "This is a structural gate, not a beauty, accessibility or user-test certification."},
                    2 if errors else 0)

    if args.action == "attach":
        errors = vire.render_errors(args.project) if m.get("vire_enabled") else art_errors(m)
        if errors:
            return emit({"status": "BLOCKED", "errors": errors}, 2)
        p = Path(args.reference).resolve()
        if not p.is_file():
            raise ValueError("A real reference image is required; a prompt is not an image.")
        from PIL import Image
        with Image.open(p) as im:
            im.verify()
        with Image.open(p) as im:
            if min(im.size) < 320:
                raise ValueError("Artboard dimensions too small.")
            dims = list(im.size)
        blank = image_content_errors(p, "ARTBOARD")
        if blank:
            return emit({"status": "BLOCKED", "errors": blank}, 2)
        if m.get("reference"):
            raise ValueError("A different reference requires a fresh design run.")
        if m.get("vire_enabled"):
            vire.attached(args.project, p)
        m.update(reference=str(p), reference_sha256=sha(p),
                 reference_source=args.source, size=dims,
                 stage="BLIND_REVIEW_REQUIRED" if m.get("vire_enabled") else "REFERENCE_READY")
        write(dest, m)
        return emit({"status": "ATTACHED", "dimensions": dims,
                     "sha256": m["reference_sha256"], "source": args.source,
                     "next": "Open only vire/blind-review-prompt.md and the image, record blind observation before the intention is revealed."
                       if m.get("vire_enabled") else "Implement from visual reference."})

    if args.action == "compare":
        errors = reference_errors(m)
        if m.get("vire_enabled"):
            errors.extend(vire.status_errors(args.project, m.get("reference_sha256")))
        if errors:
            return emit({"status": "BLOCKED", "errors": errors}, 2)
        if len(args.capture_details.strip()) < 25:
            raise ValueError("Capture details must state browser/URL/viewport context; do not fabricate.")
        actual = Path(args.actual).resolve()
        if not actual.is_file():
            raise ValueError("No actual screenshot file supplied.")
        actual_sha = sha(actual)
        blank = image_content_errors(actual, "SCREENSHOT")
        if blank:
            return emit({"status": "BLOCKED", "errors": blank}, 2)
        site_hash, icon_issues, source_file_count = audit_sources(args.site_root)
        if icon_issues:
            return emit({"status": "BLOCKED", "errors": icon_issues}, 2)
        if m.get("audits") and site_hash == m["audits"][-1]["site_source_sha256"]:
            raise ValueError("Website source has not changed since the last screenshot; repair the site code/assets first.")
        if m.get("audits") and actual_sha == m["audits"][-1]["actual_sha256"]:
            raise ValueError("Repeated screenshot is not evidence of a repair iteration.")
        from PIL import Image, ImageChops, ImageStat
        with Image.open(m["reference"]) as reference, Image.open(actual) as browser:
            reference = reference.convert("RGB")
            browser = browser.convert("RGB")
            same_size = reference.size == browser.size
            width = min(reference.width, browser.width)
            height = min(reference.height, browser.height)
            if width <= 0 or height <= 0:
                raise ValueError("Invalid screenshot dimensions.")
            r = reference.crop((0, 0, width, height))
            b = browser.crop((0, 0, width, height))
            diff = ImageChops.difference(r, b)
            distance = sum(ImageStat.Stat(diff).mean) / 3 / 255
            low = sum(ImageStat.Stat(ImageChops.difference(
                r.resize((16, 16)), b.resize((16, 16)))).mean) / 3 / 255
            if actual_sha == m["reference_sha256"] or (same_size and distance < IDENTICAL_DELTA):
                return emit({"status": "BLOCKED", "errors": [
                    f"SCREENSHOT_IS_THE_ARTBOARD: the capture is (nearly) the reference image itself (mean delta {distance:.5f}); a browser render of real code never matches the artboard pixel for pixel"]}, 2)
            number = len(m.get("audits") or []) + 1
            folder = dest.parent
            diff.save(folder / f"diff-desktop-round-{number:02}.png")
            overlay = Image.blend(r, b, .5)
            overlay.save(folder / f"overlay-desktop-round-{number:02}.png")
            # Most recent outputs also get predictable names for delivery.
            diff.save(folder / "diff-desktop.png")
            overlay.save(folder / "overlay-desktop.png")

        audit = {
            "status": "REVIEW_REQUIRED", "round": number,
            "actual_sha256": actual_sha, "actual_path": str(actual),
            "site_source_sha256": site_hash, "site_root": str(Path(args.site_root).resolve()),
            "source_file_count": source_file_count,
            "capture_details": args.capture_details.strip(),
            "capture_basis": "DECLARED_BROWSER_CAPTURE",
            "dimensions_match": same_size,
            "mean_rgb_delta": round(distance, 5),
            "composition_delta": round(low, 5),
            "suspicious_identical_files": actual_sha == m["reference_sha256"] or (same_size and distance < IDENTICAL_DELTA),
            "created_at": stamp(),
            "note": "Pixel diff and self-declared capture; inspect emotional impact, type, image crops, functionality."
        }
        m["actual"] = str(actual)
        m["audit"] = audit
        m.setdefault("audits", []).append(audit)
        m["review"] = None
        m["stage"] = "REVIEW_REQUIRED"
        write(dest, m)
        write(dest.parent / "comparison-desktop.json", audit)
        return emit(audit)

    if args.action == "review":
        audit = m.get("audit")
        if not audit:
            raise ValueError("Capture and compare an actual website screenshot first.")
        if len(args.notes.strip()) < 25:
            raise ValueError("Write a concrete visual review of composition, typography and feeling.")
        filler = evidence_text_errors({"notes": args.notes, "changes": args.changes or ""}, "review")
        if filler:
            raise ValueError("; ".join(filler))
        if args.decision == "approve":
            if len(m.get("audits", [])) < 2:
                raise ValueError("Approve only after a real screenshot -> repair -> second screenshot comparison.")
            if audit.get("suspicious_identical_files"):
                raise ValueError("Mockup and screenshot identical files: approval forbidden.")
            if not audit.get("dimensions_match"):
                raise ValueError("Reference and screenshot viewports differ.")
            if not args.changes or len(args.changes.strip()) < 25:
                raise ValueError("Document concrete changes made between the comparison rounds.")
        m["review"] = {
            "decision": args.decision, "notes": args.notes.strip(),
            "changes_since_previous_round": (args.changes or "").strip(),
            "audited_sha256": audit["actual_sha256"],
            "audited_site_sha256": audit.get("site_source_sha256"),
            "at": stamp(), "basis": "DECLARED_REVIEW_NOT_INDEPENDENT_HUMAN"
        }
        m["stage"] = "REVIEWED" if args.decision == "approve" else "REVISE_REQUIRED"
        write(dest, m)
        return emit({"status": "REVIEW_RECORDED", "decision": args.decision,
                     "basis": "Self-declared review; independent human verification NOT_RUN. Learning is written only after the release gate passes."})

    if args.action == "status":
        return emit(m)
    raise ValueError("Unknown command")


def main():
    ap = argparse.ArgumentParser()
    sub = ap.add_subparsers(dest="action", required=True)
    init = sub.add_parser("init")
    init.add_argument("--plan", required=True)
    init.add_argument("--project", required=True)
    init.add_argument("--vire", choices=("on", "off"), default="on",
                      help="VIRE is on by default; off preserves legacy 2.3.1 workflow.")
    for name in ("prepare", "finalize-art", "gate", "attach", "compare", "review", "status"):
        sub.add_parser(name).add_argument("--project", required=True)
    gate = sub.choices["gate"]
    gate.add_argument("--phase", choices=("render", "build", "release"), required=True)
    gate.add_argument("--site-root", help="Required on release: scan real site source for emoji and off-the-shelf icon packs.")
    gate.add_argument("--portfolio", help="Release: portfolio folder (or house-style baseline JSON) to compare with; default plan.design_memory.portfolio_root, else the bundled baseline.")
    gate.add_argument("--require-human", action="store_true",
                      help="Deliberately blocks because a CLI cannot prove a human reviewed it.")
    attach = sub.choices["attach"]
    attach.add_argument("--reference", required=True)
    attach.add_argument("--source", choices=("image_gen", "human_upload", "licensed_mockup"), required=True)
    compare = sub.choices["compare"]
    compare.add_argument("--actual", required=True)
    compare.add_argument("--capture-details", required=True)
    compare.add_argument("--site-root", required=True, help="Real website source directory, excluding visual-first reference output.")
    review = sub.choices["review"]
    review.add_argument("--decision", choices=("approve", "revise"), required=True)
    review.add_argument("--notes", required=True)
    review.add_argument("--changes")
    try:
        return run(ap.parse_args())
    except (ValueError, OSError, ImportError, KeyError, TypeError) as exc:
        print(json.dumps({"status": "ERROR", "error": str(exc)}), file=sys.stderr)
        return 2


if __name__ == "__main__":
    sys.exit(main())
