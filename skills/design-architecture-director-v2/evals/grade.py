#!/usr/bin/env python3
"""Grade design plans against evaluation scenarios and check cross-scenario differentiation.

  python3 evals/grade.py --scenario evals/scenarios/S1-luxury-hotel.json --plan plan.json
  python3 evals/grade.py --all evals/results/claude-subagent-2026-11-19   # dir with <scenario-id>.plan.json

Deterministic checks only: plan validity, scenario expectations and whether different
contexts produced different audiences, actions, architectures and conversion strategies.
It cannot judge visual quality; that needs rendered work and human review.
"""
import argparse
import itertools
import json
import re
import sys
from pathlib import Path

HERE = Path(__file__).resolve().parent
sys.path.insert(0, str(HERE.parent / 'scripts'))
from design_plan import validate, AXES  # noqa: E402
from anti_generic import path_jaccard  # noqa: E402


def get(obj, path):
    for part in path.split('.'):
        obj = obj.get(part) if isinstance(obj, dict) else None
    return obj


def lower(obj):
    return json.dumps(obj, ensure_ascii=False).casefold()


def rule_status(plan, rule_id):
    for e in plan.get('evidence', {}).get('rule_ledger', []):
        if e.get('rule_id') == rule_id:
            return e.get('status')
    bulk = plan.get('evidence', {}).get('universal_rules_acknowledged', {})
    return 'APPLIED (bulk universal)' if bulk.get('status') == 'APPLIED' else None


def check(exp, plan):
    t = exp['type']
    tags = set(plan.get('purpose', {}).get('context_tags', []))
    decisions = plan.get('decisions', [])
    if t == 'tags_include':
        missing = [v for v in exp['values'] if v not in tags]
        return not missing, f'missing tags {missing}' if missing else 'ok'
    if t == 'tags_exclude':
        bad = [v for v in exp['values'] if v in tags]
        return not bad, f'unexpected tags {bad}' if bad else 'ok'
    if t == 'path_in':
        v = get(plan, exp['path'])
        return v in exp['values'], f'{exp["path"]}={v}'
    if t == 'path_text_any':
        blob = lower(get(plan, exp['path']))
        hit = [k for k in exp['keywords'] if k in blob]
        return bool(hit), f'matched {hit}' if hit else 'no keyword'
    if t == 'plan_text_any':
        blob = lower(plan)
        hit = [k for k in exp['keywords'] if k in blob]
        return bool(hit), f'matched {hit}' if hit else 'no keyword'
    if t == 'rule_status_in':
        st = rule_status(plan, exp['rule'])
        base = (st or '').split(' ')[0]
        return base in exp['values'], f'{exp["rule"]}={st}'
    if t == 'decision_text_any':
        blob = lower([d for d in decisions if d.get('area') in exp['areas']])
        hit = [k for k in exp['keywords'] if k in blob]
        return bool(hit), f'matched {hit}' if hit else 'no keyword in ' + '/'.join(exp['areas']) + ' decisions'
    if t == 'min_px_in_decisions':
        blob = lower([d for d in decisions if d.get('area') in exp['areas']])
        nums = [float(n) for n in re.findall(r'(\d+(?:\.\d+)?)\s*(?:css\s*)?px', blob)]
        best = max(nums) if nums else None
        return best is not None and best >= exp['min'], f'px values {sorted(set(nums))[:6]}'
    if t == 'specialist_active':
        active = {a.get('id') for a in plan.get('specialists', {}).get('active', [])}
        missing = [v for v in exp['values'] if v not in active]
        return not missing, f'missing {missing}' if missing else 'ok'
    return False, 'unknown expectation type ' + t


def grade(scenario, plan):
    errors, warnings = validate(plan)
    results = [{'id': e['id'], 'pass': ok, 'detail': detail} for e in scenario['expectations'] for ok, detail in [check(e, plan)]]
    return {'scenario': scenario['id'], 'plan_valid': not errors, 'validator_errors': errors, 'validator_warnings': warnings,
            'expectations_passed': sum(r['pass'] for r in results), 'expectations_total': len(results), 'expectations': results}


