# Known limitations and roadmap

## Known limitations (0.2.0)

**Language**
- Visitor-facing texts and collection names are translated to German (`languages/…de_DE.l10n.php`).
  The editor sidebar and the admin pages are English only for now.

**Content**
- The bundled demo images are original *illustrations*, not photography. Replace them with real photos.
- The demo contains no prices and no testimonials on purpose. Testimonial blocks stay invisible until real quotes are entered.

**Blocks**
- TFV blocks are rendered by the plugin. While it is deactivated they are hidden (content is kept).
- Timeline: several “only one open” timelines on the same page share one group.
- Hero video: implemented (autoplay muted loop, poster, pause button, reduced-motion) but not tested with a real video file.
- Gallery: “masonry” uses CSS columns (order runs top-to-bottom per column).
- Parallax and scroll progress need JavaScript; without it the content is simply static.
- Block bindings (`tfv/field`): server side complete, editor preview basic (no picker UI).
- RTL stylesheets are generated but were not reviewed.

**Design system**
- Presets style the theme through theme.json. Themes that hard-code colors in templates may not follow completely.
- The live preset preview shows a preset without token overrides.
- City Night is a fully dark design; native date pickers and select arrows keep the browser's light styling.

**AI / MCP**
- Abilities edit post/page content, not templates or template parts (header, footer).
- There is intentionally no ability to delete pages or collection entries.
- The activity log is an operational trail (last 200 entries), not a tamper-proof security log.

**Inquiry form**
- Sends e-mail only (no storage, no CRM, no CAPTCHA). Delivery depends on the host's mail setup.

## Not verified

- **tfvtech.art / ALL-INKL:** nothing was installed there. MySQL, the host's PHP configuration and mail delivery are untested.
- **WordPress 6.6–7.0 and PHP 7.4–8.2:** code is written and statically checked for PHP 7.4+ (PHPCompatibility),
  and falls back gracefully without the Abilities API, but tests ran only on WordPress 7.1.4 / PHP 8.3.
- **OAuth connection from ChatGPT/Claude** to Easy MCP AI on a public site (tested locally with an API token over real MCP).
- **Kadence Blocks:** coexistence and animation of Kadence blocks tested with row, column and advanced heading – not every Kadence block.
- **Assistive technology:** keyboard operation and automated audits were tested; no manual screen-reader session.
- **Browsers:** automated tests ran in Chromium only.

## Roadmap

**0.2 – Design depth**
- More blocks: before/after slider, tabs, advanced accordion/FAQ, animated counters, logo carousel, pricing table, image hotspots, sticky sections
- Light/dark switch for visitors, per-page preset override
- Mobile-specific spacing and typography controls on all blocks
- Complete German translation of editor and admin

**0.3 – Content & booking**
- Archive and single templates for collections, filtering/search in listings
- Availability/booking inquiry per room or tour, optional storage of inquiries with export
- Itinerary steps with images and maps

**0.4 – AI workflows**
- Abilities for header/footer/template parts and navigation
- Guided “build a site” skill (brief → sitemap → pages → collections) with review checkpoints
- Media search/selection helpers, alt-text checks, content QA ability

**1.0 – Commercial platform**
- Client onboarding wizard, multi-client management on Multisite
- Template versioning and safe pattern updates
- Update distribution (private update server), licensing, telemetry opt-in
