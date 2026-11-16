# TFV Nexus Native MCP: 0.24.0-rc1

**Release state: functional release candidate. Not a production sign-off or full
Easy MCP feature-parity claim. No live deployment, cutover or merge performed.**

Baseline: `furesat/tfv-nexus` main `5fe9be4f94e353f23badf5f109acbfd4ad3b7421`.
PR #68 was already merged. The entire local snapshot matched GitHub blob hashes;
its reconstructed Git tree was `d4ae57105e0cea45bd0912ae09ceb82d3833ded3`.
Upstream: Easy MCP AI 2.4.1, `5ec3612afde0b6226348002faa99ce53996585e9`.
941 runtime files are pinned; 360 statically named tools, 15 resources and one
local skill component are inventoried separately. Those
counts include optional/conditional tools and do not mean all are exposed or tested.

## Implemented

- Independent bundled `TFV_Native_MCP` runtime, OAuth/key ring/storage/routes/hooks,
  WordPress Abilities bridge and native brand. Studio remains one plugin.
- Root-only MCP/OAuth endpoint, explicit integer `site_id`, nested-site enforcement,
  exception recovery, and restoration even after a handler over-restores blog state.
- Network AI Control Center: actor grants, future-site inclusion, read/write policy,
  tool/module switches, per-site narrowing, site management, encrypted optional
  provider setup, redacted approvals, central audit and guarded legacy retirement.
- Owner Autopilot for enrolled Super Admin actors; current WordPress capabilities,
  site grants and original token scopes remain mandatory. No grant expands a token.
- Main-site authentication; per-site content-bearing audit/history/approval storage.
  Central audit contains site-tagged operation metadata, not other sites' content.
- Resource reads/listing also intersect equivalent tool scopes, main-site grants,
  per-site restrictions and capabilities; unknown unscoped resources fail closed.
  Content resource reads require central audit availability. Resources remain
  main-site scoped; selected-site data is available through the site-bound tools.
- Bounded REST allowlist, controlled in-process WP-CLI and exact critical-action
  approvals. Code/privilege/destructive operations and production deployments are
  separately protected. Browser approvals cannot be issued by an OAuth caller.
- One-use private ZIP ingress for private repository artifacts, checksum/version
  checks, ZIP validation, installed-tree stale checks, private verified backups,
  atomic lock, durable recovery manifest, full installed-file comparison, separate
  runtime health probe and verified rollback/network activation preservation.
- Parallel migration: no copying/widening legacy OAuth grants, no deletion of legacy
  records. Retirement requires a recent authenticated native probe plus explicit
  owner validation/acknowledgement.
- Original GPL/provenance, WP-CLI notices and IBM Plex OFL retained. SDK telemetry and
  remote source/skill replacement disabled. Future upstream changes require review.

## Verification actually completed locally

WordPress 6.9.8, disposable installations, SQLite integration adapter. PHP 7.4 and
8.4 use actual PHP WebAssembly runtimes; PHP 8.3 and 8.5 use native CLI runtimes.
The operating-system sandbox disallows listening HTTP sockets and Chromium launch.

| Check | Result | Boundary |
|---|---|---|
| Native integration, PHP 7.4.33 | 88 passed, 0 failed | Real WordPress, copied disposable DB, in-process REST |
| Native integration, PHP 8.3.36 | 88 passed, 0 failed | Real WordPress Multisite, in-process REST |
| Native integration, PHP 8.4.27 | 88 passed, 0 failed | Real WordPress, copied disposable DB, in-process REST |
| Native integration, PHP 8.5.12 | 88 passed, 0 failed | Real WordPress Multisite, in-process REST |
| Original Studio single-site suite, PHP 8.3 | 1,727 passed, 0 failed | Native engine stays disabled on single site |
| Original Studio Multisite suite, PHP 8.3 | 2,050 passed, 0 failed | Includes existing pattern/editability regressions |
| Deployment suite, PHP 8.3 | 18 passed, 0 failed | Real WP upgrader/filesystem/ZIP; HTTP transfer intercepted locally |
| Real 0.23.4 source upgrade, PHP 8.3 | 8 passed, 0 failed | Core ZIP replacement, fresh bootstrap, legacy OAuth/key/content/theme preservation |
| JS regressions | 77 passed, 0 failed | Configurator/media/manifest/mobile checks |
| PHP parser compatibility | 1,080 files per version, 0 errors | Actual PHP 7.4, 8.3, 8.4, 8.5 parsers; full bundled PHP |
| WordPress Coding Standards | Clean | TFV code; pinned vendor formatting excluded explicitly |
| Gutenberg editor, GitHub PHP 8.3 | 20 scenarios / 147 blocks valid | Actual browser over HTTP |
| Sample native Gutenberg page | Editability score 100 | Disposable selected-site fixture |

