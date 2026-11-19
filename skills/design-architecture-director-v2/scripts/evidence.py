#!/usr/bin/env python3
"""Query and validate the Design Intelligence evidence library. Offline by default.

  python3 scripts/evidence.py validate
  python3 scripts/evidence.py rules --tags luxury,hospitality,booking
  python3 scripts/evidence.py query --tags older-adults --discipline ux-hci-accessibility
  python3 scripts/evidence.py check-urls      # optional network check; NOT_RUN when blocked
"""
import argparse
import json
import sys
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
LIB = ROOT / 'references' / 'evidence-library'
STRENGTHS = {'STRONG', 'MODERATE', 'MIXED', 'WEAK', 'PRACTITIONER', 'NORMATIVE', 'THEORY'}
VERIFICATION = {'WEB_CHECKED_2026-11-19', 'BIBLIOGRAPHIC_FROM_MODEL_KNOWLEDGE'}
DISCIPLINES = {'behavioral-cognitive', 'marketing-conversion', 'ux-hci-accessibility', 'visual-art-design', 'brand-culture', 'design-engineering', 'ethics-regulation'}
RECORD_FIELDS = ('id', 'discipline', 'authors', 'year', 'title', 'venue', 'url', 'claim', 'evidence', 'strength', 'limitations', 'applies_to', 'implications', 'do_not_apply_when', 'verification')
RULE_STATUSES = {'APPLIED', 'ADAPTED', 'NOT_APPLICABLE', 'OVERRIDDEN'}


def load_register():
    return json.loads((LIB / 'SOURCE_REGISTER.json').read_text(encoding='utf-8'))


def load_rules():
    return json.loads((LIB / 'RULES.json').read_text(encoding='utf-8'))


def legacy_ids():
    """IDs from the research collections preserved since 2.0/2.1, usable as evidence refs."""
    ids = set()
    lib = json.loads((ROOT / 'references/research-library.json').read_text(encoding='utf-8'))
    ids |= {c['id'] for c in lib['cards']}
    for rel, key in [('references/design-radar/catalog.json', 'new_records'), ('references/color-intelligence/SOURCE_CATALOG.json', 'sources'), ('references/extended-research/index.json', 'records'), ('references/narrative-research/index.json', 'cards')]:
        data = json.loads((ROOT / rel).read_text(encoding='utf-8'))
        ids |= {x['id'] for x in data[key]}
    ids |= {x['id'] for x in json.loads((ROOT / 'references/emotion-intelligence/sources.json').read_text(encoding='utf-8'))}
    return ids


def all_evidence_ids():
    return {r['id'] for r in load_register()['records']} | legacy_ids()


def validate_library():
    errors = []
    reg = load_register()
    rules = load_rules()
    seen = set()
    for r in reg['records']:
        rid = r.get('id', '?')
        for f in RECORD_FIELDS:
            if f not in r or r[f] in ('', None, [], {}):
                errors.append(f'{rid}: missing {f}')
        if rid in seen:
            errors.append(f'{rid}: duplicate id')
        seen.add(rid)
        if r.get('strength') not in STRENGTHS:
            errors.append(f'{rid}: invalid strength {r.get("strength")}')
        if r.get('verification') not in VERIFICATION:
            errors.append(f'{rid}: invalid verification {r.get("verification")}')
        if r.get('discipline') not in DISCIPLINES:
            errors.append(f'{rid}: invalid discipline')
        if not str(r.get('url', '')).startswith(('https://', 'http://')):
            errors.append(f'{rid}: url must be absolute')
        app = r.get('applies_to', {})
        if not all(app.get(k) for k in ('industries', 'user_groups', 'situations')):
            errors.append(f'{rid}: applies_to needs industries, user_groups and situations')
        if not isinstance(r.get('implications'), list) or not isinstance(r.get('do_not_apply_when'), list):
            errors.append(f'{rid}: implications and do_not_apply_when must be lists')
    vocab = set(rules['tag_vocabulary'])
    rule_ids = set()
    for rule in rules['rules']:
        rid = rule.get('id', '?')
        if rid in rule_ids:
            errors.append(f'{rid}: duplicate rule')
        rule_ids.add(rid)
        for e in rule.get('evidence', []):
            if e not in seen:
                errors.append(f'{rid}: unknown evidence {e}')
        if not rule.get('evidence'):
            errors.append(f'{rid}: rule without evidence')
        for t in rule.get('contexts', []) + rule.get('contraindications', []):
            if t not in vocab:
                errors.append(f'{rid}: unknown tag {t}')
        if not isinstance(rule.get('hard'), bool):
            errors.append(f'{rid}: hard must be boolean')
    used = {e for rule in rules['rules'] for e in rule['evidence']}
    unused = sorted(seen - used)
    return errors, {'records': len(seen), 'rules': len(rule_ids), 'records_not_yet_used_by_rules': unused,
                    'web_checked': sum(r['verification'].startswith('WEB_CHECKED') for r in reg['records'])}


