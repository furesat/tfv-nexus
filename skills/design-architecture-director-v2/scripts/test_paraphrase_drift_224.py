#!/usr/bin/env python3
"""Studio 2.2.4 test-only adversarial probe: paraphrase drift and negative control.

Runs actual canonical Python CLI binaries, prints per-case stdout, stderr and
shell-equivalent exit codes. Expected A/B/C protected baselines asserted, new
D/E/F outcomes observed (not presupposed). NOT a patch to production validators.
"""
import json
import subprocess
import sys
import unittest
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
FIXTURES = ROOT / "examples" / "adversarial"
CASES = [
    ("A_distinct", "contract-wireframe-A.json", 0),
    ("B_clone", "contract-wireframe-B.json", 1),
    ("C_keyword_camouflage", "keyword-camouflage-C.json", 1),
    ("D_german_paraphrase_clone", "paraphrase-drift-D-multilingual.json", None),
    ("E_english_paraphrase_clone", "paraphrase-drift-E-english-paraphrase.json", None),
    ("F_german_concern_first_control", "paraphrase-drift-F-concern-first-control.json", None),
]
SCRIPTS = [
    ("anti_generic", ["--plan"]),
    ("design_plan", ["validate", "--input"]),
]


class ParaphraseDriftProbe(unittest.TestCase):
    def test_real_native_clis(self):
        summary = []
        for label, name, expected in CASES:
            path = FIXTURES / name
            self.assertTrue(path.is_file(), str(path))
            for script, args in SCRIPTS:
                run = subprocess.run(
                    [sys.executable, str(ROOT / "scripts" / (script + ".py")), *args, str(path)],
                    text=True, capture_output=True, check=False
                )
                try:
                    parsed = json.loads(run.stdout)
                except json.JSONDecodeError:
                    self.fail(f"{label}/{script} did not produce JSON: {run.stdout} {run.stderr}")
                item = {
                    "plan": label, "file": name, "validator": script,
                    "exit_code": run.returncode, "status": parsed.get("status"),
                    "errors": len(parsed.get("errors", [])),
                    "warnings": len(parsed.get("warnings", [])),
                    "clone_veto": "FAIL_SEMANTIC_TASK_GRAPH_CLONE" in run.stdout,
                    "unverified_intent": "NOT_VERIFIED_" in run.stdout,
                }
                summary.append(item)
                print(f"## STUDIO224_DRIFT_BEGIN {label} {script}", flush=True)
                print(f"EXIT_CODE={run.returncode}", flush=True)
                print("STDOUT_BEGIN", flush=True)
                print(run.stdout, end="" if run.stdout.endswith("\n") else "\n", flush=True)
                print("STDOUT_END", flush=True)
                print("STDERR_BEGIN", flush=True)
                print(run.stderr, end="" if run.stderr.endswith("\n") else "\n", flush=True)
                print("STDERR_END", flush=True)
                print(f"## STUDIO224_DRIFT_END {label} {script}", flush=True)
                if expected is not None:
                    self.assertEqual(expected, run.returncode,
                        f"Baseline changed for {label}/{script}: {run.stdout} {run.stderr}")
                    if expected == 1:
                        self.assertTrue(item["clone_veto"], f"baseline clone veto missing for {label}")
        print("## STUDIO224_DRIFT_SUMMARY " + json.dumps(summary, ensure_ascii=False), flush=True)


if __name__ == "__main__":
    unittest.main()
