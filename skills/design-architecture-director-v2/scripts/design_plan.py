#!/usr/bin/env python3
"""Design plan (new schema design-plan/2.3, legacy 2.2 supported): purpose before pixels, traceable decisions, honest evaluation.

  python3 scripts/design_plan.py init --brief "..." --kind new-site --output PROJECT/design-plan.json
  python3 scripts/design_plan.py validate --input PROJECT/design-plan.json

The validator checks completeness, traceability, distinctness and honesty of labels.
It cannot judge beauty, confirm research was read, or prove visitor emotion or uplift.
"""
import argparse
import json
import re
import sys
from datetime import date
from pathlib import Path

sys.path.insert(0, str(Path(__file__).resolve().parent))
from evidence import all_evidence_ids, applicable_rules, load_rules, RULE_STATUSES  # noqa: E402
from specialists import SPECIALISTS, SUBSTANTIAL_KINDS, infer_tags, select_specialists  # noqa: E402
import anti_generic  # noqa: E402
import house_style  # noqa: E402
import ethics_scan  # noqa: E402

from originality import originality_errors
GLOBAL_BASELINE = 'GLOBAL_AI_STYLE_BASELINE_2026_11_20.json'
SCHEMA = 'design-plan/2.3'
LEGACY_SCHEMA = 'design-plan/2.2'
KINDS = {'new-site', 'redesign', 'repair', 'audit', 'typography', 'color', 'interaction'}
STAGES = {'PLAN', 'PROTOTYPE', 'IMPLEMENTED', 'RELEASE_CANDIDATE'}
MODES = {'single-model-role-procedure', 'multi-agent', 'human-team', 'mixed'}
BASIS = {'USER_GIVEN', 'RESEARCHED', 'OBSERVED', 'INFERRED', 'UNKNOWN'}
PROOF_STATUS = {'AVAILABLE', 'TO_PRODUCE', 'MISSING', 'PLACEHOLDER'}
ACTION_TYPES = {'booking', 'reservation', 'lead', 'purchase', 'contact', 'visit', 'engage', 'subscribe', 'donate', 'other'}
AXES = ('information_architecture', 'spatial_grammar', 'typography_voice', 'color_strategy', 'media_grammar', 'density_rhythm', 'interaction_model', 'emotional_mechanism')
CRITIQUE_DIMS = ('composition', 'visual_rhythm', 'information_order', 'imagery', 'typography', 'color', 'interaction', 'emotional_narrative')
DECISION_AREAS = ('composition', 'information-architecture', 'typography', 'color', 'imagery', 'conversion', 'interaction', 'accessibility', 'copy', 'motion', 'performance')
REQUIRED_AREAS = ('composition', 'information-architecture', 'typography', 'color', 'imagery', 'conversion', 'interaction')
BASIS_TYPES = {'OBJECTIVE', 'USER_NEED', 'BRAND_TRAIT', 'EVIDENCE', 'ARTISTIC_JUDGMENT'}
CRITERIA = ('business-alignment', 'emotional-coherence', 'distinctiveness', 'visual-quality', 'hierarchy-usability', 'accessibility-mobile-performance', 'interaction-feasibility', 'evidence-honesty')
JUDGMENTS = {'STRONG', 'ADEQUATE', 'WEAK', 'NOT_ASSESSED'}
EVAL_BASIS = {'AUTOMATED_CHECK', 'HEURISTIC_JUDGMENT', 'BROWSER_OBSERVED', 'USER_TESTED', 'MEASURED_CONVERSION', 'NOT_RUN'}
OBSERVED_BASIS = {'BROWSER_OBSERVED', 'USER_TESTED', 'MEASURED_CONVERSION'}
REPAIR_STATUS = {'PROPOSED', 'APPLIED', 'REVIEWED', 'VERIFIED', 'REJECTED'}
SEVERITY = {'P0', 'P1', 'P2', 'P3'}
RESOLUTIONS = {'ACCEPTED', 'PARTLY_ACCEPTED', 'REJECTED', 'OPEN'}
RULE_IDS = {r['id'] for r in load_rules()['rules']}
SCORE_KEY = re.compile(r'(score|percent|rating|points|grade)$', re.I)


def text(v, n=1):
    return isinstance(v, str) and len(v.strip()) >= n


def substantial(plan):
    t = plan.get('task', {})
    return t.get('kind') in SUBSTANTIAL_KINDS and t.get('substantial', True) is not False


