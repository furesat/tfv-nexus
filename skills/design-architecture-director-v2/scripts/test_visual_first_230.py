#!/usr/bin/env python3
"""Regression: Visual-First cannot pretend a mockup, browser screenshot or human approval exists."""
import json,sys,tempfile,unittest,subprocess
from pathlib import Path
from PIL import Image
BASE=Path(__file__).resolve().parents[1]
CMD=BASE/"scripts/visual_first.py"
PLAN=BASE/"examples/design-plan-luxury-hotel.json"
class VisualFirstContractTests(unittest.TestCase):
    def setUp(self):
        self.tmp=tempfile.TemporaryDirectory();self.addCleanup(self.tmp.cleanup)
        self.project=Path(self.tmp.name)
        self.plan=self.project/"design-plan.json"
        data=json.loads(PLAN.read_text())
        # Legacy but valid design plan used for backward-compatibility test.
        self.plan.write_text(json.dumps(data))
    def run_cli(self,*args):
        p=subprocess.run([sys.executable,str(CMD),*map(str,args)],capture_output=True,text=True,timeout=15)
        return p.returncode,json.loads(p.stdout or p.stderr)
    def test_reference_image_is_not_optional(self):
        rc,j=self.run_cli("init","--plan",self.plan,"--project",self.project)
        self.assertEqual(rc,0,j)
        rc,j=self.run_cli("gate","--project",self.project,"--phase","build")
        self.assertEqual(rc,2,j);self.assertEqual(j["status"],"BLOCKED")
    def test_reference_and_plan_sha(self):
        self.run_cli("init","--plan",self.plan,"--project",self.project)
        ref=self.project/"visual.png";Image.new("RGB",(1440,900),"white").save(ref)
        rc,_=self.run_cli("attach","--project",self.project,"--reference",ref,"--source","image_gen")
        self.assertEqual(rc,0)
        rc,j=self.run_cli("gate","--project",self.project,"--phase","build")
        self.assertEqual(rc,0,j)
        self.plan.write_text(self.plan.read_text()+"\n")
        rc,j=self.run_cli("gate","--project",self.project,"--phase","build")
        self.assertEqual(rc,2,j)
    def test_screenshot_cannot_be_identical_mockup(self):
        self.run_cli("init","--plan",self.plan,"--project",self.project)
        ref=self.project/"visual.png";Image.new("RGB",(1440,900),"white").save(ref)
        self.run_cli("attach","--project",self.project,"--reference",ref,"--source","image_gen")
        rc,j=self.run_cli("compare","--project",self.project,"--actual",ref)
        self.assertEqual(rc,0,j);self.assertTrue(j["suspicious_identical_files"])
        rc,j=self.run_cli("review","--project",self.project,"--decision","approve","--notes","I checked this rendered image.")
        self.assertEqual(rc,2,j)
if __name__=="__main__": unittest.main()
