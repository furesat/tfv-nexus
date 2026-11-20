#!/usr/bin/env python3
"""STAR public naming regression; tests ZIP structure, not ChatGPT installation."""
import json
import tempfile
import unittest
import zipfile
from pathlib import Path

from check_package import frontmatter
from package_star import package

class StarPackageTests(unittest.TestCase):
    def test_public_name_version_and_full_engine_are_preserved(self):
        with tempfile.TemporaryDirectory() as d:
            out=Path(d)/"star-skill-v1.0.zip"
            stats=package(out, "chatgpt")
            self.assertEqual(stats["name"], "star")
            self.assertEqual(stats["version"], "1.0.2")
            with zipfile.ZipFile(out) as z:
                names=set(z.namelist())
                self.assertEqual({n.split("/")[0] for n in names},{"star"})
                doc=frontmatter(z.read("star/SKILL.md").decode())
                self.assertEqual(doc["name"],"star")
                self.assertEqual(doc["metadata"]["version"],"1.0.2")
                self.assertIn("OPEN_POSSIBILITY.md", z.read("star/SKILL.md").decode())
                self.assertIn("KEEP", z.read("star/scripts/vire.py").decode())
                self.assertIn("$star",z.read("star/agents/openai.yaml").decode())
                self.assertIn("Visual-First",z.read("star/references/studio/VISUAL_FIRST_CONTRACT.md").decode())

    def test_claude_package_has_same_star_identity_without_openai_files(self):
        with tempfile.TemporaryDirectory() as d:
            out=Path(d)/"star-claude-v1.0.zip"
            package(out, "claude")
            with zipfile.ZipFile(out) as z:
                self.assertEqual(frontmatter(z.read("star/SKILL.md").decode())["name"],"star")
                self.assertNotIn("star/agents/openai.yaml",z.namelist())
                self.assertIn("star/scripts/visual_first.py",z.namelist())

if __name__=="__main__":
    unittest.main()
