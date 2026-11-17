#!/usr/bin/env python3
"""Smoke and adversarial regression for user-facing icon shortcuts."""
from pathlib import Path
import sys
sys.path.insert(0, str(Path(__file__).parent))
from validate_ui_icons import IconGlyphDetector, suspicious, validate_file

def scan(src: str):
    p=IconGlyphDetector();p.feed(src);p.close();return p.failures,p.svg_count

bad_cases={
 'arrow text': '<a href="/menu">Menü ↗</a>',
 'entity': '<a href="/menu">Menü &#x2197;</a>',
 'brand symbol': '<span class="logo">✳</span>',
 'emoji': '<button>❤️</button>',
 'css': '<style>.cta:after { content: "↗" }</style>',
 'js template': '<script>el.innerHTML = `<span>✨</span>`</script>',
 'svg text': '<svg viewBox="0 0 24 24"><text>✳</text></svg>',
 'nested entity': '<span>&amp;#x2197;</span>',
}
for kind,html in bad_cases.items():
    errors,_=scan(html)
    assert errors,f'expected to fail: {kind}'
valid_cases={
 'inline svg': '<a href="/menu">Menü <svg aria-hidden="true" focusable="false" viewBox="0 0 24 24"><path d="M4 12h16" /></svg></a>',
 'labelled icon button': '<button aria-label="Sepeti aç"><svg aria-hidden="true" viewBox="0 0 24 24"><circle cx="12" cy="12" r="6"/></svg></button>',
 'currency in text': '<span>₺40 · 5€</span>',
 'meaningful punctuation': '<p>Bugün: 3 + 2 = 5. Güzel bir gün!</p>',
}
for kind,html in valid_cases.items():
    errors,_=scan(html)
    assert not errors,f'expected to pass: {kind}, errors={errors}'
assert suspicious('şüphe İğne ä € 40 ₽')==[]
print(f'PASS: {len(bad_cases)} negative cases rejected, {len(valid_cases)} positive cases accepted')
