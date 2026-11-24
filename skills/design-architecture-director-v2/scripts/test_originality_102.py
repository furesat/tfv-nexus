#!/usr/bin/env python3
"""STAR/ANDROMEDA 1.0.2 regression tests: global AI default, portfolio, promises, source motifs.

The real Fırın Yıldız output (ANDROMEDA 1.0.1, 2026-11-20) must fail; deliberately
different control pages must pass. Source analysis only, no rendering.
"""
import copy
import json
import tempfile
import unittest
from pathlib import Path

import design_plan
import global_style
import house_style
import originality
import visual_first

BASE = Path(__file__).resolve().parents[1]
FIRIN = BASE / "examples/adversarial/firin-yildiz"
HOTEL_PLAN = BASE / "examples/design-plan-luxury-hotel.json"

WAVE1 = """<html><head><link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;700" rel="stylesheet"><style>
:root{--primary:#6366f1;--accent:#8b5cf6}body{font-family:'Inter',sans-serif;background:#ffffff}
.hero h1{background:linear-gradient(90deg,#8b5cf6,#3b82f6);-webkit-background-clip:text;background-clip:text;color:transparent}
.card{border-radius:16px}.btn{border-radius:9999px}.badge{border-radius:9999px}.cta{border-radius:24px}.price{border-radius:20px}.faq{border-radius:16px}
.glass{backdrop-filter:blur(12px)}</style></head><body>
<section class="hero"><span class="badge">New · AI powered</span><h1>Ship faster</h1><a class="btn">Get started</a></section>
<section class="logos"><img src="a.svg"><img src="b.svg"><img src="c.svg"></section>
<section class="features" data-aos="fade-up"><div><h3>Fast</h3></div><div><h3>Safe</h3></div><div><h3>Smart</h3></div></section>
<section class="stats" data-aos="fade-up"><div data-count="12000">0</div><div>99%</div><div>24/7</div></section>
<section class="pricing" data-aos="fade-up"><div>€9</div><div>€29</div><div>€79</div></section>
<section class="faq"><h2>FAQ</h2><details><summary>?</summary>!</details></section><section class="cta"><h2>Start</h2><a class="btn">Try</a></section></body></html>"""
CONTROLS = {
    "brutalist": """<html><head><style>@font-face{font-family:'Söhne Breit';src:url(s.woff2)}body{background:#e9ff00;color:#111;font-family:'Söhne Breit',sans-serif}
td{border:3px solid #111}h1{font-size:14vw}</style></head><body><main><h1>KIRINTI</h1><table><tr><td>Simit</td><td>06:00</td></tr></table></main></body></html>""",
    "iznik-tile": """<html><head><style>@font-face{font-family:'Gimbal';src:url(g.woff2)}body{background:#0b3a5b;color:#f6efe2;font-family:'Gimbal',serif}
.tile{background:#1f6f8b;border:6px solid #f6efe2}.tile:nth-child(2){background:#c8a24a}</style></head><body><h1>Fırın Yıldız</h1><div class="tile">Simit</div><div class="tile">Poğaça</div></body></html>""",
    "swiss": """<html><head><style>body{font-family:'Helvetica Neue',Helvetica,Arial,sans-serif;background:#fff;color:#000}.red{color:#e30613}</style></head>
<body><h1>Bäckerei<br>Yıldız</h1><div class="red">1998</div><div>05:00</div></body></html>""",
}
MOTIF = {"area": "composition",
         "motif": "The page is built like a Plätte: one long flat base band, and the booking panel rises like the prow.",
         "source": {"title": "Gschmå Platzl – The boat to the lake (Salzkammergut tourism board)",
                    "url": "https://www.salzkammergut.at/en/salzkammergut-lakes/oesterreich-poi/detail/430015143/gschmaa-platzl-das-boot-zum-see.html"},
         "specific_to": "Salzkammergut lake boats", "how_used": "Low fixed horizon; only the date panel lifts above it."}


