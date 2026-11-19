#!/usr/bin/env python3
"""Specialist perspectives of one accountable director, plus task-aware activation.

These are role procedures that ONE model (or a human team) follows in sequence.
They are not independent agents. The manifest handoff roles from 2.1 stay valid:
each specialist maps to the legacy role that owns its handoff record.
"""
import re
import unicodedata

SPECIALISTS = {
    'creative-director': {
        'title': 'Creative Director',
        'accountable_for': 'Single accountable decision, direction choice, resolving dissent.',
        'challenges': 'Is this direction specific to this brand, or a portfolio habit or category formula?',
        'legacy_roles': ['master-director'],
        'references': ['references/intelligence/DESIGN_PIPELINE.md', 'references/ARCHITECTURE_LAB.md'],
    },
    'brand-strategist': {
        'title': 'Brand Strategist',
        'accountable_for': 'Positioning, brand traits backed by evidence, distinctive assets, authenticity.',
        'challenges': 'Which true brand fact makes this choice ours and not a competitor\'s?',
        'legacy_roles': ['emotion-strategist'],
        'references': ['references/intelligence/PURPOSE_BRIEF.md', 'references/cloud/BRAND_SOUL_AND_CONVERSION.md'],
    },
    'behavioral-researcher': {
        'title': 'Behavioral Psychology Researcher',
        'accountable_for': 'Attention, cognitive load, perceived risk, decision support; evidence strength and limits.',
        'challenges': 'Is this effect replicated, and does it transfer to this audience and situation?',
        'legacy_roles': ['evidence-analyst'],
        'references': ['references/evidence-library/README.md'],
    },
    'ux-researcher': {
        'title': 'UX Researcher',
        'accountable_for': 'Audience segments, needs, barriers, assumptions to test, research plan.',
        'challenges': 'Which audience assumption is inferred rather than known, and how will it be tested?',
        'legacy_roles': ['evidence-analyst'],
        'references': ['references/intelligence/PURPOSE_BRIEF.md'],
    },
    'conversion-strategist': {
        'title': 'Conversion Strategist',
        'accountable_for': 'Value proposition, decision path, friction, honest persuasion, experiment hypotheses.',
        'challenges': 'Does the design make the useful decision easier, without manipulation?',
        'legacy_roles': ['experience-conversion-designer'],
        'references': ['references/intelligence/ETHICAL_PERSUASION.md', 'references/HOSPITALITY_EXPERIENCE_EVIDENCE.md'],
    },
    'information-architect': {
        'title': 'Information Architect',
        'accountable_for': 'Content order, navigation labels, wayfinding, scene sequence.',
        'challenges': 'Can a visitor predict where each label leads and find price, terms and contact?',
        'legacy_roles': ['architecture-director'],
        'references': ['references/SCENE_ARCHITECTURE.md'],
    },
    'visual-artist': {
        'title': 'Visual Artist',
        'accountable_for': 'Composition, rhythm, intentional asymmetry, visual storytelling, artistic risk.',
        'challenges': 'Is this composition memorable for a reason, or safe because it is familiar?',
        'legacy_roles': ['narrative-editor', 'architecture-director'],
        'references': ['references/DESIGNERS_EYE.md', 'references/VISUAL_DNA_PROTOCOL.md'],
    },
    'image-art-director': {
        'title': 'Image Art Director',
        'accountable_for': 'Subject, light, crop, mobile focal point, rights and proof value of every image.',
        'challenges': 'Does this image prove the promise, and do we have the rights?',
        'legacy_roles': ['image-art-director'],
        'references': ['references/studio/IMAGE_ART_DIRECTOR.md', 'references/PHOTO_TO_SITE_ROUTE.md'],
    },
    'typography-director': {
        'title': 'Typography Director',
        'accountable_for': 'Type construction, roles, readability, locale glyphs, licensing.',
        'challenges': 'Is the type congruent with brand traits and readable for this audience in every locale?',
        'legacy_roles': ['typography-director'],
        'references': ['references/TYPOGRAPHY_DIVERSITY_PROTOCOL.md', 'references/TYPOGRAPHY_IS_COMPOSITION.md'],
    },
    'color-specialist': {
        'title': 'Color Specialist',
        'accountable_for': 'Colour architecture, semantic tokens, contrast, cultural meaning checks.',
        'challenges': 'Is the palette grounded in brand evidence and contrast tests, not colour-emotion myths?',
        'legacy_roles': ['color-director'],
        'references': ['references/color-intelligence/PALETTE_INTELLIGENCE.md'],
    },
    'interaction-designer': {
        'title': 'Interaction Designer',
        'accountable_for': 'States, feedback, motion meaning, reduced motion, recovery paths.',
        'challenges': 'What happens on error, empty, loading, success and back navigation?',
        'legacy_roles': ['interaction-engineer'],
        'references': ['references/studio/BROWSER_PROTOCOL.md'],
    },
    'accessibility-expert': {
        'title': 'Accessibility Expert',
        'accountable_for': 'WCAG 2.2 AA floor, keyboard, screen reader, reflow, targets, cognitive accessibility.',
        'challenges': 'Who is excluded by this choice, and what is the accessible equivalent?',
        'legacy_roles': ['quality-challenger'],
        'references': ['references/ACCESSIBILITY_DELIVERY.md'],
    },
    'design-engineer': {
        'title': 'Design Engineer',
        'accountable_for': 'Semantic HTML, tokens, responsive CSS, performance budget, progressive enhancement, maintainability.',
        'challenges': 'Can this be built, maintained and edited without breaking the experience or performance?',
        'legacy_roles': ['interaction-engineer'],
        'references': ['references/studio/WORDPRESS_ADAPTER.md', 'references/extended-research/every-layout-axioms.md'],
    },
    'quality-director': {
        'title': 'Quality Director',
        'accountable_for': 'Strongest plausible failure, evidence labelling, repair loop, honest delivery state.',
        'challenges': 'What is the strongest reason this fails, and is every claim labelled with its real evidence type?',
        'legacy_roles': ['quality-challenger'],
        'references': ['references/intelligence/EVALUATION_RUBRIC.md', 'references/studio/QUALITY_REPAIR_LOOP.md'],
    },
}

