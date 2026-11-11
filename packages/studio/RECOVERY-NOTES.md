# TFV Dynamic Studio 0.3.0-rc1 (local recovery candidate)

This candidate was assembled on 2026-11-10 from the GitHub Actions installable TFV Dynamic Studio 0.2.0 artifact and the five-file Claude recovery archive supplied by the owner. It is **not** a verified WordPress production release and has **not** been merged or deployed.

## Included

- 23 advanced Gutenberg blocks registered through the recovered component library and PHP renderers.
- Standalone Gutenberg editor controls for nested content, custom rich text, images, logo galleries, repeaters, and server-side previews.
- Responsive Studio with device visibility, spacing and font controls and conditional server-side visibility.
- Progressive JavaScript enhancements and component CSS.
- Tab handling independent of nested tab groups, designed to keep content visible without JavaScript.

## Excluded intentionally

- Theme Builder class and related blocks: site header, mega menu and breadcrumbs.
- Theme template overrides, navigation/template-part automation and any production deployment.

## Verification executed in the sandbox

- `php -l` all PHP files in the candidate plugin (PHP 8.4).
- `node --check` all new JavaScript files (Node 22).
- PHP mock WordPress smoke suite covering 23 registrations, callback availability, safe CSS validation, visibility rules, and representative render output.
- Node mock Gutenberg suite covering 23 block editors and save modes, and responsive schema/selected state hooks.
- ZIP archive CRC integrity, versions, file presence and no Theme Builder PHP file.

## Not verified and release blockers

- No running WordPress site or Gutenberg browser E2E test was available.
- No Multisite upgrade or database migration test for this candidate has been run.
- No real Easy MCP AI integration test for the new blocks has been run.
- Runtime behavior of the newly reconstructed JS/CSS in the actual themes and Kadence Gutenberg environment remains unverified.
- A production release needs WCAG checks, keyboard/mobile checks in real browsers, and caching rules review for conditional logged-in/visitor content.
- The source has not been pushed to the GitHub repository. GitHub `main` remains on 0.2.0 plus the separately merged deployment workflow PR #3.

**Do not install this candidate directly on the live Multisite without backup and staging verification.**
