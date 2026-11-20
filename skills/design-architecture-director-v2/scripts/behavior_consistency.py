#!/usr/bin/env python3
"""Conservative cross-check of authored wireframes and task flows.

This only verifies consistency of PLAN intent text. It does not observe a
browser, verify image/testimonial rights, or measure actual visitor behavior.
Unknown phrases and missing scene bindings are NOT_VERIFIED, never PASS.
"""
import re

TERMINALS = {"submit_booking", "complete_checkout", "register_event", "start_contact", "request_call"}
# 1.0.1: German and Turkish task phrases map to the same codes as English, so a
# clone written in another language is compared, not left NOT_VERIFIED. Text is
# matched after casefold (ß -> ss, Turkish dotted I -> i). Other languages still
# stay NOT_VERIFIED rather than being guessed.
_W = r"[\wçğıöşüäß]*"  # word tail for inflected forms (Fotoğrafına, Zimmerbild)
ACTIONS = [
    ("select_concern", r"choose concern|select concern|select (?:question|priority)"
                       r"|anliegen (?:wählen|auswählen)|(?:priorität|frage|thema) (?:wählen|auswählen)|was (?:ihnen|dir) wichtig ist (?:wählen|auswählen)"
                       r"|(?:öncel(?:ik|iğ)|endişe|kaygı|konu|soru)" + _W + r" seç"),
    ("inspect_evidence", r"inspect .*?(?:guest evidence|source|testimon|record)|read .*?(?:guest review|evidence)"
                         r"|(?:gäste|gast)(?:bewertung|stimme|bericht|erfahrung)" + _W + r".*?(?:lesen|ansehen|prüfen)|(?:bewertungen|belege|nachweise|quellen?) (?:lesen|ansehen|prüfen)"
                         r"|misafir (?:yorum|deneyim|görüş)" + _W + r".*?(?:oku|incele)|(?:kanıt|kaynak|yorum)" + _W + r" (?:oku|incele|kontrol e[td])"),
    ("enter_dates", r"enter dates|enter arrival|arrival and departure|date and occupancy|select dates"
                    r"|an- und abreise|anreise und abreise|reisedaten|(?:daten|datum|zeitraum) (?:eingeben|wählen|auswählen)"
                    r"|giriş ve çıkış|tarih" + _W + r" (?:gir|seç)|konaklama tarih"),
    ("review_offers", r"view .*?(?:bookable|available) offers|review offers|show offers"
                      r"|(?:verfügbare|buchbare) angebote|angebote (?:ansehen|anzeigen|prüfen)"
                      r"|(?:müsait|uygun) teklif|teklifler" + _W + r" (?:gör|incele)"),
    ("compare_items", r"compare .*?(?:price|offers|room|cancellation)"
                      r"|(?:preise|angebote|zimmer) vergleichen|(?:fiyat|teklif|oda)" + _W + r" karşılaştır"),
    ("select_item", r"click room image|click .*?(?:room|offer) (?:photo|tile)|select (?:matched )?room|choose room|select offer"
                    r"|zimmer(?:bild|foto)" + _W + r" .*?(?:anklicken|antippen)|zimmer (?:[a-z0-9] )?(?:wählen|auswählen|anklicken)|passendes zimmer (?:wählen|auswählen)|angebot (?:wählen|auswählen)"
                    r"|oda" + _W + r"(?: [a-z0-9])? (?:fotoğraf|görsel|resm)" + _W + r" tıkla|oda" + _W + r" (?:seç|tıkla)|uygun oda" + _W + r" seç|teklif" + _W + r" seç"),
    ("inspect_item", r"inspect .*?(?:photo|image|size|spec|bed)|review room spec"
                     r"|(?:foto|bild|grösse|ausstattung|bett|fläche|zimmerdetails|details)" + _W + r"\b.*?(?:ansehen|prüfen|anschauen|betrachten)"
                     r"|(?:fotoğraf|görsel|özellik|boyut|yatak|metrekare|detay)" + _W + r"\b.*?incele"),
    ("review_total", r"review total|check total|grand total"
                     r"|gesamtpreis|endpreis|gesamtsumme|toplam (?:fiyat|tutar)"),
    ("review_terms", r"review terms|review policy"
                     r"|(?:bedingungen|stornobedingungen|agb) (?:prüfen|lesen)|(?:koşul|iptal koşul)" + _W + r" (?:oku|incele)"),
    ("submit_booking", r"submit booking|complete booking|confirm reservation"
                       r"|buchung (?:absenden|abschliessen|bestätigen)|verbindlich buchen|reservierung (?:absenden|bestätigen|abschliessen)"
                       r"|rezervasyon" + _W + r" (?:gönder|tamamla|onayla)|rezervasyon yap"),
    ("complete_checkout", r"complete checkout|kauf abschliessen|bestellung abschliessen|ödeme" + _W + r" tamamla|satın alma" + _W + r" tamamla"),
    ("start_contact", r"start contact|contact hotel|hotel kontaktieren|kontakt aufnehmen|otel" + _W + r" iletişim|iletişime geç"),
    ("select_product", r"select product|produkt (?:wählen|auswählen)|ürün" + _W + r" seç"),
    ("add_to_cart", r"add to cart|in den warenkorb|sepete ekle"),
]
TOP = [
    ("choose_concern", r"what matters\?|<sleep>|<access>|<sunlight>|choose concern"
                       r"|was ist (?:ihnen|dir) wichtig\?|<schlaf>|<ruhe>|<barrierefrei" + _W + r">|<sonne" + _W + r">|anliegen wählen"
                       r"|(?:sizin için )?ne önemli\?|<uyku>|<erişim>|<güneş" + _W + r">|<sessizlik>"),
    ("choose_item", r"<choose room>|room a photo.*room b photo|<select room>"
                    r"|<zimmer (?:wählen|auswählen)>|zimmer a foto.*zimmer b foto"
                    r"|[<\[]oda" + _W + r" seç[>\]]|oda a (?:fotoğraf|görsel).*oda b (?:fotoğraf|görsel)"),
    ("enter_constraints", r"\[arrival\].*\[departure\]|\[dates\].*\[guests\]"
                          r"|\[anreise\].*\[abreise\]|\[daten\].*\[gäste\]|\[giriş\].*\[çıkış\]|\[tarih" + _W + r"\].*\[misafir"),
    ("compare_offers", r"compare offers|angebote vergleichen|teklifleri karşılaştır"),
]
PROOF = [
    ("attributed_experiences", r"attributed.*?(?:dated|guest|evidence)|dated guest|testimon.*source"
                               r"|(?:zugeordnete|datierte|belegte) (?:gäste)?(?:stimmen|bewertungen|erfahrungen)|gäste(?:stimmen|bewertungen).*?quelle"
                               r"|(?:tarihli|kaynaklı|kaynağı belirtilmiş) misafir|misafir (?:yorum|deneyim)" + _W + r".*?kaynak"),
    ("item_visual_and_specs", r"(?:room|bathroom).*?(?:photo|spec|bed|size|area)|photo.*?(?:spec|size|bed)"
                              r"|(?:zimmer|bad).*?(?:foto|bild|fläche|bett|grösse|ausblick|ausstattung)|(?:foto|bild).*?(?:fläche|bett|grösse)"
                              r"|(?:oda|banyo).*?(?:fotoğraf|görsel|m²|m2|yatak|manzara|metrekare|özellik)|(?:fotoğraf|görsel).*?(?:yatak|m²|metrekare)"),
    ("live_offers", r"offer / room / total|available offers|bookable offers|live availability"
                    r"|(?:verfügbare|buchbare) angebote|live-verfügbarkeit|(?:müsait|uygun) teklifler|canlı müsaitlik"),
]
FIRST_FROM_ACTION = {
    "select_item": "choose_item", "select_concern": "choose_concern",
    "enter_dates": "enter_constraints", "review_offers": "compare_offers",
    "select_product": "choose_product", "start_contact": "contact_human",
}
FIRST_ACTION = {v: k for k, v in FIRST_FROM_ACTION.items()}
PROOF_ACTION = {
    "attributed_experiences": "inspect_evidence",
    "item_visual_and_specs": "inspect_item", "live_offers": "review_offers",
}
GROUP = {"choose_item": "item", "choose_concern": "concern",
         "enter_constraints": "date", "compare_offers": "offer"}


