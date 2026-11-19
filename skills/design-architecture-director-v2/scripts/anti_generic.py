#!/usr/bin/env python3
"""Anti-generic and anti-clone review triggers for direction plans and HTML.

Detects the familiar AI landing-page formula (centred hero, logo strip, three feature
cards, alternating rows, testimonials, three pricing tiers, FAQ, CTA band), cliché copy
in EN/DE/TR, vague navigation labels and visual clichés. Findings are review triggers:
a direction may keep a formula element when the plan states a brand-specific reason.
This is structural text analysis, not visual similarity or taste certification.

  python3 scripts/anti_generic.py --plan design-plan.json
  python3 scripts/anti_generic.py --html index.html
"""
import argparse
import json
import re
import sys
from html.parser import HTMLParser
from pathlib import Path

import behavior_consistency

FORMULA = ['hero-centered', 'logo-strip', 'feature-cards', 'alternating-rows', 'stats-band', 'testimonials', 'pricing-tiers', 'faq', 'cta-band']
SYNONYMS = {
    'hero-centered': ['hero', 'centered-hero', 'hero-centered', 'hero-centred', 'hero-headline', 'hero-with-two-ctas', 'hero-image-overlay', 'photo-hero', 'hero-photo', 'hero-video', 'video-hero', 'hero-slider', 'image-hero', 'photo-hero-with-dates'],
    'logo-strip': ['logo-strip', 'logos', 'trusted-by', 'as-seen-in', 'partner-logos', 'client-logos'],
    'feature-cards': ['features', 'feature-grid', 'feature-cards', 'three-cards', 'benefits', 'benefit-cards', 'services-grid', 'icon-cards', 'usp-cards', 'line-up-grid', 'lineup-grid', 'lineup', 'line-up', 'speaker-grid', 'artist-grid', 'team-grid', 'product-grid', 'featured-products', 'category-cards', 'collection-grid', 'program-grid', 'programme-grid', 'card-grid'],
    'alternating-rows': ['alternating-rows', 'zigzag', 'image-text-alternating', 'alternating-image-text', 'split-rows'],
    'stats-band': ['stats', 'stats-band', 'numbers', 'counters', 'kpi-band'],
    'testimonials': ['testimonials', 'testimonial-carousel', 'reviews', 'review-carousel', 'quotes-carousel', 'press-quotes', 'social-proof'],
    'pricing-tiers': ['pricing', 'pricing-tiers', 'plans', 'three-tiers', 'packages-grid'],
    'faq': ['faq', 'faq-accordion', 'questions'],
    'cta-band': ['cta', 'cta-band', 'cta-banner', 'final-cta', 'newsletter-band', 'newsletter', 'newsletter-signup', 'signup-band', 'subscribe'],
}
CANON = {syn: key for key, syns in SYNONYMS.items() for syn in syns}

CLICHE_COPY = {
    'en': ['elevate', 'unlock', 'seamless', 'next-level', 'next level', 'revolutionize', 'revolutionise', 'game-changer', 'game changer',
           'unforgettable experience', 'curated experience', 'discover the magic', 'your journey starts', 'where luxury meets', 'where tradition meets',
           'like never before', 'take it to the next', 'world-class', 'cutting-edge', 'one-stop', 'empower', 'supercharge', 'tailored solutions', 'nestled'],
    'de': ['erleben sie', 'unvergesslich', 'einzigartiges erlebnis', 'tauchen sie ein', 'auf ein neues level', 'wo tradition auf', 'massgeschneiderte losungen', 'maßgeschneiderte lösungen'],
    'tr': ['unutulmaz', 'essiz deneyim', 'eşsiz deneyim', 'keşfedin', 'kesfedin', 'bir üst seviyeye', 'yolculuğunuz başlıyor', 'ayricalikli deneyim', 'ayrıcalıklı deneyim'],
}
VAGUE_LABELS = ['explore', 'discover', 'journey', 'experience', 'learn more', 'click here', 'mehr erfahren', 'entdecken', 'keşfet', 'kesfet', 'daha fazla']
VISUAL_CLICHES = ['glassmorphism', 'purple gradient', 'purple-blue gradient', 'blue-purple gradient', 'gradient blob', 'bento grid', 'emoji icons', 'neon gradient',
                  'floating 3d shapes', 'stock photo with dark overlay', 'dark overlay hero', 'generic stock', 'drop shadow cards', 'rounded cards with icons']
