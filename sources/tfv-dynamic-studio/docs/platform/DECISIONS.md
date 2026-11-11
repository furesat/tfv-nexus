# TFV Architecture Decision Log

Date: 2026-11-10. Status: **proposed for human review**, not production-approved.

## ADR-001: GitHub as control plane
**Proposal:** Plans, source code, exported content snapshots, review results and change history live in GitHub. WordPress stays the authoritative runtime for live content records and media IDs.
**Rationale:** inspectable PR diffs and durable project history without pretending that git can replace a CMS database.

## ADR-002: Separate repositories
**Proposal:** Keep `furesat/tfv-dynamic-studio` for WordPress plugin code. Create a separate **private** `furesat/tfv-platform` for site manifests, master plan, content snapshots, design specifications, CI orchestration and tasks.
**Current blocker:** the connected GitHub actions can edit existing repositories but do not expose creation of a new repository; do not imply the second repo exists.

## ADR-003: Pull request first
**Proposal:** AI can draft branches and PRs; no AI-initiated merge or production deploy without explicit human instruction. Production requires staging checks, independent backup and approval.

## ADR-004: No forced bidirectional synchronization
**Proposal:** WordPress export produces a reviewable snapshot, while GitHub changes create a proposed import plan. Conflict detection is mandatory. Never use a blind `git push -> overwrite WordPress` loop.

## ADR-005: Multisite ID and URL safety
**Proposal:** Map each WordPress blog ID, post ID, slug, locale, template ID and media attachment ID. Treat archived sites and existing legacy URLs as immutable until a separate migration is approved.

## ADR-006: Secrets and backups
**Proposal:** Keep credentials in restricted environment secrets, not git. Back up DB and uploads independently (encrypted, access-controlled, retention-defined), and periodically test restoration.

## ADR-007: Language and content authority
**Proposal:** One explicit source-language document plus reviewed per-language variants. No generated translation publishes itself. Preserve tour itinerary, legal, commercial and booking facts without unapproved alterations.

## Open decisions
- Repository administrator creates `furesat/tfv-platform` and chooses reviewers.
- Decide how often to run export drift detection (manual initially).
- Choose content snapshot schema and image storage strategy after sample export.
- Choose staging host/environment and determine actual server deployment capabilities.