Native checks cover discovery/schema materialisation, PKCE OAuth client registration,
consent/code exchange/scope validation/replay rejection, refresh rotation and
revocation, device issuance/polling/scoped consent/one-use redemption, actual REST authentication,
site creation and automatic inclusion, ordinary admin boundaries, per-site policy,
content and audit isolation, signed browser approval and replay rejection, direct
and binary media upload/site binding, revoked/disabled policy boundaries, controlled
CLI, plugin/theme catalogues, Abilities execution and legacy/native coexistence.

Deployment checks cover checksum/URL/version refusal, path traversal, stale code
without a version change, private raw upload and ticket replay, non-mutating preview,
real installation, injected runtime-health failure, byte-for-byte rollback and
network activation. Health transport is a fixture invoking a fresh PHP bootstrap;
it is **not** a passed real HTTPS/network health test.

Test reruns initially hit the real DCR per-IP rate limit. The disposable-only runner
now resets its own fixture counters; production rate limiting remains unchanged.
Earlier implementation findings (negative media ID mapping, single-site boot,
subsite OAuth floor, nested context restoration and content-bearing log isolation)
were corrected and covered before this candidate report. Resource-scope bypasses
in inherited resource handlers were also corrected and regression-tested. The inherited revocation endpoint
also advertised zero Content-Length while WordPress emitted a JSON string; native
revocation now serves an actual empty 200 response. Native resource discovery uses
a distinct resource issuer so parallel legacy root discovery is preserved.

## Observed GitHub CI evidence

