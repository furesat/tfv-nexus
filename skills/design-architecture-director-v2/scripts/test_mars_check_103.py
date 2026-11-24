#!/usr/bin/env python3
"""MARS 1.0.3: one command runs every gate; no row is ever blank or silently skipped."""
import json
import shutil
import tempfile
import unittest
from pathlib import Path

import mars_check

BASE = Path(__file__).resolve().parents[1]
FIRIN = BASE / "examples/adversarial/firin-yildiz"
HOTEL_PLAN = BASE / "examples/design-plan-luxury-hotel.json"
CLEAN = """<!doctype html><html lang="de"><head><meta charset="utf-8"><title>Plätte</title>
<style>body{margin:0;font-family:Georgia,serif;background:#20302b;color:#e9e4d6}main{max-width:60rem;margin:auto;padding:2rem}</style>
</head><body><main><h1>Plätte am See</h1><p>Zwölf Zimmer am Wasser, gebaut wie die alten Salzboote.</p>
<a href="#anfrage">Anfrage senden</a><section id="anfrage"><h2>Anfrage</h2><p>Telefon 06132 0000</p></section></main></body></html>"""


def probe(width, scroll=None):
    return {"viewport": {"width": width, "height": 800},
            "document": {"client_width": width, "scroll_width": scroll or width},
            "images": [], "overflow": [], "js_errors": []}


class MarsCheck(unittest.TestCase):
    def setUp(self):
        self.tmp = Path(tempfile.mkdtemp())

    def tearDown(self):
        shutil.rmtree(self.tmp)

    def site(self, html=CLEAN, plan=True):
        d = self.tmp / "site"
        d.mkdir(exist_ok=True)
        (d / "index.html").write_text(html, encoding="utf-8")
        if plan:
            shutil.copy(HOTEL_PLAN, d / "design-plan.json")
        return d

    def probes(self, desktop_scroll=None, mobile_scroll=None):
        out = []
        for name, w, s in (("d", 1440, desktop_scroll), ("m", 390, mobile_scroll)):
            p = self.tmp / f"{name}.json"
            p.write_text(json.dumps(probe(w, s)))
            out += ["--probe", str(p)]
        return out

    def report(self, site):
        return json.loads((site / "mars-report.json").read_text())

    def test_every_row_has_a_status(self):
        d = self.tmp / "firin"
        shutil.copytree(FIRIN, d)
        rc = mars_check.main(["--site", str(d)] + self.probes())
        rep = self.report(d)
        self.assertEqual(len(rep["checks"]), 13)
        self.assertTrue(all(c["status"] in ("PASS", "FAIL", "BLOCKED") for c in rep["checks"]))
        self.assertNotEqual(rc, 0)
        self.assertNotEqual(rep["state"], "RELEASE_OK")
        self.assertIn("STATE:", (d / "mars-report.md").read_text())

    def test_firin_yildiz_fails_world_defaults(self):
        d = self.tmp / "firin"
        shutil.copytree(FIRIN, d)
        mars_check.main(["--site", str(d)] + self.probes())
        rows = {c["check"]: c for c in self.report(d)["checks"]}
        self.assertEqual(rows["World AI defaults"]["status"], "FAIL")

    def test_missing_plan_blocks_instead_of_passing(self):
        d = self.site(plan=False)
        self.assertEqual(mars_check.main(["--site", str(d)] + self.probes()), 2)
        rows = {c["check"]: c for c in self.report(d)["checks"]}
        self.assertEqual(rows["Design plan"]["status"], "BLOCKED")
        self.assertEqual(rows["Originality register"]["status"], "BLOCKED")

    def test_pending_images_block_release(self):
        d = self.site(CLEAN.replace("<h1>", '<figure data-mars-placeholder="suite"></figure><h1>'))
        mars_check.main(["--site", str(d)] + self.probes())
        rows = {c["check"]: c for c in self.report(d)["checks"]}
        self.assertEqual(rows["Images final"]["status"], "BLOCKED")
        self.assertIn("IMAGES_PENDING", rows["Images final"]["note"])

    def test_plan_images_pending_blocks(self):
        d = self.site()
        plan = json.loads((d / "design-plan.json").read_text())
        plan["images"] = {"status": "pending", "reason": "generator output could not be downloaded (DNS)"}
        (d / "design-plan.json").write_text(json.dumps(plan))
        mars_check.main(["--site", str(d)] + self.probes())
        rows = {c["check"]: c for c in self.report(d)["checks"]}
        self.assertIn("DNS", rows["Images final"]["note"])

    def test_mobile_overflow_fails(self):
        d = self.site()
        mars_check.main(["--site", str(d)] + self.probes(mobile_scroll=520))
        rows = {c["check"]: c for c in self.report(d)["checks"]}
        self.assertEqual(rows["Browser: desktop + mobile overflow, images, JS"]["status"], "FAIL")

    def test_missing_local_file_fails(self):
        d = self.site(CLEAN.replace("</head>", '<link rel="stylesheet" href="assets/gone.css"></head>'))
        mars_check.main(["--site", str(d)] + self.probes())
        rows = {c["check"]: c for c in self.report(d)["checks"]}
        self.assertEqual(rows["Local files exist"]["status"], "FAIL")

    def test_clean_site_still_blocked_until_vire_runs(self):
        d = self.site()
        self.assertEqual(mars_check.main(["--site", str(d)] + self.probes()), 2)
        rows = {c["check"]: c for c in self.report(d)["checks"]}
        self.assertEqual(rows["VIRE visual release gate"]["status"], "BLOCKED")
        self.assertIn("visual_first.py init", rows["VIRE visual release gate"]["note"])
        passed = [k for k, v in rows.items() if v["status"] == "PASS"]
        self.assertIn("World AI defaults", passed)
        self.assertIn("Emoji / stock icons", passed)

    def test_crashing_check_is_blocked_not_passed(self):
        d = self.site()
        orig = mars_check.browser_probes
        mars_check.browser_probes = lambda *a: (_ for _ in ()).throw(RuntimeError("boom"))
        try:
            mars_check.main(["--site", str(d)])
        finally:
            mars_check.browser_probes = orig
        rows = {c["check"]: c for c in self.report(d)["checks"]}
        self.assertEqual(rows["Browser: desktop + mobile overflow, images, JS"]["status"], "BLOCKED")
        self.assertIn("crashed", rows["Browser: desktop + mobile overflow, images, JS"]["note"])

    def test_runs_from_read_only_skill_folder(self):
        import os
        import subprocess
        import sys
        ro = self.tmp / "ro-skill"
        shutil.copytree(BASE / "scripts", ro / "scripts", ignore=shutil.ignore_patterns("__pycache__", "test_*"))
        shutil.copytree(BASE / "references", ro / "references")
        shutil.copy(BASE / "VERSION.md", ro / "VERSION.md")
        for p in [ro, *ro.rglob("*")]:
            os.chmod(p, 0o555 if p.is_dir() else 0o444)
        d = self.site()
        try:
            res = subprocess.run([sys.executable, str(ro / "scripts/mars_check.py"), "--site", str(d)] + self.probes(),
                                 capture_output=True, text=True)
        finally:
            for p in [ro, *ro.rglob("*")]:
                os.chmod(p, 0o755 if p.is_dir() else 0o644)
        self.assertIn("STATE: BLOCKED", res.stdout, res.stderr[-500:])



