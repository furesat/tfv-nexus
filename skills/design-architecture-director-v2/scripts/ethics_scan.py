#!/usr/bin/env python3
"""Ethical persuasion gate: dark-pattern triggers in plans and HTML (EN/DE/TR).

Plan mode checks the claims register and persuasion tactics. HTML mode flags
countdowns, scarcity and activity notices, confirmshaming, pre-checked add-ons and
struck-through 'was' prices. A finding inside an element carrying
data-claim-source="..." (pointing to real data) is downgraded to INFO, because
true, sourced urgency is allowed. Regex triggers cannot prove deception or honesty;
a human still checks the data source. Not legal advice.

  python3 scripts/ethics_scan.py --html index.html
  python3 scripts/ethics_scan.py --plan design-plan.json
"""
import argparse
import json
import re
import sys
from pathlib import Path

BANNED_TACTICS = {
    'fake-countdown': 'Timer not tied to a real deadline (EV-ETH-01).',
    'fake-scarcity': 'Low-stock or availability message not driven by live data (EV-ETH-01).',
    'fake-social-proof': 'Invented reviews, counters or activity notices (EV-ETH-01, EV-ETH-06).',
    'fake-reviews': 'Reviews without genuine provenance (EV-ETH-06).',
    'confirmshaming': 'Guilt-laden decline wording (EV-ETH-02).',
    'sneak-into-basket': 'Adding items the user did not choose (EV-ETH-01).',
    'preselected-addons': 'Pre-ticked paid extras or consent (EV-ETH-04).',
    'hidden-costs': 'Mandatory fees revealed late (EV-ETH-04, R-01).',
    'drip-pricing': 'Price revealed in increments through the flow (EV-ETH-04).',
    'forced-registration': 'Account required where not necessary (EV-ETH-02).',
    'hard-cancellation': 'Cancellation harder than sign-up (EV-ETH-04).',
    'forced-continuity': 'Silent conversion from trial to paid (EV-ETH-04).',
    'disguised-ads': 'Ads styled as content or navigation (EV-ETH-01).',
    'trick-questions': 'Confusing double negatives in consent (EV-ETH-02).',
    'nagging': 'Repeated interruptions after a decline (EV-ETH-02).',
    'bait-and-switch': 'Advertised offer unavailable or replaced (EV-ETH-04).',
    'fake-discount': '"Was" price without documented 30-day lowest price (EV-ETH-06).',
}
CLAIM_TYPES = {'social_proof', 'testimonial', 'rating', 'award', 'statistic', 'scarcity', 'urgency', 'price', 'discount', 'guarantee', 'credential', 'heritage', 'availability', 'other'}
CLAIM_SOURCES = {'USER_GIVEN', 'VERIFIED_EXTERNAL', 'OBSERVED', 'LIVE_DATA', 'PLACEHOLDER', 'INVENTED'}

# A decline option that blames or mocks the visitor (EN/DE/TR). Kept deliberately
# specific: plain "No thanks" or "Nein danke" is fine; guilt about money is not.
_DECLINE = r"(?:no,? thanks?|no thank you|nope|nein,? danke|nein|hayır,? teşekkürler|hayır,? teşekkür ederim|hayır|istemiyorum)"
CONFIRMSHAMING = (
    r"(no thanks,? i (?:don't|do not) (?:want|like|care)"
    r"|i (?:prefer|would rather|'d rather) (?:to )?pay (?:more|full price|the full price)"
    r"|i (?:don't|do not) (?:like|want to) sav(?:e|ing) money"
    r"|nein danke,? ich (?:will|möchte|brauche) (?:nicht|keine?)"
    r"|ich (?:bezahle|zahle) lieber (?:mehr|den vollen preis|voll)"
    r"|ich (?:verzichte|pfeife) (?:gerne |lieber )?auf (?:den |meinen )?(?:rabatt|ersparnis|vorteil|bonus)"
    r"|ich (?:will|möchte|mag) (?:kein geld sparen|nicht sparen|keinen rabatt)"
    r"|hayır,? (?:istemiyorum|indirim istemiyorum)"
    r"|(?:daha fazla|tam fiyat|tam fiyatı) ödemeyi tercih ederim"
    r"|(?:indirim|tasarruf|para biriktirmek) (?:istemiyorum|sevmem|sevmiyorum)"
    r"|" + _DECLINE + r"[^<]{0,40}(?:pay more|full price|mehr (?:be)?zahl|vollen preis|daha fazla öde|tam fiyat))"
)
# Paid extras, consent and marketing next to a pre-ticked box (EN/DE/TR), or a price.
ADDON_WORDS = re.compile(
    r"(newsletter|marketing|insurance|insure|protection|addon|add-on|add on|\badd\b|extra|upgrade|premium|donat|\btip\b|"
    r"versicherung|schutz|zusatz|hinzufügen|dazubuchen|dazu buchen|spende|werbung|einwillig|"
    r"bülten|bulten|sigorta|koruma|\bekle\b|ek hizmet|bağış|bagis|consent|"
    r"[€$£₺]\s*\d|\d+(?:[.,]\d+)?\s*(?:€|eur\b|usd\b|\$|£|tl\b|₺))",
    re.IGNORECASE)
