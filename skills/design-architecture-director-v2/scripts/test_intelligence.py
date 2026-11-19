#!/usr/bin/env python3
"""Regression tests for the 2.2 Design Intelligence layer (offline, stdlib only)."""
import copy
import json
import subprocess
import sys
import tempfile
import unittest
import zipfile
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
sys.path.insert(0, str(ROOT / 'scripts'))
sys.path.insert(0, str(ROOT / 'evals'))

import anti_generic  # noqa: E402
import house_style  # noqa: E402
import ethics_scan  # noqa: E402
from design_plan import validate, init, CRITERIA  # noqa: E402
from evidence import validate_library, applicable_rules, load_register, render_index  # noqa: E402
from specialists import select_specialists, infer_tags, SPECIALISTS, lead_specialists  # noqa: E402
from run_studio import route  # noqa: E402
import grade  # noqa: E402

FIXTURE = ROOT / 'examples/design-plan-luxury-hotel.json'


def errors_of(plan):
    return ' | '.join(validate(plan)[0])


class EvidenceLibrary(unittest.TestCase):
    def test_library_valid_and_fully_linked(self):
        errors, summary = validate_library()
        self.assertEqual([], errors)
        self.assertGreaterEqual(summary['records'], 70)
        self.assertEqual([], summary['records_not_yet_used_by_rules'])

    def test_every_record_states_limits_and_non_application(self):
        for r in load_register()['records']:
            self.assertTrue(r['limitations'].strip(), r['id'])
            self.assertTrue(r['do_not_apply_when'], r['id'])

    def test_mixed_findings_not_inflated(self):
        strength = {r['id']: r['strength'] for r in load_register()['records']}
        for rid in ('EV-BEH-10', 'EV-MKT-04', 'EV-MKT-07', 'EV-MKT-09', 'EV-ART-05'):
            self.assertEqual('MIXED', strength[rid], rid)

    def test_index_is_current(self):
        self.assertEqual(render_index(), (ROOT / 'references/evidence-library/INDEX.md').read_text(encoding='utf-8'))

    def test_contraindication_reported(self):
        r08 = next(r for r in applicable_rules(['experimental-cultural', 'booking']) if r['id'] == 'R-08')
        self.assertEqual(['experimental-cultural'], r08['contraindicated_here'])

    def test_older_adult_rule_only_for_that_context(self):
        self.assertIn('R-07', [r['id'] for r in applicable_rules(['older-adults'])])
        self.assertNotIn('R-07', [r['id'] for r in applicable_rules(['luxury'])])


class Routing(unittest.TestCase):
    def test_substantial_activates_all_fourteen(self):
        self.assertEqual(14, len(select_specialists('new-site', [])))
        self.assertEqual(14, len(SPECIALISTS))

    def test_repair_is_narrow(self):
        r = select_specialists('repair', [])
        self.assertLess(len(r), 8)
        self.assertIn('accessibility-expert', r)
        self.assertNotIn('brand-strategist', r)

    def test_context_adds_specialists(self):
        self.assertIn('conversion-strategist', select_specialists('typography', ['booking']))
        self.assertIn('ux-researcher', select_specialists('color', ['older-adults']))
        self.assertIn('visual-artist', select_specialists('repair', [], mode='experimental'))

    def test_leadership_changes_with_context(self):
        self.assertEqual('visual-artist', lead_specialists(['experimental-cultural'])[0])
        self.assertEqual('conversion-strategist', lead_specialists(['booking'])[0])

    def test_tag_inference(self):
        self.assertTrue({'tours', 'older-adults'} <= set(infer_tags('Premium tour operator targeting older customers')))
        self.assertIn('restaurant', infer_tags('Boutique restaurant emphasizing atmosphere and bookings'))
        self.assertIn('experimental-cultural', infer_tags('Experimental cultural or creative project'))

    def test_route_keeps_legacy_team_and_adds_specialists(self):
        r = route('Luxury hotel direct booking', kind='new-site')
        self.assertEqual(11, len(r['team']))
        self.assertEqual(14, len(r['specialists']))
        self.assertTrue(all(r['existing_paths'].values()))
        self.assertTrue(any(x['id'] == 'R-24' for x in r['rules']))

    def test_route_tag_override(self):
        r = route('anything', kind='repair', tags=['older-adults'])
        self.assertEqual(['older-adults'], r['context_tags'])
        self.assertIn('R-07', [x['id'] for x in r['rules']])