EMOJI = re.compile('[\U0001F300-\U0001FAFF☀-➿]')
FORMULA_THRESHOLD = 0.6


def canon(token):
    t = str(token).casefold().strip().replace('_', '-').replace(' ', '-')
    return CANON.get(t, t)


def lcs(a, b):
    m = [[0] * (len(b) + 1) for _ in range(len(a) + 1)]
    for i, x in enumerate(a):
        for j, y in enumerate(b):
            m[i + 1][j + 1] = m[i][j] + 1 if x == y else max(m[i][j + 1], m[i + 1][j])
    return m[-1][-1]


def formula_similarity(reading_path):
    """Share of the reading path that follows the formula in formula order (0..1)."""
    path = [canon(x) for x in reading_path]
    if not path:
        return 0.0
    return round(lcs(path, FORMULA) / max(len(path), 5), 2)


def cliches_in(text):
    s = str(text).casefold()
    return sorted({c for words in CLICHE_COPY.values() for c in words if c in s})


def path_jaccard(a, b):
    sa, sb = {canon(x) for x in a}, {canon(x) for x in b}
    return round(len(sa & sb) / len(sa | sb), 2) if sa | sb else 1.0


def review_direction(direction, justification=''):
    findings = []
    path = direction.get('reading_path', [])
    sim = formula_similarity(path)
    blob = json.dumps(direction, ensure_ascii=False).casefold()
    if sim >= FORMULA_THRESHOLD:
        findings.append({'severity': 'FAIL' if not justification else 'REVIEW', 'kind': 'formula-sequence', 'detail': f'reading path follows the generic landing-page formula ({sim})'})
    elif sim >= 0.4:
        findings.append({'severity': 'REVIEW', 'kind': 'formula-sequence', 'detail': f'partial formula sequence ({sim})'})
    copy = ' '.join(direction.get('copy_samples', []))
    cl = cliches_in(copy)
    if len(cl) >= 2:
        findings.append({'severity': 'FAIL' if not justification else 'REVIEW', 'kind': 'cliche-copy', 'detail': ', '.join(cl)})
    elif cl:
        findings.append({'severity': 'REVIEW', 'kind': 'cliche-copy', 'detail': ', '.join(cl)})
    vis = [v for v in VISUAL_CLICHES if v in blob]
    if vis:
        findings.append({'severity': 'REVIEW', 'kind': 'visual-cliche', 'detail': ', '.join(vis)})
    labels = [str(x).casefold().strip() for x in direction.get('nav_labels', [])]
    vague = [x for x in labels if x in VAGUE_LABELS]
    if labels and len(vague) * 2 >= len(labels):
        findings.append({'severity': 'REVIEW', 'kind': 'vague-navigation', 'detail': ', '.join(vague)})
    if EMOJI.search(copy):
        findings.append({'severity': 'REVIEW', 'kind': 'emoji-shortcut', 'detail': 'emoji in copy samples; use original SVG micro-icons'})
    return {'direction': direction.get('id'), 'formula_similarity': sim, 'findings': findings}


def leading_medium_family(direction):
    """Coarse review hint from hero *medium*, not a semantic similarity score.

    Same medium is not proof of a clone: photography can support genuinely
    different tasks. It does mean a text-only 8/8 difference needs human review.
    """
    hero = direction.get('hero') or {}
    medium = str(hero.get('medium', '')).casefold()
    families = (
        ('photography', r'foto|photo|photograph|image|bild|görsel|visual|gallery|album|panoram'),
        ('transaction-data', r'price|preis|fiyat|rate|tutar|booking|buchung|reserv|availab|inventory|matrix|matris'),
        ('typographic-editorial', r'typograph|typografi|type-led|text-led|letter|mektup|editorial'),
        ('illustration', r'illustrat|draw|çizim|vector|svg'),
        ('moving-image', r'video|film|motion|animation'),
        ('audio', r'audio|sound|sonic|ses'),
    )
    for family, pattern in families:
        if re.search(pattern, medium):
            return family
    return None