def write(folder, html):
    folder.mkdir(parents=True, exist_ok=True)
    (folder / "index.html").write_text(html, encoding="utf-8")
    return folder


class Baseline(unittest.TestCase):
    def test_every_trait_is_sourced_and_sources_are_dated(self):
        data = global_style.baseline()
        ids = {s["id"] for s in data["sources"]}
        for name, trait in data["traits"].items():
            self.assertIn(trait["wave"], (1, 2), name)
            self.assertTrue(trait["sources"] and set(trait["sources"]) <= ids, name)
        for s in data["sources"]:
            self.assertTrue(s["url"].startswith("https://") and s["date"], s["id"])
        self.assertGreaterEqual(sum(s["type"] == "PEER_REVIEWED" for s in data["sources"]), 2)


class GlobalStyle(unittest.TestCase):
    def setUp(self):
        self.tmp = tempfile.TemporaryDirectory()
        self.addCleanup(self.tmp.cleanup)
        self.p = Path(self.tmp.name)

    def test_wave_one_ai_page_fails(self):
        rep = global_style.check(write(self.p / "w1", WAVE1))
        self.assertEqual("FAIL", rep["status"], rep)
        for t in ("ai-purple-primary", "purple-blue-gradient", "gradient-text", "default-sans-only", "landing-formula"):
            self.assertIn(t, rep["traits"])

    def test_firin_yildiz_fails_on_the_tasteful_default(self):
        rep = global_style.check(FIRIN)
        self.assertEqual("FAIL", rep["status"], rep)
        for t in ("cream-paper-background", "tasteful-serif-display", "ai-favourite-pairing", "italic-accent-headline",
                  "ticker-bar", "numbered-markers", "dot-meta-strings"):
            self.assertIn(t, rep["traits"])

    def test_deliberately_different_controls_pass(self):
        for name, html in CONTROLS.items():
            rep = global_style.check(write(self.p / name, html))
            self.assertNotEqual("FAIL", rep["status"], (name, rep["traits"]))
            self.assertLessEqual(len(rep["counted"]), 1, (name, rep["traits"]))

    def test_dark_page_with_cream_text_is_not_cream_paper(self):
        # 1.0.3: ARCANA-style dark page, body background from an image, cream text colour.
        html = ("<style>:root{--ink:#f4ecdb;--night:#071019;--moss:#175335}body{overflow:hidden;background-image:url(x.jpg)}"
                ".panel{background:#071019;color:#f4ecdb}</style><h1>Night</h1>")
        rep = global_style.check(write(self.p / "dark", html))
        self.assertNotIn("cream-paper-background", rep["traits"])
        self.assertNotIn("forest-green-primary", rep["traits"])
        light = "<style>:root{--paper:#f4ecdb}.page{background:#f4ecdb}</style><h1>Day</h1>"
        self.assertIn("cream-paper-background", global_style.check(write(self.p / "light", light))["traits"])

    def test_grey_soft_shadow_is_not_glow(self):
        rep = global_style.check(write(self.p / "s", "<style>.c{box-shadow:0 0 40px rgba(0,0,0,.12)}</style><p>x</p>"))
        self.assertNotIn("glass-or-glow", rep["traits"])

    def test_kept_trait_needs_a_real_reason(self):
        plan = {"originality": {"kept_common_traits": {t: f"Owner's 1998 shop sign uses this exact {t} treatment, photographed on site."
                                                       for t in ("cream-paper-background", "tasteful-serif-display", "italic-accent-headline",
                                                                 "ticker-bar", "numbered-markers")}}}
        kept = global_style.check(FIRIN, plan)
        self.assertLess(len(kept["counted"]), len(global_style.check(FIRIN)["counted"]))
        short = {"originality": {"kept_common_traits": {"ticker-bar": "brand"}}}
        self.assertIn("ticker-bar", global_style.check(FIRIN, short)["counted"])


