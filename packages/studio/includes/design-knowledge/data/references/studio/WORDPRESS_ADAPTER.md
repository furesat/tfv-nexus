# WordPress / TFV Nexus adapter

Use this only for a WordPress target; a standalone HTML prototype is not proof of Gutenberg compatibility. No new WordPress plugin is required by this portable Skill.

1. Read the selected site's actual native blueprint / registered-block / handoff schemas through available TFV tools. Respect explicit site IDs, object scoping and active platform rules. Never guess the installed plugin version or supported block attributes.
2. Map approved scene and design decisions to editable core/TFV blocks, theme.json tokens, template parts, navigation and media IDs with locale ALT. Do not flatten a layout into one core/html block, inline scripts or uneditable CSS. The portable manifest is an audit envelope, not a replacement for Nexus's native handoff schema.
3. Export candidate block trees and registered blocks to files. Run `scripts/wordpress_check.py`; then call native validate-blueprint / handoff tools when available. Offline checks do not prove server acceptance or editor rendering.
4. In an authorized isolated staging site: create draft content, audit editability, edit a real text and image as the customer role, save, reopen and confirm both values survive. Capture desktop/mobile and open-menu states. Record the actual native editability score (target 100) and the edit/save/reopen trace bound to the same explicit site ID.
5. Fix findings and repeat. Use the platform's approvals, version checks, backups and rollback workflow for real mutations. Never alter production from an unapproved design exercise.

Required WordPress checks: wp_structure, wp_editability, wp_roundtrip. If native access, customer role or staging is unavailable, mark NOT_RUN and deliver the editable plan/exports without claiming migration success. A forged score file cannot be detected by hashes alone; retain native tool responses/traces and be honest about verification boundaries.