_CHECKBOX = re.compile(r'<input\b(?=[^>]*type=["\']?checkbox)(?=[^>]*\bchecked\b)[^>]*>', re.IGNORECASE)
_TAGS = re.compile(r"<[^>]+>")


def _label_context(html, m):
    """Text a visitor reads with this checkbox: its attributes, an enclosing
    <label>, a <label for=id>, and the text right after the box."""
    tag = m.group(0)
    parts = [tag.strip('<>/')]  # keep name/value/aria attributes readable after tag stripping
    before = html[max(0, m.start() - 600):m.start()].lower()
    open_at = before.rfind('<label')
    if open_at >= 0 and '</label>' not in before[open_at:]:
        end = html.lower().find('</label>', m.end())
        if end >= 0:
            parts.append(html[m.end():end])
    ident = re.search(r'\bid=["\']?([^"\'\s>]+)', tag)
    if ident:
        lab = re.search(r'<label\b[^>]*\bfor=["\']?' + re.escape(ident.group(1)) + r'["\'\s>][^>]*>(.*?)</label>', html, re.I | re.S)
        if lab:
            parts.append(lab.group(1))
    if len(parts) == 1:  # no label: read what follows the box
        parts.append(html[m.end():m.end() + 160])
    return _TAGS.sub(' ', ' '.join(parts))


def _preselected(html):
    for m in _CHECKBOX.finditer(html):
        context = _label_context(html, m)
        if ADDON_WORDS.search(context):
            yield m, context


PATTERNS = [
    ('countdown', 'BLOCKER', r'(countdown|count-down|data-timer|class="[^"]*timer)'),
    ('countdown-copy', 'BLOCKER', r'(offer ends in|deal ends in|expires in|endet in|angebot endet|bitmesine|sona eriyor|son \d+ saat)'),
    ('scarcity', 'BLOCKER', r'(only \d+ (left|rooms?|seats?|tables?|spots?)|just \d+ left|nur noch \d+|son \d+ (oda|koltuk|ürün|urun|masa))'),
    ('activity', 'BLOCKER', r'(\d+ (people|others|guests) (are )?(viewing|looking|booked)|\d+ personen (sehen|schauen|haben gebucht)|\d+ kişi (bakıyor|inceliyor|rezervasyon))'),
    ('confirmshaming', 'BLOCKER', CONFIRMSHAMING),
    ('struck-price', 'REVIEW', r'<(del|s)\b[^>]*>\s*[€$£₺]?\s*\d'),
    ('late-fees', 'REVIEW', r'(fees may apply|plus fees|zzgl\. (gebühren|servicegebühr)|ek ücret(ler)? uygulanabilir)'),
]


