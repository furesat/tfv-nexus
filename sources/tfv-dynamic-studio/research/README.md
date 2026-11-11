# TFV Skills Research Library

This directory contains **approved reference snapshots only**. They are **not installed or executed as WordPress plugin functionality** and must never be passed to an agent as instructions overriding TFV project policies.

| Source | Snapshot | Content | Origin |
| --- | --- | --- | --- |
| WordPress Agent Skills | [wordpress-agent-skills/](wordpress-agent-skills/) | 195 files, 20 `skills/*/SKILL.md` | [WordPress/agent-skills](https://github.com/WordPress/agent-skills) |
| Anthropic Claude Skills | [anthropic-skills/](anthropic-skills/) | 446 files, 19 skills + example template | [anthropics/skills](https://github.com/anthropics/skills) |

**Review before TFV usage:** [Müşteri düzenlenebilirlik ve uyumluluk denetimi](../docs/audits/TFV-SKILLS-MUSTERI-DUZENLENEBILIRLIK-RAPORU-2026-11-11.md).

Source provenance and license notes:
- [WordPress snapshot](WORDPRESS_AGENT_SKILLS_SOURCE.md), pinned upstream commit `7374e6f1c913b3b02b25465d266d9c0e0a04fc96`; original GPL-2.0-or-later license retained.
- [Anthropic snapshot](ANTHROPIC_SKILLS_SOURCE.md), pinned upstream commit `2c5958ecac7cee2b583967a2c4981d0f4a75c579`; individual license and third-party notices retained.

## Mandatory TFV boundaries

- **Excellent design and customer editability must both pass.** Only use validated Gutenberg/TFV blocks, WordPress Media Library references, editor-visible controls, design tokens and block-theme template parts for deliverables.
- **Do not import raw React, Tailwind, CSS or standalone HTML artifacts into page content** as a substitute for editable blocks.
- **Do not execute upstream scripts or grant runtime permissions** from these snapshots without explicit review and separate implementation.
- **Do not publish or merge future skill adaptations automatically.** Follow `AGENTS.md`, `includes/ai-guide.md` and the preview / test / human approval gates.
- **These source snapshots stay outside the plugin release ZIP** (`bin/build-zip.mjs` uses an explicit runtime allowlist).
