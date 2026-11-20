#!/usr/bin/env python3
"""Art Direction 2.3.1: trace artistic choices before image generation.

Structural evidence gate, not an algorithmic measure of beauty. All claims of
research/subjective quality remain declared until independently inspected.
"""
from __future__ import annotations

import argparse
import json
from text_quality import evidence_text_errors, flatten
from pathlib import Path

AREAS = (
    "composition", "typography", "color", "copy", "imagery",
    "spacing", "surfaces", "iconography", "interaction", "motion"
)
RESEARCH = {
    "audience_emotion": "references/emotion-intelligence/EMOTION_FIRST_PROTOCOL.md",
    "scene_narrative": "references/SCENE_ARCHITECTURE.md",
    "composition": "references/intelligence/DESIGN_PIPELINE.md",
    "typography": "references/TYPOGRAPHY_IS_COMPOSITION.md",
    "color": "references/color-intelligence/PALETTE_INTELLIGENCE.md",
    "imagery": "references/studio/IMAGE_ART_DIRECTOR.md",
    "originality": "references/intelligence/ANTI_GENERIC.md",
    "evidence_ethics": "references/intelligence/ETHICAL_PERSUASION.md",
    "accessibility": "references/ACCESSIBILITY_DELIVERY.md",
    "interaction": "references/intelligence/EVALUATION_RUBRIC.md",
}
ALLOWED_STATUS = ("APPLIED", "ADAPTED", "NOT_APPLICABLE")
ALLOWED_ICON = ("NONE", "ORIGINAL_SVG", "ORIGINAL_DRAWN_ASSETS")
MIN_LEN = {
    "choice": 12,
    "emotion": 22,
    "beauty_rationale": 24,
    "brand_specificity": 20,
    "rejected_convention": 16,
    "rejection_reason": 20,
    "implementation": 16,
    "self_critique": 18,
}
WEAK = {
    "modern", "clean", "premium", "beautiful", "pretty", "professional",
    "simple", "good", "standard", "safe", "popular", "nice", "minimal",
    "güzel", "modern", "şık", "sade", "profesyonel", "genel", "popüler",
}
def dump(path: Path, value: dict):
    path.parent.mkdir(parents=True, exist_ok=True)
    path.write_text(json.dumps(value, ensure_ascii=False, indent=2) + "\n", encoding="utf-8")

def load(path: Path) -> dict:
    return json.loads(path.read_text(encoding="utf-8"))

def path_for(project: str | Path) -> Path:
    return Path(project).resolve() / "visual-first" / "art-direction.json"

def seed(plan: dict, project: str | Path) -> Path:
    """Create a human/agent-editable decision register, no fake research."""
    chosen = (plan.get("selection") or {}).get("chosen")
    direction = next((d for d in plan.get("directions", []) if d.get("id") == chosen), None)
    if not direction:
        raise ValueError("Select a valid direction first.")
    path = path_for(project)
    if path.exists():
        raise ValueError("Existing art-direction register cannot be silently overwritten.")
    value = {
        "schema": "art-direction/2.3.1",
        "chosen_direction": chosen,
        "intent": {
            "one_sentence_experience": "",
            "desired_emotional_transition": "",
            "what_would_make_this_visually_memorable": "",
            "how_it_avoids_our_house_style": ""
        },
        "research_review": {
            key: {
                "reference": ref,
                "status": "",
                "decision_impact": "",
                "limitations": ""
            } for key, ref in RESEARCH.items()
        },
        "design_decisions": {
            area: {
                "choice": "",
                "emotion": "",
                "beauty_rationale": "",
                "brand_specificity": "",
                "rejected_convention": "",
                "rejection_reason": "",
                "implementation": "",
                "self_critique": "",
                "evidence_ids": [],
                "basis": ""
            } for area in AREAS
        },
        "icon_policy": {
            "mode": "",
            "visual_language": "",
            "how_originality_will_be_checked": ""
        },
        "accountability": {
            "reading_claim": "DECLARED_NOT_INDEPENDENTLY_VERIFIED",
            "why_beauty_leads": "",
            "tradeoffs_that_preserve_truth_accessibility_and_conversion": ""
        },
        "note": "Fill with actual creative choices. A structurally valid ledger does NOT prove beauty or that sources were really read."
    }
    dump(path, value)
    return path

def _meaningful(value, minimum):
    if not isinstance(value, str) or len(value.strip()) < minimum:
        return False
    return value.strip().lower().strip(".!") not in WEAK

