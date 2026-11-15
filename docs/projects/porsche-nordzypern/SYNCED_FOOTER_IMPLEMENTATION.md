# Porsche site 8 · Site-scoped synced Gutenberg footer infrastructure

**15 November 2026 · Source in draft PR #67, not deployed.** Existing live Studio plugin remains 0.23.1.

## Goal

Today the Porsche concept pages store duplicate native footer Groups at the bottom of each page, while the theme footer is hidden with CSS. Updating one copy does not update the others. The project needs one customer-editable WordPress **Synced Pattern** per website, rather than copying HTML/CSS or modifying unrelated Multisite blogs.

The editable pilot source already exists as **Porsche site 8, draft page 343** (`footer-design-lab`). Its single top-level `core/group` with class `pk-footer` contains the current native footer and image-source notices. The source draft was updated with Gutenberg List View metadata name `Gemeinsamer Footer | Entwurf`, via guarded site8 preview/update and exact read-back. **Backup `op20261115172930y56luy`.** It remains unpublished, and no published footer was replaced.

## Implemented in GitHub PR #67

A new Network Manager module `Network\Pattern_Sync` and two abilities:

| Ability | Type | Input / effect |
|---|---|---|
| `list-synced-patterns` | read-only, network admin | `{site_id:8}`, returns bounded native `wp_block` inventory and content hashes without revealing arbitrary page content |
| `create-synced-pattern` | write, network super-admin and **preview + confirmation** | `{site_id:8,source_post_id:343,title:"Porsche | Gemeinsamer Footer",slug:"porsche-gemeinsamer-footer",group_class:"pk-footer"}` |

The create action reads the **source in site 8 context**, finds **exactly one top-level native core/group** with matching class, serializes only that block (not the draft page H1/instructions), checks size and unsafe/HTML or nested pattern references, and fingerprints source content. Revalidation rejects stale source data or existing pattern slugs before any write. It then creates a real **published `wp_block` post** on site 8, which is editable via the ordinary WordPress Patterns UI.

**Important:** Publishing a `wp_block` makes the synced pattern available in the editor; it **does not** insert it into any public page. A separately approved site8 pilot page revision will insert `<!-- wp:block {"ref":PATTERN_ID} /-->` where the old footer Group was, after mobile/desktop comparison. No theme CSS or other site is touched.

Rollback saves a Network Manager backup, and protects a referenced pattern: if a page/post/template/another pattern contains a native `core/block` reference to the created ID, it **refuses rollback with HTTP 409** instead of silently breaking the published page. Remove the referencing blocks through authorized Gutenberg revisions first.

## QA record

- Pure, read-only **source invariant review: 17/17 passed** (ability exposure, guards, source isolation, group extraction, fingerprinting, stale/duplicate handling, preview/apply/rollback, referenced-pattern protection).
- PHP string, comment and bracket **lexical sanity** on the four affected code/test files found no unclosed tokens. **This is not `php -l` or WordPress integration testing.**
- Added integration tests in `packages/studio/tests/php/test-network-manager.php` for disposable Multisite temp blog; read-only preview, creation of `wp_block`, class-only extraction, duplicate slug refusal, original page preserved, guard against referenced-pattern removal, and successful rollback after removing the reference. **Tests written but not run.**
- PHP single-site/Multisite, PHPCS, plugin packaging, Node tests, editor UI E2E, site8 visual desktop/tablet/mobile and 100/100 editability scoring are still REQUIRED before deployment.

## Site8 migration after a separately tested plugin release

1. Verify that the installed plugin **actually registers** `list-synced-patterns` and `create-synced-pattern`; do not call a route that doesn't exist yet or use root-site pattern tools.
2. Read site8 draft 343 again, confirm legal source attribution and exact footer markup, and use `get-sync-preview` on the create ability. Confirm creation only after the plan shows **site 8 / page 343 / pk-footer**, no unrelated target.
3. Re-read `list-synced-patterns {site_id:8}` and confirm its title/slug/hash. Open the real Gutenberg editor and inspect the design visually.
4. Pilot **page 11 Service**: replace its last footer Group with the returned native reference block in one guarded revision; preserve all required source credits. Test on actual desktop/tablet/mobile and in editor, including the secondary menus and focus states.
5. If and only if the pilot is correct, migrate in small groups, retaining any page-specific credits outside the shared pattern. Confirm **exactly one visible footer** per page. Leave the theme's hidden footer and CSS unchanged until a separately tested full site-template migration.

## Related open issue

Porsche site8 still reports **`tr_TR`**, despite previous success responses from the old `configure-language de` action. The same draft PR #67 adds read-only per-blog locale diagnostics and fail-closed locale write status reporting. That code is **not live** and must be tested independently.

## Further safety QA · customer edits and saved content fidelity

- Added a **complete created pattern snapshot** to the backup: exact content SHA-256, title, slug, status and created post ID. The rollback refuses with `tfv_nm_pattern_edited` (HTTP 409) if the customer changed the synced pattern since creation, or if an old/incomplete backup cannot prove it is untouched. It continues to refuse removal while any site-local page/post/template/pattern references the ID.
- WordPress `wp_trash_post()` failure now returns a typed `WP_Error`, so the Network Manager rollback transaction does **not** remove the backup after a failed trash operation.
- A newly inserted pattern is checked against the exact planned content, title and slug. Unexpected mutations by on-save hooks are detected as `tfv_nm_pattern_insert_changed`, and the newly created *unused* wp_block is moved to Trash, with its ID and cleanup status returned for review.
- Each nested block must be a **registered Gutenberg block**; `core/html`, `core/freeform`, `core/shortcode`, `core/block`, `core/legacy-widget`, scripts, iframes and inline JS event handlers are rejected. The existing site8 footer draft uses registered Group/Heading/Paragraph blocks.
- Added disposable Multisite PHP scenarios for nested Classic HTML rejection, guarded write mutation, linked-pattern rollback refusal, editor changes after creation, incomplete backups and a successful clean rollback. **These tests remain written but unexecuted.** Structural code reviews are not equivalent to `php -l`, real WordPress integration, PHPCS, preview screenshot or editor test.
- WordPress guidance distinguishes site structure from user content: a **template part** is the ideal long-term home for a global footer, while a **Synced Pattern** remains a safe incremental solution for this website's current individually copied `pk-footer` groups. Plan a later template-part conversion only after reviewing the existing CSS which hides the current theme footer and comparing browser layouts. See https://wordpress.org/documentation/article/comparing-patterns-template-parts-and-reusable-blocks/.
- **Related live correction:** The fixed Porsche Newsroom sections on site8 configurator pages **193 (911), 194 (Taycan), 195 (Macan)** no longer falsely imply that no photos change with configurator selections. They clearly distinguish a static editorial gallery from the limited option-specific configurator reference images. Verified exact full Gutenberg source readbacks and unchanged image-rule counts. Rollback backups **`op20261115190430mjhifm`**, **`op20261115190437npcwzq`**, **`op20261115190444pjxjdc`**. No photo file changed.