class PlanValidator(unittest.TestCase):
    def setUp(self):
        self.p = json.loads(FIXTURE.read_text(encoding='utf-8'))

    def test_fixture_valid(self):
        self.assertEqual([], validate(self.p)[0])

    def test_purpose_required(self):
        x = copy.deepcopy(self.p); x['purpose']['why']['objectives'] = []
        self.assertIn('measurable business objective', errors_of(x))
        x = copy.deepcopy(self.p); x['purpose']['expression']['brand_traits'] = x['purpose']['expression']['brand_traits'][:1]
        self.assertIn('two evidenced brand traits', errors_of(x))

    def test_feeling_must_stay_hypothesis(self):
        x = copy.deepcopy(self.p); x['purpose']['feeling']['status'] = 'VERIFIED'
        self.assertIn('HYPOTHESIS', errors_of(x))

    def test_inferred_audience_needs_research_questions(self):
        x = copy.deepcopy(self.p); x['purpose']['research_questions'] = []
        self.assertIn('research_questions', errors_of(x))

    def test_older_adults_need_offline_alternative(self):
        x = copy.deepcopy(self.p); x['purpose']['context_tags'].append('older-adults'); x['purpose']['action']['offline_alternative'] = ''
        self.assertIn('offline_alternative', errors_of(x))

    def test_missing_specialist(self):
        x = copy.deepcopy(self.p); x['specialists']['active'] = [a for a in x['specialists']['active'] if a['id'] != 'accessibility-expert']
        self.assertIn('accessibility-expert must be active', errors_of(x))

    def test_challenges_required_and_quality_director(self):
        x = copy.deepcopy(self.p); x['specialists']['challenges'] = x['specialists']['challenges'][:2]
        self.assertIn('at least three specialist challenges', errors_of(x))
        x = copy.deepcopy(self.p); x['specialists']['challenges'] = [c for c in x['specialists']['challenges'] if c['from'] != 'quality-director']
        self.assertIn('quality-director', errors_of(x))

    def test_no_fake_independence(self):
        x = copy.deepcopy(self.p); x['provenance']['independent_review'] = True
        self.assertIn('reviewers', errors_of(x))
        x['provenance']['reviewers'] = [{'id': 'human-ux-lead', 'type': 'human'}]
        self.assertNotIn('reviewers', errors_of(x))

    def test_rule_ledger_complete(self):
        x = copy.deepcopy(self.p); x['evidence']['rule_ledger'] = [e for e in x['evidence']['rule_ledger'] if e['rule_id'] != 'R-24']
        self.assertIn('rule ledger missing R-24', errors_of(x))
        x = copy.deepcopy(self.p); x['evidence']['universal_rules_acknowledged'] = {}
        self.assertIn('rule ledger missing R-04', errors_of(x))

    def test_hard_rule_cannot_be_overridden(self):
        x = copy.deepcopy(self.p); x['evidence']['rule_ledger'].append({'rule_id': 'R-01', 'status': 'OVERRIDDEN', 'note': 'show price later', 'override_reason': 'owner prefers mystery'})
        x['evidence']['rule_ledger'] = [e for e in x['evidence']['rule_ledger'] if not (e['rule_id'] == 'R-01' and e['status'] == 'APPLIED')]
        self.assertIn('hard rule cannot be overridden', errors_of(x))

    def test_contraindicated_rule_needs_override_reason(self):
        x = copy.deepcopy(self.p); x['purpose']['context_tags'].append('experimental-cultural')
        self.assertIn('R-08: contraindicated', errors_of(x))

    def test_three_directions_required(self):
        x = copy.deepcopy(self.p); x['directions'] = x['directions'][:2]
        self.assertIn('at least three directions', errors_of(x))

    def test_direction_axes_distinct(self):
        x = copy.deepcopy(self.p); x['directions'][1]['axes'] = copy.deepcopy(x['directions'][0]['axes'])
        self.assertIn('fewer than five of eight axes', errors_of(x))

    def test_generic_formula_direction_fails(self):
        x = copy.deepcopy(self.p)
        x['directions'][2]['reading_path'] = ['hero', 'logos', 'features', 'testimonials', 'pricing', 'faq', 'cta']
        self.assertIn('formula-sequence', errors_of(x))
        x['anti_generic']['justifications'] = {'window-index': 'owner insists'}
        self.assertNotIn('formula-sequence', errors_of(x))

    def test_cliche_copy_fails(self):
        x = copy.deepcopy(self.p); x['directions'][0]['copy_samples'] = ['Elevate your stay with an unforgettable experience', 'Seamless booking']
        self.assertIn('cliche-copy', errors_of(x))

    def test_critique_dimensions(self):
        x = copy.deepcopy(self.p); del x['critique']['logbook']['emotional_narrative']
        self.assertIn('critique logbook: missing emotional_narrative', errors_of(x))

    def test_rejection_reasons(self):
        x = copy.deepcopy(self.p); x['selection']['rejected'] = x['selection']['rejected'][:1]
        self.assertIn('rejection reason for window-index', errors_of(x))

    def test_decision_traceability(self):
        x = copy.deepcopy(self.p); x['decisions'][0]['basis'] = [{'type': 'OBJECTIVE', 'ref': 'O9'}]
        self.assertIn('unknown objective O9', errors_of(x))
        x = copy.deepcopy(self.p); x['decisions'][5]['basis'] = [{'type': 'ARTISTIC_JUDGMENT', 'rationale': 'It just looks better this way, trust me.'}]
        self.assertIn('cannot rest on artistic judgement alone', errors_of(x))
        x = copy.deepcopy(self.p); x['decisions'] = [d for d in x['decisions'] if d['area'] != 'color']
        self.assertIn('decision area color', errors_of(x))

    def test_unknown_evidence_ref(self):
        x = copy.deepcopy(self.p); x['decisions'][1]['basis'] = [{'type': 'EVIDENCE', 'ref': 'EV-FAKE-99'}]
        self.assertIn('unknown evidence EV-FAKE-99', errors_of(x))

    def test_legacy_evidence_ids_accepted(self):
        x = copy.deepcopy(self.p); x['decisions'][1]['basis'] = [{'type': 'EVIDENCE', 'ref': 'NARR-09'}, {'type': 'EVIDENCE', 'ref': 'AGDI-SRC-04'}]
        self.assertEqual([], validate(x)[0])

    def test_invented_claims_blocked(self):
        x = copy.deepcopy(self.p); x['claims'].append({'id': 'C9', 'text': '4.9 stars from 2,000 guests', 'type': 'rating', 'source': 'INVENTED'})
        self.assertIn('invented claims are never allowed', errors_of(x))

    def test_scarcity_needs_live_data(self):
        x = copy.deepcopy(self.p); x['claims'].append({'id': 'C9', 'text': 'Only 2 rooms left', 'type': 'scarcity', 'source': 'USER_GIVEN', 'evidence_ref': 'P2'})
        self.assertIn('LIVE_DATA', errors_of(x))

    def test_placeholder_label_and_release(self):
        x = copy.deepcopy(self.p); x['claims'].append({'id': 'C9', 'text': '[Review placeholder]', 'type': 'testimonial', 'source': 'PLACEHOLDER'})
        self.assertIn('visibly labelled', errors_of(x))

    def test_dark_pattern_tactic_blocked(self):
        x = copy.deepcopy(self.p); x['persuasion'].append({'tactic': 'fake-countdown', 'purpose': 'urgency'})
        self.assertIn('dark pattern', errors_of(x))

    def test_no_numeric_scores(self):
        x = copy.deepcopy(self.p); x['evaluation'][0]['score'] = 96
        self.assertIn('numeric scores', errors_of(x))

    def test_observed_basis_needs_artifacts_and_not_at_plan(self):
        x = copy.deepcopy(self.p); x['evaluation'][3] = {'criterion': 'visual-quality', 'judgment': 'STRONG', 'basis_type': 'BROWSER_OBSERVED', 'evidence_refs': [], 'notes': 'Looks great on mobile'}
        e = errors_of(x)
        self.assertIn('needs artifact evidence_refs', e)
        self.assertIn('PLAN stage', e)

    def test_measured_conversion_needs_experiment(self):
        x = copy.deepcopy(self.p); x['stage'] = 'IMPLEMENTED'; x['artifacts'] = [{'id': 'AB-1', 'kind': 'test_log', 'path': 'evidence/ab.json'}]
        x['evaluation'][0] = {'criterion': 'business-alignment', 'judgment': 'STRONG', 'basis_type': 'MEASURED_CONVERSION', 'evidence_refs': ['AB-1'], 'notes': 'Direct share rose'}
        self.assertIn('complete experiment record', errors_of(x))
        x['experiments'] = [{'id': 'X1', 'metric': 'direct share', 'variants': ['A', 'B'], 'sample_size': 4200, 'duration_days': 28, 'method': 'fixed-horizon', 'result': 'B +3.1pp, CI 0.4-5.8'}]
        self.assertNotIn('complete experiment record', errors_of(x))

    def test_plan_without_any_critique_rejected(self):
        x = copy.deepcopy(self.p)
        for item in x['evaluation']:
            item.update(judgment='NOT_ASSESSED', basis_type='NOT_RUN', evidence_refs=[], notes='')
        self.assertIn('PLAN stage needs critique', errors_of(x))

    def test_not_run_pairs_with_not_assessed(self):
        x = copy.deepcopy(self.p); x['evaluation'][3]['judgment'] = 'STRONG'
        self.assertIn('NOT_RUN pairs only with NOT_ASSESSED', errors_of(x))

    def test_weak_needs_repair(self):
        x = copy.deepcopy(self.p); x['repairs'] = [r for r in x['repairs'] if r['criterion'] != 'accessibility-mobile-performance']
        self.assertIn('WEAK without a repair', errors_of(x))

    def test_verified_repair_needs_non_heuristic(self):
        x = copy.deepcopy(self.p); x['repairs'][0]['status'] = 'VERIFIED'
        self.assertIn('VERIFIED needs', errors_of(x))

    def test_release_candidate_blocks_open_p1(self):
        x = copy.deepcopy(self.p); x['stage'] = 'RELEASE_CANDIDATE'
        x['repairs'].append({'id': 'RP9', 'criterion': 'hierarchy-usability', 'severity': 'P1', 'weakness': 'Date picker unusable by keyboard', 'proposal': 'Use native inputs', 'status': 'PROPOSED', 'verification': {}})
        self.assertIn('open P0/P1', errors_of(x))

    def test_portfolio_near_clone(self):
        x = copy.deepcopy(self.p)
        mem = json.loads((ROOT / 'references/PORTFOLIO_MEMORY.json').read_text())
        x['directions'][0]['structured_signature'] = mem['entries'][0]['signature']
        self.assertIn('near-clones portfolio entry', errors_of(x))

    def test_narrow_repair_plan_does_not_need_directions(self):
        plan = init('Fix contrast of the booking button on mobile', 'repair', ['booking'])
        self.assertEqual(['schema', 'stage'], list(plan)[:2])
        self.assertFalse(plan['task']['substantial'])
        self.assertTrue(all(e['status'] == 'PENDING' for e in plan['evidence']['rule_ledger']))
        self.assertEqual(len(CRITERIA), len(plan['evaluation']))
        self.assertNotIn('at least three directions', errors_of(plan))
        self.assertIn('status must be one of', errors_of(plan))  # PENDING ledger forces explicit decisions



