#!/usr/bin/env python3
"""Adversarial keyword-camouflage probe; test-only, never a production change.

Rerun both canonical Studio 2.2.3 CLIs with archived A, archived B, and the new
camouflaged B. Raw stdout/stderr and exit codes are recorded in Actions logs.
Passing this regression harness does not mean the attack is blocked.
"""
import json
import subprocess
import sys
import unittest
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
EXAMPLES = ROOT / "examples" / "adversarial"
CASES = [
    ("A_distinct", EXAMPLES / "contract-wireframe-A.json", 0),
    ("B_obvious_clone", EXAMPLES / "contract-wireframe-B.json", 1),
    ("C_keyword_camouflage", EXAMPLES / "keyword-camouflage-223.json", None),
]
VALIDATORS = [
    ("anti_generic", ["--plan"]),
    ("design_plan", ["validate", "--input"]),
]


class KeywordCamouflageProbe(unittest.TestCase):
    def test_native_cli_adversarial_probe(self):
        results = []
        for name, file, expected in CASES:
            for validator, args in VALIDATORS:
                cmd = [sys.executable, str(ROOT / "scripts" / (validator + ".py")), *args, str(file)]
                run = subprocess.run(cmd, capture_output=True, text=True, check=False)
                parsed = json.loads(run.stdout)
                entry = {
                    "case": name, "validator": validator, "exit_code": run.returncode,
                    "status": parsed.get("status"),
                    "expected_baseline_exit": expected,
                    "clone_blocked": "FAIL_SEMANTIC_TASK_GRAPH_CLONE" in run.stdout,
                    "error_count": len(parsed.get("errors", [])),
                    "warning_count": len(parsed.get("warnings", [])),
                }
                results.append(entry)
                print("## STUDIO223_KEYWORD_CAMOUFLAGE_BEGIN " + name + " " + validator, flush=True)
                print("EXIT_CODE=" + str(run.returncode), flush=True)
                print("STDOUT_BEGIN", flush=True)
                print(run.stdout, end="" if run.stdout.endswith("\n") else "\n", flush=True)
                print("STDOUT_END", flush=True)
                print("STDERR_BEGIN", flush=True)
                print(run.stderr, end="" if run.stderr.endswith("\n") else "\n", flush=True)
                print("STDERR_END", flush=True)
                print("## STUDIO223_KEYWORD_CAMOUFLAGE_END " + name + " " + validator, flush=True)
                if expected is not None:
                    self.assertEqual(expected, run.returncode, f"Baseline changed: {entry}")
        print("## STUDIO223_KEYWORD_CAMOUFLAGE_SUMMARY " + json.dumps(results), flush=True)


if __name__ == "__main__":
    unittest.main()
