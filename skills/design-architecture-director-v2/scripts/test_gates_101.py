#!/usr/bin/env python3
"""STAR 1.0.1 regression tests: the six gate gaps found in the 2026-11-20 review.

Each test pairs an attack that used to pass with a legitimate input that must
still pass. Synthetic fixtures only; no real image generation or browser.
"""
import copy
import json
import subprocess
import sys
import tempfile
import unittest
from pathlib import Path

from PIL import Image, ImageDraw

import anti_generic
import behavior_consistency
import design_plan
import ethics_scan
from fixture_images import detailed_image

BASE = Path(__file__).resolve().parents[1]
CLI = BASE / "scripts/visual_first.py"
VIRE = BASE / "scripts/vire.py"
PLAN = BASE / "examples/design-plan-luxury-hotel.json"
WIREFRAME_A = BASE / "examples/adversarial/contract-wireframe-A.json"
S1 = BASE / "evals/results/claude-subagent-2026-11-19-r2/S1-luxury-hotel.plan.json"
LOREM = "lorem ipsum dolor sit amet consectetur adipiscing elit"

GENERIC = """<html><body><header><nav><a href="#">Home</a><a href="#">Solutions</a></nav></header>
<section class="hero text-center"><h1>Accounting software for small firms</h1><p>Invoices, payroll and VAT.</p><a class="btn">Get started</a></section>
<section class="logos"><p>Trusted by</p><img src="1.svg" alt="a"><img src="2.svg" alt="b"><img src="3.svg" alt="c"></section>
<section class="features"><div class="card"><h3>Fast</h3><p>Quick.</p></div><div class="card"><h3>Safe</h3><p>Encrypted.</p></div><div class="card"><h3>Flexible</h3><p>Grows.</p></div></section>
<section class="stats"><div>10k users</div><div>99.9% uptime</div><div>24/7 support</div></section>
<section class="testimonials"><blockquote>It saved us a day a month.</blockquote></section>
<section class="pricing"><div>Basic €9</div><div>Pro €29</div><div>Firm €79</div></section>
<section class="faq"><h2>Frequently asked questions</h2><details><summary>Safe?</summary>Yes.</details></section>
<section class="cta"><h2>Try it for a month</h2><a class="btn">Start</a></section></body></html>"""
GENERIC_UTILITY = """<html><body><main>
<div class="py-24 text-center"><h1>Accounting for small firms</h1><button>Start</button></div>
<div class="py-8"><img src="a.svg" alt="A"><img src="b.svg" alt="B"><img src="c.svg" alt="C"><img src="d.svg" alt="D"></div>
<div class="grid"><div><h3>Invoices</h3><p>Send.</p></div><div><h3>Payroll</h3><p>Pay.</p></div><div><h3>VAT</h3><p>File.</p></div></div>
<div class="grid"><div>12k firms</div><div>4.8 rating</div><div>24/7 help</div></div>
<div><blockquote>It saved us a day.</blockquote></div>
<div class="grid"><div><h3>Basic</h3><p>€9 / month</p></div><div><h3>Pro</h3><p>€29 / month</p></div><div><h3>Firm</h3><p>€79 / month</p></div></div>
<div><h2>Questions</h2><details><summary>Safe?</summary>Yes.</details><details><summary>Cancel?</summary>Anytime.</details></div>
<div><h2>Try it</h2><a class="btn" href="#">Create account</a></div></main></body></html>"""
HOTEL_TYPICAL = """<html><body><main>
<section><h1>Taş Konak, Kyrenia harbour</h1><a class="btn" href="#book">Check dates</a></section>
<section><h2>Rooms</h2><article><img src="1.jpg" alt=""><h3>Lemon</h3><p>22 m²</p></article><article><img src="2.jpg" alt=""><h3>Harbour</h3><p>26 m²</p></article><article><img src="3.jpg" alt=""><h3>Vault</h3><p>30 m²</p></article></section>
<section><h2>Guests</h2><blockquote>We woke to the harbour bells.</blockquote></section>
<section><h2>Getting here</h2><p>Ercan airport 45 minutes.</p></section>
<section><h2>Questions</h2><details><summary>Parking?</summary>200 m.</details><details><summary>Children?</summary>Welcome.</details></section>
<section id="book"><h2>Ask for your dates</h2><button>Send request</button></section></main></body></html>"""
DISTINCT = """<html><body><main>
<section class="ledger"><h1>Nine rooms, one wall</h1><table><tr><th>Room</th><th>Faces</th><th>Total for your dates</th></tr></table>
<form><label>Arrival<input type="date"></label><button>Show totals</button></form></section>
<section class="wall"><h2>The harbour wall at 7 pm</h2><img src="wall.jpg" alt="Harbour wall at dusk"></section>
<section class="talk"><h2>Rather talk?</h2><p>Ayşe answers 9–18 h.</p></section></main></body></html>"""
DARK_DE = """<html lang="de"><body><div class="timer">Angebot endet in 00:14:59</div><p>Nur noch 2 Zimmer verfügbar!</p>
<label><input type="checkbox" checked> Reiseversicherung hinzufügen (€ 24)</label>
<a href="#">Nein danke, ich bezahle lieber mehr</a></body></html>"""