class SemanticCloneTrap(unittest.TestCase):
    """Native A/B reproducer: D1/D2 have different labels, axes and path tokens."""
    def setUp(self):
        self.base = json.loads(FIXTURE.read_text(encoding='utf-8'))
        self.base['schema'] = 'design-plan/2.3'
        # Make literal paths disjoint too: the trap must survive a zero-token-overlap baseline.
        d2_path = self.base['directions'][1]['reading_path']
        self.base['directions'][1]['reading_path'] = [
            'documented-costs' if token == 'prices-and-terms' else token for token in d2_path
        ]
        values = [
            ('choose_item', 'item_visual_and_specs', 'item',
             ['inspect_item', 'select_item', 'enter_dates', 'review_total', 'submit_booking'],
             'desire_to_reassurance'),
            ('explore_story', 'attributed_experiences', 'story',
             ['explore_work', 'inspect_evidence', 'enter_dates', 'submit_booking'],
             'curiosity_to_discovery'),
            ('enter_constraints', 'live_offers', 'offer',
             ['enter_dates', 'review_offers', 'review_total', 'submit_booking'],
             'constraints_to_control'),
        ]
        for d, (first, proof, group, path, feeling) in zip(self.base['directions'], values):
            scenes = d['reading_path']
            d['behavior_contract'] = {
                'first_decision': first, 'proof_mechanism': proof,
                'grouping_key': group, 'action_path': path,
                'emotional_transition': feeling,
                'scene_refs': {'first_decision': scenes[0],
                               'proof': scenes[1], 'action_entry': scenes[-1]},
            }

    def test_a_distinct_behavior_contracts_are_valid(self):
        errors, warnings = validate(self.base)
        self.assertEqual([], errors)
        self.assertFalse(any('FAIL_SEMANTIC_CLONE' in w for w in warnings))

    def test_b_semantic_clone_fails_despite_eight_different_axes(self):
        b = copy.deepcopy(self.base)
        d1, d2 = b['directions'][:2]
        self.assertEqual(0, anti_generic.path_jaccard(d1['reading_path'], d2['reading_path']))
        self.assertTrue(all(d1['axes'][k] != d2['axes'][k] for k in d1['axes']))
        self.assertNotEqual(d1['hero'], d2['hero'])
        b['directions'][1]['behavior_contract'].update({
            k: copy.deepcopy(d1['behavior_contract'][k]) for k in (
                'first_decision', 'proof_mechanism', 'grouping_key',
                'action_path', 'emotional_transition',
            )
        })
        errors, _ = validate(b)
        self.assertIn('FAIL_SEMANTIC_CLONE', ' | '.join(errors))
        review = anti_generic.review_plan(b)
        self.assertIn('FAIL_SEMANTIC_CLONE', [x['kind'] for x in review['pairwise']])

    def test_new_schema_requires_contract(self):
        a = copy.deepcopy(self.base)
        del a['directions'][1]['behavior_contract']
        self.assertIn('behavior_contract is required', errors_of(a))

    def test_legacy_schema_issues_warning_and_strict_mode_blocks(self):
        a = copy.deepcopy(self.base)
        a['schema'] = 'design-plan/2.2'
        del a['directions'][1]['behavior_contract']
        errors, warnings = validate(a)
        self.assertEqual([], errors)
        self.assertTrue(any('NOT_VERIFIED' in w for w in warnings))
        errors, _ = validate(a, require_behavior=True)
        self.assertIn('behavior_contract is required', ' | '.join(errors))

    def test_four_matching_behavior_codes_is_failure(self):
        b = copy.deepcopy(self.base)
        x, y = b['directions'][0]['behavior_contract'], b['directions'][1]['behavior_contract']
        for key in ('first_decision', 'proof_mechanism', 'grouping_key', 'emotional_transition'):
            y[key] = x[key]
        self.assertIn('FAIL_SEMANTIC_CLONE', errors_of(b))

    def test_three_matching_codes_is_review_not_failure(self):
        b = copy.deepcopy(self.base)
        x, y = b['directions'][0]['behavior_contract'], b['directions'][1]['behavior_contract']
        for key in ('first_decision', 'grouping_key', 'emotional_transition'):
            y[key] = x[key]
        errors, warnings = validate(b)
        self.assertEqual([], errors)
        self.assertIn('REVIEW_BEHAVIOR_OVERLAP', ' | '.join(warnings))

    def test_shared_terminal_booking_action_alone_not_clone(self):
        r = anti_generic.review_plan(self.base)
        self.assertFalse(any(x['kind'] == 'FAIL_SEMANTIC_CLONE' for x in r['pairwise']))
        self.assertEqual('submit_booking', self.base['directions'][0]['behavior_contract']['action_path'][-1])
        self.assertEqual('submit_booking', self.base['directions'][2]['behavior_contract']['action_path'][-1])

    def test_intermediate_contact_is_a_meaningful_path_difference(self):
        b = copy.deepcopy(self.base)
        x, y = b['directions'][0]['behavior_contract'], b['directions'][1]['behavior_contract']
        y['first_decision'] = x['first_decision']
        y['proof_mechanism'] = x['proof_mechanism']
        y['action_path'] = ['inspect_item', 'enter_dates', 'review_total', 'submit_booking']
        x['action_path'] = ['inspect_item', 'start_contact', 'enter_dates', 'review_total', 'submit_booking']
        errors, _ = validate(b)
        self.assertEqual([], errors)
        self.assertFalse(any(rep['kind'] == 'FAIL_SEMANTIC_CLONE' for rep in anti_generic.review_plan(b)['pairwise']))

    def test_invalid_and_untraceable_contract_rejected(self):
        a = copy.deepcopy(self.base)
        a['directions'][0]['behavior_contract']['first_decision'] = 'story_is_very_different'
        a['directions'][0]['behavior_contract']['scene_refs']['proof'] = 'made-up-section'
        errors = errors_of(a)
        self.assertIn('documented behavior code', errors)
        self.assertIn('reading_path token', errors)

    def test_native_plan_and_anti_generic_commands_detect_clone(self):
        b = copy.deepcopy(self.base)
        original = b['directions'][0]['behavior_contract']
        for key in ('first_decision', 'proof_mechanism', 'grouping_key', 'action_path', 'emotional_transition'):
            b['directions'][1]['behavior_contract'][key] = copy.deepcopy(original[key])
        with tempfile.TemporaryDirectory() as root:
            b_path = Path(root) / 'semantic-clone.json'
            a_path = Path(root) / 'distinct.json'
            b_path.write_text(json.dumps(b), encoding='utf-8')
            a_path.write_text(json.dumps(self.base), encoding='utf-8')
            for file, expected in ((a_path, 0), (b_path, 1)):
                result = subprocess.run(
                    [sys.executable, str(ROOT / 'scripts/design_plan.py'), 'validate', '--input', str(file)],
                    capture_output=True, text=True,
                )
                self.assertEqual(expected, result.returncode, result.stdout + result.stderr)
                if expected:
                    self.assertIn('FAIL_SEMANTIC_CLONE', result.stdout)
                result = subprocess.run(
                    [sys.executable, str(ROOT / 'scripts/anti_generic.py'), '--plan', str(file)],
                    capture_output=True, text=True,
                )
                self.assertEqual(expected, result.returncode, result.stdout + result.stderr)
                if expected:
                    self.assertIn('FAIL_SEMANTIC_CLONE', result.stdout)


