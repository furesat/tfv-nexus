#!/usr/bin/env python3
"""Visual-First 2.3.1: chosen plan -> art rationale -> image -> code -> screenshots -> repair.

The script validates evidence files and comparison provenance, not subjective beauty.
It cannot independently establish that a PNG actually came from a browser.
"""
from __future__ import annotations

import argparse
import datetime
import hashlib
import json
import sys
from pathlib import Path

from art_direction import prompt as art_prompt, seed as seed_art, validate as validate_art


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
        write(dest, {
            "schema": "visual-first/1.1", "plan": str(p), "plan_sha256": sha(p),
            "direction": chosen, "art_direction": str(art), "art_sha256": None,
            "prompt": str(dest.parent / "generate-desktop.txt"), "reference": None,
            "reference_sha256": None, "reference_source": None,
            "actual": None, "audit": None, "audits": [],
            "review": None, "stage": "AWAITING_ART_DIRECTION", "created_at": stamp()
        })
        return emit({"status": "AWAITING_ART_DIRECTION", "art_direction": str(art),
                     "next": "Fill the entire art-direction.json, then run prepare.",
                     "plan_warnings": warnings})

    m = checked(args.project)
    dest = file(args.project)
    if args.action == "prepare":
        if m.get("reference"):
            raise ValueError("Reference already attached; changing art direction requires a new run.")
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

    if args.action == "gate":
        errors = art_errors(m) if args.phase == "render" else reference_errors(m)
        if args.phase == "release":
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
            if args.require_human:
                errors.append("HUMAN_REVIEW_NOT_INDEPENDENTLY_VERIFIABLE")
        return emit({"status": "BLOCKED" if errors else "PASS", "errors": errors,
                     "limits": "This is a structural gate, not a beauty, accessibility or user-test certification."},
                    2 if errors else 0)

    if args.action == "attach":
        errors = art_errors(m)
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
        if m.get("reference"):
            raise ValueError("A different reference requires a fresh design run.")
        m.update(reference=str(p), reference_sha256=sha(p),
                 reference_source=args.source, size=dims, stage="REFERENCE_READY")
        write(dest, m)
        return emit({"status": "ATTACHED", "dimensions": dims,
                     "sha256": m["reference_sha256"], "source": args.source})

    if args.action == "compare":
        errors = reference_errors(m)
        if errors:
            return emit({"status": "BLOCKED", "errors": errors}, 2)
        if len(args.capture_details.strip()) < 25:
            raise ValueError("Capture details must state browser/URL/viewport context; do not fabricate.")
        actual = Path(args.actual).resolve()
        if not actual.is_file():
            raise ValueError("No actual screenshot file supplied.")
        actual_sha = sha(actual)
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
            "capture_details": args.capture_details.strip(),
            "capture_basis": "DECLARED_BROWSER_CAPTURE",
            "dimensions_match": same_size,
            "mean_rgb_delta": round(distance, 5),
            "composition_delta": round(low, 5),
            "suspicious_identical_files": actual_sha == m["reference_sha256"],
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
            "at": stamp(), "basis": "DECLARED_REVIEW_NOT_INDEPENDENT_HUMAN"
        }
        m["stage"] = "REVIEWED" if args.decision == "approve" else "REVISE_REQUIRED"
        write(dest, m)
        return emit({"status": "REVIEW_RECORDED", "decision": args.decision,
                     "basis": "Self-declared review; independent human verification NOT_RUN."})

    if args.action == "status":
        return emit(m)
    raise ValueError("Unknown command")


def main():
    ap = argparse.ArgumentParser()
    sub = ap.add_subparsers(dest="action", required=True)
    init = sub.add_parser("init")
    init.add_argument("--plan", required=True)
    init.add_argument("--project", required=True)
    for name in ("prepare", "gate", "attach", "compare", "review", "status"):
        sub.add_parser(name).add_argument("--project", required=True)
    gate = sub.choices["gate"]
    gate.add_argument("--phase", choices=("render", "build", "release"), required=True)
    gate.add_argument("--require-human", action="store_true",
                      help="Deliberately blocks because a CLI cannot prove a human reviewed it.")
    attach = sub.choices["attach"]
    attach.add_argument("--reference", required=True)
    attach.add_argument("--source", choices=("image_gen", "human_upload", "licensed_mockup"), required=True)
    compare = sub.choices["compare"]
    compare.add_argument("--actual", required=True)
    compare.add_argument("--capture-details", required=True)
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