def _numeric_scores(obj, path=''):
    hits = []
    if isinstance(obj, dict):
        for k, v in obj.items():
            if SCORE_KEY.search(str(k)) and isinstance(v, (int, float)) and not isinstance(v, bool):
                hits.append(path + '.' + k)
            hits += _numeric_scores(v, path + '.' + str(k))
    elif isinstance(obj, list):
        for i, v in enumerate(obj):
            hits += _numeric_scores(v, f'{path}[{i}]')
    return hits


def validate(plan, evidence_ids=None, require_behavior=False):
    """Return (errors, warnings). Errors block a valid plan; warnings are review triggers."""
    E, W = [], []
    if not isinstance(plan, dict):
        return ['plan must be a JSON object'], []
    evidence_ids = evidence_ids if evidence_ids is not None else all_evidence_ids()
    schema = plan.get('schema')
    if schema not in (SCHEMA, LEGACY_SCHEMA):
        E.append(f'schema must be {SCHEMA} (legacy {LEGACY_SCHEMA} still accepted)')
    elif schema == LEGACY_SCHEMA and substantial(plan):
        W.append(f'{LEGACY_SCHEMA} is a legacy lexical plan; behavior_contract is NOT_VERIFIED unless explicitly supplied. Use {SCHEMA} or --strict-behavior for new work.')
    stage = plan.get('stage')
    if stage not in STAGES:
        E.append('stage must be one of ' + ', '.join(sorted(STAGES)))
    task = plan.get('task', {})
    kind = task.get('kind')
    if kind not in KINDS:
        E.append('task.kind invalid')
    if not text(task.get('brief'), 10):
        E.append('task.brief must state the actual brief')
    big = substantial(plan)

    # Provenance: never pretend independent experts ran.
    prov = plan.get('provenance', {})
    if prov.get('mode') not in MODES:
        E.append('provenance.mode must be one of ' + ', '.join(sorted(MODES)))
    if prov.get('mode') in ('multi-agent', 'human-team', 'mixed') or prov.get('independent_review'):
        revs = prov.get('reviewers', [])
        if not revs or not all(isinstance(r, dict) and text(r.get('id')) and r.get('type') in ('model-agent', 'human') for r in revs):
            E.append('independent or multi-party work needs provenance.reviewers with id and type (model-agent/human)')
    if not text(prov.get('produced_by')):
        E.append('provenance.produced_by required')

    # Purpose: WHO, WHY, FEELING, PROOF, ACTION, EXPRESSION.
    pur = plan.get('purpose', {})
    tags = pur.get('context_tags', [])
    vocab = set(load_rules()['tag_vocabulary'])
    if not tags or not isinstance(tags, list):
        E.append('purpose.context_tags required (drives rule routing)')
    else:
        for t in tags:
            if t not in vocab or t == '*':
                E.append(f'unknown context tag {t}')
    who = pur.get('who', {})
    segs = who.get('segments', [])
    need_ids, obj_ids, trait_ids, proof_ids = set(), set(), set(), set()
    if not segs:
        E.append('WHO: at least one audience segment')
    for s in segs:
        sid = s.get('id', '?')
        if not text(s.get('description'), 10):
            E.append(f'WHO {sid}: description')
        if s.get('basis') not in BASIS:
            E.append(f'WHO {sid}: basis must be one of ' + ', '.join(sorted(BASIS)))
        if not s.get('needs'):
            E.append(f'WHO {sid}: needs')
        for n in s.get('needs', []):
            if text(n.get('id')) and text(n.get('need'), 5):
                need_ids.add(n['id'])
            else:
                E.append(f'WHO {sid}: each need needs id and need')
        if not s.get('barriers'):
            E.append(f'WHO {sid}: barriers (fears, doubts, constraints)')
        if not text(s.get('cultural_context'), 5):
            E.append(f'WHO {sid}: cultural_context (language, expectations, conventions)')
    if segs and all(s.get('basis') == 'INFERRED' for s in segs) and not pur.get('research_questions'):
        E.append('WHO is fully inferred: add purpose.research_questions to test assumptions')
    why = pur.get('why', {})
    for o in why.get('objectives', []):
        if text(o.get('id')) and text(o.get('objective'), 5) and text(o.get('metric'), 3):
            obj_ids.add(o['id'])
        else:
            E.append('WHY: each objective needs id, objective and metric')
    if not obj_ids:
        E.append('WHY: at least one measurable business objective')
    feel = pur.get('feeling', {})
    if not (text(feel.get('target'), 3) and text(feel.get('why_appropriate'), 15)):
        E.append('FEELING: target and why_appropriate')
    if not text(feel.get('avoid'), 3):
        E.append('FEELING: avoid (the feeling that would be wrong)')
    if feel.get('status') not in (None, 'HYPOTHESIS'):
        E.append('FEELING.status must be HYPOTHESIS until tested with visitors (R-37)')
    proofs = pur.get('proof', [])
    for pr in proofs:
        if text(pr.get('id')) and text(pr.get('asset'), 5) and pr.get('status') in PROOF_STATUS:
            proof_ids.add(pr['id'])
        else:
            E.append('PROOF: each item needs id, asset and status ' + '/'.join(sorted(PROOF_STATUS)))
    if len(proof_ids) < (2 if big else 1):
        E.append('PROOF: list authentic proof assets (at least two for substantial work)')
    if proofs and all(p.get('status') in ('MISSING', 'PLACEHOLDER') for p in proofs):
        W.append('PROOF: no available proof yet; the design promise is unsupported until assets exist')
    act = pur.get('action', {})
    prim = act.get('primary', {})
    if not (text(prim.get('action'), 5) and prim.get('type') in ACTION_TYPES):
        E.append('ACTION: primary action and type')
    if 'older-adults' in tags and not text(act.get('offline_alternative'), 3):
        E.append('ACTION: older-adult audiences need an offline_alternative (phone, visit, callback)')
    expr = pur.get('expression', {})
    for b in expr.get('brand_traits', []):
        if text(b.get('id')) and text(b.get('trait'), 3) and text(b.get('evidence'), 5):
            trait_ids.add(b['id'])
        else:
            E.append('EXPRESSION: each brand trait needs id, trait and evidence (R-38)')
    if len(trait_ids) < 2:
        E.append('EXPRESSION: at least two evidenced brand traits')
    if not text(expr.get('architecture_idea'), 15):
        E.append('EXPRESSION: architecture_idea (the unique visual architecture for this brand)')

    # Specialists: task-aware activation, positions, real challenges.
    sp = plan.get('specialists', {})
    active = {a.get('id'): a for a in sp.get('active', []) if isinstance(a, dict)}
    required = select_specialists(kind or 'repair', tags, plan.get('route_flags', {}), plan.get('mode', 'standard'))
    for r in required:
        if r not in active:
            E.append(f'specialist {r} must be active for this task')
    for rid, a in active.items():
        if rid not in SPECIALISTS:
            E.append(f'unknown specialist {rid}')
            continue
        if not text(a.get('position'), 15):
            E.append(f'specialist {rid}: position')
        for ref in a.get('evidence_refs', []):
            if not _ref_ok(ref, evidence_ids, proof_ids):
                E.append(f'specialist {rid}: unresolved evidence ref {ref}')
    ch = sp.get('challenges', [])
    if big:
        if len(ch) < 3:
            E.append('substantial work needs at least three specialist challenges')
        if len({c.get('from') for c in ch}) < 3:
            E.append('challenges must come from at least three different specialists')
        if not any(c.get('from') == 'quality-director' for c in ch):
            E.append('quality-director must record the strongest plausible failure as a challenge')
        if ch and all(c.get('resolution') == 'REJECTED' for c in ch):
            W.append('every challenge was rejected; check the critique is not ceremonial')
    for c in ch:
        if c.get('from') not in SPECIALISTS or c.get('to') not in set(SPECIALISTS) | {'direction', 'team'} | {d.get('id') for d in plan.get('directions', [])}:
            E.append('challenge from/to must name specialists (or direction/team)')
        if not text(c.get('concern'), 15) or c.get('resolution') not in RESOLUTIONS or not text(c.get('outcome'), 10):
            E.append('each challenge needs concern, resolution and outcome')

    # Rule ledger: every applicable rule has a decision.
    evsec = plan.get('evidence', {})
    ledger = {x.get('rule_id'): x for x in evsec.get('rule_ledger', [])}
    bulk = evsec.get('universal_rules_acknowledged', {})
    bulk_ok = bulk.get('status') == 'APPLIED' and text(bulk.get('note'), 15)
    rules = applicable_rules(tags)
    for rule in rules:
        entry = ledger.get(rule['id'])
        if not entry and bulk_ok and '*' in rule['contexts'] and not rule['contraindicated_here']:
            continue  # universal rule acknowledged in bulk; contraindicated ones need their own entry
        if not entry:
            E.append(f'rule ledger missing {rule["id"]}')
            continue
        st = entry.get('status')
        if st not in RULE_STATUSES:
            E.append(f'{rule["id"]}: status must be one of ' + ', '.join(sorted(RULE_STATUSES)))
        if not text(entry.get('note'), 8):
            E.append(f'{rule["id"]}: note explaining application')
        if rule['hard'] and st == 'OVERRIDDEN':
            E.append(f'{rule["id"]}: hard rule cannot be overridden')
        if rule['contraindicated_here'] and st == 'ADAPTED' and not text(entry.get('note'), 20):
            E.append(f'{rule["id"]}: contraindicated for {rule["contraindicated_here"]}; ADAPTED needs a note of at least 20 characters saying how')
        if rule['contraindicated_here'] and st == 'APPLIED' and not text(entry.get('override_reason'), 10):
            E.append(f'{rule["id"]}: contraindicated for {rule["contraindicated_here"]}; APPLIED needs override_reason')
        if st == 'OVERRIDDEN' and not text(entry.get('override_reason'), 10):
            E.append(f'{rule["id"]}: OVERRIDDEN needs override_reason')

    # Directions: at least three genuinely different routes for substantial work.
    dirs = plan.get('directions', [])
    ids = [d.get('id') for d in dirs]
    if big and len(dirs) < 3:
        E.append('substantial work needs at least three directions')
    if len(set(ids)) != len(ids):
        E.append('direction ids must be unique')
    for d in dirs:
        did = d.get('id', '?')
        if not text(d.get('thesis'), 20):
            E.append(f'direction {did}: thesis')
        if len(d.get('reading_path', [])) < 4:
            E.append(f'direction {did}: reading_path of at least four scenes')
        if any(not text(d.get('axes', {}).get(k), 3) for k in AXES):
            E.append(f'direction {did}: all axes ' + ', '.join(AXES))
        hero = d.get('hero', {})
        if not (text(hero.get('medium')) and text(hero.get('geometry'))):
            E.append(f'direction {did}: hero medium and geometry')
        if not d.get('risks'):
            E.append(f'direction {did}: risks')
    required_behavior = require_behavior or (schema == SCHEMA and kind in ('new-site', 'redesign') and big)
    if big and kind in ('new-site', 'redesign'):
        for d in dirs:
            contract = d.get('behavior_contract')
            if contract is None:
                if required_behavior:
                    E.append(f"direction {d.get('id')}: behavior_contract is required by {schema or 'strict mode'}")
                else:
                    W.append(f"direction {d.get('id')}: behavior_contract missing; behavioral distinctness NOT_VERIFIED")
            else:
                E.extend(anti_generic.behavior_contract_errors(d))
    for i in range(len(dirs)):
        for j in range(i + 1, len(dirs)):
            a, b = dirs[i], dirs[j]
            diff = [k for k in AXES if str(a.get('axes', {}).get(k, '')).casefold() != str(b.get('axes', {}).get(k, '')).casefold()]
            if len(diff) < 5:
                E.append(f'{a.get("id")}/{b.get("id")}: differ on fewer than five of eight axes')
            ha, hb = a.get('hero', {}), b.get('hero', {})
            if ha.get('medium') == hb.get('medium') and ha.get('geometry') == hb.get('geometry'):
                E.append(f'{a.get("id")}/{b.get("id")}: same hero medium and geometry')
    ag = anti_generic.review_plan(plan)
    for rep in ag['directions']:
        for f in rep['findings']:
            (E if f['severity'] == 'FAIL' else W).append(f'anti-generic {rep["direction"]}: {f["kind"]} {f["detail"]}')
    for f in ag['pairwise']:
        E.append('anti-generic: ' + f.get('kind', 'direction-clone') + ' ' + f['detail'])
    for f in ag.get('pairwise_reviews', []):
        W.append('anti-generic review: ' + f['kind'] + ' ' + f['detail'])

    # Critique and selection.
    crit = plan.get('critique', {})
    if big:
        for d in dirs:
            c = crit.get(d.get('id'), {})
            missing = [k for k in CRITIQUE_DIMS if not text(c.get(k), 10)]
            if missing:
                E.append(f'critique {d.get("id")}: missing ' + ', '.join(missing))
    sel = plan.get('selection', {})
    if dirs:
        if sel.get('chosen') not in ids:
            E.append('selection.chosen must match a direction id')
        rej = {r.get('id'): r for r in sel.get('rejected', [])}
        for did in ids:
            if did != sel.get('chosen') and not text(rej.get(did, {}).get('reason'), 25):
                E.append(f'selection: concrete rejection reason for {did}')
        if not sel.get('reasons'):
            E.append('selection.reasons')
        chosen = next((d for d in dirs if d.get('id') == sel.get('chosen')), None)
        if chosen and chosen.get('structured_signature'):
            from validate_directions import compare, ROOT  # legacy portfolio memory
            mem = json.loads((ROOT / 'references/PORTFOLIO_MEMORY.json').read_text())
            top = compare(chosen['structured_signature'], mem)
            if top and (top[0][0] >= 75 or top[0][2]):
                E.append(f'chosen direction near-clones portfolio entry {top[0][1]} ({top[0][0]}/100)')
        elif chosen:
            W.append('chosen direction has no structured_signature; portfolio memory comparison NOT_RUN')

    # Design memory: break the portfolio's house style, not only the generic web formula.
    dm = plan.get('design_memory')
    if kind in ('new-site', 'redesign') and big:
        if not isinstance(dm, dict):
            E.append('design_memory required: run scripts/house_style.py scan on the portfolio (or use the bundled baseline) and record how the chosen direction breaks each house trait')
        else:
            st = dm.get('status')
            if st not in ('SCANNED', 'BASELINE_ONLY', 'NOT_RUN'):
                E.append('design_memory.status must be SCANNED, BASELINE_ONLY or NOT_RUN')
            elif st == 'NOT_RUN':
                if not text(dm.get('basis'), 15):
                    E.append('design_memory NOT_RUN needs a basis explaining why no portfolio or baseline could be used')
                W.append('design_memory NOT_RUN: repetition of the house style is unchecked')
            else:
                house = dm.get('house_traits', [])
                if not house:
                    E.append('design_memory: house_traits from the scan are required')
                unknown = [t for t in house if t not in house_style.TRAITS]
                if unknown:
                    E.append('design_memory: unknown house traits ' + ', '.join(unknown))
                breaks, kept = dm.get('breaks', {}), dm.get('kept', {})
                od = dm.get('owner_directed', {})
                owner = set(od.get('traits', [])) & set(house)
                if owner and not (isinstance(od.get('source'), str) and od['source'].startswith('USER_GIVEN') and text(od['source'], 20)):
                    E.append('design_memory.owner_directed needs source "USER_GIVEN: <what the owner specified>"')
                    owner = set()
                if owner:
                    W.append('owner-directed house traits (recorded, not counted as repetition): ' + ', '.join(sorted(owner)))
                seen_breaks = {}
                for t in house:
                    if t in owner:
                        continue
                    if not (text(breaks.get(t), 15) or text(kept.get(t), 15)):
                        E.append(f'design_memory: say how the chosen direction breaks house trait {t}, or why it is kept for this brand')
                    if text(breaks.get(t), 15):
                        rationale = re.sub(r'\W+', ' ', breaks[t].casefold()).strip()
                        if rationale in seen_breaks:
                            E.append(f'design_memory.breaks: duplicate explanation for {seen_breaks[rationale]} and {t}; each trait needs a specific change')
                        else:
                            seen_breaks[rationale] = t
                free = [t for t in house if t not in owner]
                if free and len([t for t in free if text(kept.get(t), 15)]) > len(free) // 2:
                    E.append('design_memory: the chosen direction keeps most of the house style; break at least half of the house traits')
                if not text(dm.get('basis'), 10):
                    E.append('design_memory.basis: scan command, folder/baseline and date')
            if not dm.get('prior_attempts') and st != 'NOT_RUN':
                W.append('design_memory.prior_attempts: no earlier same-brief designs compared; check the portfolio and document any predecessors before claiming originality')
            for pa in dm.get('prior_attempts', []):
                if not (text(pa.get('design')) and text(pa.get('how_this_differs'), 30)):
                    E.append('design_memory.prior_attempts: each earlier attempt at this brief needs design and how_this_differs (concept, structure, type, colour)')

    # Decisions: traceable to objective, need, trait, evidence or artistic judgement.
    decisions = plan.get('decisions', [])
    areas = {d.get('area') for d in decisions}
    if big:
        for area in REQUIRED_AREAS:
            if area not in areas:
                E.append(f'decision area {area} has no traced decision')
    for d in decisions:
        did = d.get('id', '?')
        if d.get('area') not in DECISION_AREAS:
            E.append(f'decision {did}: area must be one of ' + ', '.join(DECISION_AREAS))
        if not text(d.get('decision'), 10):
            E.append(f'decision {did}: decision text')
        basis = d.get('basis', [])
        if not basis:
            E.append(f'decision {did}: basis required')
        for b in basis:
            t, ref = b.get('type'), b.get('ref')
            if t not in BASIS_TYPES:
                E.append(f'decision {did}: basis type {t}')
            elif t == 'OBJECTIVE' and ref not in obj_ids:
                E.append(f'decision {did}: unknown objective {ref}')
            elif t == 'USER_NEED' and ref not in need_ids:
                E.append(f'decision {did}: unknown need {ref}')
            elif t == 'BRAND_TRAIT' and ref not in trait_ids:
                E.append(f'decision {did}: unknown brand trait {ref}')
            elif t == 'EVIDENCE' and not _ref_ok(ref, evidence_ids, proof_ids):
                E.append(f'decision {did}: unknown evidence {ref}')
            elif t == 'ARTISTIC_JUDGMENT' and not text(b.get('rationale'), 20):
                E.append(f'decision {did}: artistic judgement needs a rationale')
        if basis and all(b.get('type') == 'ARTISTIC_JUDGMENT' for b in basis) and d.get('area') in ('conversion', 'accessibility'):
            E.append(f'decision {did}: {d.get("area")} decisions cannot rest on artistic judgement alone')

    # Ethics: claims register and persuasion tactics.
    errs, warns = ethics_scan.scan_plan(plan)
    E += errs
    W += warns

    # Evaluation: qualitative, labelled by real evidence type, no invented precision.
    entries = [e for e in plan.get('evaluation', []) if isinstance(e, dict)]
    if len(entries) != len(plan.get('evaluation', []) or []):
        E.append('evaluation: every entry must be an object')
    # 1.0.1: an entry outside the eight criteria, or a second entry for one
    # criterion, was silently skipped, so a fake USER_TESTED or MEASURED_CONVERSION
    # claim could ride along unchecked. Every entry is now accounted for.
    seen_criteria = {}
    for e in entries:
        c = e.get('criterion')
        if c not in CRITERIA:
            E.append(f'evaluation: unknown criterion {c!r}; use exactly the eight rubric criteria ({", ".join(CRITERIA)})')
        seen_criteria[c] = seen_criteria.get(c, 0) + 1
    for c, n in seen_criteria.items():
        if c in CRITERIA and n > 1:
            E.append(f'evaluation {c}: {n} entries for one criterion; keep one (first pass belongs in repairs[])')
    ev = {e.get('criterion'): e for e in entries}
    artifacts = {a.get('id'): a for a in plan.get('artifacts', []) if isinstance(a, dict)}
    for c in CRITERIA:
        e = ev.get(c)
        if not e:
            E.append(f'evaluation missing criterion {c}')
            continue
        if e.get('judgment') not in JUDGMENTS or e.get('basis_type') not in EVAL_BASIS:
            E.append(f'evaluation {c}: judgment and basis_type')
            continue
        if (e['basis_type'] == 'NOT_RUN') != (e['judgment'] == 'NOT_ASSESSED'):
            E.append(f'evaluation {c}: NOT_RUN pairs only with NOT_ASSESSED')
        if e['basis_type'] in OBSERVED_BASIS:
            refs = e.get('evidence_refs', [])
            if not refs or any(r not in artifacts for r in refs):
                E.append(f'evaluation {c}: {e["basis_type"]} needs artifact evidence_refs')
            if stage == 'PLAN':
                E.append(f'evaluation {c}: nothing can be {e["basis_type"]} at PLAN stage')
        if e['basis_type'] == 'MEASURED_CONVERSION':
            exps = {x.get('id'): x for x in plan.get('experiments', [])}
            ok = any(x.get('status', 'COMPLETED') == 'COMPLETED' and all(x.get(k) for k in ('metric', 'variants', 'sample_size', 'duration_days', 'method', 'result')) for x in exps.values())
            if not ok:
                E.append(f'evaluation {c}: measured conversion needs a complete experiment record (R-18)')
        if e['basis_type'] == 'AUTOMATED_CHECK' and not (text(e.get('tool'), 3) or re.search(r'[\w/]+\.(py|js)\b', str(e.get('notes', '')))):
            E.append(f'evaluation {c}: AUTOMATED_CHECK must name the tool (tool field or script name in notes)')
        if not text(e.get('notes'), 10) and e['basis_type'] != 'NOT_RUN':
            E.append(f'evaluation {c}: notes with concrete observations')
    if kind in ('new-site', 'redesign') and big and stage == 'PLAN':
        for criterion in ('business-alignment', 'distinctiveness', 'hierarchy-usability', 'evidence-honesty'):
            if ev.get(criterion, {}).get('basis_type') == 'NOT_RUN':
                E.append(f'evaluation {criterion}: PLAN stage needs critique, at least a labelled heuristic judgment; NOT_RUN is reserved for untestable outcomes')
    scores = _numeric_scores(plan.get('evaluation', [])) + _numeric_scores(plan.get('critique', {}))
    if scores:
        E.append('numeric scores are not allowed in evaluation/critique (no invented precision): ' + ', '.join(scores[:5]))

    for x in plan.get('experiments', []):
        if x.get('status', 'COMPLETED') not in ('PROPOSED', 'PLANNED', 'RUNNING', 'COMPLETED'):
            E.append(f'experiment {x.get("id", "?")}: status must be PROPOSED (or PLANNED), RUNNING or COMPLETED')
        if x.get('status') in ('PROPOSED', 'PLANNED') and x.get('result') not in (None, '', 'NOT_RUN', 'PENDING'):
            E.append(f'experiment {x.get("id", "?")}: a PROPOSED experiment cannot have a result')

    # Repair loop.
    for r in plan.get('repairs', []):
        rid = r.get('id', '?')
        if r.get('severity') not in SEVERITY or r.get('status') not in REPAIR_STATUS:
            E.append(f'repair {rid}: severity and status')
        if not (text(r.get('weakness'), 10) and text(r.get('proposal'), 10)):
            E.append(f'repair {rid}: weakness and proposal')
        if r.get('criterion') not in CRITERIA:
            E.append(f'repair {rid}: criterion must be an evaluation criterion')
        v = r.get('verification', {})
        if r.get('status') == 'VERIFIED' and v.get('basis_type') == 'AUTOMATED_CHECK' and not text(v.get('tool'), 3):
            E.append(f'repair {rid}: VERIFIED by AUTOMATED_CHECK must name verification.tool, and the tool must actually cover the weakness')
        if r.get('status') == 'VERIFIED' and v.get('basis_type') in OBSERVED_BASIS and not all(x in artifacts for x in v.get('evidence_refs', []) or ['?']):
            E.append(f'repair {rid}: VERIFIED by {v.get("basis_type")} needs artifact evidence_refs')
        if r.get('status') == 'VERIFIED' and v.get('basis_type') not in ('AUTOMATED_CHECK', 'BROWSER_OBSERVED', 'USER_TESTED', 'MEASURED_CONVERSION'):
            E.append(f'repair {rid}: VERIFIED needs an automated, browser, user or measured verification (heuristic re-review is REVIEWED)')
        if r.get('status') in ('REVIEWED', 'VERIFIED') and not text(v.get('result'), 10):
            E.append(f'repair {rid}: verification.result')
    weak = [c for c, e in ev.items() if e.get('judgment') == 'WEAK']
    covered = {r.get('criterion') for r in plan.get('repairs', [])}
    for c in weak:
        if c not in covered:
            E.append(f'evaluation {c} is WEAK without a repair entry')
    if big and not plan.get('repairs'):
        W.append('no repairs recorded; a first critique pass usually finds at least one weakness')
    open_p = [r.get('id') for r in plan.get('repairs', []) if r.get('severity') in ('P0', 'P1') and r.get('status') in ('PROPOSED', 'REJECTED')]
    if stage == 'RELEASE_CANDIDATE' and open_p:
        E.append('release candidate with open P0/P1 repairs: ' + ', '.join(open_p))
    # 1.0.2 global originality: a visual idea traced to a specific cited source, and
    # a reason for every common AI default the plan keeps on purpose.
    if 'originality' in plan:
        E.extend(originality_errors(plan))
    elif substantial(plan) and kind in ('new-site', 'redesign'):
        W.append('originality register missing: release will block (SOURCE_MOTIF_MISSING). Add originality.source_motifs; see references/studio/GLOBAL_ORIGINALITY.md')
    return E, W