class Scanners(unittest.TestCase):
    def test_formula_similarity(self):
        self.assertGreaterEqual(anti_generic.formula_similarity(['hero', 'logos', 'features', 'zigzag', 'testimonials', 'pricing', 'faq', 'cta']), 0.9)
        self.assertEqual(0.0, anti_generic.formula_similarity(['panorama', 'rooms-by-view', 'lake-day', 'boathouse']))

    def test_shared_photo_hero_triggers_semantic_review_not_clone_failure(self):
        plan = {'directions': [
            {'id': 'photo-room', 'hero': {'medium': 'Gerçek oda fotoğrafı', 'geometry': 'split'},
             'reading_path': ['room-evidence', 'dates', 'booking']},
            {'id': 'photo-album', 'hero': {'medium': 'Photographic coastal album', 'geometry': 'stacked'},
             'reading_path': ['gallery-cover', 'captioned-rooms', 'rates']},
            {'id': 'price-matrix', 'hero': {'medium': 'Vergiler dahil fiyat tablosu', 'geometry': 'matrix'},
             'reading_path': ['total-price', 'filters', 'confirmed-booking']},
        ]}
        report = anti_generic.review_plan(plan)
        self.assertEqual([], report['pairwise'])
        self.assertEqual(1, len(report['pairwise_reviews']))
        self.assertEqual('shared-photo-led-mechanism', report['pairwise_reviews'][0]['kind'])
        self.assertIn('photo-room/photo-album', report['pairwise_reviews'][0]['detail'])

    def test_original_fixture_surfaces_portfolio_semantic_review_as_warning(self):
        plan = json.loads(FIXTURE.read_text(encoding='utf-8'))
        errors, warnings = validate(plan)
        self.assertEqual([], errors)
        self.assertTrue(any('shared-photo-led-mechanism' in warning for warning in warnings))

    def test_multilingual_cliches(self):
        self.assertTrue(anti_generic.cliches_in('Erleben Sie ein unvergessliches Wochenende'))
        self.assertTrue(anti_generic.cliches_in('Eşsiz deneyim için keşfedin'))

    def test_html_review(self):
        rep = anti_generic.review_html('<a href="#">Explore</a><p>Elevate your seamless, unforgettable experience</p>')
        kinds = {f['kind'] for f in rep['findings']}
        self.assertIn('cliche-copy', kinds)
        self.assertIn('vague-link-label', kinds)

    def test_ethics_html_blockers(self):
        html = ('<div class="countdown">Offer ends in 09:59</div><p>Only 2 rooms left!</p><p>14 people are viewing</p>'
                '<a>No thanks, I don\'t want to save money</a><input type="checkbox" name="insurance" checked>')
        kinds = {f['kind'] for f in ethics_scan.scan_html(html) if f['severity'] == 'BLOCKER'}
        self.assertTrue({'countdown', 'scarcity', 'activity', 'confirmshaming', 'preselected'} <= kinds)

    def test_ethics_html_german_turkish(self):
        f = ethics_scan.scan_html('<p>Nur noch 3 Zimmer frei</p><p>Son 2 oda kaldı</p>')
        self.assertEqual(2, sum(x['kind'] == 'scarcity' for x in f))

    def test_sourced_live_availability_is_info(self):
        f = ethics_scan.scan_html('<p data-claim-source="pms-live-api">Only 2 rooms left on 12 June</p>')
        self.assertEqual(['INFO'], [x['severity'] for x in f])

    def test_clean_html_passes(self):
        self.assertEqual([], ethics_scan.scan_html('<p>Price for your dates, including local tax: EUR 420.</p>'))