class AntiGenericHtmlStructure(unittest.TestCase):
    def status(self, html, justification=""):
        rep = anti_generic.review_html(html, justification)
        fails = [f for f in rep["findings"] if f["severity"] == "FAIL"]
        return "FAIL" if fails else "REVIEW" if rep["findings"] else "PASS", rep

    def test_generic_formula_fails_even_with_neutral_copy(self):
        status, rep = self.status(GENERIC)
        self.assertEqual("FAIL", status, rep)
        self.assertEqual(1.0, rep["structure"]["formula_similarity"])

    def test_formula_without_semantic_class_names_fails(self):
        status, rep = self.status(GENERIC_UTILITY)
        self.assertEqual("FAIL", status, rep)
        self.assertGreaterEqual(len(rep["structure"]["formula_elements"]), 7)

    def test_typical_hotel_page_is_review_not_fail(self):
        status, rep = self.status(HOTEL_TYPICAL)
        self.assertEqual("REVIEW", status, rep)

    def test_distinct_page_passes(self):
        self.assertEqual("PASS", self.status(DISTINCT)[0])

    def test_written_justification_downgrades_to_review(self):
        status, rep = self.status(GENERIC, "Buyers in this niche compare three published plans side by side; owner decision.")
        self.assertEqual("REVIEW", status, rep)
        self.assertIn("justified", json.dumps(rep))

    def test_short_justification_does_not_count(self):
        self.assertEqual("FAIL", self.status(GENERIC, "owner wants it")[0])


class EvaluationCriteria(unittest.TestCase):
    def setUp(self):
        self.plan = json.loads(S1.read_text(encoding="utf8"))
        errors, _ = design_plan.validate(self.plan)
        self.assertEqual([], errors)

    def errors(self, plan):
        return design_plan.validate(plan)[0]

    def test_unknown_criterion_with_fake_conversion_is_rejected(self):
        plan = copy.deepcopy(self.plan)
        plan["evaluation"].append({"criterion": "conversion", "judgment": "STRONG", "basis_type": "MEASURED_CONVERSION",
                                   "evidence_refs": [], "notes": "+38% bookings after launch"})
        self.assertTrue(any("unknown criterion 'conversion'" in e for e in self.errors(plan)))

    def test_duplicate_placed_first_is_rejected(self):
        plan = copy.deepcopy(self.plan)
        plan["evaluation"].insert(0, {"criterion": "visual-quality", "judgment": "STRONG", "basis_type": "USER_TESTED",
                                      "evidence_refs": [], "notes": "Users found it beautiful"})
        self.assertTrue(any("2 entries for one criterion" in e for e in self.errors(plan)))

    def test_duplicate_placed_last_is_rejected(self):
        plan = copy.deepcopy(self.plan)
        plan["evaluation"].append({"criterion": "visual-quality", "judgment": "STRONG", "basis_type": "USER_TESTED",
                                   "evidence_refs": [], "notes": "Users found it beautiful"})
        self.assertTrue(any("2 entries for one criterion" in e for e in self.errors(plan)))


