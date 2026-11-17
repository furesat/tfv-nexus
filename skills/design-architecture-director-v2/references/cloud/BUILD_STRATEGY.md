# Build Strategy: Plain HTML vs Component App

Method research: Anthropic `web-artifacts-builder`. This Skill adapts the workflow without imposing a vendor-specific HTML artifact toolchain.

**Choose the simplest appropriate medium:**
- Brand site or static microsite: semantic HTML + CSS tokens + minimal JS, using native anchor/buttons/forms, responsive images and SVG, deployable on static hosts.
- Reusable product with multiple screens/state: component architecture and state management (React/Vue/Svelte) only when available/needed.
- WordPress Gutenberg: actual installed registered blocks, theme.json editable tokens, InnerBlocks and client-role save/reopen verification, not a disguised monolithic HTML block.
- Static poster/illustration: PNG/PDF only when the user actually asks for a rendered graphic rather than a working site.

**State contract:** Every clickable surface has a real action. Include default, hover, focus-visible, disabled, busy, error, empty and success behavior as relevant. Label fictional demo transactions clearly and never simulate real service contact or rescue dispatch without a backend.

**Presentation order:** original design philosophy → real content hierarchy → gray-box composition → tokens and type families → components → responsive implementation → test screenshot and interaction → targeted refinement. Put tangible output first; avoid elaborate speculative frameworks when a one-file site works.