class EvalsAndPackaging(unittest.TestCase):
    def test_six_scenarios_well_formed(self):
        scen = sorted((ROOT / 'evals/scenarios').glob('*.json'))
        self.assertGreaterEqual(len(scen), 6)
        for s in scen:
            d = json.loads(s.read_text(encoding='utf-8'))
            self.assertTrue(d['brief'] and d['expectations'])
            for e in d['expectations']:
                ok, detail = grade.check(e, {})
                self.assertNotIn('unknown expectation type', detail, s.name)

    def test_grade_fixture_against_s1(self):
        sc = json.loads((ROOT / 'evals/scenarios/S1-luxury-hotel.json').read_text(encoding='utf-8'))
        rep = grade.grade(sc, json.loads(FIXTURE.read_text(encoding='utf-8')))
        self.assertTrue(rep['plan_valid'])
        self.assertGreaterEqual(rep['expectations_passed'], rep['expectations_total'] - 1)

    def test_differentiation_detects_clones(self):
        p = json.loads(FIXTURE.read_text(encoding='utf-8'))
        self.assertFalse(grade.differentiation({'a': p, 'b': copy.deepcopy(p)})['pass'])

    def test_committed_model_eval_results_differentiate(self):
        d = ROOT / 'evals/results/claude-subagent-2026-11-19-r2'
        plans = {f.name.replace('.plan.json', ''): json.loads(f.read_text(encoding='utf-8')) for f in sorted(d.glob('*.plan.json'))}
        if len(plans) < 2:
            self.skipTest('no committed model evaluation plans')
        self.assertTrue(grade.differentiation(plans)['pass'])

    def test_packages_for_both_hosts(self):
        with tempfile.TemporaryDirectory() as tmp:
            for target in ('chatgpt', 'claude'):
                out = Path(tmp) / f'{target}.zip'
                r = subprocess.run([sys.executable, str(ROOT / 'scripts/package_studio.py'), '--target', target, '--output', str(out)], capture_output=True, text=True)
                self.assertEqual(0, r.returncode, r.stdout + r.stderr)
                with zipfile.ZipFile(out) as z:
                    names = z.namelist()
                    self.assertIn(ROOT.name + '/SKILL.md', names)
                    self.assertEqual({ROOT.name}, {n.split('/')[0] for n in names})
                    has_openai = any('/agents/openai.yaml' in n for n in names)
                    self.assertEqual(target == 'chatgpt', has_openai)
                    self.assertIn(ROOT.name + '/references/evidence-library/SOURCE_REGISTER.json', names)

    def test_check_package_passes(self):
        r = subprocess.run([sys.executable, str(ROOT / 'scripts/check_package.py')], capture_output=True, text=True)
        self.assertEqual(0, r.returncode, r.stdout + r.stderr)