class PortfolioFont(unittest.TestCase):
    def test_font_used_across_portfolio_fails_unless_owner_directed(self):
        with tempfile.TemporaryDirectory() as tmp:
            root = Path(tmp) / "portfolio"
            for i in range(4):
                write(root / f"d{i}", f"<style>body{{font-family:'DM Sans'}}</style><h1>Site {i}</h1>")
            write(root / "other", "<style>body{font-family:'Gimbal'}</style><h1>Other</h1>")
            cand = write(Path(tmp) / "cand", "<style>body{font-family:'DM Sans'}</style><h1>New</h1>")
            rep = house_style.check(root, cand / "index.html")
            self.assertTrue(any(f["kind"] == "portfolio-overused-font" for f in rep["findings"]), rep)
            ok = house_style.check(root, cand / "index.html", owner_directed=["font:dm sans"])
            self.assertFalse(any(f["kind"] == "portfolio-overused-font" for f in ok["findings"]))


class OriginalityRegister(unittest.TestCase):
    def errors(self, reg):
        return originality.originality_errors({"originality": reg})

    def test_missing_and_empty_register(self):
        self.assertTrue(originality.originality_errors({}))
        self.assertTrue(self.errors({"source_motifs": []}))

    def test_valid_motif_passes(self):
        self.assertEqual([], self.errors({"source_motifs": [MOTIF], "kept_common_traits": {}}))

    def test_trend_gallery_or_slop_article_is_not_a_source(self):
        for url in ("https://dribbble.com/shots/123-bakery", "https://www.awwwards.com/sites/x",
                    "https://capitalandcompute.net/blog/fix-ai-slop-design/"):
            m = copy.deepcopy(MOTIF)
            m["source"]["url"] = url
            self.assertTrue(any("what to avoid" in e for e in self.errors({"source_motifs": [m]})), url)

    def test_filler_and_non_core_only(self):
        m = copy.deepcopy(MOTIF)
        m["motif"] = "lorem ipsum dolor sit amet consectetur adipiscing"
        self.assertTrue(any("placeholder" in e for e in self.errors({"source_motifs": [m]})))
        m = copy.deepcopy(MOTIF)
        m["area"] = "motion"
        self.assertTrue(any("typography, colour or composition" in e for e in self.errors({"source_motifs": [m]})))

    def test_hotel_example_plan_is_valid_with_register(self):
        plan = json.loads(HOTEL_PLAN.read_text(encoding="utf-8"))
        errors, _ = design_plan.validate(plan)
        self.assertEqual([], errors)

    def test_init_writes_register_and_missing_register_warns(self):
        self.assertIn("originality", design_plan.init("Bakery site", "new-site"))
        plan = json.loads(HOTEL_PLAN.read_text(encoding="utf-8"))
        plan.pop("originality")
        errors, warnings = design_plan.validate(plan)
        self.assertEqual([], errors)
        self.assertTrue(any("originality register missing" in w for w in warnings))


class ReleaseRules(unittest.TestCase):
    def test_firin_yildiz_is_blocked_with_every_new_code(self):
        plan = json.loads((FIRIN / "design-plan.json").read_text(encoding="utf-8"))
        errors, report = visual_first.originality_gate_errors(plan, FIRIN / "design-plan.json", FIRIN)
        joined = " ".join(errors)
        for code in ("GLOBAL_AI_STYLE", "BROKEN_PROMISE", "SOURCE_MOTIF_MISSING"):
            self.assertIn(code, joined)
        self.assertEqual("FAIL", report["global"])
        self.assertTrue(set(originality.broken_promises(plan, house_style.traits(house_style.read_design(FIRIN))))
                        >= {"eyebrow-labels", "numbered-section-labels"})

    def test_distinct_site_with_motif_has_no_originality_errors(self):
        plan = json.loads(HOTEL_PLAN.read_text(encoding="utf-8"))
        with tempfile.TemporaryDirectory() as tmp:
            site = write(Path(tmp) / "site", CONTROLS["iznik-tile"])
            errors, _ = visual_first.originality_gate_errors(plan, HOTEL_PLAN, site)
            self.assertEqual([], errors)


if __name__ == "__main__":
    unittest.main()
