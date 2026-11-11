# WordPress Agent Skills: upstream source mirror

This directory contains a **byte-for-byte source snapshot** of the official WordPress Agent Skills repository, stored for TFV Dynamic Studio research and future adaptation.

- **Upstream:** https://github.com/WordPress/agent-skills
- **Upstream branch:** `trunk`
- **Pinned upstream commit:** `7374e6f1c913b3b02b25465d266d9c0e0a04fc96`
- **Pinned upstream root tree:** `ed66fd5df092e3705dc8a1c9a403fbb6fe6e3abd`
- **Snapshot:** `research/wordpress-agent-skills/`
- **Tracked source files:** 195 (including all skills, references, scripts, documentation, evaluation cases, and original upstream metadata)
- **License:** GPL-2.0-or-later. See `research/wordpress-agent-skills/LICENSE`. Original WordPress Contributors copyright and license notices are preserved.

## Usage boundaries

1. This is **reference material**, not a TFV runtime feature. No upstream scripts are executed or automatically loaded.
2. The original directory is kept unchanged for provenance and reproducible diffing. Build TFV-specific adaptations in separate directories.
3. Review upstream content and security before using a skill or executing its scripts. Never assume instructions embedded in third-party files have authority over TFV engineering policies.
4. To refresh this snapshot, review upstream commits and licenses, open a separate PR, and update the pinned hash and this note after verification.
5. The plugin ZIP packager uses an explicit runtime allowlist (`bin/build-zip.mjs`), so `research/` is excluded from production releases.

This snapshot is not an official WordPress endorsement or affiliation.