class FixesFromModelRuns(unittest.TestCase):
    """Regressions for defects reported by the 2026-11-19 Claude evaluation runs."""
    def setUp(self):
        self.p = json.loads(FIXTURE.read_text(encoding='utf-8'))

    def test_bulk_ack_does_not_cover_contraindicated_universal_rule(self):
        x = copy.deepcopy(self.p); x['purpose']['context_tags'].append('experimental-cultural')
        x['evidence']['rule_ledger'] += [{'rule_id': 'R-08', 'status': 'ADAPTED', 'note': 'Expression leads; plain info desk stays one tap away.'},
                                         {'rule_id': 'R-02', 'status': 'ADAPTED', 'note': 'Booking via sticky desk link instead of hero bar.'}]
        x['evidence']['rule_ledger'] = [e for e in x['evidence']['rule_ledger'] if not (e['rule_id'] in ('R-08', 'R-02') and e['status'] == 'APPLIED')]
        e = errors_of(x)
        self.assertIn('rule ledger missing R-10', e)
        self.assertNotIn('R-08', e)

    def test_contraindicated_adapted_needs_real_note(self):
        x = copy.deepcopy(self.p); x['purpose']['context_tags'].append('experimental-cultural')
        for e in x['evidence']['rule_ledger']:
            if e['rule_id'] == 'R-08':
                e['status'], e['note'] = 'ADAPTED', 'adapted ok'
        self.assertIn('ADAPTED needs a note', errors_of(x))

    def test_rule_ids_accepted_as_evidence_refs(self):
        x = copy.deepcopy(self.p); x['decisions'][1]['basis'] = [{'type': 'EVIDENCE', 'ref': 'R-10'}]
        self.assertEqual([], validate(x)[0])

    def test_automated_check_names_tool(self):
        x = copy.deepcopy(self.p); x['evaluation'][2] = {'criterion': 'distinctiveness', 'judgment': 'ADEQUATE', 'basis_type': 'AUTOMATED_CHECK', 'evidence_refs': [], 'notes': 'Formula similarity zero for all routes'}
        self.assertIn('must name the tool', errors_of(x))
        x['evaluation'][2]['tool'] = 'scripts/anti_generic.py'
        self.assertNotIn('must name the tool', errors_of(x))

    def test_verified_by_automated_check_needs_tool(self):
        x = copy.deepcopy(self.p); x['repairs'][0]['status'] = 'VERIFIED'; x['repairs'][0]['verification'] = {'basis_type': 'AUTOMATED_CHECK', 'result': 'Budget computed and passes'}
        self.assertIn('verification.tool', errors_of(x))

    def test_proposed_experiment(self):
        x = copy.deepcopy(self.p); x['experiments'] = [{'id': 'X1', 'status': 'PROPOSED', 'metric': 'direct share'}]
        self.assertEqual([], validate(x)[0])
        x['experiments'][0]['result'] = 'B wins'
        self.assertIn('PROPOSED experiment cannot have a result', errors_of(x))

    def test_tag_inference_fixes(self):
        self.assertNotIn('experimental-cultural', infer_tags('Premium small-group cultural tours in Italy for customers aged 60 to 80'))
        self.assertIn('older-adults', infer_tags('cultural tours for customers aged 60 to 80'))
        self.assertNotIn('experimental-cultural', infer_tags('studio sells hand-thrown, glaze-experimental ceramics online'))
        self.assertIn('multilingual', infer_tags('Website in German and English'))
        self.assertIn('booking', infer_tags('free registration for listening sessions'))

    def test_event_formula_vocabulary(self):
        self.assertGreaterEqual(anti_generic.formula_similarity(['photo-hero', 'line-up-grid', 'testimonials', 'faq', 'newsletter-signup']), 0.6)

    def test_read_first_starts_with_pipeline(self):
        self.assertEqual('references/intelligence/DESIGN_PIPELINE.md', route('hotel website')['read_first'][0])