# Connector boundaries mark secondary/later actions. Regex priority is NOT
# chronological priority. Do not allow a later keyword to impersonate the
# user's first required decision or the primary proof.
CHRONOLOGICAL_CONNECTOR = re.compile(
    r"\b(?:and\s+)?then\b|\bafterwards?\b|\bsubsequently\b|\b(?:danach|anschließend|sonra)\b|→|->|;",
    re.IGNORECASE,
)


def _first_clause(value):
    if not isinstance(value, str):
        return value
    return CHRONOLOGICAL_CONNECTOR.split(value, maxsplit=1)[0]


def _optional_at(value, match_obj):
    """Conservative, local optional/secondary suffix after a matching cue.

    Optional controls are useful in the design, but cannot establish the
    first mandatory action or primary proof. An ambiguous cue should remain
    unverified, never quietly become originality evidence.
    """
    tail = value[match_obj.end(): match_obj.end() + 42].casefold()
    # Require immediate optional marker, not an unrelated later region.
    return bool(re.match(r"\s*(?:[\]\)>:.,-]*\s*)?(?:\(|\[)?(?:optional|secondary|footer|facultative|opsiyonel|zusätzlich|sekundär|isteğe bağlı|ikincil)\b", tail))


def fold(value):
    """casefold with Turkish dotted capital I collapsed (İ -> i, not i + dot)."""
    return value.replace("İ", "i").replace("I\u0307", "i").casefold()


