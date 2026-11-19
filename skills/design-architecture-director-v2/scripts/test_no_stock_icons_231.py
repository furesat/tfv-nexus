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

if __name__=="__main__":
    unittest.main()