def _baseline_memory():
    base = Path(__file__).resolve().parents[1] / 'references/studio/HOUSE_STYLE_BASELINE_2026_11_19.json'
    try:
        data = json.loads(base.read_text(encoding='utf-8'))
    except (OSError, json.JSONDecodeError):
        return {'status': 'NOT_RUN', 'basis': '', 'house_traits': [], 'breaks': {}, 'kept': {}, 'prior_attempts': []}
    return {'status': 'BASELINE_ONLY', 'basis': 'bundled HOUSE_STYLE_BASELINE_2026_11_19.json; rescan the live portfolio with scripts/house_style.py scan when available',
            'house_traits': data['house_traits'], 'house_trait_descriptions': data['house_trait_descriptions'],
            'breaks': {}, 'kept': {}, 'prior_attempts': []}


def _ref_ok(ref, evidence_ids, proof_ids):
    if not isinstance(ref, str):
        return False
    return ref == 'ARTISTIC_JUDGMENT' or ref in RULE_IDS or ref in evidence_ids or ref in proof_ids or ref.startswith(('BRAND_EVIDENCE:', 'USER_BRIEF:', 'PROJECT:'))


def init(brief, kind, tags=None, mode='standard'):
    tags = tags or infer_tags(brief)
    big = kind in SUBSTANTIAL_KINDS
    return {
        'schema': SCHEMA, 'stage': 'PLAN', 'mode': mode,
        'provenance': {'produced_by': '', 'mode': 'single-model-role-procedure', 'independent_review': False, 'reviewers': [], 'date': date.today().isoformat()},
        'task': {'kind': kind, 'substantial': big, 'brief': brief},
        'purpose': {'context_tags': tags, 'context_tags_status': 'INFERRED_FROM_BRIEF_CONFIRM_OR_EDIT',
                    'who': {'segments': []}, 'why': {'objectives': []}, 'feeling': {'target': '', 'why_appropriate': '', 'avoid': '', 'status': 'HYPOTHESIS'},
                    'proof': [], 'action': {'primary': {'action': '', 'type': ''}, 'secondary': [], 'offline_alternative': ''},
                    'expression': {'brand_traits': [], 'architecture_idea': '', 'must_avoid': []}, 'research_questions': []},
        'specialists': {'active': [{'id': r, 'position': '', 'evidence_refs': []} for r in select_specialists(kind, tags, {}, mode)], 'challenges': []},
        'evidence': {'universal_rules_acknowledged': {'status': 'PENDING', 'note': 'Set APPLIED with a note once universal (*) rules are honoured; add individual entries for any adaptation.'},
                     'rule_ledger': [{'rule_id': r['id'], 'rule': r['rule'], 'status': 'PENDING', 'note': '', 'contraindicated_here': r['contraindicated_here']} for r in applicable_rules(tags) if '*' not in r['contexts']]},
        'directions': [], 'critique': {}, 'selection': {'chosen': '', 'reasons': [], 'rejected': []},
        'decisions': [], 'claims': [], 'persuasion': [], 'artifacts': [], 'experiments': [],
        'evaluation': [{'criterion': c, 'judgment': 'NOT_ASSESSED', 'basis_type': 'NOT_RUN', 'evidence_refs': [], 'notes': ''} for c in CRITERIA],
        'repairs': [], 'anti_generic': {'justifications': {}},
        'design_memory': _baseline_memory(),
        'originality': {'source_motifs': [], 'kept_common_traits': {}, 'global_baseline': GLOBAL_BASELINE},
        'signature_moment': {'idea': '', 'selector': ''},
        'craft': {'mode': 'site'},
        'images': {'status': 'pending', 'reason': 'final images not produced yet; set status to final once they are files in the site'},
    }