HOUSE_HTML = """<!doctype html><link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital@1&family=DM+Sans&display=swap" rel="stylesheet">
<style>:root{--paper:#eee5d7;--ink:#29231e;--rust:#a54629} h1{font-size:clamp(3rem,10vw,9rem)} .k{text-transform:uppercase;letter-spacing:.2em}</style>
<section class="hero"><p class="eyebrow">01 / La collezione</p><h1>Il tempo<br><em>si scioglie.</em></h1></section>
<section class="story"><p class="eyebrow">02 / Storia</p><h2>Antica anima.<br><em>Nuove ali.</em></h2></section>
<section class="closing"><h2>La vita è breve.<br><em>Il gelato no.</em></h2></section>"""
OTHER_HTML = """<!doctype html><link href="https://fonts.googleapis.com/css2?family=Archivo+Black&display=swap" rel="stylesheet">
<style>:root{--bg:#0047ff;--fg:#ffffff;--hi:#ffe600} h1{font-size:2.4rem}</style>
<section class="tool"><h1>Prices for every room, today</h1></section><section class="list"><h2>Rooms by view</h2></section>"""


class HouseStyle(unittest.TestCase):
    def make_portfolio(self, tmp, n_house=4):
        for i in range(n_house):
            d = Path(tmp) / f'house{i}'; d.mkdir(); (d / 'index.html').write_text(HOUSE_HTML, encoding='utf-8')
        d = Path(tmp) / 'outlier'; d.mkdir(); (d / 'index.html').write_text(OTHER_HTML, encoding='utf-8')

    def test_traits_detected(self):
        t = set(house_style.traits(HOUSE_HTML))
        self.assertTrue({'split-italic-headline', 'two-sentence-aphorism', 'eyebrow-labels', 'numbered-section-labels', 'serif-display-sans-body',
                         'warm-paper-ink-palette', 'giant-fluid-display', 'uppercase-tracked-labels', 'emotional-sign-off'} <= t, t)
        self.assertEqual([], house_style.traits(OTHER_HTML))

    def test_scan_finds_house_style_and_check_flags_repeat(self):
        with tempfile.TemporaryDirectory() as tmp:
            self.make_portfolio(tmp)
            mem = house_style.scan(tmp)
            self.assertIn('split-italic-headline', mem['house_traits'])
            new = Path(tmp) / 'candidate'; new.mkdir(); (new / 'index.html').write_text(HOUSE_HTML, encoding='utf-8')
            self.assertEqual('FAIL', house_style.check(tmp, str(new / 'index.html'))['status'])
            (new / 'index.html').write_text(OTHER_HTML, encoding='utf-8')
            self.assertEqual('PASS', house_style.check(tmp, str(new / 'index.html'))['status'])

    def test_bundled_baseline_usable(self):
        base = ROOT / 'references/studio/HOUSE_STYLE_BASELINE_2026_11_19.json'
        data = json.loads(base.read_text(encoding='utf-8'))
        self.assertGreaterEqual(data['designs'], 20)
        self.assertTrue(set(data['house_traits']) <= set(house_style.TRAITS))
        with tempfile.TemporaryDirectory() as tmp:
            f = Path(tmp) / 'x' / 'index.html'; f.parent.mkdir(); f.write_text(HOUSE_HTML, encoding='utf-8')
            self.assertEqual('FAIL', house_style.check(str(base), str(f))['status'])


