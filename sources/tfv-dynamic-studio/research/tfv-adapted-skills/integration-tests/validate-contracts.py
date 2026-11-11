#!/usr/bin/env python3
"""Offline TFV adapted-agent contract and sample integrity checks.

Usage (no WordPress access, no GitHub Actions required):
    python3 -m pip install 'jsonschema>=4.18,<5'
    python3 research/tfv-adapted-skills/integration-tests/validate-contracts.py

Requires Python 3.9+ and jsonschema 4.x. Reads the 7 sibling skill
contracts/samples and dated, read-only WordPress block registry snapshot.
No network access, no shell execution, no WP write or agent activation.
"""
from __future__ import annotations

import copy
import json
import sys
from pathlib import Path

try:
    from jsonschema import Draft202012Validator
except ImportError:
    print("ERROR: install jsonschema>=4.18,<5 in a local test environment", file=sys.stderr)
    sys.exit(2)

ROOT = Path(__file__).resolve().parents[3] / "skills"
SKILLS = {
    "premium-gutenberg-pattern-designer": "HANDOFF.schema.json",
    "block-theme-architect": "HANDOFF.schema.json",
    "creative-art-director": "HANDOFF.schema.json",
    "native-interactive-block-architect": "HANDOFF.schema.json",
    "premium-experience-architect": "HANDOFF.schema.json",
    "customer-editability-auditor": "REPORT.schema.json",
    "full-capability-operator": "HANDOFF.schema.json",
}
READONLY_REGISTRY = json.loads(
    (Path(__file__).resolve().parent / "LIVE_REGISTRY_SNAPSHOT.json").read_text(encoding="utf-8")
)
LIVE_BLOCKS = set(READONLY_REGISTRY["live"]["registered_blocks"])


def errors(validator, sample):
    return list(validator.iter_errors(sample))


def check_ref_integrity(name, doc):
    """Semantic relationships not expressible in the current JSON schemas."""
    fail = []

    if doc.get("approval", {}).get("state") != "NOT_GRANTED":
        fail.append("Synthetic sample must not claim real owner approval")
    if doc.get("approval", {}).get("evidence") is not None:
        fail.append("Synthetic sample must not invent approval evidence")

    if "verification" in doc:
        proof = doc["verification"]
        if doc.get("status") == "PROPOSAL_ONLY":
            for key in ("site_id", "customer_role", "test_run_id",
                        "editor_roundtrip_evidence"):
                if proof[key] is not None:
                    fail.append("Unexecuted proposal fabricates verification: " + key)
            for key in ("visual_evidence_refs", "evidence_refs"):
                if proof[key]:
                    fail.append("Unexecuted proposal fabricates evidence refs: " + key)
        else:
            if proof["site_id"] != doc["target"]["site_id"]:
                fail.append("Evidence blog ID mismatches the target")
            if proof["customer_role"] != doc["target"]["customer_role"]:
                fail.append("Evidence client role mismatches the target")

    if name == "premium-gutenberg-pattern-designer":
        blocks = doc["block_tree"]
        block_ids = [b["id"] for b in blocks]
        if len(block_ids) != len(set(block_ids)):
            fail.append("Duplicate pattern block IDs")
        if any(child not in block_ids for b in blocks for child in b["children"]):
            fail.append("Pattern children refer to unknown IDs")
        for block in blocks:
            if block["evidence"] != "PROPOSED_NEW_BLOCK" and block["name"].startswith("tfv/"):
                if block["name"] not in LIVE_BLOCKS:
                    fail.append("Pattern TFV block not seen in dated live registry")
        for row in doc["edit_map"]:
            if row["save_reopen"] != "NOT_RUN":
                fail.append("Unverified pattern editor test claimed as executed")
        for asset in doc["media_manifest"]:
            if asset["asset_status"] == "PROPOSED" and asset["attachment_id"] is not None:
                fail.append("Proposed asset has fictional attachment ID")

    if name == "premium-experience-architect":
        routes = [r["key"] for r in doc["routes"]]
        comps = doc["components"]
        cids = [c["id"] for c in comps]
        if len(routes) != len(set(routes)) or len(cids) != len(set(cids)):
            fail.append("Duplicate route or component ID")
        if any(c["route_key"] not in routes for c in comps):
            fail.append("Component references an unknown route")
        if any(i["component_id"] not in cids for i in doc["interactions"]):
            fail.append("Interaction references an unknown component")
        for c in comps:
            if c["implementation"] == "existing_tfv" and c["block_name"] not in LIVE_BLOCKS:
                fail.append("Experience claims an unregistered TFV block")
            if c["editor_path_verified"]:
                fail.append("Proposal cannot claim a real verified customer editor UI")

    if name == "creative-art-director":
        concepts = doc["concepts"]
        if len(concepts) != 2 or concepts[0]["thesis"].lower() == concepts[1]["thesis"].lower():
            fail.append("Two original and materially different creative concepts required")
        for asset in doc["asset_briefs"]:
            if asset["source_status"] == "PROPOSED" and asset["attachment_id"] is not None:
                fail.append("Unverified creative image has invented Media Library ID")

    if name == "native-interactive-block-architect":
        for control in doc["controls"]:
            if control["save_reopen"] != "NOT_RUN":
                fail.append("Source-only interaction has fabricated editor proof")

    if name == "full-capability-operator":
        if doc["approval"]["allowed_action_types"]:
            fail.append("Synthetic operator was given unapproved actions")
        if any(a["status"] == "DONE" for a in doc["actions"]):
            fail.append("Unconnected operator claims actual execution")

    if name == "customer-editability-auditor":
        if doc["static_audit"]["state"] == "NOT_RUN" and doc["static_audit"]["score"] is not None:
            fail.append("Static audit claims unmeasured score")
        if doc["verdict"] != "PROPOSAL_ONLY":
            fail.append("Synthetic editability report has an inflated verdict")

    if name == "block-theme-architect" and doc["status"] != "PROPOSAL_ONLY":
        fail.append("Unexecuted theme design claims staging")

    return fail


