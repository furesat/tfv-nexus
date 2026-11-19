#!/usr/bin/env python3
"""Regression cases grounded in FuresArt's archived 2026-11-19 A/B plan files."""
import copy
import json
import subprocess
import sys
import unittest
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
sys.path.insert(0, str(ROOT / "scripts"))
import anti_generic  # noqa: E402
import behavior_consistency  # noqa: E402
from design_plan import validate  # noqa: E402

A = ROOT / "examples/adversarial/contract-wireframe-A.json"
B = ROOT / "examples/adversarial/contract-wireframe-B.json"


class ContractWireframeRegression(unittest.TestCase):
    def setUp(self):
        self.a = json.loads(A.read_text(encoding="utf-8"))
        self.b = json.loads(B.read_text(encoding="utf-8"))

    def test_exact_archived_a_maintains_three_distinct_paths(self):
        audit = behavior_consistency.review_plan(self.a)
        self.assertEqual([], audit["pairwise"])
        self.assertFalse(any(f["severity"] == "FAIL" for d in audit["directions"] for f in d["findings"]))
        self.assertEqual(["choose_item", "choose_concern", "enter_constraints"],
                         [d["derived"]["first_decision"] for d in audit["directions"]])

    def test_exact_archived_b_catches_false_decision_proof_group_order_and_clone(self):
        audit = behavior_consistency.review_plan(self.b)
        issues = [f["kind"] for f in audit["directions"][1]["findings"]]
        self.assertIn("FAIL_FIRST_DECISION_TRACE", issues)
        self.assertIn("FAIL_PROOF_TRACE", issues)
        self.assertIn("FAIL_GROUPING_TRACE", issues)
        self.assertIn("FAIL_ORDERED_TASK_GRAPH", issues)
        self.assertIn("FAIL_SEMANTIC_TASK_GRAPH_CLONE", [f["kind"] for f in audit["pairwise"]])

    def test_legacy_a_action_inversion_and_offer_omission_are_warnings(self):
        audit = behavior_consistency.review_plan(self.a)
        self.assertIn("REVIEW_ACTION_ORDER", [f["kind"] for f in audit["directions"][0]["findings"]])
        self.assertIn("REVIEW_ACTION_COVERAGE", [f["kind"] for f in audit["directions"][2]["findings"]])

    def test_false_positive_shared_booking_destination_is_not_clone(self):
        audit = anti_generic.review_plan(self.a)
        self.assertEqual([], audit["pairwise"])
        self.assertTrue(all(d["behavior_contract"]["action_path"][-1] == "submit_booking"
                            for d in self.a["directions"]))

    def test_false_positive_shared_photography_not_a_clone(self):
        c = copy.deepcopy(self.a)
        c["directions"][1]["hero"]["medium"] = "consented guest photography with concern-led source records"
        audit = anti_generic.review_plan(c)
        self.assertEqual([], audit["pairwise"])

    def test_missing_intent_artifacts_never_certify_originality(self):
        c = copy.deepcopy(self.a)
        del c["directions"][1]["wireframe_text"]
        report = behavior_consistency.review_plan(c)
        self.assertIn("NOT_VERIFIED_ARTIFACTS", [f["kind"] for f in report["directions"][1]["findings"]])

    def test_scene_binding_explicit_contradiction_fails(self):
        c = copy.deepcopy(self.a)
        d = c["directions"][1]
        refs = d["behavior_contract"]["scene_refs"]
        d["scene_components"] = {
            refs["first_decision"]: {"role": "proof", "region": "top", "action": "select_concern"},
            refs["proof"]: {"role": "proof", "region": "middle",
                             "action": "inspect_evidence", "proof_mechanism": "item_visual_and_specs"},
            refs["action_entry"]: {"role": "action_entry", "region": "bottom"},
        }
        kinds = [f["kind"] for f in behavior_consistency.review_plan(c)["directions"][1]["findings"]]
        self.assertIn("FAIL_SCENE_ROLE_BINDING", kinds)
        self.assertIn("FAIL_SCENE_PROOF_BINDING", kinds)

    def test_cli_against_original_archived_a_and_b(self):
        for script, args in (("anti_generic.py", ["--plan"]),
                             ("design_plan.py", ["validate", "--input"])):
            for file, expected_code in ((A, 0), (B, 1)):
                command = [sys.executable, str(ROOT / "scripts" / script), *args, str(file)]
                result = subprocess.run(command, capture_output=True, text=True, check=False)
                self.assertEqual(expected_code, result.returncode,
                                 script + " " + file.name + ": " + result.stdout + result.stderr)
                if file == B:
                    self.assertIn("FAIL_SEMANTIC_TASK_GRAPH_CLONE", result.stdout)


if __name__ == "__main__":
    unittest.main()