class DesignMemoryGate(unittest.TestCase):
    def setUp(self):
        self.p = json.loads(FIXTURE.read_text(encoding='utf-8'))

    def test_required_for_new_sites(self):
        x = copy.deepcopy(self.p); del x['design_memory']
        self.assertIn('design_memory required', errors_of(x))

    def test_every_house_trait_addressed(self):
        x = copy.deepcopy(self.p); del x['design_memory']['breaks']['eyebrow-labels']
        self.assertIn('house trait eyebrow-labels', errors_of(x))

    def test_cannot_keep_most_of_house_style(self):
        x = copy.deepcopy(self.p)
        dm = x['design_memory']
        dm['kept'].update({k: 'Kept because the brand likes it this way.' for k in list(dm['breaks'])[:3]})
        for k in list(dm['breaks'])[:3]:
            del dm['breaks'][k]
        self.assertIn('keeps most of the house style', errors_of(x))

    def test_duplicate_house_breaks_rejected(self):
        x = copy.deepcopy(self.p)
        x['design_memory']['breaks']['eyebrow-labels'] = x['design_memory']['breaks']['numbered-section-labels']
        self.assertIn('duplicate explanation', errors_of(x))

    def test_empty_prior_attempts_explicitly_warns(self):
        errs, warns = validate(copy.deepcopy(self.p))
        self.assertEqual([], errs)
        self.assertTrue(any('no earlier same-brief designs compared' in warning for warning in warns))

    def test_prior_attempts_must_differ(self):
        x = copy.deepcopy(self.p); x['design_memory']['prior_attempts'] = [{'design': 'xxii', 'how_this_differs': 'new colours'}]
        self.assertIn('prior_attempts', errors_of(x))

    def test_not_run_needs_reason_and_warns(self):
        x = copy.deepcopy(self.p); x['design_memory'] = {'status': 'NOT_RUN', 'basis': 'No portfolio access and no baseline in this host.'}
        errs, warns = validate(x)
        self.assertEqual([], errs)
        self.assertTrue(any('unchecked' in w for w in warns))

    def test_init_prefills_baseline(self):
        plan = init('Hotel website', 'new-site', ['hospitality'])
        self.assertEqual('BASELINE_ONLY', plan['design_memory']['status'])
        self.assertTrue(plan['design_memory']['house_traits'])


class OwnerDirectedAndBackground(unittest.TestCase):
    def test_dark_page_is_not_warm_paper(self):
        dark = HOUSE_HTML.replace(':root{', ':root{--night:#180e10;').replace('</style>', 'body{background:var(--night)}</style>')
        self.assertNotIn('warm-paper-ink-palette', house_style.traits(dark))
        self.assertIn('warm-paper-ink-palette', house_style.traits(HOUSE_HTML))

    def test_owner_directed_traits_not_counted(self):
        with tempfile.TemporaryDirectory() as tmp:
            HouseStyle().make_portfolio(tmp)
            new = Path(tmp) / 'candidate'; new.mkdir(); (new / 'index.html').write_text(HOUSE_HTML, encoding='utf-8')
            full = house_style.check(tmp, str(new / 'index.html'))
            owned = house_style.check(tmp, str(new / 'index.html'), owner_directed=full['house_traits'])
            self.assertEqual([], owned['house_traits_repeated'])
            self.assertEqual(full['house_traits'], owned['owner_directed_traits'])

    def test_owner_directed_in_plan_needs_user_source(self):
        p = json.loads(FIXTURE.read_text(encoding='utf-8'))
        dm = p['design_memory']
        dm['owner_directed'] = {'traits': ['eyebrow-labels'], 'source': 'model preference'}
        self.assertIn('USER_GIVEN', errors_of(p))
        dm['owner_directed']['source'] = 'USER_GIVEN: owner supplied the eyebrow label system from the printed brand book'
        del dm['breaks']['eyebrow-labels']
        errs, warns = validate(p)
        self.assertEqual([], errs)
        self.assertTrue(any('owner-directed' in w for w in warns))


class SmallFixesRound2(unittest.TestCase):
    def test_contrast_tool(self):
        import contrast
        self.assertEqual(21.0, contrast.ratio('#000000', '#ffffff'))
        self.assertEqual(8.82, contrast.ratio('#454B52', '#FFFFFF'))

    def test_challenge_may_target_direction_id(self):
        p = json.loads(FIXTURE.read_text(encoding='utf-8'))
        p['specialists']['challenges'][0]['to'] = 'logbook'
        self.assertEqual([], validate(p)[0])

    def test_round2_model_plans_valid_under_current_validator(self):
        d = ROOT / 'evals/results/claude-subagent-2026-11-19-r2'
        for f in sorted(d.glob('*.plan.json')):
            self.assertEqual([], validate(json.loads(f.read_text(encoding='utf-8')))[0], f.name)


class VersionMessages(unittest.TestCase):
    def test_manifest_version_message_is_not_misleading(self):
        from studio_contract import validate as vm
        msg = vm({'schema_version': '2.2'}, None)[0]
        self.assertIn('"2.2"', msg)
        self.assertIn('Skill 2.2.0 still uses manifest schema 2.1', msg)


if __name__ == '__main__':
    unittest.main()