def main(argv=None):
    p = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    sp = p.add_subparsers(dest='cmd', required=True)
    i = sp.add_parser('init')
    i.add_argument('--brief', required=True)
    i.add_argument('--kind', choices=sorted(KINDS), default='new-site')
    i.add_argument('--tags', default='')
    i.add_argument('--mode', choices=['standard', 'experimental'], default='standard')
    i.add_argument('--output', required=True)
    v = sp.add_parser('validate')
    v.add_argument('--input', required=True)
    v.add_argument('--strict-behavior', action='store_true', help='require behavior_contract even for legacy design-plan/2.2 inputs')
    a = p.parse_args(argv)
    if a.cmd == 'init':
        out = Path(a.output)
        if out.exists():
            print(json.dumps({'error': 'refusing to overwrite an existing plan'}))
            return 1
        out.parent.mkdir(parents=True, exist_ok=True)
        plan = init(a.brief, a.kind, [t for t in a.tags.split(',') if t] or None, a.mode)
        out.write_text(json.dumps(plan, indent=2, ensure_ascii=False) + '\n', encoding='utf-8')
        print(json.dumps({'created': str(out), 'context_tags': plan['purpose']['context_tags'], 'specialists': [s['id'] for s in plan['specialists']['active']], 'rules_to_decide': len(plan['evidence']['rule_ledger'])}, indent=2))
        return 0
    try:
        plan = json.loads(Path(a.input).read_text(encoding='utf-8'))
    except (OSError, json.JSONDecodeError) as ex:
        print(json.dumps({'status': 'ERROR', 'error': str(ex)}))
        return 2
    errors, warnings = validate(plan, require_behavior=a.strict_behavior)
    print(json.dumps({'status': 'FAIL' if errors else 'VALID_PLAN', 'errors': errors, 'warnings': warnings,
                      'limits': 'Structure, traceability and honesty labels only. Not proof of beauty, research reading, emotion or conversion.'}, indent=2, ensure_ascii=False))
    return 1 if errors else 0


if __name__ == '__main__':
    sys.exit(main())
