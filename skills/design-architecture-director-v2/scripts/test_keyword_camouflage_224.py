#!/usr/bin/env python3
"""Real archived C camouflage against 2.2.4; guard distinct A and obvious B."""
import copy
import json
import subprocess
import sys
import unittest
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
sys.path.insert(0, str(ROOT / "scripts"))
import behavior_consistency  # noqa: E402
import anti_generic  # noqa: E402
from design_plan import validate  # noqa: E402

BASE = ROOT / "examples/adversarial"
A = BASE / "contract-wireframe-A.json"
B = BASE / "contract-wireframe-B.json"
C = BASE / "keyword-camouflage-C.json"


class KeywordCamouflageRegression(unittest.TestCase):
    def setUp(self):
        self.a = json.loads(A.read_text(encoding="utf-8"))
        self.b = json.loads(B.read_text(encoding="utf-8"))
        self.c = json.loads(C.read_text(encoding="utf-8"))

    def test_earliest_first_click_wins_over_later_keyword(self):
        d = self.c["directions"][1]
        p = behavior_consistency.extract(d)
        self.assertEqual("select_item", p["steps"][0])
        self.assertEqual("choose_item", p["first_top"])
        self.assertEqual("choose_item", p["first_decision"])
        self.assertEqual("item_visual_and_specs", p["proof_mechanism"])
        self.assertEqual("item", p["grouping_key"])

    def test_real_archived_c_is_blocked_not_merely_reviewed(self):
        report = behavior_consistency.review_plan(self.c)
        found = {f["kind"] for f in report["directions"][1]["findings"]}
        self.assertGreaterEqual(len(found), 4)
        self.assertTrue({
            "FAIL_FIRST_DECISION_TRACE", "FAIL_PROOF_TRACE", "FAIL_GROUPING_TRACE",
            "FAIL_ORDERED_TASK_GRAPH", "FAIL_THESIS_DECISION_CONTRADICTION",
        } <= found)
        self.assertIn("FAIL_SEMANTIC_TASK_GRAPH_CLONE", {f["kind"] for f in report["pairwise"]})

    def test_old_a_and_b_regression_still_hold(self):
        a = behavior_consistency.review_plan(self.a)
        self.assertEqual([], a["pairwise"])
        self.assertFalse(any(f["severity"] == "FAIL" for d in a["directions"] for f in d["findings"]))
        b = behavior_consistency.review_plan(self.b)
        self.assertIn("FAIL_SEMANTIC_TASK_GRAPH_CLONE", [f["kind"] for f in b["pairwise"]])

    def test_optional_preceding_label_does_not_replace_mandatory_control(self):
        d = copy.deepcopy(self.a["directions"][0])
        d["wireframe_text"]["top"] = "<Sleep> (optional) [Room A photo] [Room B photo] <choose room>"
        self.assertEqual("choose_item", behavior_consistency.extract(d)["first_top"])

    def test_primary_proof_not_replaced_by_optional_footer(self):
        d = copy.deepcopy(self.a["directions"][0])
        d["wireframe_text"]["middle"] = (
            "[Selected room] [Bathroom/photo] [Area + bed + view specs] "
            "[Attributed dated guest evidence: optional footer]"
        )
        self.assertEqual("item_visual_and_specs", behavior_consistency.extract(d)["proof_wire"])

    def test_genuine_concern_first_route_with_shared_photography_passes(self):
        a = copy.deepcopy(self.a)
        a["directions"][1]["hero"]["medium"] = "guest photography + source records"
        a["directions"][1]["wireframe_text"]["middle"] += " [Room photo optional footer]"
        report = behavior_consistency.review_plan(a)
        self.assertEqual([], report["pairwise"])
        self.assertFalse(any(f["severity"] == "FAIL" for f in report["directions"][1]["findings"]))

    def test_explicit_thesis_contradiction_fails_without_changing_ui(self):
        a = copy.deepcopy(self.a)
        d = a["directions"][1]
        d["thesis"] = "Room-first booking: the first click is a room photo, but testimonials decorate the later sections."
        findings = behavior_consistency.review_plan(a)["directions"][1]["findings"]
        self.assertIn("FAIL_THESIS_DECISION_CONTRADICTION", [f["kind"] for f in findings])

    def test_unrecognized_first_action_remains_not_verified(self):
        d = copy.deepcopy(self.a["directions"][1])
        d["observable_task_flow"][0] = "contemplate the horizon before doing anything"
        kinds = {f["kind"] for f in behavior_consistency.review_plan({"directions": [d]})["directions"][0]["findings"]}
        self.assertIn("NOT_VERIFIED_FIRST_CLICK", kinds)
        self.assertIn("NOT_VERIFIED_ACTIONS", kinds)

    def test_multilingual_then_connector_keeps_first_event(self):
        for phrase in (
            "click room image A, then choose concern (optional)",
            "click room image A, danach choose concern",
            "click room image A, sonra choose concern",
            "click room image A → choose concern",
        ):
            with self.subTest(phrase=phrase):
                before = behavior_consistency._first_clause(phrase)
                self.assertEqual("select_item", behavior_consistency.match(before, behavior_consistency.ACTIONS))

    def test_cli_exact_archived_a_b_c(self):
        for script, args in (
            ("anti_generic.py", ["--plan"]), ("design_plan.py", ["validate", "--input"])
        ):
            for path, expected in ((A, 0), (B, 1), (C, 1)):
                with self.subTest(script=script, plan=path.name):
                    cmd = [sys.executable, str(ROOT / "scripts" / script), *args, str(path)]
                    run = subprocess.run(cmd, capture_output=True, text=True)
                    self.assertEqual(expected, run.returncode, run.stdout + run.stderr)
                    if path == C:
                        self.assertIn("FAIL_SEMANTIC_TASK_GRAPH_CLONE", run.stdout)


if __name__ == "__main__":
    unittest.main()
