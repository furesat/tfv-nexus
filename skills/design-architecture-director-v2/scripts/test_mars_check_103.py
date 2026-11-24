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
        self.assertEqual(len(rep["checks"]), 12)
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


if __name__ == "__main__":
    unittest.main()
