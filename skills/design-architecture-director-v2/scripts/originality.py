#!/usr/bin/env python3
"""Originality register checks (STAR/ANDROMEDA 1.0.2).

plan.originality = {
  "source_motifs": [            # at least one; at least one for typography, colour or composition
    {"area": "color", "motif": "...", "source": {"title": "...", "url": "https://..." | "citation": "..."},
     "specific_to": "the brand, place, craft or history this source belongs to", "how_used": "..."}
  ],
  "kept_common_traits": {"italic-accent-headline": "brand-specific reason, 40+ characters"},
  "global_baseline": "GLOBAL_AI_STYLE_BASELINE_2026_11_20.json"
}

Why: Doshi & Hauser (2024) and Anderson et al. (2024) show AI help narrows what different
people produce; practitioners show that banning one default only moves the model to the
next one. A visual idea traced to a specific, cited source outside design trends is the
counterweight. The check proves the register is filled and specific; it cannot prove the
source was read or that the result is beautiful.
"""
import re

from text_quality import evidence_text_errors, is_placeholder, norm

AREAS = ("typography", "color", "colour", "composition", "imagery", "motion", "interaction", "copy", "material")
CORE = ("typography", "color", "colour", "composition")
# A design-trend article or AI-slop list is evidence of what to avoid, not a source of an idea.
TREND_SOURCE = re.compile(r"(dribbble|behance|awwwards|pinterest|muz\.li|land-book|lapa\.ninja|onepagelove|siteinspire|godly\.website|"
                          r"ai[- ]slop|design[- ]trends?|font[- ]pairings?|best[- ]google[- ]fonts|color[- ]palettes?[- ]20\d\d)", re.I)
URL = re.compile(r"^https?://[^\s/]+\.[^\s]+$")


def originality_errors(plan, require=True):
    """Errors for plan.originality. require=False only checks a register that exists."""
    reg = plan.get("originality")
    if reg is None:
        return ["originality: missing register (source_motifs, kept_common_traits); see references/studio/GLOBAL_ORIGINALITY.md"] if require else []
    if not isinstance(reg, dict):
        return ["originality: must be an object"]
    errors = []
    motifs = reg.get("source_motifs")
    if not isinstance(motifs, list) or not motifs:
        errors.append("originality.source_motifs: at least one visual idea traced to a specific cited source is required")
        motifs = []
    texts = {}
    for i, m in enumerate(motifs):
        label = f"originality.source_motifs[{i}]"
        if not isinstance(m, dict):
            errors.append(f"{label}: must be an object")
            continue
        if str(m.get("area", "")).casefold() not in AREAS:
            errors.append(f"{label}.area: one of {', '.join(a for a in AREAS if a != 'colour')}")
        src = m.get("source") if isinstance(m.get("source"), dict) else {}
        title, url, cite = str(src.get("title", "")), str(src.get("url", "")).strip(), str(src.get("citation", "")).strip()
        if len(title.strip()) < 8 or is_placeholder(title):
            errors.append(f"{label}.source.title: name the actual source")
        if not (URL.match(url) or len(cite) >= 15):
            errors.append(f"{label}.source: give an http(s) url or a full citation (archive, book, interview, place record)")
        if TREND_SOURCE.search(url + " " + title + " " + cite):
            errors.append(f"{label}.source: a design gallery, trend list or AI-slop article shows what to avoid, not where an idea comes from")
        for key, minimum in (("motif", 20), ("specific_to", 10), ("how_used", 20)):
            value = m.get(key)
            if not isinstance(value, str) or len(value.strip()) < minimum:
                errors.append(f"{label}.{key}: at least {minimum} characters")
            else:
                texts[f"{label}.{key}"] = value
    if motifs and not any(str(m.get("area", "")).casefold() in CORE for m in motifs if isinstance(m, dict)):
        errors.append("originality.source_motifs: at least one motif must shape typography, colour or composition")
    errors.extend(evidence_text_errors(texts, "originality"))
    kept = reg.get("kept_common_traits", {})
    if not isinstance(kept, dict):
        errors.append("originality.kept_common_traits: object {trait: reason}")
    else:
        for trait, reason in kept.items():
            if not isinstance(reason, str) or len(reason.strip()) < 40 or is_placeholder(reason):
                errors.append(f"originality.kept_common_traits.{trait}: a brand-specific reason of 40+ characters")
        reasons = [norm(r) for r in kept.values() if isinstance(r, str)]
        if len(reasons) != len(set(reasons)):
            errors.append("originality.kept_common_traits: each kept trait needs its own reason")
    return errors


def broken_promises(plan, built_house_traits):
    """House traits the plan says it breaks but the built site still shows."""
    breaks = ((plan.get("design_memory") or {}).get("breaks") or {})
    if not isinstance(breaks, dict):
        return []
    return sorted(t for t in breaks if t in set(built_house_traits))
