#!/usr/bin/env python3
"""VIRE 2.3.2: preserve intuition, materialize, blind-critique, decide, learn.

Offline, provenance-conservative state machine. This cannot generate images,
see an image, prove independent reviewers, or score artistic beauty.
"""
from __future__ import annotations
import argparse
import hashlib
import json
import sys
from pathlib import Path
from datetime import datetime, timezone

from text_quality import containment, content_tokens, evidence_text_errors, shared_run

INTUITION_FIELDS = ("composition", "typography", "light_and_color", "page_rhythm", "signature_to_preserve")
OBSERVATION_FIELDS = (
    "visual_identity", "atmosphere", "original_features", "ai_cliches",
    "type_color_spacing", "gaze_path", "function_and_aesthetic_fit",
    "strongest_character", "risk_if_changed", "visible_evidence"
)
DECISION_FIELDS = ("verdict", "observed_evidence", "first_idea_match",
                   "protected_character", "change_scope", "reason")
DECISIONS = ("KEEP", "REFINE", "REIMAGINE")
# 1.0.1 echo guard. A blind review is written before the intention is revealed, so
# it should describe the picture in its own words. When most of its distinct words
# come from first-intuition.json, or it repeats a run of six words verbatim, it is
# treated as a copy of the intention, not an observation. Bounded heuristic: a
# reviewer who saw a faithful render will share some words, which is allowed.
ECHO_CONTAINMENT = 0.55
ECHO_MIN_WORDS = 8
ECHO_RUN = 6
# No arbitrary creative-possibility or reimagination count ceiling.
# Each REIMAGINE is still grounded in visible evidence, explicit failure and a human/agent decision.

def now():
    return datetime.now(timezone.utc).isoformat()

def digest(data):
    return hashlib.sha256(json.dumps(data, ensure_ascii=False, sort_keys=True,
                                   separators=(",", ":")).encode("utf-8")).hexdigest()

def filehash(path):
    return hashlib.sha256(Path(path).read_bytes()).hexdigest()

def load(path):
    return json.loads(Path(path).read_text(encoding="utf-8"))

def save(path, data):
    path = Path(path)
    path.parent.mkdir(parents=True, exist_ok=True)
    path.write_text(json.dumps(data, ensure_ascii=False, indent=2) + "\n", encoding="utf-8")

def root(project):
    return Path(project).resolve() / "visual-first" / "vire"

def state_path(project):
    return root(project) / "state.json"

def init(project):
    directory = root(project)
    if state_path(project).exists():
        raise ValueError("VIRE already initialized; earlier inspiration cannot be overwritten.")
    directory.mkdir(parents=True, exist_ok=True)
    save(directory / "first-intuition.json", {
        "schema": "vire-first-intuition/1",
        "note": "Describe one imagined world freely. Optional possibility trails have no fixed count; neither fields nor trails are a quota.",
        "vision": "",
        "possibilities": [],
        **{k: "" for k in INTUITION_FIELDS}
    })
    save(state_path(project), {
        "schema": "vire/1", "enabled": True, "phase": "FIRST_INTUITION",
        "intuition_sha256": None, "reference_sha256": None,
        "blind_sha256": None, "decision_sha256": None,
        "verdict": None, "history": [], "created_at": now()
    })

def get(project):
    p=state_path(project)
    if not p.is_file():
        raise ValueError("VIRE state missing. Run visual_first.py init with VIRE enabled.")
    return load(p)

def intuition(project):
    value=load(root(project)/"first-intuition.json")
    # Backward compatible: pre-2.3.4 five-field intuitions remain valid, but
    # new artists can begin with a single vivid free-form image of a possibility.
    free_vision = value.get("vision", "")
    if not isinstance(free_vision, str):
        raise ValueError("FIRST_INTUITION_INVALID_VISION")
    detailed = [value.get(k, "") for k in INTUITION_FIELDS]
    if any(not isinstance(v, str) for v in detailed):
        raise ValueError("FIRST_INTUITION_INVALID_DETAILS")
    if not (isinstance(free_vision, str) and len(free_vision.strip()) >= 12) and not any(len(v.strip()) >= 12 for v in detailed):
        raise ValueError("FIRST_INTUITION_INCOMPLETE: describe at least one vivid visual idea; no fixed number of fields or alternatives.")
    trails = value.get("possibilities", [])
    if not isinstance(trails, list) or any(not isinstance(v, str) or not v.strip() for v in trails):
        raise ValueError("POSSIBILITIES_INVALID: optional possibility traces must be nonempty strings.")
    return value

