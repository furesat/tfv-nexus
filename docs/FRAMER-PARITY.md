# Framer effects in TFV Studio – parity plan

Goal: every effect a Framer site offers is available in TFV Studio, set by hand in the block sidebar (TFV Studio → Animation panel on any block) and by AI through the same block attribute (`tfvAnimation`). Editability stays 100: no Custom HTML, no hand-written CSS, no hidden code.

Rules

- We rebuild the **effects**, not Framer's code, templates or assets. Framer's editor and runtime are proprietary; an effect (a fade, a ticker, a parallax) is not. Where an open-source library helps (Motion, MIT), its licence goes into `THIRD-PARTY-NOTICES.md` first.
- Plain CSS where possible (scroll-driven animations, individual transform properties), the small `animations.js` only where CSS cannot do it.
- Every effect respects `prefers-reduced-motion`, can be switched off on mobile, and is off site-wide with TFV Studio → Animations.

| Framer effect | TFV Studio | Status |
|---|---|---|
| Appear (fade, slide, scale, blur, on load / in view, delay, stagger, replay) | Entrance: 14 presets, trigger, delay, duration, easing, stagger, replay | done |
| Hover / press effects | Hover: lift, scale, zoom, glow, float, tilt, brighten, desaturate, outline, image pan; strength, duration | done; press effect **0.12.2** |
| Loop (float, pulse, spin, wiggle, bounce) | Loop effect, duration, strength; combines with hover | **0.11.8** |
| Scroll speed (parallax) | Parallax strength | done |
| Scroll transforms (opacity, scale, rotate, position linked to scroll) | Scroll effect: zoom, drift, rotate, fade, cinematic; start/end | done; custom from/to values **0.12.2** |
| Sticky | Core: Group → Position → Sticky | done (core) |
| Scroll progress bar | `tfv/scroll-progress` block | done |
| 3D tilt / depth | Hover tilt, `tfv/depth-scene` | done |
| Ticker / marquee (logos, text, images, pause on hover, direction, speed) | Ticker: left/right, speed, pause on hover, on any Row or Group | **0.11.9** |
| Text effects (appear by letter, word or line; typewriter) | Text effect: word by word, line by line (0.12.4), letter by letter, typewriter; timing | done |
| Number counter (count up in view) | Count up numbers, counting time; keeps the typed format | **0.11.11** |
| Custom cursor, magnetic buttons | Magnetic (per block, strength); Settings → Cursor: dot or ring | **0.12.1** |
| Draggable / slideshow, carousel | Gallery slider | partly |
| Mask / clip reveal | Entrance `reveal`, `wipe-left`, `wipe-right` | done |
| Page transitions | Settings → Page transitions: fade, slide up, zoom, duration (view transitions) | **0.12.0** |
| Overlays / modals | Group → Open as pop-up (centre, side panel), opened by links to its anchor | **0.12.3** |
| Variants (click to switch states) | Flip card on hover or click (0.12.8); core Details, Accordion, Tabs | done for the common cases |

Order: ticker → text effects → counter → page transitions → cursor and magnetic → press state and free scroll values → variants and overlays.

## Round two (0.15.0) – from Framer Academy's animation lessons

Source: https://www.framer.com/academy/topics/animations (44 lessons, read 2026-11-14).

| Framer lesson | TFV Studio | Status |
|---|---|---|
| Build an expanding article stack | Group → Stack the blocks inside on scroll (top distance, offset; earlier cards shrink) | **0.15.0** |
| Play a video on scroll | Video → Play the video with the scroll | **0.15.0** |
| Set up custom cursors (labels) | Cursor label on any block (text follows the pointer) | **0.15.0** |
| Master transitions and easing (springs) | Easing: Spring (bouncy), Spring (soft), as CSS `linear()` | **0.15.0** |
| Animate text (scroll highlight, seen on showcase sites) | Text effect: Words light up while scrolling | **0.15.0** |
| Fade the edges of a Ticker | Ticker edge fade | done (0.12.5) |
| Scale a clipped image on hover | Hover: zoom, image pan | done |
| Make elements revolve | Loop: spin | done |
| Create a fixed footer reveal | Group → Reveal from behind (footer) | **0.17.0** |
| Use the Drag Effect | Draggable (springs back), mouse only | **0.16.0** |
| Animate vector paths | – | open (needs editable SVG) |

## Round three (0.16.0) – effects common on Framer showcase sites

| Effect | TFV Studio | Status |
|---|---|---|
| Horizontal scroll section (scroll down, cards move sideways) | Group → Scroll the blocks inside sideways (block width) | **0.16.0** |
| Image trail (images follow the cursor) | Group → Image trail (its own image blocks) | **0.16.0** |
| Text scramble / decode | Text effect: Scramble | **0.16.0** |