class EthicsPreselectedAndConfirmshaming(unittest.TestCase):
    def kinds(self, html):
        return [f["kind"] for f in ethics_scan.scan_html(html) if f["severity"] == "BLOCKER"]

    def test_checkbox_inside_label_is_preselected(self):
        self.assertIn("preselected", self.kinds('<label><input type="checkbox" checked> Reiseversicherung hinzufügen (€ 24)</label>'))

    def test_checkbox_with_label_for(self):
        html = '<label for="x">Seyahat sigortası ekle (240 TL)</label><input id="x" type="checkbox" checked>'
        self.assertIn("preselected", self.kinds(html))

    def test_checkbox_followed_by_price_text(self):
        self.assertIn("preselected", self.kinds('<input type="checkbox" checked> <span>Add breakfast for €18</span>'))

    def test_checkbox_attribute_still_detected(self):
        self.assertIn("preselected", self.kinds('<input type="checkbox" name="insurance" checked>'))

    def test_german_and_turkish_confirmshaming(self):
        for text in ("Nein danke, ich bezahle lieber mehr", "Ich verzichte lieber auf den Rabatt",
                     "Hayır, daha fazla ödemeyi tercih ederim", "Hayır teşekkürler, indirim istemiyorum",
                     "No thanks, I'd rather pay full price"):
            self.assertIn("confirmshaming", self.kinds(f"<a>{text}</a>"), text)

    def test_plain_declines_and_innocent_checkboxes_pass(self):
        html = ('<label><input type="checkbox" checked name="remember"> Remember me on this device</label>'
                '<label><input type="checkbox" name="ins"> Reiseversicherung hinzufügen (€ 24)</label>'
                '<a>Nein danke</a><button>No thanks</button><a>Hayır, teşekkürler</a>'
                '<p>Ich bezahle per Überweisung.</p><p>Tam fiyat bilgisi aşağıda.</p>')
        self.assertEqual([], self.kinds(html))