def match(value, patterns):
    """Match the earliest *primary* occurrence, not the first regex in a list.

    The pattern order is only a tiebreaker at the same textual offset. Skip
    explicitly optional follow-up cues. Unknown/ambiguous phrases are REVIEW.
    """
    if not isinstance(value, str):
        return None
    lowered = fold(value)
    hits = []
    for order, (code, pat) in enumerate(patterns):
        for found in re.finditer(pat, lowered):
            if not _optional_at(lowered, found):
                hits.append((found.start(), order, code))
    return min(hits)[2] if hits else None


THESIS_FIRST = [
    ("choose_item", r"\broom[- ]first\b|(?:first click|first action|first choice|first decision).*?(?:room tile|room photo|room image|select room|choose room)"
                    r"|\bzimmer zuerst\b|\bzuerst (?:das )?zimmer\b|\bönce oda\b|\boda öncelikli\b"),
    ("choose_concern", r"\bconcern[- ]first\b|(?:first click|first action|first decision).*?(?:choose concern|select concern|question)"
                       r"|\banliegen zuerst\b|\bzuerst (?:das )?anliegen\b|\bönce (?:kaygı|endişe|öncelik)\b"),
    ("enter_constraints", r"\bdates?[- ]first\b|(?:first click|first action|first decision).*?(?:enter dates|arrival|departure)"
                          r"|\b(?:reise)?daten zuerst\b|\bzuerst (?:die )?(?:reise)?daten\b|\bönce tarih"),
]


def _thesis_first(direction):
    thesis = direction.get("thesis")
    if not isinstance(thesis, str):
        return None
    # Do not mistake an explicit negative example for an affirmative thesis.
    cleaned = re.sub(r"\b(?:not|rather than|instead of|unlike|nicht|değil)\s+(?:a\s+)?(?:room|concern|date)[- ]first\b", "", thesis.casefold())
    return match(cleaned, THESIS_FIRST)