def applicable_rules(tags):
    tags = set(tags)
    out = []
    for rule in load_rules()['rules']:
        ctx = set(rule['contexts'])
        if '*' in ctx or ctx & tags:
            item = dict(rule)
            item['contraindicated_here'] = sorted(set(rule['contraindications']) & tags)
            out.append(item)
    return out


def query(tags=(), discipline=None, strength=None):
    rules = applicable_rules(tags) if tags else []
    wanted = {e for r in rules for e in r['evidence']}
    recs = []
    for r in load_register()['records']:
        if discipline and r['discipline'] != discipline:
            continue
        if strength and r['strength'] != strength:
            continue
        if tags and r['id'] not in wanted:
            continue
        recs.append(r)
    return recs


def check_urls(timeout=10):
    import urllib.request
    results = []
    for r in load_register()['records']:
        req = urllib.request.Request(r['url'], method='HEAD', headers={'User-Agent': 'design-skill-evidence-check'})
        try:
            with urllib.request.urlopen(req, timeout=timeout) as resp:
                results.append({'id': r['id'], 'status': resp.status})
        except Exception as ex:  # network policy, 403, timeouts
            results.append({'id': r['id'], 'status': 'NOT_RUN_OR_FAILED', 'detail': type(ex).__name__ + ': ' + str(ex)[:120]})
    ok = sum(isinstance(x['status'], int) and x['status'] < 400 for x in results)
    return {'checked': len(results), 'reachable': ok, 'results': results,
            'note': 'Reachability is not verification of claims. Blocked networks yield NOT_RUN_OR_FAILED.'}


def render_index():
    reg = load_register()
    rules = load_rules()
    used = {}
    for rule in rules['rules']:
        for e in rule['evidence']:
            used.setdefault(e, []).append(rule['id'])
    lines = ['# Evidence index (generated by `scripts/evidence.py index`; do not edit by hand)', '',
             f"{len(reg['records'])} records, {len(rules['rules'])} rules. Strength and verification legends: SOURCE_REGISTER.json.", '']
    for disc in sorted({r['discipline'] for r in reg['records']}):
        lines += [f'## {disc}', '', '| ID | Source | Strength | Verification | Rules |', '|---|---|---|---|---|']
        for r in reg['records']:
            if r['discipline'] == disc:
                src = f"{r['authors'].split(',')[0]} ({r['year']}): {r['title']}".replace('|', '/')
                lines.append(f"| {r['id']} | {src} | {r['strength']} | {r['verification']} | {', '.join(used.get(r['id'], []))} |")
        lines.append('')
    lines += ['## Rules', '', '| ID | Rule | Contexts | Hard |', '|---|---|---|---|']
    for rule in rules['rules']:
        lines.append(f"| {rule['id']} | {rule['rule'].replace('|', '/')} | {', '.join(rule['contexts'])} | {'yes' if rule['hard'] else 'no'} |")
    return '\n'.join(lines) + '\n'


def main(argv=None):
    p = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    sp = p.add_subparsers(dest='cmd', required=True)
    sp.add_parser('validate')
    r = sp.add_parser('rules'); r.add_argument('--tags', default='')
    q = sp.add_parser('query'); q.add_argument('--tags', default=''); q.add_argument('--discipline'); q.add_argument('--strength')
    sp.add_parser('check-urls')
    sp.add_parser('index')
    a = p.parse_args(argv)
    if a.cmd == 'validate':
        errors, summary = validate_library()
        print(json.dumps({'status': 'FAIL' if errors else 'PASS', 'errors': errors, 'summary': summary}, indent=2))
        return 1 if errors else 0
    if a.cmd == 'index':
        (LIB / 'INDEX.md').write_text(render_index(), encoding='utf-8')
        print('wrote', LIB / 'INDEX.md')
        return 0
    tags = [t for t in getattr(a, 'tags', '').split(',') if t]
    if a.cmd == 'rules':
        print(json.dumps(applicable_rules(tags), indent=2, ensure_ascii=False))
    elif a.cmd == 'query':
        for rec in query(tags, a.discipline, a.strength):
            print(f"{rec['id']} [{rec['strength']}; {rec['verification']}] {rec['claim']}\n  LIMITS: {rec['limitations']}\n  NOT WHEN: {'; '.join(rec['do_not_apply_when'])}")
    else:
        print(json.dumps(check_urls(), indent=2))
    return 0


if __name__ == '__main__':
    sys.exit(main())