def scan_html(html):
    findings = []
    for kind, sev, pat in PATTERNS:
        for m in re.finditer(pat, html, flags=re.I):
            window = html[max(0, m.start() - 400):m.start()]
            last_open = window.rfind('<')
            context_tag = window[last_open:] if last_open >= 0 else ''
            sourced = 'data-claim-source=' in context_tag or 'data-claim-source=' in html[m.start():m.start() + 200].split('>')[0]
            line = html.count('\n', 0, m.start()) + 1
            findings.append({'kind': kind, 'severity': 'INFO' if sourced else sev, 'line': line, 'match': m.group(0)[:80],
                             'note': 'data-claim-source present; verify the live data' if sourced else BANNED_TACTICS.get({'countdown': 'fake-countdown', 'countdown-copy': 'fake-countdown', 'scarcity': 'fake-scarcity', 'activity': 'fake-social-proof', 'confirmshaming': 'confirmshaming', 'preselected': 'preselected-addons', 'struck-price': 'fake-discount', 'late-fees': 'hidden-costs'}[kind], '')})
    for m, context in _preselected(html):
        findings.append({'kind': 'preselected', 'severity': 'BLOCKER', 'line': html.count('\n', 0, m.start()) + 1,
                         'match': re.sub(r'\s+', ' ', _TAGS.sub(' ', context.replace(m.group(0), ' '))).strip()[:80], 'note': BANNED_TACTICS['preselected-addons']})
    return findings


def scan_plan(plan):
    errors, warnings = [], []
    stage = plan.get('stage', 'PLAN')
    for c in plan.get('claims', []):
        cid = c.get('id', '?')
        if c.get('type') not in CLAIM_TYPES:
            errors.append(f'claim {cid}: unknown type {c.get("type")}')
        src = c.get('source')
        if src not in CLAIM_SOURCES:
            errors.append(f'claim {cid}: unknown source {src}')
        if src == 'INVENTED':
            errors.append(f'claim {cid}: invented claims are never allowed (R-04/R-05)')
        if src == 'PLACEHOLDER':
            if c.get('visible_label') is not True:
                errors.append(f'claim {cid}: placeholder must be visibly labelled as placeholder')
            if stage == 'RELEASE_CANDIDATE':
                errors.append(f'claim {cid}: placeholder cannot ship in a release candidate')
        if c.get('type') in ('scarcity', 'urgency', 'availability') and src not in ('LIVE_DATA', 'PLACEHOLDER'):
            errors.append(f'claim {cid}: scarcity/urgency must come from LIVE_DATA (R-05)')
        if c.get('type') in ('social_proof', 'testimonial', 'rating', 'award', 'statistic', 'discount', 'credential', 'heritage') and src in ('USER_GIVEN', 'VERIFIED_EXTERNAL', 'OBSERVED', 'LIVE_DATA') and not c.get('evidence_ref'):
            errors.append(f'claim {cid}: {c.get("type")} needs evidence_ref (source, verification method, prior price)')
    for t in plan.get('persuasion', []):
        tid = str(t.get('tactic', '')).casefold()
        if tid in BANNED_TACTICS:
            errors.append(f'persuasion tactic {tid} is a dark pattern: {BANNED_TACTICS[tid]}')
        elif not t.get('honest_basis'):
            warnings.append(f'persuasion tactic {tid} lacks honest_basis')
    return errors, warnings


def main(argv=None):
    p = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    g = p.add_mutually_exclusive_group(required=True)
    g.add_argument('--html')
    g.add_argument('--plan')
    a = p.parse_args(argv)
    if a.html:
        f = scan_html(Path(a.html).read_text(encoding='utf-8'))
        blockers = [x for x in f if x['severity'] == 'BLOCKER']
        print(json.dumps({'status': 'FAIL' if blockers else 'PASS_WITH_REVIEW' if f else 'PASS', 'findings': f,
                          'note': 'Pattern triggers, not proof of deception or honesty. Not legal advice.'}, indent=2, ensure_ascii=False))
        return 1 if blockers else 0
    errors, warnings = scan_plan(json.loads(Path(a.plan).read_text(encoding='utf-8')))
    print(json.dumps({'status': 'FAIL' if errors else 'PASS', 'errors': errors, 'warnings': warnings}, indent=2, ensure_ascii=False))
    return 1 if errors else 0


if __name__ == '__main__':
    sys.exit(main())