[Run 43845193838](https://github.com/furesat/tfv-nexus/actions/runs/43845193838)
passed all five jobs at commit `42b90f6c7b7c923ce0abd4399640aa42b84418c5`:
package/build/PHPCS, and MySQL 8.0 Multisite on PHP 7.4, 8.3, 8.4 and 8.5.
Each PHP job passed 88 native checks, 2,050 Studio assertions and 18 actual
installer/rollback checks. PHP 8.3 additionally passed:

- 11 real HTTP MCP/discovery/isolation checks, including both plugins network-active.
- The existing Studio MCP suite: 30 checks against the native endpoint.
- Gutenberg editor: 20 scenarios and 147 valid blocks.
- Desktop/mobile Control Center, including no outer mobile viewport overflow.
- Native browser OAuth: 11 checks, including challenge-driven discovery, PKCE
  consent, restricted scopes, rotation, old-token refusal and real revocation.
- Legacy browser OAuth: 8 checks. Its token still authenticated after native
  consent, rotation and revocation. Legacy refresh/revocation were not modified.

Machine-readable evidence is in `evidence/github-ci-validation.json` and the
`evidence/mysql-83-*.json` reports. Subsequent verification for the current branch
is visible in [PR #69 checks](https://github.com/furesat/tfv-nexus/pull/69/checks).
The final mobile audit adjustment preserves readable columns inside a keyboard
focusable horizontal panel instead of breaking every few characters.

## Feature comparison

The complete per-tool list is [FEATURE-MATRIX.csv](FEATURE-MATRIX.csv), with paths
and verification status. [INVENTORY.json](INVENTORY.json) is machine-readable.

| Upstream feature | Nexus counterpart | Verification / current limitation |
|---|---|---|
| MCP discovery and tools | Bundled native protocol/runtime | Legacy MCP calls tested; modern async held |
| OAuth / API keys | Separate native issuer and key ring | PKCE/refresh/revocation/device tested; actual browser HTTP native/legacy coexistence passed; production client-specific HTTPS pending |
| WordPress Abilities | Native dynamic registrar and Studio abilities | Catalogue and Studio ability execution tested |
| REST tools | Dedicated tools plus core content-route allowlist | Core read and policy-bypass refusal tested; arbitrary plugin REST intentionally restricted |
| Content / Gutenberg | Scoped core and TFV tools | Create/list/isolation and editability 100 fixture tested |
| Media | Scoped upload/edit implementations, central private byte sessions | Base64/binary upload, checksum and cross-site refusal tested; image editing branches not exhaustively tested |
| User administration | Frozen implementations with independent critical-action gate | Implementation present; full user CRUD/privilege flows not executed |
| Themes / plugins | Frozen implementations plus guarded Studio self-update | Catalogues and Studio update/rollback tested; generic third-party installs not exhaustively tested |
| Files / controlled CLI | Frozen file guards, Studio Guarded Files, bounded CLI router | Read-only CLI and arbitrary eval refusal tested; all privileged filesystem modes not exercised |
| Multisite | Central grants, sites/create/status and safe gateway | Core site creation/content/media/authorization tested; subsite-only plugin bootstrap remains a gap |
| Audit / history / undo | Site-local detailed stores plus central metadata | Audit isolation and deployment rollback tested; all content undo branches not exercised |
| Async tasks / subscriptions | Source retained, native task interface held closed | Explicitly disabled until site-bound async validation exists |
| Builders, commerce, forms, SEO plugins | All original integration classes retained | Require matching installed plugin; individual compatibility not claimed |
| GA / GSC / DataForSEO / Semrush / SE Ranking / Ahrefs | Original clients, encrypted credentials, central provider form | Live provider tests require credentials and were not performed |
| Skills / feedback / SDK | Local TFV skills, frozen skills, vendor sync/telemetry disabled | Intentional independence changes, not upstream service parity |

## Security review and release gates

This is an implementation review with automated tests, not an independent audit.
The following gates remain open and block promotion to a stable production release:

1. Production HTTPS/proxy/header and actual ChatGPT/Claude client OAuth validation.
   Real HTTP discovery, isolated tools and full browser PKCE lifecycle passed in CI
   with both native and legacy plugins network-active.
2. Production-host validation and independent restore rehearsal. Disposable MySQL
   8.0 installation/verified code rollback passed on PHP 7.4, 8.3, 8.4 and 8.5;
   this does not replace a production database/uploads recovery plan.
3. Optional integration/provider-specific tests. `switch_to_blog()` does not load
   another site's PHP plugins/theme, and provider discovery can depend on main-site
   configuration; a subsite-only integration needs an internal
   selected-site bootstrap bridge or explicit network activation/validation.
4. Site-bound async task execution and delegation-specific approval UX. Async is
   held closed; delegated users cannot self-approve critical owner-only requests.
5. Additional OAuth negative/concurrent branches, generic plugin/theme installation and every
   privileged file/history mode need additional branch coverage before full parity.

No full compatibility, full production readiness or completed cutover is asserted.
The default engine state is off. The old Easy MCP plugin and all live content remain
unchanged. Use the candidate for isolated validation and retain the working 0.23.4.

## Reproduction and maintenance

- `WP_ROOT=... php packages/studio/tests/native/run.php`
- `WP_ROOT=... TFV_TEST_PACKAGE=... php packages/studio/tests/native/deployment.php`
- `WP_ROOT=... php packages/studio/tests/php/run.php` (single and Multisite)
- `TFV_PHP_WASM_PACKAGE=/path/to/package.json ... tests/native/wasm-compat.mjs VERSION`
- `tests/native/lint.mjs VERSION` for offline parser compatibility.
- `python3 scripts/audit-native-import.py /explicit/upstream-snapshot` verifies all
  frozen original hashes and lists the manually adapted files. It never downloads
  or rewrites source.
- `WP_ROOT=... TFV_TEST_PACKAGE=... php scripts/test-studio-migration.php` tests
  a separate disposable installation of real 0.23.4 code. The baseline was rebuilt
  from the verified main snapshot, not simulated by changing only a version header.
  It validates a stored legacy OAuth token row and its cryptographic validity;
  actual legacy browser OAuth is covered separately by the HTTP workflow.
- `.github/workflows/native-mcp.yml` provides a controlled package + MySQL/PHP matrix
  and browser validation workflow. It does not deploy production or merge anything.

See [INSTALL-MIGRATE.md](INSTALL-MIGRATE.md) for installation, automated package
transfer, policy examples, cutover and crash/rollback recovery instructions.

Turkish installation and migration guide: [KURULUM-VE-GECIS-TR.md](KURULUM-VE-GECIS-TR.md).