def chosen(plan):
    cid = plan.get('selection', {}).get('chosen')
    return next((d for d in plan.get('directions', []) if d.get('id') == cid), {})


def differentiation(plans):
    """Pairwise checks that different briefs led to different design decisions."""
    rows, ok = [], True
    for (a, pa), (b, pb) in itertools.combinations(sorted(plans.items()), 2):
        ca, cb = chosen(pa), chosen(pb)
        jac = path_jaccard(ca.get('reading_path', []), cb.get('reading_path', []))
        axes_diff = sum(str(ca.get('axes', {}).get(k, '')).casefold() != str(cb.get('axes', {}).get(k, '')).casefold() for k in AXES)
        idea_same = get(pa, 'purpose.expression.architecture_idea') == get(pb, 'purpose.expression.architecture_idea')
        feel_same = str(get(pa, 'purpose.feeling.target')).casefold() == str(get(pb, 'purpose.feeling.target')).casefold()
        seg_a = lower(get(pa, 'purpose.who.segments'))
        seg_b = lower(get(pb, 'purpose.who.segments'))
        hero_same = ca.get('hero') == cb.get('hero')
        row_ok = jac <= 0.5 and axes_diff >= 6 and not idea_same and not feel_same and seg_a != seg_b and not hero_same
        ok &= row_ok
        rows.append({'pair': f'{a} / {b}', 'reading_path_overlap': jac, 'axes_different_of_8': axes_diff, 'same_architecture_idea': idea_same,
                     'same_feeling': feel_same, 'same_hero': hero_same, 'pass': row_ok})
    actions = {k: get(p, 'purpose.action.primary.type') for k, p in plans.items()}
    return {'pass': ok, 'pairs': rows, 'primary_actions': actions,
            'criteria': 'chosen reading paths overlap <= 0.5, >= 6 of 8 axes differ, distinct architecture idea, feeling, audience and hero'}


def main(argv=None):
    p = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    p.add_argument('--scenario')
    p.add_argument('--plan')
    p.add_argument('--all', help='directory containing <scenario-id>.plan.json files')
    p.add_argument('--output')
    a = p.parse_args(argv)
    if a.all:
        d = Path(a.all)
        plans, reports = {}, []
        for sc_path in sorted((HERE / 'scenarios').glob('*.json')):
            sc = json.loads(sc_path.read_text(encoding='utf-8'))
            pp = d / f'{sc["id"]}.plan.json'
            if not pp.is_file():
                reports.append({'scenario': sc['id'], 'status': 'NOT_RUN', 'detail': 'no plan file'})
                continue
            try:
                plan = json.loads(pp.read_text(encoding='utf-8'))
            except json.JSONDecodeError as ex:
                reports.append({'scenario': sc['id'], 'status': 'INVALID_JSON', 'detail': str(ex)})
                continue
            plans[sc['id']] = plan
            reports.append(grade(sc, plan))
        out = {'directory': str(d), 'reports': reports, 'differentiation': differentiation(plans) if len(plans) > 1 else 'NOT_RUN'}
    else:
        if not (a.scenario and a.plan):
            p.error('--scenario and --plan, or --all')
        out = grade(json.loads(Path(a.scenario).read_text(encoding='utf-8')), json.loads(Path(a.plan).read_text(encoding='utf-8')))
    text = json.dumps(out, indent=2, ensure_ascii=False)
    if a.output:
        Path(a.output).write_text(text + '\n', encoding='utf-8')
    print(text)
    reps = out['reports'] if a.all else [out]
    passed = all(r.get('plan_valid') and r.get('expectations_passed') == r.get('expectations_total') for r in reps)
    if a.all and isinstance(out['differentiation'], dict):
        passed &= out['differentiation']['pass']
    return 0 if passed else 1


if __name__ == '__main__':
    sys.exit(main())