def extract(direction):
    wire, flow = direction.get("wireframe_text"), direction.get("observable_task_flow")
    if not isinstance(wire, dict) or not isinstance(flow, list) or not flow:
        return None
    # One logical first action per authored step. Later clauses or optional
    # notes must not overwrite the mandatory action at the start.
    steps = [match(_first_clause(s), ACTIONS) for s in flow]
    first_flow = FIRST_FROM_ACTION.get(steps[0])
    first_top = match(wire.get("top"), TOP)
    proof_wire = match(wire.get("middle"), PROOF)
    proof_flow = next((proof for proof, action in PROOF_ACTION.items() if action in steps[1:3]), None)
    return {
        "steps": steps, "first_flow": first_flow, "first_top": first_top,
        "first_decision": first_flow if first_flow and first_flow == first_top else None,
        "proof_wire": proof_wire, "proof_flow": proof_flow,
        "proof_mechanism": proof_wire if proof_wire and proof_wire == proof_flow else None,
        "grouping_key": GROUP.get(first_top),
        "thesis_first": _thesis_first(direction),
    }


def issue(direction, severity, kind, message):
    return {"severity": severity, "kind": kind,
            "detail": str(direction.get("id", "?")) + ": " + message}


def direction_audit(direction):
    contract = direction.get("behavior_contract")
    inferred = extract(direction)
    if inferred is None or not isinstance(contract, dict):
        return [issue(direction, "REVIEW", "NOT_VERIFIED_ARTIFACTS",
                      "No complete authored wireframe/task-flow/contract cross-check available.")], inferred
    findings = []
    if not inferred["first_decision"]:
        findings.append(issue(direction, "REVIEW", "NOT_VERIFIED_FIRST_CLICK",
                              "First action and top wireframe cannot be jointly classified."))
    elif contract.get("first_decision") != inferred["first_decision"]:
        findings.append(issue(direction, "FAIL", "FAIL_FIRST_DECISION_TRACE",
                              "Claimed first decision conflicts with first task action and top wireframe."))
    if not inferred["proof_mechanism"]:
        findings.append(issue(direction, "REVIEW", "NOT_VERIFIED_PROOF",
                              "Primary proof cannot be independently reconciled across task and wireframe."))
    elif contract.get("proof_mechanism") != inferred["proof_mechanism"]:
        findings.append(issue(direction, "FAIL", "FAIL_PROOF_TRACE",
                              "Declared proof contradicts the visible primary evidence."))
    if inferred["grouping_key"] and contract.get("grouping_key") != inferred["grouping_key"]:
        findings.append(issue(direction, "FAIL", "FAIL_GROUPING_TRACE",
                              "Declared grouping contradicts the first visible selector."))
    thesis_first = inferred.get("thesis_first")
    if thesis_first and contract.get("first_decision") != thesis_first:
        findings.append(issue(direction, "FAIL", "FAIL_THESIS_DECISION_CONTRADICTION",
                              "Explicit thesis first decision contradicts the declared behavior contract."))
    elif thesis_first and inferred.get("first_decision") and thesis_first != inferred["first_decision"]:
        findings.append(issue(direction, "FAIL", "FAIL_THESIS_ARTIFACT_CONTRADICTION",
                              "Explicit thesis first decision contradicts authored task and wireframe."))


    steps = inferred["steps"]
    if any(step is None for step in steps):
        findings.append(issue(direction, "REVIEW", "NOT_VERIFIED_ACTIONS",
                              "Unrecognized task-flow phrases, no automatic fidelity claim."))
    elif isinstance(contract.get("action_path"), list):
        declared = contract["action_path"]
        invented = set(declared) - set(steps)
        omitted = set(steps) - set(declared)
        critical = {"select_concern", "inspect_evidence", "enter_dates", "submit_booking"}
        if (invented | omitted) & critical:
            findings.append(issue(direction, "FAIL", "FAIL_ORDERED_TASK_GRAPH",
                                  "Critical actions inserted or omitted: declared=" + repr(declared) + ", actual=" + repr(steps)))
        elif invented or omitted:
            findings.append(issue(direction, "REVIEW", "REVIEW_ACTION_COVERAGE",
                                  "Noncritical action missing/added: declared=" + repr(declared) + ", actual=" + repr(steps)))
        elif declared != steps:
            findings.append(issue(direction, "REVIEW", "REVIEW_ACTION_ORDER",
                                  "Same actions but different order: declared=" + repr(declared) + ", actual=" + repr(steps)))
    # Scene names do not prove the correct components exist. Optional bindings
    # are checked when provided, otherwise explicitly NOT_VERIFIED.
    bindings = direction.get("scene_components")
    if not isinstance(bindings, dict):
        findings.append(issue(direction, "REVIEW", "NOT_VERIFIED_SCENE_BINDING",
                              "scene_refs exist only as tokens; provide role/region/action/proof component bindings."))
    else:
        refs = contract.get("scene_refs", {})
        role_rules = {
            "first_decision": ("top", FIRST_ACTION.get(contract.get("first_decision")), None),
            "proof": ("middle", PROOF_ACTION.get(contract.get("proof_mechanism")),
                      contract.get("proof_mechanism")),
            "action_entry": ("bottom", None, None),
        }
        for role, (region, expected_action, expected_proof) in role_rules.items():
            binding = bindings.get(refs.get(role)) if isinstance(refs, dict) else None
            if not isinstance(binding, dict):
                findings.append(issue(direction, "REVIEW", "NOT_VERIFIED_SCENE_BINDING",
                                      "Missing component mapping for " + role))
                continue
            if binding.get("role") != role or binding.get("region") != region:
                findings.append(issue(direction, "FAIL", "FAIL_SCENE_ROLE_BINDING",
                                      "Component role/region contradicts " + role))
            if expected_action and binding.get("action") != expected_action:
                findings.append(issue(direction, "FAIL", "FAIL_SCENE_ACTION_BINDING",
                                      "Component action contradicts " + role))
            if expected_proof and binding.get("proof_mechanism") != expected_proof:
                findings.append(issue(direction, "FAIL", "FAIL_SCENE_PROOF_BINDING",
                                      "Component proof contradicts " + role))
    return findings, inferred


