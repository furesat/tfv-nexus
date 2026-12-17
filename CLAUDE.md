<!-- ZERO-FRICTION-GLOBAL:2026-12-17 -->
## Zorunlu proje standardı
Her görevden önce [AGENTS.md](AGENTS.md) içindeki ZERO-FRICTION standardını oku ve uygula. Mevcut proje kurallarını koru.

# Claude Agent Entry Point | TFV Nexus

Read **[AGENTS.md](./AGENTS.md)** before any changes. AGENTS.md and package-specific AGENTS.md are authoritative, including safe permissions and approval requirements.

## Porsche Nordzypern design lab

When the task concerns `https://tfvtech.art/porsche-kuzey-kibris/` (WordPress Multisite **site ID 8**) or the Porsche-style vehicle configurator:

1. First read **[docs/projects/porsche-nordzypern/README.md](./docs/projects/porsche-nordzypern/README.md)**.
2. Search **[docs/projects/porsche-nordzypern/IMAGE_MANIFEST.json](./docs/projects/porsche-nordzypern/IMAGE_MANIFEST.json)** for the model/variant. If using WordPress tools rather than GitHub, the same 165-source catalogue is in an unpublished **draft page ID 239** of Multisite site ID 8 (call `tfv-network/get-page` with `site_id=8, post_id=239`). This is the private canonical index of all Porsche press-photo URLs supplied by the owner, with media IDs for images imported to site 8.
3. Never publish or expose that private inventory or add it to public navigation/sitemaps.
4. Use WordPress site ID 8, not root site ID 1. Verify source/permissions and actual filenames before use.
5. New owner-supplied pictures may be indexed as `source-only` until explicitly uploaded. Do not assume every URL is in the Media Library.
6. Distinguish independent concept demo from official Porsche affiliation, and respect Porsche image/trademark licensing.

For unrelated projects, ignore Porsche-specific image files while following AGENTS.md.
