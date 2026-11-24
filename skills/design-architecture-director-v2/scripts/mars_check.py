#!/usr/bin/env python3
"""MARS one-command release check. Run it, paste its table, obey its STATE.

    python3 <skill>/scripts/mars_check.py --site ./site [--plan ./site/design-plan.json]
        [--portfolio ./tasarimlar] [--project ./site] [--probe desktop.json --probe mobile.json]

No copying needed: run it by absolute path from the skill folder. Every check runs, and
every row ends PASS, FAIL or BLOCKED with a reason; nothing is left blank or skipped.
It writes mars-report.md and mars-report.json next to the site (or into --out).

STATE: RELEASE_OK (exit 0) only when every row is PASS. FAIL (exit 1) and BLOCKED (exit 2)
both mean: do not publish, deploy or call it released. A report written by hand, or a
table with empty cells, is not a MARS run.
"""
from __future__ import annotations

import argparse
import hashlib
import json
import re
import subprocess
import sys
from datetime import datetime, timezone
from pathlib import Path

HERE = Path(__file__).resolve().parent
sys.path.insert(0, str(HERE))
sys.dont_write_bytecode = True  # the skill folder may be read-only

WEB = (".html", ".htm", ".css", ".js", ".mjs", ".svg")
SKIP = {".git", "node_modules", "visual-first", "__pycache__", "dist", "build", ".mars"}
VIEWPORTS = {"desktop": (1440, 900), "mobile": (390, 844)}
VERSION = (HERE.parent / "VERSION.md").read_text(encoding="utf-8").split()[0] if (HERE.parent / "VERSION.md").is_file() else "?"


def files(root):
    return sorted(p for p in root.rglob("*") if p.is_file() and not any(s in p.parts for s in SKIP))


def site_sha(root):
    h = hashlib.sha256()
    for p in files(root):
        if p.name.startswith("mars-report"):
            continue
        h.update(p.relative_to(root).as_posix().encode() + b"\0" + hashlib.sha256(p.read_bytes()).digest())
    return h.hexdigest()


class Row:
    def __init__(self, check, tool):
        self.check, self.tool, self.status, self.items, self.note = check, tool, "PASS", [], ""

    def fail(self, items):
        if items:
            self.status = "FAIL"
            self.items.extend(items)
        return self

    def block(self, why):
        self.status, self.note = "BLOCKED", why
        return self


def run_row(rows, check, tool, fn):
    row = Row(check, tool)
    try:
        fn(row)
    except Exception as err:  # a crashed check is never a pass
        row.block(f"check crashed: {type(err).__name__}: {str(err)[:200]}")
    rows.append(row)
    return row


def load_plan(path):
    if not path or not Path(path).is_file():
        return None, "design-plan.json not found (run design_plan.py init, then fill it)"
    try:
        return json.loads(Path(path).read_text(encoding="utf-8")), None
    except json.JSONDecodeError as err:
        return None, f"design-plan.json is not valid JSON: {err.msg} line {err.lineno}"


def owner_traits(plan):
    od = ((plan or {}).get("design_memory") or {}).get("owner_directed") or {}
    return list(od.get("traits", [])) if str(od.get("source", "")).startswith("USER_GIVEN") else []


def browser_probes(site, out, given, sig_selector=None):
    """Return {viewport: probe-dict} from Playwright, or from probe JSON the host browser produced."""
    if given:
        probes = {}
        for p in given:
            data = json.loads(Path(p).read_text(encoding="utf-8"))
            w = (data.get("viewport") or {}).get("width", 0)
            probes["mobile" if w and w < 700 else "desktop"] = data
        return probes, None
    try:
        from playwright.sync_api import sync_playwright
    except ImportError:
        return None, ("no Playwright here: open index.html in your own browser tool at 1440x900 and 390x844, "
                      "evaluate scripts/browser_probe.js captureStudioState(), save each result as JSON and pass --probe FILE twice")
    probe_js = (HERE / "browser_probe.js").read_text(encoding="utf-8")
    probes = {}
    with sync_playwright() as pw:
        try:
            browser = pw.chromium.launch()
        except Exception:
            try:
                browser = pw.chromium.launch(executable_path="/usr/bin/google-chrome")
            except Exception as err:
                return None, f"Playwright is installed but no browser starts ({str(err)[:120]}); run `python3 -m playwright install chromium` or use --probe"
        for name, (w, h) in VIEWPORTS.items():
            page = browser.new_page(viewport={"width": w, "height": h})
            errors = []
            page.on("pageerror", lambda e, errors=errors: errors.append(str(e)[:200]))
            page.goto((site / "index.html").resolve().as_uri(), wait_until="load")
            page.wait_for_timeout(800)
            page.evaluate("window.scrollTo(0, document.body.scrollHeight)")  # let scroll reveals run
            page.wait_for_timeout(500)
            page.evaluate("window.scrollTo(0, 0)")
            shot = out / f"mars-{name}.png"
            page.screenshot(path=str(shot), full_page=True)
            data = page.evaluate("(() => {" + probe_js + "\nreturn captureStudioState();})()")
            if sig_selector:
                try:
                    data["signature_found"] = page.query_selector(sig_selector) is not None
                except Exception:
                    data["signature_found"] = False
            data["js_errors"], data["screenshot"] = errors, str(shot)
            probes[name] = data
            page.close()
        browser.close()
    return probes, None