ORDER = list(SPECIALISTS)
SUBSTANTIAL_KINDS = {'new-site', 'redesign', 'audit'}

TAG_KEYWORDS = {
    'hospitality': ['hotel', 'otel', 'gasthaus', 'pension', 'resort', 'lodge', 'chalet', 'villa', 'weingut', 'weinstube', 'winery', 'vineyard', 'konaklama', 'zimmer', 'guesthouse'],
    'luxury': ['luxury', 'luxus', 'luks', 'premium', 'five-star', '5-star', 'boutique hotel', 'exclusive'],
    'restaurant': ['restaurant', 'restoran', 'bistro', 'dining', 'cafe', 'brasserie', 'lokanta', 'trattoria'],
    'tours': ['tour operator', 'tour ', 'tours', 'excursion', 'travel agency', 'reise', 'tur '],
    'older-adults': ['older customer', 'older adult', 'older people', 'older traveller', 'older traveler', 'senior', '60+', '65+', '70+', 'retiree', 'altere', 'aeltere', 'yasli', 'emekli'],
    'professional-services': ['law firm', 'lawyer', 'attorney', 'accountant', 'tax advis', 'consultant', 'consultancy', 'kanzlei', 'steuerber', 'advisory', 'architect office', 'notary', 'avukat', 'musavir'],
    'retail-ecommerce': ['shop', 'store', 'e-commerce', 'ecommerce', 'online sales', 'retail', 'magaza'],
    'experimental-cultural': ['experimental project', 'experimental cultural', 'creative project', 'experimental piece', 'experimental website', 'art project', 'gallery', 'museum', 'festival', 'exhibition', 'cultural project', 'cultural institution', 'sound-art', 'sound art', 'avant-garde', 'kunstprojekt', 'sanat projesi'],
    'booking': ['booking', 'reservation', 'reserve', 'rezerv', 'buchung', 'book a table', 'direct booking', 'registration', 'sign up for sessions'],
    'lead-generation': ['lead', 'inquiry', 'enquiry', 'consultation request', 'anfrage', 'qualified'],
    'product-sales': ['product sales', 'sell products', 'sells', 'checkout', 'purchase', 'online sales'],
    'pricing': ['price', 'pricing', 'rate table', 'rates', 'fee', 'fiyat', 'preis', 'tariff'],
    'multilingual': ['multilingual', 'bilingual', 'languages', 'de/tr', 'de,tr', 'english and german'],
    'brand-existing': ['redesign', 'existing brand', 'rebrand', 'current site'],
    'expressive-priority': ['prioritizing artistic', 'prioritising artistic', 'itself an artistic', 'expression over', 'artistic piece'],
    'people-photography': ['guide', 'host', 'team', 'our people', 'advisers', 'advisors'],
}


