#!/usr/bin/env python3
"""Policy regression: reject emoji/stock icon packs but allow original SVG and prose."""
import subprocess,sys,tempfile,unittest
from pathlib import Path

CLI=Path(__file__).resolve().parent/"no_stock_icons.py"

class IconOriginalityTests(unittest.TestCase):
    def run_check(self,text,ext=".tsx"):
        with tempfile.TemporaryDirectory() as temp:
            p=Path(temp)/("page"+ext)
            p.write_text(text,encoding="utf8")
            return subprocess.run([sys.executable,str(CLI),str(p)],
                       text=True,capture_output=True,timeout=10)

    def test_emoji_is_rejected(self):
        p=self.run_check('<button aria-label="Chat">😀</button>',".html")
        self.assertEqual(p.returncode,2)
        self.assertIn("Emoji",p.stdout)

    def test_stock_icon_pack_is_rejected(self):
        p=self.run_check('import { ArrowUpRight } from "lucide-react";')
        self.assertEqual(p.returncode,2)
        self.assertIn("icon pack",p.stdout)

    def test_custom_svg_is_allowed(self):
        p=self.run_check('<svg viewBox="0 0 24 24"><path d="M2 2 L22 22"/></svg>',".html")
        self.assertEqual(p.returncode,0,p.stdout+p.stderr)

    def test_readable_natural_words_are_not_flagged(self):
        p=self.run_check('<p>Vienna 1200, handcrafted porcelain. 39 €</p>',".html")
        self.assertEqual(p.returncode,0,p.stdout+p.stderr)

    def test_exposed_internal_qa_note_is_rejected(self):
        html = '<div class="wave-footer"><span>REPETITION / TENSION / RELEASE</span><span data-en="AN ORIGINAL VISUAL METAPHOR. NO AUDIO ANALYSIS.">AN ORIGINAL VISUAL METAPHOR. NO AUDIO ANALYSIS.</span></div>'
        p=self.run_check(html,".html")
        self.assertEqual(p.returncode,2,p.stdout+p.stderr)
        self.assertIn("creator/QA commentary",p.stdout)

    def test_localized_visible_disclaimer_is_rejected(self):
        html = '<span data-tr="GÖRSEL YORUM / CANLI SES DEĞİL">ILLUSTRATION / NOT LIVE AUDIO</span>'
        p=self.run_check(html,".html")
        self.assertEqual(p.returncode,2,p.stdout+p.stderr)

    def test_technical_note_only_in_report_is_not_flagged(self):
        html = '<!doctype html><html><head><title>Gallery</title></head><body><main><svg role="img" aria-label="Abstract rhythm, not live audio data"></svg><h1>Stay inside the light.</h1></main></body></html>'
        p=self.run_check(html,".html")
        self.assertEqual(p.returncode,0,p.stdout+p.stderr)

    def test_poetic_triptych_is_permitted_when_intentional(self):
        html = '<main><p>REPETITION / TENSION / RELEASE</p></main>'
        p=self.run_check(html,".html")
        self.assertEqual(p.returncode,0,p.stdout+p.stderr)

if __name__=="__main__":
    unittest.main()