def _core(steps):
    return tuple(steps[:-1] if steps and steps[-1] in TERMINALS else steps)


def review_plan(plan):
    directions = plan.get("directions", [])
    audits = [direction_audit(d) for d in directions]
    pairs = []
    for i, a in enumerate(directions):
        pa = audits[i][1]
        if pa is None or None in pa["steps"]:
            continue
        for j in range(i + 1, len(directions)):
            b, pb = directions[j], audits[j][1]
            if pb is None or None in pb["steps"]:
                continue
            if (pa["first_decision"] and pa["first_decision"] == pb["first_decision"]
                    and pa["proof_mechanism"] and pa["proof_mechanism"] == pb["proof_mechanism"]
                    and len(_core(pa["steps"])) >= 3 and _core(pa["steps"]) == _core(pb["steps"])):
                pairs.append({
                    "severity": "FAIL", "kind": "FAIL_SEMANTIC_TASK_GRAPH_CLONE",
                    "detail": f"{a.get('id')}/{b.get('id')}: authored tasks have the same first decision, primary proof and preterminal graph, despite declared contract differences."
                })
    return {
        "directions": [{"direction": d.get("id"), "derived": audit[1], "findings": audit[0]}
                       for d, audit in zip(directions, audits)],
        "pairwise": pairs,
        "note": "Author-authored PLAN artifacts only. Not an observed browser or user journey."
    }
