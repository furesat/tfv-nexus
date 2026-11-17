# Eight Typographic Composition Systems | Original Web Exercises

**Inspiration:** Kimberly Elam's *Typographic Systems of Design* (2007) is cited in the [AIGA teaching resource](https://teachingresource.aiga.org/project/typographic-and-grid-systems/). This is an independently written overview for the TFV web context. Book content and diagrams are NOT reproduced.

Do not confuse composition systems with visual styles. A Swiss-looking page can use axial or modular composition; a playful bakery can use radial or bilateral structure. The same CSS grid can contain multiple visual grammars.

| System | Organizing logic | Original web test | Accessibility and Gutenberg caution |
|---|---|---|---|
| Axial | Elements gather on/around one dominant line or shared axis | Off-center editorial title and aligned narrative anchors | Keep DOM/reading order stable on narrow viewports |
| Radial | Content relates outward from a central focus | Illustrated feature selector around a product | Provide normal ordered navigation/list as an equivalent |
| Dilatational | Repeated content forms expanding/contracting rings | Concentric product benefits or story timeline | Avoid decorative geometry being essential for understanding |
| Random | Apparent informal scattering under intentional control | Experimentally placed short headlines and media | Semantic hierarchy, contrast and focus stay predictable |
| Grid | Content follows regular rows/columns and alignments | Product comparison or Swiss editorial index | Avoid visual regrouping that changes logical reading order |
| Modular | Repeated units form larger variable structures | Magazine panels or adaptive catalog modules | Stack responsively without hiding controls/content |
| Transitional | Content flows organically without a rigid governing axis | Poetic editorial brand story with deliberate rhythm | Control line length, reading order and focus order |
| Bilateral | Content balances on symmetrical central organization | Formal invitation, signature campaign or heritage title | Prevent overly centered long-form body text |

## Exercise: same content, eight compositions
Choose one verified brief (e.g., three bakery products, description, prices and one CTA). Create **eight gray-box sketches** with the same content, no logos, colors or photos. Label the likely reading path. Select three structurally distinct options, test at 320/375/768/1440 CSS px, then choose type voice and semantic color logic. This trains the model to choose a structure instead of reskinning its default.

These diagrams are conceptual, not proof of responsive accessibility; test real UI and preserve WordPress native editing and customer save/reopen.