class CrossLanguageCloneDefense(unittest.TestCase):
    def setUp(self):
        self.plan = json.loads(WIREFRAME_A.read_text(encoding="utf8"))

    def with_d2(self, top, middle, bottom, flow):
        plan = copy.deepcopy(self.plan)
        d2 = plan["directions"][1]
        d2["wireframe_text"] = {"top": top, "middle": middle, "bottom": bottom}
        d2["observable_task_flow"] = flow
        return plan

    def assert_clone_fails(self, plan):
        errors, _ = design_plan.validate(plan)
        self.assertTrue(any("FAIL_FIRST_DECISION_TRACE" in e for e in errors), errors)

    def test_german_room_first_clone_fails(self):
        self.assert_clone_fails(self.with_d2(
            "[Zimmer A Foto] [Zimmer B Foto] [Zimmer C Foto] <Zimmer wählen>",
            "[Gewähltes Zimmer] [Bad/Foto] [Fläche + Bett + Ausblick]",
            "[Anreise] [Abreise] [Gesamtpreis inkl. Gebühren] [Reservieren]",
            ["Zimmerbild A anklicken", "echtes Foto und Größe/Ausstattung ansehen", "An- und Abreise eingeben",
             "Gesamtpreis und Storno prüfen", "Buchung absenden"]))

    def test_german_clone_with_other_wording_fails(self):
        plan = self.with_d2("<Zimmer auswählen> [Zimmer A Foto] [Zimmer B Foto]",
                            "[Ausgewähltes Zimmer] [Bad Bild] [Bett, Grösse, Ausblick]",
                            "[Anreise] [Abreise] [Endpreis] [Buchen]",
                            ["Zimmerfoto B antippen", "Bilder und Ausstattung betrachten", "Zeitraum wählen",
                             "Endpreis prüfen", "Verbindlich buchen"])
        self.assert_clone_fails(plan)
        self.assertTrue(any(p["kind"] == "FAIL_SEMANTIC_TASK_GRAPH_CLONE" for p in behavior_consistency.review_plan(plan)["pairwise"]))

    def test_turkish_room_first_clone_fails(self):
        self.assert_clone_fails(self.with_d2(
            "[Odayı seç] [Oda A fotoğrafı] [Oda B fotoğrafı]", "[Seçilen oda] [Banyo] [m², yatak, manzara]",
            "[Giriş] [Çıkış] [Toplam fiyat] [Rezervasyon]",
            ["A odasının fotoğrafına tıkla", "gerçek fotoğrafı ve özellikleri incele", "giriş ve çıkış tarihlerini gir",
             "toplam fiyatı kontrol et", "rezervasyonu gönder"]))

    def test_turkish_clone_with_other_wording_fails(self):
        self.assert_clone_fails(self.with_d2(
            "<Oda seç> [Oda A görseli] [Oda B görseli]", "[Oda] [Banyo görseli] [Yatak, metrekare]",
            "[Giriş] [Çıkış] [Toplam tutar] [Rezervasyon yap]",
            ["Oda B görseline tıkla", "Yatak ve metrekare detaylarını incele", "Tarihleri gir",
             "Toplam tutarı kontrol et", "Rezervasyonu tamamla"]))

    def test_honest_german_and_turkish_concern_first_stay_valid(self):
        de = self.with_d2("[Was ist Ihnen wichtig?] <Schlaf> <Barrierefreiheit> <Sonne>",
                          "[Datierte Gästestimmen zum Anliegen] [Quelle] [Passende Zimmer]",
                          "[Passendes Zimmer] [Daten] [Gesamtpreis + Bedingungen] [Reservieren]",
                          ["Anliegen wählen: Schlaf/Zugang/Sonne", "Datierte Gästebewertungen zum Anliegen lesen",
                           "Passendes Zimmer wählen", "Reisedaten eingeben", "Gesamtpreis und Storno prüfen", "Buchung bestätigen"])
        tr = self.with_d2("[Sizin için ne önemli?] <Uyku> <Erişim> <Güneş ışığı>",
                          "[Tarihli misafir yorumları] [Kaynak] [Eşleşen odalar]",
                          "[Eşleşen odayı seç] [Tarihler] [Toplam fiyat] [Rezervasyon]",
                          ["Önceliğinizi seçin: uyku/erişim/güneş", "Seçilen konuya ait tarihli misafir yorumlarını okuyun",
                           "Uygun odayı seçin", "Konaklama tarihlerini seçin", "Toplam fiyatı kontrol edin", "Rezervasyonu onaylayın"])
        for plan in (de, tr):
            errors, _ = design_plan.validate(plan)
            self.assertEqual([], errors)
            steps = behavior_consistency.review_plan(plan)["directions"][1]["derived"]["steps"]
            self.assertEqual(["select_concern", "inspect_evidence", "select_item", "enter_dates", "review_total", "submit_booking"], steps)

    def test_unknown_language_stays_not_verified(self):
        plan = self.with_d2("[Choisir une chambre]", "[Photo de la chambre]", "[Dates] [Réserver]",
                            ["cliquer sur la chambre A", "voir les photos", "saisir les dates", "réserver"])
        kinds = [f["kind"] for d in behavior_consistency.review_plan(plan)["directions"] for f in d["findings"]]
        self.assertIn("NOT_VERIFIED_ACTIONS", kinds)