# Bounded, cross-sector behavior codes: not design style names or prose.
# Same terminal booking/checkout step alone is not treated as clone evidence.
BEHAVIOR_CODES = {
    'first_decision': frozenset({
        'choose_item', 'choose_concern', 'enter_constraints', 'compare_offers',
        'verify_claim', 'choose_service', 'explore_story', 'choose_event',
        'choose_product', 'contact_human', 'other',
    }),
    'proof_mechanism': frozenset({
        'item_visual_and_specs', 'attributed_experiences', 'live_offers',
        'provenance_records', 'verified_credentials', 'material_demonstration',
        'program_and_logistics', 'conceptual_artwork', 'mixed', 'other',
    }),
    'grouping_key': frozenset({
        'item', 'concern', 'offer', 'date', 'service', 'product',
        'itinerary', 'theme', 'story', 'other',
    }),
    'emotional_transition': frozenset({
        'desire_to_reassurance', 'uncertainty_to_confidence',
        'constraints_to_control', 'curiosity_to_discovery',
        'inspiration_to_commitment', 'trust_to_action',
        'self_expression_to_participation', 'other',
    }),
}
ACTION_CODES = frozenset({
    'inspect_item', 'select_item', 'select_concern', 'inspect_evidence',
    'enter_dates', 'enter_requirements', 'review_offers', 'compare_items',
    'review_total', 'review_terms', 'submit_booking', 'start_contact',
    'request_consultation', 'select_product', 'add_to_cart',
    'complete_checkout', 'review_program', 'register_event',
    'explore_work', 'choose_tour', 'request_call', 'other',
})
TERMINAL_ACTIONS = frozenset({
    'submit_booking', 'start_contact', 'request_consultation',
    'complete_checkout', 'register_event', 'request_call',
})


def behavior_contract_errors(direction):
    """Validate category codes and references to actual plan scenes.

    Scene references establish traceability, NOT honesty of the behavioral
    descriptions. Wireframes and human task reviews remain required.
    """
    d_id = direction.get('id', '?')
    contract = direction.get('behavior_contract')
    if not isinstance(contract, dict):
        return [f'{d_id}: behavior_contract must be an object with five behavior dimensions']
    errors = []
    for field, allowed in BEHAVIOR_CODES.items():
        value = contract.get(field)
        if value not in allowed:
            errors.append(f'{d_id}: behavior_contract.{field} must use a documented behavior code')
    path = contract.get('action_path')
    if not isinstance(path, list) or len(path) < 3 or any(x not in ACTION_CODES for x in path):
        errors.append(f'{d_id}: behavior_contract.action_path needs at least 3 ordered known action codes')
    elif any(a == b for a, b in zip(path, path[1:])):
        errors.append(f'{d_id}: behavior_contract.action_path repeats an adjacent action')
    refs = contract.get('scene_refs')
    scenes = direction.get('reading_path', [])
    if not isinstance(refs, dict):
        errors.append(f'{d_id}: behavior_contract.scene_refs must reference actual reading_path tokens')
    else:
        for name in ('first_decision', 'proof', 'action_entry'):
            ref = refs.get(name)
            if not isinstance(ref, str) or ref not in scenes:
                errors.append(f'{d_id}: behavior_contract.scene_refs.{name} must reference a reading_path token')
        if refs.get('first_decision') in scenes and scenes.index(refs['first_decision']) > 1:
            errors.append(f'{d_id}: behavior_contract first decision must occur in one of the first two scenes')
    return errors


def _core_action_path(contract):
    path = contract.get('action_path', [])
    if not isinstance(path, list):
        return ()
    # Ignore only a shared final destination, never an earlier contact/booking step.
    # A contact action in the middle can materially change the journey.
    return tuple(path[:-1] if path and path[-1] in TERMINAL_ACTIONS else path)


def behavior_pair_review(a, b):
    """Compare declared behavior, independently of visual labels and prose.

    Rule: first + proof + action path equal => FAIL; >=4 of 5 equal => FAIL;
    3 equal => REVIEW. A booking terminal alone never counts as same path.
    """
    x, y = a.get('behavior_contract'), b.get('behavior_contract')
    if not isinstance(x, dict) or not isinstance(y, dict):
        return None
    same = {
        key: x.get(key) == y.get(key) for key in (
            'first_decision', 'proof_mechanism', 'grouping_key',
            'emotional_transition',
        )
    }
    core_x, core_y = _core_action_path(x), _core_action_path(y)
    same['action_path'] = bool(core_x) and core_x == core_y
    n = sum(same.values())
    triple = same['first_decision'] and same['proof_mechanism'] and same['action_path']
    if triple or n >= 4:
        severity, kind = 'FAIL', 'FAIL_SEMANTIC_CLONE'
    elif n == 3:
        severity, kind = 'REVIEW', 'REVIEW_BEHAVIOR_OVERLAP'
    else:
        return None
    match = ', '.join(k for k, value in same.items() if value)
    return {'severity': severity, 'kind': kind,
            'detail': f"{a.get('id')}/{b.get('id')}: {n}/5 matching declared behaviors ({match}). "
                      'Check actual wireframes; declared codes can still be dishonest.'}



