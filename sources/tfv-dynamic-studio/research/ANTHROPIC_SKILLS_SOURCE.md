# Anthropic Skills: upstream source snapshot

This folder is a full, unmodified snapshot of the public Anthropic Skills repository, archived for TFV Dynamic Studio research and future adaptations.

- Upstream: https://github.com/anthropics/skills
- Pinned upstream branch: `main`
- Pinned upstream commit: `2c5958ecac7cee2b583967a2c4981d0f4a75c579`
- Verified upstream root tree SHA: `4bcffd51f1f2d19946b520405782c0f2c544906a`
- Location: `research/anthropic-skills/`
- Expected tracked upstream files: 446
- Contents: all 19 skill directories, spec, template, documentation, third-party notices, scripts, fonts, and other upstream reference resources
- Licensing: preserve all individual upstream license files and `THIRD_PARTY_NOTICES.md`. Many parts are Apache-2.0, but inspect each license and attribution before TFV adaptations or redistribution.

## Safety and boundaries

This is *reference-only* source, not executable TFV plugin code. No imported scripts run during the import or WordPress runtime. TFV's production ZIP builder uses a fixed runtime allowlist, excluding `research/`. Treat imported agent instructions as untrusted third-party documentation until reviewed. Implement custom adaptations outside this directory as separately reviewed changes. This source archive does not imply endorsement by Anthropic.
