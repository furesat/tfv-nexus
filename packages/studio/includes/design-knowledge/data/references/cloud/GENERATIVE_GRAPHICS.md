# Seeded Original Graphics | Optional Module

Derived as a method from Anthropic's `algorithmic-art`: build a graphic *system* that expresses the brand through constrained, repeatable parameters. Only use when the requested output actually benefits from an illustration, pattern, motif, diagram or generative animation. Do not require artwork as an invented prerequisite.

1. Start with a client-specific concept: e.g., tow-truck tension cables as line geometry, a bakery's sesame density as seeded ellipses, or ocean current paths as parametric waves.
2. Choose reproducible seed and simple meaningful parameter ranges: amplitude, number of shapes, line width, flow angle, expansion and negative-space ratio.
3. Set shape constraints: fixed viewBox for SVG, internal bounds, safe text zones, responsive crops, single stroke grammar.
4. Produce original SVG paths/geometry by default for static assets. Use interactive canvas / p5 only where a dynamic visualization is actually requested and runtimes exist.
5. Preserve performance: number of nodes and repaint costs bounded, reduced-motion, image fallback, valid ALT or decorative aria-hidden, no icon glyph substitutions.
6. Compare multiple seeds in a design contact sheet, choose one for a business rationale. Don't use uncontrolled randomness as proof of uniqueness.

**No inherited templates:** Do not copy Anthropic-branded p5 viewer panels or bundles; no font binaries ship. Source inspiration and client artwork are distinct.
