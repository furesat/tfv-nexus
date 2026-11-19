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



def review_plan(plan):
    just = (plan.get('anti_generic') or {}).get('justifications', {})
    dirs = plan.get('directions', [])
    reports = [review_direction(d, just.get(d.get('id'), '')) for d in dirs]
    pairs = []
    pairwise_reviews = []
    for i in range(len(dirs)):
        for j in range(i + 1, len(dirs)):
            a, b = dirs[i], dirs[j]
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
    return {'directions': reports, 'pairwise': pairs, 'pairwise_reviews': pairwise_reviews,
            'note': 'Text/structure triggers only; shared photo-led media requires semantic human review. Visual similarity still needs screenshots and judgement.'}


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