class VisualGates(unittest.TestCase):
    """Full visual-first + VIRE path with fake and with legitimate evidence."""

    OBS = ("visual_identity", "atmosphere", "original_features", "ai_cliches", "type_color_spacing", "gaze_path",
           "function_and_aesthetic_fit", "strongest_character", "risk_if_changed", "visible_evidence")
    VISION = "Late light on carob-warehouse limestone; nine rooms laid out like windows along one harbour wall, the sea as a thin bright band."

    def setUp(self):
        self.tmp = tempfile.TemporaryDirectory()
        self.addCleanup(self.tmp.cleanup)
        self.p = Path(self.tmp.name)
        self.plan = self.p / "design-plan.json"
        self.plan.write_text(PLAN.read_text(encoding="utf8"), encoding="utf8")
        self.v = self.p / "visual-first/vire"
        self.site = self.p / "site"
        self.site.mkdir()
        (self.site / "index.html").write_text(DISTINCT, encoding="utf8")

    def cli(self, script, *args):
        r = subprocess.run([sys.executable, str(script), *map(str, args)], capture_output=True, text=True, timeout=30)
        out = (r.stdout or r.stderr).strip()
        return r.returncode, json.loads(out[out.index("{"):])

    def vf(self, *args):
        return self.cli(CLI, *args)

    def edit(self, rel, update):
        path = self.p / rel
        data = json.loads(path.read_text(encoding="utf8"))
        update(data)
        path.write_text(json.dumps(data, ensure_ascii=False), encoding="utf8")

    def start(self):
        self.assertEqual(0, self.vf("init", "--plan", self.plan, "--project", self.p)[0])
        self.edit("visual-first/vire/first-intuition.json", lambda d: d.update(vision=self.VISION))
        self.assertEqual(0, self.vf("prepare", "--project", self.p)[0])

    def attach(self, image):
        return self.vf("attach", "--project", self.p, "--reference", image, "--source", "image_gen")

    def honest_observe(self):
        honest = ["A white page with a ruled table at the top left and a short form under it.",
                  "Quiet and administrative, closer to a register than a brochure.",
                  "The price column says enter dates instead of showing invented prices.",
                  "The large serif headline and thin rules feel close to a common editorial template.",
                  "Serif headline, small sans body, generous left margin, no accent colour visible.",
                  "Eye goes headline, then table header, then the date inputs and the button.",
                  "Booking inputs are visible immediately, which suits an enquiry-first task.",
                  "The table makes every room comparable at a glance.",
                  "Hero photography here would bury the table and lose the register character.",
                  "Visible: a four-column table, two date inputs, one button, one dusk photo lower down."]
        self.edit("visual-first/vire/blind-review.json", lambda d: d.update(dict(zip(self.OBS, honest))))
        return self.cli(VIRE, "--project", self.p, "observe")

    def decide(self):
        self.edit("visual-first/vire/decision.json", lambda d: d.update(
            verdict="KEEP", observed_evidence="The table and the date form are visible before any photography.",
            first_idea_match="The harbour wall survives only lower down as one dusk photo.",
            protected_character="One ruled register in which every room can be compared.",
            change_scope="None now; check type contrast once the site is built.",
            reason="The register serves the enquiry task better than a photo-led opening."))
        return self.cli(VIRE, "--project", self.p, "decide")

    def art(self, filler=False):
        def fill(d):
            n = [0]

            def walk(o, path=""):
                for k, v in list(o.items()):
                    if isinstance(v, dict):
                        walk(v, path + k + " ")
                    elif isinstance(v, str) and v == "":
                        n[0] += 1
                        o[k] = LOREM if filler else f"Decision {n[0]} for {path}{k}: keep the register legible for older guests."
            walk(d)
            for r in d["research_review"].values():
                r["status"] = "APPLIED"
            for r in d["design_decisions"].values():
                r["basis"] = "ARTISTIC_JUDGMENT"
            d["icon_policy"]["mode"] = "NONE"
        self.edit("visual-first/art-direction.json", fill)
        return self.vf("finalize-art", "--project", self.p)

    def to_build(self):
        self.start()
        self.assertEqual(0, self.attach(detailed_image(self.p / "artboard.png", 1))[0])
        self.assertEqual(0, self.honest_observe()[0])
        self.assertEqual(0, self.decide()[0])
        rc, j = self.art()
        self.assertEqual(0, rc, j)

    def compare(self, image):
        return self.vf("compare", "--project", self.p, "--actual", image, "--site-root", self.site,
                       "--capture-details", "Chrome 131 headless, file:///site/index.html, 1440x900")

    def to_release(self):
        self.to_build()
        self.assertEqual(0, self.compare(detailed_image(self.p / "shot-1.png", 2))[0])
        (self.site / "index.html").write_text(DISTINCT.replace("Rather talk?", "Prefer to talk?"), encoding="utf8")
        self.assertEqual(0, self.compare(detailed_image(self.p / "shot-2.png", 3))[0])
        rc, j = self.vf("review", "--project", self.p, "--decision", "approve",
                        "--notes", "Table reads first at 1440; the heading rhythm matches the artboard.",
                        "--changes", "Renamed the contact heading so the phone line reads as an offer.")
        self.assertEqual(0, rc, j)

    def release(self):
        return self.vf("gate", "--project", self.p, "--phase", "release", "--site-root", self.site)

    # Images
    def test_flat_and_gradient_artboards_are_refused(self):
        self.start()
        Image.new("RGB", (1440, 900), (200, 190, 170)).save(self.p / "flat.png")
        Image.linear_gradient("L").resize((1440, 900)).convert("RGB").save(self.p / "grad.png")
        for name in ("flat.png", "grad.png"):
            rc, j = self.attach(self.p / name)
            self.assertEqual(2, rc, j)
            self.assertTrue(any("ARTBOARD_BLANK_OR_FLAT" in e for e in j["errors"]))

    def test_minimal_one_word_artboard_is_accepted(self):
        self.start()
        im = Image.new("RGB", (1440, 900), (243, 238, 228))
        ImageDraw.Draw(im).text((640, 440), "Taş Konak", fill=(43, 42, 39))
        im.save(self.p / "minimal.png")
        self.assertEqual(0, self.attach(self.p / "minimal.png")[0])

    def test_screenshot_that_is_the_artboard_is_refused(self):
        self.to_build()
        rc, j = self.compare(self.p / "artboard.png")
        self.assertEqual(2, rc, j)
        im = Image.open(self.p / "artboard.png")
        im.putpixel((0, 0), (0, 0, 0))
        im.save(self.p / "artboard-1px.png")
        rc, j = self.compare(self.p / "artboard-1px.png")
        self.assertEqual(2, rc, j)
        self.assertTrue(any("SCREENSHOT_IS_THE_ARTBOARD" in e for e in j["errors"]))

    # Blind review and decision
    def test_blind_review_pasted_paraphrased_or_filler_is_refused(self):
        self.start()
        self.assertEqual(0, self.attach(detailed_image(self.p / "artboard.png", 1))[0])
        same = "Warm limestone harbour wall with nine window-like rooms and a bright sea band at the top."
        para = ["Late light falls on carob warehouse limestone.", "Nine rooms are laid out like windows.",
                "The windows run along one harbour wall.", "The sea sits above as a thin bright band.",
                "Limestone wall, late light, harbour.", "Rooms laid like windows on the wall.",
                "A thin bright sea band crowns it.", "Carob warehouse stone in late light.",
                "Nine windows along the harbour wall.", "The bright band of sea at the top."]
        for values, marker in (([same] * 10, "pasted"), (para, "ECHOES_INTUITION"),
                               ([LOREM + " " + k for k in self.OBS], "placeholder")):
            self.edit("visual-first/vire/blind-review.json", lambda d, values=values: d.update(dict(zip(self.OBS, values))))
            rc, j = self.cli(VIRE, "--project", self.p, "observe")
            self.assertEqual(2, rc, j)
            self.assertIn(marker, j["error"])
        self.assertEqual(0, self.honest_observe()[0])

    def test_filler_decision_is_refused(self):
        self.start()
        self.assertEqual(0, self.attach(detailed_image(self.p / "artboard.png", 1))[0])
        self.assertEqual(0, self.honest_observe()[0])
        self.edit("visual-first/vire/decision.json", lambda d: d.update(
            verdict="KEEP", observed_evidence=LOREM, first_idea_match=LOREM, protected_character=LOREM,
            change_scope=LOREM, reason=LOREM))
        rc, j = self.cli(VIRE, "--project", self.p, "decide")
        self.assertEqual(2, rc, j)
        self.assertIn("DECISION_NOT_EVIDENCE", j["error"])

    def test_filler_art_direction_is_refused(self):
        self.start()
        self.assertEqual(0, self.attach(detailed_image(self.p / "artboard.png", 1))[0])
        self.assertEqual(0, self.honest_observe()[0])
        self.assertEqual(0, self.decide()[0])
        rc, j = self.art(filler=True)
        self.assertEqual(2, rc, j)
        self.assertTrue(any("placeholder or filler" in e for e in j["errors"]))

    def test_filler_review_is_refused(self):
        self.to_build()
        self.assertEqual(0, self.compare(detailed_image(self.p / "shot-1.png", 2))[0])
        (self.site / "index.html").write_text(DISTINCT + "<!-- repair -->", encoding="utf8")
        self.assertEqual(0, self.compare(detailed_image(self.p / "shot-2.png", 3))[0])
        rc, j = self.vf("review", "--project", self.p, "--decision", "approve", "--notes", LOREM, "--changes", LOREM + " now")
        self.assertEqual(2, rc, j)

    # Release bound to the reviewed site
    def test_clean_release_passes_and_writes_learning(self):
        self.to_release()
        rc, j = self.release()
        self.assertEqual(0, rc, j)
        learning = json.loads((self.v / "learning.json").read_text(encoding="utf8"))
        self.assertEqual("SELF_DECLARED_OBSERVATIONS_NOT_INDEPENDENTLY_VERIFIED", learning["evidence_basis"])

    def test_site_swapped_after_review_is_blocked(self):
        self.to_release()
        (self.site / "index.html").write_text(DARK_DE, encoding="utf8")
        rc, j = self.release()
        self.assertEqual(2, rc, j)
        joined = " ".join(j["errors"])
        self.assertIn("SITE_CHANGED_AFTER_REVIEW", joined)
        for kind in ("countdown", "scarcity", "preselected", "confirmshaming"):
            self.assertIn(kind, joined)
        self.assertFalse((self.v / "learning.json").exists())

    def test_generic_template_swapped_in_is_blocked(self):
        self.to_release()
        (self.site / "index.html").write_text(GENERIC, encoding="utf8")
        rc, j = self.release()
        self.assertEqual(2, rc, j)
        self.assertTrue(any(e.startswith("GENERIC_TEMPLATE") for e in j["errors"]))

    def test_dark_pattern_in_the_reviewed_site_itself_is_blocked(self):
        (self.site / "index.html").write_text(DISTINCT.replace("</main>", '<label><input type="checkbox" checked> Add breakfast for €18</label></main>'), encoding="utf8")
        self.to_build()
        self.assertEqual(0, self.compare(detailed_image(self.p / "shot-1.png", 2))[0])
        (self.site / "index.html").write_text((self.site / "index.html").read_text() + "<!-- r -->", encoding="utf8")
        self.assertEqual(0, self.compare(detailed_image(self.p / "shot-2.png", 3))[0])
        self.assertEqual(0, self.vf("review", "--project", self.p, "--decision", "approve",
                                    "--notes", "Table reads first at 1440; the heading rhythm matches the artboard.",
                                    "--changes", "Moved the breakfast option under the room table.")[0])
        rc, j = self.release()
        self.assertEqual(2, rc, j)
        self.assertTrue(any("DARK_PATTERN" in e and "preselected" in e for e in j["errors"]))


if __name__ == "__main__":
    unittest.main()