def norm(value):
    s = unicodedata.normalize('NFKD', str(value).casefold()).replace('ı', 'i')
    return ''.join(c for c in s if not unicodedata.combining(c))


LANGUAGES = ['english', 'german', 'deutsch', 'turkish', 'turkce', 'italian', 'italiano', 'dutch', 'nederlands', 'french', 'francais', 'spanish', 'espanol', 'greek', 'arabic', 'russian', 'polish']


def infer_tags(text):
    """Keyword and pattern hints only. The plan must confirm or correct tags from the actual brief."""
    s = ' ' + norm(text) + ' '
    tags = {tag for tag, words in TAG_KEYWORDS.items() if any(w in s for w in words)}
    if re.search(r'(aged|ages|age)\s*(6\d|7\d|8\d)|\b(6\d|7\d)\s*(to|-|bis|ile)\s*(7\d|8\d|9\d)\b|\b(6\d|7\d)\s*(years|jahre|yas)', s):
        tags.add('older-adults')
    if sum(bool(re.search(r'\b' + lang + r'\b', s)) for lang in LANGUAGES) >= 2:
        tags.add('multilingual')
    if 'product-sales' in tags and ('shop' in s or 'online' in s or 'store' in s):
        tags.add('retail-ecommerce')
    return sorted(tags)


def select_specialists(kind, tags=(), flags=None, mode='standard', required=()):
    """Return ordered specialist IDs to activate for this task.

    Substantial work (new-site, redesign, audit) activates the whole studio. Narrow work
    activates the owners of the decision plus the accessibility floor and the quality director.
    """
    flags = flags or {}
    tags = set(tags)
    if kind in SUBSTANTIAL_KINDS:
        chosen = set(ORDER)
    else:
        chosen = {'creative-director', 'accessibility-expert', 'quality-director'}
        by_kind = {
            'repair': {'design-engineer', 'interaction-designer'},
            'typography': {'typography-director', 'brand-strategist'},
            'color': {'color-specialist', 'brand-strategist'},
            'interaction': {'interaction-designer', 'design-engineer', 'ux-researcher'},
        }
        chosen |= by_kind.get(kind, set())
        if flags.get('photos'):
            chosen.add('image-art-director')
        if tags & {'booking', 'lead-generation', 'product-sales', 'pricing'}:
            chosen |= {'conversion-strategist', 'behavioral-researcher'}
        if tags & {'older-adults', 'multilingual'}:
            chosen.add('ux-researcher')
        if tags & {'luxury', 'brand-existing'}:
            chosen.add('brand-strategist')
        if mode == 'experimental' or tags & {'experimental-cultural', 'expressive-priority'}:
            chosen.add('visual-artist')
    for role in required:
        if role not in SPECIALISTS:
            raise ValueError('unknown specialist ' + role)
        chosen.add(role)
    return [r for r in ORDER if r in chosen]


def lead_specialists(tags, mode='standard'):
    """Who leads the critique for this context. Leadership changes emphasis, not accountability."""
    tags = set(tags)
    if mode == 'experimental' or tags & {'experimental-cultural', 'expressive-priority'}:
        return ['visual-artist', 'creative-director']
    if tags & {'booking', 'lead-generation', 'product-sales'}:
        return ['conversion-strategist', 'creative-director']
    return ['creative-director', 'brand-strategist']


if __name__ == '__main__':
    import json
    import sys
    text = ' '.join(sys.argv[1:]) or 'Luxury hotel seeking direct reservations'
    tags = infer_tags(text)
    print(json.dumps({'tags': tags, 'specialists': select_specialists('new-site', tags), 'lead': lead_specialists(tags)}, indent=2))