def prepare(project, plan):
    s=get(project)
    if s["phase"] not in ("FIRST_INTUITION", "REIMAGINE_REQUESTED", "RENDER_READY"):
        raise ValueError("First intuition locked after image materialization.")
    data=intuition(project)
    sig=digest(data)
    chosen=(plan.get("selection") or {}).get("chosen")
    chosen_dir=next((d for d in plan.get("directions",[])
                     if d.get("id")==chosen), None)
    if not chosen_dir:
        raise ValueError("Missing selected direction.")
    text=[
        "Create a REAL original 1440x900 website UI ARTBOARD including major page relationships.",
        "This is FIRST INTUITION, not a justified final design. Keep invention free.",
        "Site brief: " + str((plan.get("task") or {}).get("brief","")),
        "Chosen direction: " + str(chosen_dir.get("thesis","")),
        "Experience and scene order: " + json.dumps(chosen_dir.get("reading_path",[]),ensure_ascii=False),
    ]
    if data.get("vision", "").strip():
        text.append("CHOSEN INTUITIVE WORLD: " + data["vision"].strip())
    for key in INTUITION_FIELDS:
        if data.get(key, "").strip():
            text.append(key.upper() + ": " + data[key].strip())
    # Other possibilities are intentionally NOT listed in the rendering prompt.
    # The artboard depicts the selected idea, not a confusing collage of options.
    text += [
        "This is one selected possibility from an open creative search, not the first of a mandatory fixed batch.",
        "Do not mash competing alternatives into this single artboard; keep one strong coherent vision.",
        "Design all meaningful relationships, not a lone hero. Show truthful task and proof.",
        "Preserve behavior_contract, accessible intent and actual product claims from the plan.",
        "No filler arrows, emoji, stock icon-pack symbols, simulations or generic template sections.",
        "If an icon is essential, draw original shapes suited to this brand.",
        "No fake services, prizes, prices, testimonials, real-business proof or fabricated photography.",
        "Use true artistic freedom for material, light, rhythm, visual tension, copy and type.",
        "Actual image must be generated with a real image tool and saved before coding."
    ]
    output=Path(project).resolve()/"visual-first"/"generate-desktop.txt"
    output.write_text("\n".join(text)+"\n",encoding="utf-8")
    s.update(intuition_sha256=sig, phase="RENDER_READY", prepared_at=now())
    save(state_path(project),s)
    return str(output)

def render_errors(project):
    s=get(project)
    e=[]
    try:
        obj=intuition(project)
        if s.get("intuition_sha256") != digest(obj):
            e.append("FIRST_INTUITION_NOT_LOCKED_OR_CHANGED")
    except (OSError,ValueError,KeyError) as ex:
        e.append(str(ex))
    return e

def attached(project, image_path):
    s=get(project)
    errors=render_errors(project)
    if errors:
        raise ValueError("; ".join(errors))
    if s["phase"] not in ("RENDER_READY",):
        raise ValueError("Reference image attached at an invalid VIRE stage.")
    image_path=Path(image_path)
    if not image_path.is_file():
        raise ValueError("Real image file not found.")
    s.update(reference_sha256=filehash(image_path),phase="BLIND_REVIEW",attached_at=now())
    directory=root(project)
    save(directory/"blind-review.json", {
        "schema":"vire-blind-review/1",
        "review_mode":"SINGLE_MODEL_BLIND_PROMPT_ONLY_NOT_INDEPENDENT",
        **{k:"" for k in OBSERVATION_FIELDS}
    })
    # Critically: the blind prompt must not include the design plan or first intuition.
    (directory/"blind-review-prompt.md").write_text(
        "Review only the image at: "+str(image_path.resolve())+"\n"
        "You are encountering a website artwork for the first time. "
        "Do not read its creative brief, plan, intentions, justification, or prior review.\n"
        "Describe only what is visible and distinguish observation from emotional hypothesis.\n"
        "Fill blind-review.json for these facets: "+", ".join(OBSERVATION_FIELDS)+".\n"
        "Do not calculate fictitious artistic scores. Do not demand changes merely for novelty.\n"
        "A separate reviewer/context is preferred, but never invent one.\n",encoding="utf-8")
    save(state_path(project),s)

