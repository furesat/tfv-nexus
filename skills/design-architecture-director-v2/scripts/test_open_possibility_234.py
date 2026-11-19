#!/usr/bin/env python3
"""Creative possibility compatibility tests. Synthetic files; no image/browser quality claims."""
import json
import subprocess
import sys
import tempfile
import unittest
from pathlib import Path

BASE=Path(__file__).resolve().parents[1]
VIS=BASE/"scripts/visual_first.py"
VIRE=BASE/"scripts/vire.py"
PLAN=BASE/"examples/design-plan-luxury-hotel.json"

class OpenPossibilityTest(unittest.TestCase):
    def setUp(self):
        self.temp=tempfile.TemporaryDirectory()
        self.addCleanup(self.temp.cleanup)
        self.project=Path(self.temp.name)/"mywork"
        self.project.mkdir()
        self.plan=self.project/"plan.json"
        self.plan.write_text(PLAN.read_text(encoding="utf8"),encoding="utf8")
        self.intuition=self.project/"visual-first/vire/first-intuition.json"
        self.state=self.project/"visual-first/vire/state.json"
        rc,output=self.cli(VIS,"init","--plan",self.plan,"--project",self.project)
        self.assertEqual(rc,0,output)

    def cli(self, cmd, *args):
        p=subprocess.run([sys.executable,str(cmd),*map(str,args)],
            capture_output=True,text=True,timeout=20)
        return p.returncode,json.loads(p.stdout or p.stderr)

    def modify(self,**kwargs):
        obj=json.loads(self.intuition.read_text(encoding="utf8"))
        obj.update(kwargs)
        self.intuition.write_text(json.dumps(obj,ensure_ascii=False),encoding="utf8")

    def test_one_unexpected_vision_suffices_without_five_forced_fields(self):
        rc,j=self.cli(VIS,"prepare","--project",self.project)
        self.assertEqual(rc,2,j)
        self.modify(vision="The room is an open landscape engraved into a giant translucent stone.")
        rc,j=self.cli(VIS,"prepare","--project",self.project)
        self.assertEqual(rc,0,j)
        prompt=Path(j["prompt"]).read_text(encoding="utf8")
        self.assertIn("CHOSEN INTUITIVE WORLD",prompt)
        self.assertIn("giant translucent stone",prompt)
        self.assertNotIn("COMPOSITION:",prompt) # no forced templated fields

    def test_possibilities_have_no_numeric_cap_and_only_one_is_rendered(self):
        traces=[f"Alternative world {i}: a distinct material/scale relationship." for i in range(48)]
        self.modify(vision="A quiet visual field where the lake is a single cut through opaque paper.",
                    possibilities=traces)
        rc,j=self.cli(VIS,"prepare","--project",self.project)
        self.assertEqual(rc,0,j)
        prompt=Path(j["prompt"]).read_text(encoding="utf8")
        self.assertIn("single cut through opaque paper",prompt)
        self.assertNotIn("Alternative world 47",prompt)
        self.assertEqual(len(json.loads(self.intuition.read_text())["possibilities"]),48)

    def test_legacy_five_field_intuition_remains_compatible(self):
        self.modify(composition="Long image-led landscape with editorial entry points.")
        rc,j=self.cli(VIS,"prepare","--project",self.project)
        self.assertEqual(rc,0,j)
        self.assertIn("COMPOSITION:",Path(j["prompt"]).read_text())

    def test_unselected_alternatives_are_not_a_final_vision(self):
        self.modify(possibilities=["A strange possibility with unexpected emotional scale."]*30)
        rc,j=self.cli(VIS,"prepare","--project",self.project)
        self.assertEqual(rc,2,j)

    def test_invalid_free_vision_or_candidate_is_blocked(self):
        self.modify(vision={"bad":"type"})
        rc,_=self.cli(VIS,"prepare","--project",self.project)
        self.assertEqual(rc,2)
        self.modify(vision="A physical river made entirely from fractured type.",possibilities=["valid",None])
        rc,j=self.cli(VIS,"prepare","--project",self.project)
        self.assertEqual(rc,2,j)

    def test_first_intuition_remains_immutable_after_prep(self):
        self.modify(vision="A narrow slit of light divides an oversized sculptural interior.")
        rc,_=self.cli(VIS,"prepare","--project",self.project)
        self.assertEqual(rc,0)
        self.modify(vision="A new unrelated material world takes its place after seal.")
        rc,j=self.cli(VIS,"gate","--project",self.project,"--phase","render")
        self.assertEqual(rc,2,j)
        self.assertIn("FIRST_INTUITION_NOT_LOCKED_OR_CHANGED",j["errors"])

    def test_reimagination_has_no_arbitrary_attempt_count_limit(self):
        # A deliberately synthetic state-machine regression. No artboard is pretended.
        self.modify(vision="Large letterforms cut into physical stone to create quiet light.")
        rc,_=self.cli(VIS,"prepare","--project",self.project)
        self.assertEqual(rc,0)
        state=json.loads(self.state.read_text())
        state["phase"]="REIMAGINE_REQUIRED"
        state["verdict"]="REIMAGINE"
        state["history"]=[{"synthetic_attempt":i} for i in range(13)]
        self.state.write_text(json.dumps(state))
        # Supply the minimal synthetic prior review/decision snapshots that the
        # REIMAGINE state transition archives. These are NOT real visual results.
        folder=self.project/"visual-first/vire"
        (folder/"blind-review.json").write_text(json.dumps({"synthetic": True, "purpose": "state test only"}))
        (folder/"decision.json").write_text(json.dumps({"verdict": "REIMAGINE", "synthetic": True}))
        manifest=self.project/"visual-first/visual-first.json"
        rc,j=self.cli(VIRE,"reimagine","--project",self.project)
        self.assertEqual(rc,0,j)
        state=json.loads(self.state.read_text())
        self.assertEqual(len(state["history"]),14)
        self.assertEqual(state["phase"],"REIMAGINE_REQUESTED")
        self.assertEqual(json.loads(self.intuition.read_text())["vision"],"")

if __name__=="__main__":
    unittest.main()