def main(argv=None):
    ap = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    ap.add_argument("--site", required=True, help="site folder containing index.html")
    ap.add_argument("--plan", help="design-plan.json (default: <site>/design-plan.json)")
    ap.add_argument("--portfolio", help="folder of earlier designs; default is the bundled house-style baseline")
    ap.add_argument("--project", help="visual-first/VIRE project folder (default: the site folder)")
    ap.add_argument("--probe", action="append", default=[], help="browser_probe.js JSON from a host browser (desktop and mobile)")
    ap.add_argument("--out", help="where to write mars-report.* and screenshots (default: the site folder)")
    a = ap.parse_args(argv)

    site = Path(a.site).resolve()
    if site.is_file():
        site = site.parent
    out = Path(a.out).resolve() if a.out else site
    out.mkdir(parents=True, exist_ok=True)
    plan_path = Path(a.plan).resolve() if a.plan else site / "design-plan.json"
    project = Path(a.project).resolve() if a.project else site
    rows = []

    if not (site / "index.html").is_file():
        print(f"MARS {VERSION} · STATE: BLOCKED · no index.html in {site}")
        return 2

    import anti_generic
    import design_plan
    import ethics_scan
    import global_style
    import house_style
    from no_stock_icons import check_text as icon_findings
    from originality import broken_promises, originality_errors
    from site_qa import local_dependencies
    from validate_ui_icons import suspicious

    plan, plan_problem = load_plan(plan_path)
    html_files = [p for p in files(site) if p.suffix.lower() in (".html", ".htm")]
    web_files = [p for p in files(site) if p.suffix.lower() in WEB]
    chosen = ((plan or {}).get("selection") or {}).get("chosen")
    reason = str((((plan or {}).get("anti_generic") or {}).get("justifications") or {}).get(chosen, "") or "")
    house = {}

    def c_plan(r):
        if plan_problem:
            return r.block(plan_problem)
        try:
            errors, _ = design_plan.validate(plan)
        except (AttributeError, TypeError, KeyError, ValueError) as err:
            return r.fail([f"plan structure unreadable ({type(err).__name__}); start from design_plan.py init"])
        r.fail([e for e in errors if not e.startswith("originality")])

    def c_originality(r):
        if plan_problem:
            return r.block("needs design-plan.json")
        r.fail(originality_errors(plan))

    def c_global(r):
        g = global_style.check(site, plan)
        r.note = f"{len(g['counted'])} world AI-default traits"
        r.fail([f"{f['detail']}" for f in g["findings"] if f["severity"] == "FAIL"])

    def c_house(r):
        root = Path(a.portfolio).resolve() if a.portfolio else Path(__file__).resolve().parents[1] / "references/studio/HOUSE_STYLE_BASELINE_2026_11_19.json"
        h = house_style.check(root, site / "index.html", exclude=(site.name,), owner_directed=owner_traits(plan))
        house.update(h)
        r.note = "portfolio " + (root.name if a.portfolio else "baseline (pass --portfolio for the real one)")
        r.fail([f"{f['kind']}: {f['detail']}" for f in h["findings"] if f["severity"] == "FAIL"])

    def c_promises(r):
        if plan_problem:
            return r.block("needs design-plan.json")
        if not house:
            return r.block("house-style check did not run")
        r.fail([f"plan says '{t}' is removed, the site still shows it" for t in broken_promises(plan, house["candidate_traits"])])

    def c_icons(r):
        found = []
        for p in web_files:
            text = p.read_text(encoding="utf-8", errors="replace")
            rel = p.relative_to(site).as_posix()
            for f in icon_findings(text, html_source=p.suffix.lower() in (".html", ".htm")):
                found.append(f"{rel}: glyphs {' '.join(suspicious(text))}" if f.startswith("Emoji/decorative") else f"{rel}: {f[:160]}")
        r.fail(sorted(set(found)))

    def c_ethics(r):
        r.fail([f"{p.relative_to(site).as_posix()}:{f['line']} {f['kind']} {f['match']!r}"
                for p in html_files for f in ethics_scan.scan_html(p.read_text(encoding="utf-8", errors="replace"))
                if f["severity"] == "BLOCKER"])

    def c_generic(r):
        r.fail([f"{p.relative_to(site).as_posix()}: {f['kind']}: {f['detail'][:160]}"
                for p in html_files for f in anti_generic.review_html(p.read_text(encoding="utf-8", errors="replace"), reason)["findings"]
                if f["severity"] == "FAIL"])

    def c_assets(r):
        missing = []
        for p in html_files:
            try:
                local_dependencies(p, site)
            except ValueError as err:
                missing.append(f"{p.relative_to(site).as_posix()}: {err}")
        css_refs = []
        for p in web_files:
            if p.suffix.lower() == ".css":
                for u in re.findall(r"url\(\s*['\"]?([^'\")]+)", p.read_text(encoding="utf-8", errors="replace")):
                    if not re.match(r"(data:|https?:|//|#)", u) and not (p.parent / u.split("?")[0]).is_file():
                        css_refs.append(f"{p.relative_to(site).as_posix()}: missing {u}")
        r.fail(missing + css_refs)

    def c_images(r):
        img = (plan or {}).get("images") or {}
        marked = [p.relative_to(site).as_posix() for p in html_files if "data-mars-placeholder" in p.read_text(encoding="utf-8", errors="replace")]
        if str(img.get("status", "")).lower() == "pending" or marked:
            why = img.get("reason") or "placeholders marked data-mars-placeholder"
            return r.block(f"IMAGES_PENDING: {why}. Final images must be files in the site (or the owner's hosted URLs) before release; "
                           "if the generator's output cannot be saved here, ask the owner to download and attach it")
        remote = sorted({m for p in html_files for m in re.findall(r"<img[^>]+src=['\"](https?://[^/'\"]+)", p.read_text(encoding="utf-8", errors="replace"))})
        r.note = ("remote image hosts: " + ", ".join(remote)) if remote else "all images local"

    probes = {}

    def c_browser(r):
        got, why = browser_probes(site, out, a.probe, ((plan or {}).get('signature_moment') or {}).get('selector'))
        if why:
            return r.block(why)
        probes.update(got)
        problems = []
        for name in VIEWPORTS:
            d = got.get(name)
            if not d:
                problems.append(f"{name}: no probe")
                continue
            doc = d.get("document") or {}
            if doc.get("scroll_width", 0) > doc.get("client_width", 0) + 1:
                problems.append(f"{name}: page scrolls sideways ({doc['scroll_width']}px > {doc['client_width']}px)")
            problems.extend(f"{name}: overflows: <{o['tag'].lower()}> {o.get('class_name','')[:40]} {o.get('text','')[:40]!r}" for o in (d.get("overflow") or [])[:8])
            problems.extend(f"{name}: image not loaded: {i['src'][:100]}" for i in d.get("images", []) if not i.get("loaded"))
            problems.extend(f"{name}: JS error: {e}" for e in d.get("js_errors", []))
        r.note = "screenshots: " + ", ".join(Path(d["screenshot"]).name for d in got.values() if d.get("screenshot")) if any(d.get("screenshot") for d in got.values()) else "host-browser probes"
        r.fail(problems)

    def c_craft(r):
        import craft_floor
        d = probes.get("desktop")
        if not d or not d.get("craft"):
            return r.block("needs the desktop browser probe (with craft data from browser_probe.js)")
        found = d.get("signature_found")
        sel = ((plan or {}).get("signature_moment") or {}).get("selector")
        if found is None and sel:
            src = " ".join(p.read_text(encoding="utf-8", errors="replace") for p in html_files)
            token = sel.split()[-1]
            found = (token.lstrip("#.") in src) if token[:1] in "#." else (f"<{token}" in src)
        res = craft_floor.check(d["craft"], plan if not plan_problem else None, found)
        m = res["metrics"]
        r.note = (f"{res['status']}: depth {m['depth']} screens, {m['sections']} sections, {m['type_sizes']} sizes, "
                  f"ratio {m['type_ratio']}, {m['layered']} layered, {m['drawn']} drawn, {m['words']} words")
        items = [f"UNDERDESIGNED {f['axis']} {f['value']} < {f['floor']} ({f['what']}): {f['fix']}" for f in res["below_floor"]] if res["status"] == "FAIL" else []
        if res["signature_error"]:
            items.append("SIGNATURE_MOMENT: " + res["signature_error"])
        if plan_problem:
            items.append("SIGNATURE_MOMENT: needs design-plan.json with signature_moment")
        r.fail(items)

    def c_vire(r):
        state = project / "visual-first" / "visual-first.json"
        if not state.is_file():
            return r.block(f"VIRE not started: python3 {HERE}/visual_first.py init --plan {plan_path} --project {project}, then follow each 'next' step")
        cmd = [sys.executable, "-B", str(HERE / "visual_first.py"), "gate", "--phase", "release", "--project", str(project), "--site-root", str(site)]
        if a.portfolio:
            cmd += ["--portfolio", a.portfolio]
        res = subprocess.run(cmd, capture_output=True, text=True)
        try:
            data = json.loads(res.stdout)
        except json.JSONDecodeError:
            return r.block("visual_first gate gave no JSON: " + (res.stderr or res.stdout)[-200:])
        if data.get("status") != "PASS":
            r.fail(data.get("errors") or [data.get("status", "BLOCKED")])

    checks = [
        ("Design plan", "design_plan.validate", c_plan),
        ("Originality register", "originality", c_originality),
        ("World AI defaults", "global_style", c_global),
        ("Portfolio house style", "house_style", c_house),
        ("Plan promises kept", "originality.broken_promises", c_promises),
        ("Emoji / stock icons", "no_stock_icons + validate_ui_icons", c_icons),
        ("Dark patterns", "ethics_scan", c_ethics),
        ("Landing-page formula", "anti_generic", c_generic),
        ("Local files exist", "site_qa", c_assets),
        ("Images final", "plan.images", c_images),
        ("Browser: desktop + mobile overflow, images, JS", "browser_probe.js", c_browser),
        ("Craft floor (not underdesigned)", "craft_floor", c_craft),
        ("VIRE visual release gate", "visual_first gate --phase release", c_vire),
    ]
    for check, tool, fn in checks:
        run_row(rows, check, tool, fn)

    if any(r.status == "BLOCKED" for r in rows):
        state, rc = "BLOCKED", 2
    elif any(r.status == "FAIL" for r in rows):
        state, rc = "FAIL", 1
    else:
        state, rc = "RELEASE_OK", 0
    digest = site_sha(site)
    stamp = datetime.now(timezone.utc).strftime("%Y-%m-%d %H:%M UTC")
    lines = [f"## MARS {VERSION} check · {site.name} · {stamp}", "",
             f"**STATE: {state}**" + ("" if rc == 0 else " — do not publish or deploy"), "",
             "| Check | Result | Detail |", "|---|---|---|"]
    for r in rows:
        detail = r.note if r.status != "FAIL" else f"{len(r.items)} finding(s): " + "; ".join(r.items[:3])
        lines.append(f"| {r.check} | {r.status} | {(detail or '—').replace('|', '/')[:300]} |")
    lines += ["", f"site sha256 `{digest[:16]}` · generated by scripts/mars_check.py; a hand-written table is not a MARS run.",
              "Source and structural checks only: they do not judge beauty, and NOT_RUN user tests stay NOT_RUN."]
    fails = [r for r in rows if r.items]
    if fails:
        lines += ["", "### Findings"]
        for r in fails:
            lines.append(f"- **{r.check}**")
            lines.extend(f"  - {i}" for i in r.items[:30])
    report = "\n".join(lines) + "\n"
    (out / "mars-report.md").write_text(report, encoding="utf-8")
    (out / "mars-report.json").write_text(json.dumps({
        "mars": VERSION, "state": state, "site": str(site), "site_sha256": digest, "generated_at": stamp,
        "checks": [{"check": r.check, "tool": r.tool, "status": r.status, "note": r.note, "findings": r.items} for r in rows],
    }, ensure_ascii=False, indent=1) + "\n", encoding="utf-8")
    print(report)
    return rc


if __name__ == "__main__":
    sys.exit(main())