THIN = {"page_height": 4300, "viewport_height": 900, "sections": [{"layered": i == 0} for i in range(8)],
        "font_sizes": [14, 15, 16, 18, 20, 21, 24, 28, 34, 44, 60, 90], "drawn": 0, "words": 280}  # Nachklang, measured
RICH = {"page_height": 9000, "viewport_height": 900, "sections": [{"layered": i % 2 == 0} for i in range(10)],
        "font_sizes": list(range(11, 30)) + [48, 72, 140], "drawn": 9, "words": 620}
SIG = {"signature_moment": {"idea": "drawn map of the slopes that the room picker redraws", "selector": "#slopes"}}


class CraftFloor(unittest.TestCase):
    def setUp(self):
        import craft_floor
        self.cf = craft_floor

    def test_nachklang_is_underdesigned(self):
        r = self.cf.check(THIN, SIG, True)
        self.assertEqual(r["status"], "FAIL")
        self.assertGreaterEqual(len(r["below_floor"]), 5)
        self.assertTrue(all(f["fix"] for f in r["below_floor"]))

    def test_rich_page_passes(self):
        r = self.cf.check(RICH, SIG, True)
        self.assertEqual(r["status"], "PASS")
        self.assertIsNone(r["signature_error"])

    def test_art_piece_needs_owner_words(self):
        claimed = dict(SIG, craft={"mode": "art_piece", "source": "agent judgement"})
        self.assertEqual(self.cf.check(THIN, claimed, True)["mode"], "site")
        owner = dict(SIG, craft={"mode": "art_piece", "source": "USER_GIVEN: kısa bir şarkı çalışması olsun"})
        r = self.cf.check(THIN, owner, True)
        self.assertEqual(r["mode"], "art_piece")
        self.assertNotIn("words", [f["axis"] for f in r["below_floor"]])

    def test_art_piece_still_needs_craft(self):
        owner = dict(SIG, craft={"mode": "art_piece", "source": "USER_GIVEN: poster"})
        flat = dict(THIN, font_sizes=[16, 18, 24], drawn=0, sections=[{"layered": False}] * 3)
        self.assertEqual(self.cf.check(flat, owner, True)["status"], "FAIL")

    def test_signature_moment_required_and_present(self):
        self.assertIn("needs an idea", self.cf.check(RICH, {}, None)["signature_error"])
        self.assertIn("not on the page", self.cf.check(RICH, SIG, False)["signature_error"])

    def test_mars_check_reports_underdesigned(self):
        tmp = Path(tempfile.mkdtemp())
        try:
            d = tmp / "site"
            d.mkdir()
            (d / "index.html").write_text(CLEAN.replace("<main>", '<main id="slopes">'), encoding="utf-8")
            plan = json.loads(HOTEL_PLAN.read_text())
            plan.update(SIG)
            (d / "design-plan.json").write_text(json.dumps(plan))
            args = []
            for name, w in (("d", 1440), ("m", 390)):
                p = tmp / f"{name}.json"
                p.write_text(json.dumps(dict(probe(w), craft=THIN)))
                args += ["--probe", str(p)]
            mars_check.main(["--site", str(d)] + args)
            rows = {c["check"]: c for c in json.loads((d / "mars-report.json").read_text())["checks"]}
            craft = rows["Craft floor (not underdesigned)"]
            self.assertEqual(craft["status"], "FAIL")
            self.assertTrue(any("UNDERDESIGNED depth" in f for f in craft["findings"]))
            self.assertFalse(any("SIGNATURE" in f for f in craft["findings"]))
        finally:
            shutil.rmtree(tmp)


if __name__ == "__main__":
    unittest.main()
