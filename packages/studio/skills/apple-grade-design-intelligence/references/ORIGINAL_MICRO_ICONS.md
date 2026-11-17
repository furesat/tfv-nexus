# Original SVG Micro-Icon Standard | TFV Nexus

## Why this exists
The Kıvrık and FuresArt examples used decorative glyphs such as ✳ and ↗ for brand sparkles and navigation. This is a GENERATION FAILURE, not a design motif to copy. Unicode glyph icons are dependent on fallback fonts, optical shape, baseline and platform rendering. They cause identical-looking sites and inconsistent brand details.

## Mandatory hard gate
NEVER use emojis, smileys, decorative Unicode glyphs, symbol stars, Unicode arrows or check marks as icons in UI, logos, CTAs, cards, product badges, navigation, footers, shopping carts, pseudo-elements or generated markup. Examples to reject include ✳, ✦, ✨, ★, ↗, ↘, →, ↑, ➜, ✓, ✔, hearts, emoji and their HTML-entity aliases. Do not evade this by rendering emoji as SVG text, icon fonts, CSS content, icon-like generated JS strings or rasterized emoji. Meaningful typography (quotes, arrows described in prose), currency, mathematics and product names are not UI icon usage.

## Required alternative: original small SVG icons
1. Define each icon's semantic purpose and placement before drawing: open, external link, add, cart, navigation, search, close, feedback or a brand-specific motif.
2. Draw an **original SVG geometry**, not a copied screenshot. Prefer inline SVG in ordinary HTML/CSS apps; in WordPress, use registered TFV icon block/component or a legitimately licensed SVG media asset editable through the standard editor. Never invent a non-existent Gutenberg block or add opaque Custom HTML solely to insert SVG.
3. Define a single coherent icon grammar: 24x24 viewBox, default 16/20/24 CSS px, consistent 1.75–2 stroke, cap and join, optical sizing, currentColor and semantic state colors.
4. Decorative icon beside readable text: aria-hidden="true", focusable="false". Icon-only control: real accessible name, valid button/link behavior, keyboard and focus visibility.
5. Run applicable non-text color contrast checks and review every state at 320/375/768/1024/1440 CSS px. Avoid meaningless looping icon animations.
6. Brand motifs must be distinguishable and specific to the client; do not inject the same generic sparkle icon into every project.

## Correct
```html
<a href="/menu" class="menu-link">Menüye git
  <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor"
       stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"
       aria-hidden="true" focusable="false"><path d="M4 12h15m-6-6 6 6-6 6"/></svg>
</a>
```

## Incorrect
```html
<a href="/menu">Menü ↗</a>
<span class="brand-mark">✳</span>
<button aria-label="Favori">❤️</button>
```

## Release checklist (blocking)
- [ ] No emoji/smiley or typographic glyph acting as an icon in HTML/CSS/JS/Gutenberg.
- [ ] Icons are small, purposeful, original/licensed vector shapes; no emoji rendered as images.
- [ ] One visual family, coherent strokes, correct sizes and semantic color.
- [ ] Labels, keyboard focus, disabled and error states are accessible.
- [ ] Source icon licensing and exact WordPress editing method are verified.
- [ ] HTML anti-glyph validator run where available; real visual review separate.

The ChatGPT portable Skill includes a Python stdlib validator for common glyph substitutes. This document defines the policy even where the validator is not installed. Do not falsely claim all decorative glyphs can be mechanically recognized with complete accuracy.