def observe(project):
    s=get(project)
    if s["phase"]!="BLIND_REVIEW":
        raise ValueError("Blind review requires a real attached image and a fresh review stage.")
    data=load(root(project)/"blind-review.json")
    missing=[k for k in OBSERVATION_FIELDS
             if not isinstance(data.get(k),str) or len(data[k].strip())<20]
    if missing:
        raise ValueError("BLIND_REVIEW_INCOMPLETE: "+",".join(missing))
    filler = evidence_text_errors({k: data.get(k, "") for k in OBSERVATION_FIELDS}, "blind_review")
    if filler:
        raise ValueError("BLIND_REVIEW_NOT_OBSERVATION: " + "; ".join(filler))
    echo = blind_echo(project, data)
    if echo:
        raise ValueError(echo)
    if data.get("review_mode") not in (
      "SINGLE_MODEL_BLIND_PROMPT_ONLY_NOT_INDEPENDENT",
      "SEPARATE_CONTEXT_SELF_REVIEW",
      "EXTERNAL_INDEPENDENT_REVIEW"
    ):
        raise ValueError("Review provenance required.")
    s.update(blind_sha256=digest(data),phase="DECISION",observed_at=now())
    save(state_path(project),s)
    save(root(project)/"decision.json",{
        "schema":"vire-decision/1",
        **{k:"" for k in DECISION_FIELDS},
        "why_refine_insufficient": ""
    })
    (root(project)/"decision-prompt.md").write_text(
        "NOW reveal the original first-intuition.json and compare it to the sealed blind-review.json.\n"
        "Choose EXACTLY KEEP, REFINE or REIMAGINE. KEEP needs no compulsory corrections. "
        "REFINE fixes specific evidence and protects the signature. REIMAGINE must identify a "
        "fundamental failure and explain why limited edits cannot repair it.\n"
        "Only observable visual evidence, honest inference and actual constraints justify a decision.\n",encoding="utf-8")

def intention_text(project):
    value = load(root(project) / "first-intuition.json")
    parts = [value.get("vision", "")] + [value.get(k, "") for k in INTUITION_FIELDS] + list(value.get("possibilities") or [])
    return " ".join(p for p in parts if isinstance(p, str))


def blind_echo(project, data):
    """Return an error when the blind review restates the sealed intention."""
    intention = intention_text(project)
    review = " ".join(str(data.get(k, "")) for k in OBSERVATION_FIELDS)
    words = set(content_tokens(review))
    share = containment(review, intention)
    if len(words) >= ECHO_MIN_WORDS and share >= ECHO_CONTAINMENT:
        return (f"BLIND_REVIEW_ECHOES_INTUITION: {round(share * 100)}% of the review's distinct words come from first-intuition.json; "
                "describe what the image visibly shows, in your own words, without reading the intention")
    for k in OBSERVATION_FIELDS:
        if shared_run(str(data.get(k, "")), intention, ECHO_RUN):
            return f"BLIND_REVIEW_ECHOES_INTUITION: blind_review.{k} repeats a {ECHO_RUN}-word passage of first-intuition.json verbatim"
    return None


def decide(project):
    s=get(project)
    if s["phase"]!="DECISION":
        raise ValueError("Observe visually before comparing against the first intuition.")
    blind=load(root(project)/"blind-review.json")
    if digest(blind)!=s.get("blind_sha256"):
        raise ValueError("BLIND_REVIEW_EDITED_AFTER_REVEAL")
    if render_errors(project):
        raise ValueError("First intuition changed after visual generation.")
    value=load(root(project)/"decision.json")
    verdict=value.get("verdict")
    if verdict not in DECISIONS:
        raise ValueError("VIRE verdict must be KEEP, REFINE or REIMAGINE.")
    missing=[k for k in DECISION_FIELDS if k!="verdict"
             and (not isinstance(value.get(k),str) or len(value[k].strip())<20)]
    if missing:
        raise ValueError("DECISION_INCOMPLETE: "+",".join(missing))
    filler = evidence_text_errors({k: value.get(k, "") for k in DECISION_FIELDS if k != "verdict"}
                                  | {"why_refine_insufficient": value.get("why_refine_insufficient", "")}, "decision")
    if filler:
        raise ValueError("DECISION_NOT_EVIDENCE: " + "; ".join(filler))
    if verdict=="REIMAGINE" and len(value.get("why_refine_insufficient","").strip())<30:
        raise ValueError("REIMAGINE requires explicit fundamental failure and why REFINE cannot work.")
    # Creative exploration has no arbitrary numeric ceiling. The evidence-based
    # verdict and distinct real reference materialization are the stopping gates.
    s.update(decision_sha256=digest(value), verdict=verdict,
             phase="REIMAGINE_REQUIRED" if verdict=="REIMAGINE" else "ACCEPTED",
             decided_at=now())
    save(state_path(project),s)

def status_errors(project, ref_sha):
    s=get(project)
    problems=render_errors(project)
    if not ref_sha or s.get("reference_sha256")!=ref_sha:
        problems.append("VIRE_REFERENCE_CHANGED")
    if s.get("phase")!="ACCEPTED":
        problems.append("VIRE_NOT_ACCEPTED")
    blind=root(project)/"blind-review.json"
    decision=root(project)/"decision.json"
    if not blind.exists() or not s.get("blind_sha256") or digest(load(blind))!=s["blind_sha256"]:
        problems.append("VIRE_BLIND_REVIEW_UNVERIFIED")
    if not decision.exists() or not s.get("decision_sha256") or digest(load(decision))!=s["decision_sha256"]:
        problems.append("VIRE_DECISION_UNVERIFIED")
    if s.get("verdict") not in ("KEEP","REFINE"):
        problems.append("VIRE_DECISION_BLOCKS_BUILD")
    return problems