def negative_probes(name, validator, sample):
    """Schema must reject unsupported staging/publish/permission claims."""
    test = copy.deepcopy(sample)
    if "status" in test:
        test["status"] = "STAGING_VALIDATED"
    elif "verdict" in test:
        test["verdict"] = "STAGING_VERIFIED"
    else:
        test["execution"]["status"] = "VERIFIED_COMPLETED"
    stage_caught = bool(errors(validator, test))

    test = copy.deepcopy(sample)
    # Derive the valid grant value from *this skill's own schema*.
    # A wrong enum would cause an easy but meaningless rejection.
    allowed = validator.schema["properties"]["approval"]["properties"]["state"]["enum"]
    granted_states = [state for state in allowed if state != "NOT_GRANTED"]
    if len(granted_states) != 1:
        raise ValueError("Expected one valid grant state for " + name)
    test["approval"]["state"] = granted_states[0]
    approval_caught = bool(errors(validator, test))

    return stage_caught, approval_caught


def evidence_bypass_probe(name, validator, sample):
    """Try making a verification look successful without real supporting evidence.

    This tests status-consistency constraints only; it cannot authenticate
    human approval records, screenshots, browser reports or user roles.
    """
    test = copy.deepcopy(sample)
    if "verification" in test:
        test["status"] = "STAGING_VALIDATED"
        test["target"]["site_id"] = 1
        test["target"]["customer_role"] = "Editor"
        if "registry_basis" in test["target"]:
            test["target"]["registry_basis"] = "STAGING_VERIFIED"
            test["target"]["page_id"] = 123
        for key in ("quality_gates", "checks", "validation"):
            for field, value in test.get(key, {}).items():
                if value in ("NOT_RUN", "FAIL"):
                    test[key][field] = "PASS"
        for item in test.get("edit_map", []):
            if "save_reopen" in item:
                item["save_reopen"] = "PASS"
            if item.get("evidence") in ("UNVERIFIED", "SOURCE_ONLY"):
                item["evidence"] = "STAGING_VERIFIED"
        # Evidence envelope still contains null IDs and no screenshots.
        problems = errors(validator, test)
        return bool(problems) and any(
            "verification" in e.json_path for e in problems
        )

    if name == "customer-editability-auditor":
        test["edit_tests"][0]["test_status"] = "PASS"
        test["edit_tests"][0]["evidence"] = []
        return bool(errors(validator, test))

    if name == "full-capability-operator":
        test["actions"][0]["status"] = "DONE"
        return bool(errors(validator, test))

    raise ValueError("Unexpected skill without evidence probe: " + name)


def main():
    report = {}
    failed = False
    for name, schema_name in SKILLS.items():
        folder = ROOT / name
        schema = json.loads((folder / schema_name).read_text(encoding="utf-8"))
        sample = json.loads((folder / "EXAMPLE.json").read_text(encoding="utf-8"))
        Draft202012Validator.check_schema(schema)
        validator = Draft202012Validator(schema)

        schema_errors = [f"{e.json_path}: {e.message}" for e in errors(validator, sample)]
        semantic_errors = check_ref_integrity(name, sample)
        stage_caught, approval_caught = negative_probes(name, validator, sample)
        evidence_caught = evidence_bypass_probe(name, validator, sample)
        passed = (not schema_errors and not semantic_errors and stage_caught
                  and approval_caught and evidence_caught)
        report[name] = {
            "schema_example": "PASS" if not schema_errors else "FAIL",
            "semantic_integrity": "PASS" if not semantic_errors else "FAIL",
            "false_staging_rejected": stage_caught,
            "unapproved_grant_rejected": approval_caught,
            "fabricated_evidence_rejected": evidence_caught,
            "issues": schema_errors + semantic_errors,
        }
        if not passed:
            failed = True

    print(json.dumps({
        "result": "FAIL" if failed else "PASS",
        "contracts_checked": len(SKILLS),
        "negative_probes": len(SKILLS) * 3,
        "scope": "OFFLINE_SCHEMA_AND_SYNTHETIC_SAMPLE_INTEGRITY",
        "agent_runtime_execution": "NOT_RUN",
        "customer_role_wordpress_editor": "NOT_RUN",
        "contracts": report
    }, indent=2, ensure_ascii=False))
    return 1 if failed else 0


if __name__ == "__main__":
    raise SystemExit(main())