def validate(data: dict, plan: dict) -> list[str]:
    errs = []
    chosen = (plan.get("selection") or {}).get("chosen")
    if data.get("chosen_direction") != chosen:
        errs.append("chosen_direction must match design-plan selection")
    if data.get("schema") != "art-direction/2.3.1":
        errs.append("art direction schema mismatch")
    intent = data.get("intent") or {}
    for key in ("one_sentence_experience", "desired_emotional_transition",
                "what_would_make_this_visually_memorable", "how_it_avoids_our_house_style"):
        if not _meaningful(intent.get(key), 20):
            errs.append(f"intent.{key}: specific, original rationale required")
    research = data.get("research_review") or {}
    for domain, ref in RESEARCH.items():
        row = research.get(domain) or {}
        if row.get("reference") != ref:
            errs.append(f"research_review.{domain}: canonical reference missing")
        if row.get("status") not in ALLOWED_STATUS:
            errs.append(f"research_review.{domain}: decide APPLIED/ADAPTED/NOT_APPLICABLE")
        if not _meaningful(row.get("decision_impact"), 20):
            errs.append(f"research_review.{domain}: concrete impact or exclusion rationale required")
        if not _meaningful(row.get("limitations"), 16):
            errs.append(f"research_review.{domain}: acknowledge limitations")
    decisions = data.get("design_decisions") or {}
    for area in AREAS:
        row = decisions.get(area) or {}
        for key, minimum in MIN_LEN.items():
            if not _meaningful(row.get(key), minimum):
                errs.append(f"design_decisions.{area}.{key}: explain the actual aesthetic tradeoff")
        if row.get("basis") not in ("ARTISTIC_JUDGMENT", "RESEARCH", "BRAND_TRAIT", "USER_NEED"):
            errs.append(f"design_decisions.{area}.basis: invalid/missing provenance")
        if row.get("basis") == "RESEARCH" and not (isinstance(row.get("evidence_ids"), list) and row["evidence_ids"]):
            errs.append(f"design_decisions.{area}: RESEARCH needs evidence_ids")
    icon = data.get("icon_policy") or {}
    if icon.get("mode") not in ALLOWED_ICON:
        errs.append("icon_policy.mode must be NONE, ORIGINAL_SVG, or ORIGINAL_DRAWN_ASSETS")
    for key in ("visual_language", "how_originality_will_be_checked"):
        if not _meaningful(icon.get(key), 18):
            errs.append(f"icon_policy.{key}: document original design or icon-free rationale")
    acc = data.get("accountability") or {}
    for key in ("why_beauty_leads", "tradeoffs_that_preserve_truth_accessibility_and_conversion"):
        if not _meaningful(acc.get(key), 20):
            errs.append(f"accountability.{key}: required")
    # 1.0.1: filler and copy-paste are not rationale. Structure alone used to pass.
    register = {
        "intent": intent,
        "research_review": {k: {f: (v or {}).get(f) for f in ("decision_impact", "limitations")} for k, v in research.items()},
        "design_decisions": {k: {f: (v or {}).get(f) for f in MIN_LEN} for k, v in decisions.items()},
        "icon_policy": {k: icon.get(k) for k in ("visual_language", "how_originality_will_be_checked")},
        "accountability": {k: acc.get(k) for k in ("why_beauty_leads", "tradeoffs_that_preserve_truth_accessibility_and_conversion")},
    }
    errs.extend(evidence_text_errors(flatten(register), "art_direction"))
    # This is the intentional boundary: no algorithm can certify a visual is beautiful.
    return errs

def prompt(data: dict, plan: dict) -> str:
    chosen=data["chosen_direction"]
    direction=next(d for d in plan["directions"] if d.get("id")==chosen)
    decisions=data["design_decisions"]
    out=[
        "Generate a real, original 1440x900 website ARTBOARD, not a moodboard.",
        "This is the visually approved target for later HTML/CSS implementation.",
        "Use only the CHOSEN direction and preserve its visitor decision and truthful proof.",
        "Site brief: "+str((plan.get("task") or {}).get("brief","")),
        "Selected thesis: "+str(direction.get("thesis","")),
        "Scene progression: "+json.dumps(direction.get("reading_path", []),ensure_ascii=False),
        "Emotional experience: "+str(data["intent"]["one_sentence_experience"]),
        "Emotional transition: "+str(data["intent"]["desired_emotional_transition"]),
        "Memorable originality: "+str(data["intent"]["what_would_make_this_visually_memorable"]),
        "Avoid repeating house design: "+str(data["intent"]["how_it_avoids_our_house_style"]),
    ]
    for area in AREAS:
        row=decisions[area]
        out.append(f"{area.upper()}: {row['choice']} | emotional effect: {row['emotion']} | "
                   f"art direction: {row['beauty_rationale']} | implementable: {row['implementation']}")
    out.extend([
        "ICONS: "+data["icon_policy"]["mode"]+". "+data["icon_policy"]["visual_language"],
        "No emoji, smileys, pictograms, stock icon packs or arbitrary arrows. "
        "If icons are needed, draw a distinctive original icon family consistent with this art direction.",
        "No filler badges, 'simulate' placeholders, repetitive cards, generic AI section recipes.",
        "No made-up facts, prices, proof, reviews, availability or impossible interaction claims.",
        "Prioritise memorable beauty, mood, composition, materials, light and typography; "
        "make truthful tasks, readable content and WCAG accessibility function properly.",
        "Render FIRST, then recreate it as working responsive code. Never use the artboard as a raster webpage."
    ])
    return "\n".join(out)+"\n"

def main() -> int:
    p=argparse.ArgumentParser()
    p.add_argument("action",choices=("init","validate","prompt"))
    p.add_argument("--plan",required=True,type=Path)
    p.add_argument("--project",required=True,type=Path)
    args=p.parse_args()
    try:
        plan=load(args.plan)
        dest=path_for(args.project)
        if args.action=="init":
            seed(plan,args.project)
            print(json.dumps({"status":"AWAITING_ART_DIRECTION","register":str(dest)}))
            return 0
        data=load(dest)
        errs=validate(data,plan)
        if errs:
            print(json.dumps({"status":"BLOCKED","errors":errs},ensure_ascii=False,indent=2))
            return 2
        if args.action=="prompt":
            out=dest.parent/"generate-desktop.txt"
            out.write_text(prompt(data,plan),encoding="utf-8")
            print(json.dumps({"status":"RENDER_READY","prompt":str(out)}))
        else:
            print(json.dumps({"status":"PASS","decision_areas":len(AREAS),
                              "research_domains":len(RESEARCH),
                              "limits":"Structural check; aesthetic quality and actual source reading not verified."}))
        return 0
    except (OSError,ValueError,KeyError,TypeError) as e:
        print(json.dumps({"status":"ERROR","error":str(e)}))
        return 2

if __name__=="__main__":
    raise SystemExit(main())
