# Original Micro-Icon Policy | Hard Quality Gate v1.1

## Intent
A visual design must not use Unicode emoji, dingbats, stars, arrows or novelty characters as a shortcut for an icon. The previous Kıvrık/FuresArt demo used glyphs like `✳` and `↗` as branding and CTA decoration; this is a known **anti-pattern**, not an endorsed component of this skill. This policy applies to generated websites, design specifications, mockups, patterns, navigation, buttons, icon-only controls, galleries, badges, trust rows, footers and CSS pseudo-elements.

## Hard rule
**Do not generate emoji or typographic glyphs as UI icons.** Ban both emoji and symbolic substitutes used decoratively: `✳`, `★`, `✦`, `✨`, `↗`, `↘`, `➜`, `→`, `↑`, `✓`, `✔`, `♥`, and similar. Do not evade this by using HTML entities, icon fonts, content strings, images of an emoji, CSS pseudo-element characters or emoji in SVG `<text>`. The rule concerns **icon usage**, not ordinary typographic content, mathematical signs, written quotations, currencies or product names where a symbol is meaningful text.

## Required replacement
Create a **small original vector icon** from functional intent and brand shape language:
1. Determine purpose (`open`, `external link`, `cart`, `add`, `menu`, `expand`, `close`, `favorite`, `check`, `logo mark`), and whether decorative or interactive.
2. Choose one family per interface: stroked or filled, one set of corner/terminal rules and weight. Default optical sizes 16, 20 or 24 CSS px; line stroke 1.75–2 for a 24×24 viewBox; do not silently turn icons into large illustrations.
3. For HTML use original **inline SVG** with `viewBox="0 0 24 24"`, `width="20" height="20"`, `fill="none"`, `stroke="currentColor"`, appropriate `stroke-linecap`/`stroke-linejoin` and concise vector `<path>`/`<circle>` shapes. For icons that should be editable WordPress assets, create a registered icon component or safely licensed SVG media in the standard editor, NOT unregistered raw HTML in a Gutenberg page.
4. Use CSS spacing and semantic text. An inline SVG inside a text-labeled button is decorative and should have `aria-hidden="true" focusable="false"`. An icon-only button needs an accessible name, minimum target consideration and visible keyboard focus.
5. Distinguish **generic action icons** (safe consistent strokes) from **brand motifs** (client-specific, independently drawn SVG silhouettes). Don't repeat the same sparkles for every brand. Use custom icon geometry that fits typography and art direction, without replicating proprietary icon sets.
6. State and contrast: icon color defaults to `currentColor`; test nontext contrast under applicable WCAG conditions; disabled/hover/focus states; no animated motion by default. Avoid external icon fonts, emoji sprite packs and mismatched icon libraries.

## Correct example: small SVG action icon
```html
<a class="product-link" href="/products">
  Ürünleri gör
  <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
    <path d="M5 12h13m-5-5 5 5-5 5"/>
  </svg>
</a>
```

## Correct example: icon-only control with accessible name
```html
<button type="button" aria-label="Sepeti aç" class="icon-button">
  <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
    <path d="M3 5h2l2.2 10h11.6l2-7H6m2 11h.01M18 19h.01"/>
  </svg>
</button>
```

## Negative example: NEVER ship
```html
<a href="/menu">Menü ↗</a>
<span class="brand-mark">✳</span>
<button aria-label="Favori">❤️</button>
```

## QA and validator
- Inspect visible HTML, generated JS strings, CSS pseudo-element content and SVG `<text>` for decorative Unicode tokens, including HTML entities and emoji sequences.
- Where HTML is available, run `python3 scripts/validate_ui_icons.py <path/to/index.html>` and resolve **every** reported issue before shipping. This validator catches common forbidden glyphs but does not prove uniqueness, semantics, keyboard operability or copyright safety. A PASS is only a static no-glyph check.
- For non-HTML targets review component trees manually. Never label an icon as `PASS` solely because it looks like a logo in a screenshot.
- If meaningful prose includes an arrow, preserve it only as clearly textual content where it isn't pretending to be an interactive icon. The static validator may conservatively flag it, requiring manual review or moving the wording into ordinary text.