def review_plan(plan):
    just = (plan.get('anti_generic') or {}).get('justifications', {})
    dirs = plan.get('directions', [])
    reports = [review_direction(d, just.get(d.get('id'), '')) for d in dirs]
    pairs = []
    pairwise_reviews = []
    for i in range(len(dirs)):
        for j in range(i + 1, len(dirs)):
            a, b = dirs[i], dirs[j]
            behavioral = behavior_pair_review(a, b)
            if behavioral:
                (pairs if behavioral['severity'] == 'FAIL' else pairwise_reviews).append(behavioral)
            if leading_medium_family(a) == leading_medium_family(b) == 'photography':
                pairwise_reviews.append({
                    'severity': 'REVIEW',
                    'kind': 'shared-photo-led-mechanism',
                    'detail': f"{a.get('id')}/{b.get('id')}: both use photography as the lead medium. "
                              'Different axis wording alone does not establish different visitor decisions; '
                              'compare the first decision, evidence, booking entry and emotional mechanism in wireframes.'
                })
            jac = path_jaccard(dirs[i].get('reading_path', []), dirs[j].get('reading_path', []))
            if jac > 0.6:
                pairs.append({'severity': 'FAIL', 'kind': 'direction-clone', 'detail': f"{dirs[i].get('id')}/{dirs[j].get('id')} share {jac} of their reading-path sections"})
    consistency = behavior_consistency.review_plan(plan)
    for item, audit in zip(reports, consistency['directions']):
        item['consistency'] = audit['derived']
        item['findings'].extend(audit['findings'])
    pairs.extend(consistency['pairwise'])
    return {'directions': reports, 'pairwise': pairs, 'pairwise_reviews': pairwise_reviews,
            'note': 'Textual PLAN consistency only: no browser/user validation. Missing wireframe/task artifacts remain NOT_VERIFIED.'}


class _Text(HTMLParser):
    def __init__(self):
        super().__init__()
        self.text, self.links, self._in_a, self._skip = [], [], False, 0

    def handle_starttag(self, tag, attrs):
        if tag in ('script', 'style'):
            self._skip += 1
        if tag == 'a':
            self._in_a = True
            self.links.append('')

    def handle_endtag(self, tag):
        if tag in ('script', 'style') and self._skip:
            self._skip -= 1
        if tag == 'a':
            self._in_a = False

    def handle_data(self, data):
        if self._skip:
            return
        self.text.append(data)
        if self._in_a and self.links:
            self.links[-1] += data


def review_html(html):
    parser = _Text()
    parser.feed(html)
    text = ' '.join(parser.text)
    findings = []
    cl = cliches_in(text)
    if cl:
        findings.append({'severity': 'REVIEW' if len(cl) < 3 else 'FAIL', 'kind': 'cliche-copy', 'detail': ', '.join(cl)})
    vague = [l.strip() for l in parser.links if l.strip().casefold() in VAGUE_LABELS]
    if vague:
        findings.append({'severity': 'REVIEW', 'kind': 'vague-link-label', 'detail': ', '.join(sorted(set(vague)))})
    if EMOJI.search(text):
        findings.append({'severity': 'REVIEW', 'kind': 'emoji-shortcut', 'detail': 'emoji characters in visible text'})
    return {'findings': findings, 'note': 'Copy and label triggers only; layout originality needs rendered review.'}


def main(argv=None):
    p = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    g = p.add_mutually_exclusive_group(required=True)
    g.add_argument('--plan')
    g.add_argument('--html')
    a = p.parse_args(argv)
    if a.plan:
        rep = review_plan(json.loads(Path(a.plan).read_text(encoding='utf-8')))
        fails = [f for d in rep['directions'] for f in d['findings'] if f['severity'] == 'FAIL'] + rep['pairwise']
    else:
        rep = review_html(Path(a.html).read_text(encoding='utf-8'))
        fails = [f for f in rep['findings'] if f['severity'] == 'FAIL']
    rep['status'] = 'FAIL' if fails else 'PASS_WITH_REVIEW' if json.dumps(rep).count('"REVIEW"') else 'PASS'
    print(json.dumps(rep, indent=2, ensure_ascii=False))
    return 1 if fails else 0


if __name__ == '__main__':
    sys.exit(main())