def reimagine(project, visual_manifest_path):
    s=get(project)
    if s.get("phase")!="REIMAGINE_REQUIRED" or s.get("verdict")!="REIMAGINE":
        raise ValueError("REIMAGINE must first be supported by a reviewed decision.")
    p=Path(visual_manifest_path)
    m=load(p)
    current={
        "first_intuition": load(root(project)/"first-intuition.json"),
        "blind_review": load(root(project)/"blind-review.json"),
        "decision": load(root(project)/"decision.json"),
        "reference": m.get("reference"), "reference_sha256":m.get("reference_sha256")
    }
    history=s.get("history",[])
    history.append(current)
    # No count cap: the calling agent must stop when additional novelty no longer
    # improves the design; this CLI never loops or invents alternatives automatically.
    save(root(project)/"first-intuition.json",{
        "schema":"vire-first-intuition/1",
        "note":"Create another unconstrained intuition only because the visual review found a fundamental failure, not novelty for its own sake.",
        "vision":"",
        "possibilities":[],
        **{k:"" for k in INTUITION_FIELDS}
    })
    for name in ("blind-review.json","decision.json"):
        target=root(project)/name
        if target.exists():
            target.unlink()
    s.update(history=history,phase="REIMAGINE_REQUESTED",
             intuition_sha256=None,reference_sha256=None,
             blind_sha256=None,decision_sha256=None,verdict=None)
    save(state_path(project),s)
    m.update(reference=None,reference_sha256=None,reference_source=None,
             art_sha256=None,actual=None,audit=None,audits=[],review=None,
             stage="AWAITING_NEW_INTUITION")
    save(p,m)

def learn(project, manifest):
    s=get(project)
    if s.get("phase")!="ACCEPTED" or not manifest.get("review"):
        raise ValueError("Learning record needs accepted visual choice and completed comparison.")
    decision=load(root(project)/"decision.json")
    blind=load(root(project)/"blind-review.json")
    # Defence in depth: never store filler or echoed observations as learning.
    junk = evidence_text_errors({k: blind.get(k, "") for k in OBSERVATION_FIELDS}, "blind_review") \
        + evidence_text_errors({k: decision.get(k, "") for k in DECISION_FIELDS if k != "verdict"}, "decision")
    echo = blind_echo(project, blind)
    if junk or echo:
        raise ValueError("LEARNING_REFUSED: observations are filler or echo the intention; nothing was learned")
    result={
        "schema":"vire-learning/1",
        "policy":"LEARN_ERRORS_NOT_STYLE_TEMPLATES",
        "initial_intuition":(s.get("history") or [{}])[0].get("first_intuition",load(root(project)/"first-intuition.json")),
        "open_possibility_traces": load(root(project)/"first-intuition.json").get("possibilities", []),
        "first_reference":(s.get("history") or [{}])[0].get("reference",manifest.get("reference")),
        "selected_reference":manifest.get("reference"),
        "verdict":s.get("verdict"),"observations":blind,
        "decision":decision,"reimagined_attempts":len(s.get("history",[])),
        "comparison_rounds":manifest.get("audits",[]),
        "final_screenshot":manifest.get("actual"),
        "final_review":manifest.get("review"),
        "successful_choices":decision.get("protected_character"),
        "problematic_choices":decision.get("observed_evidence"),
        "caution":"Do not use prior success as a default future layout, palette, font or scene formula.",
        "evidence_basis":"SELF_DECLARED_OBSERVATIONS_NOT_INDEPENDENTLY_VERIFIED",
        "created_at":now()
    }
    path=root(project)/"learning.json"
    save(path,result)
    return str(path)

def main():
    p=argparse.ArgumentParser()
    p.add_argument("action",choices=("observe","decide","reimagine","status"))
    p.add_argument("--project",required=True)
    a=p.parse_args()
    try:
        if a.action=="observe":
            observe(a.project)
        elif a.action=="decide":
            decide(a.project)
        elif a.action=="reimagine":
            reimagine(a.project,Path(a.project)/"visual-first"/"visual-first.json")
        elif a.action=="status":
            print(json.dumps(get(a.project),ensure_ascii=False,indent=2))
            return 0
        print(json.dumps({"status":"PASS","phase":get(a.project)["phase"],
                          "verdict":get(a.project)["verdict"]}))
        return 0
    except (OSError,ValueError,TypeError,KeyError) as ex:
        print(json.dumps({"status":"BLOCKED","error":str(ex)},ensure_ascii=False),file=sys.stderr)
        return 2

if __name__=="__main__":
    sys.exit(main())
