# Native MCP architecture

Studio remains the only installable plugin. `Native\Engine` boots the frozen
2.4.1 derivative from `includes/native/vendor`, under `TFV_Native_MCP`.
Namespace, constants, hooks, routes, token-key rings, options and schema names are
independent from the legacy plugin. Native OAuth/authentication tables are pinned
to the network main site. Content-bearing vendor audit/history/approval/task
tables remain per-site; central audit contains only site-tagged metadata. Native
async task methods are deliberately held closed pending site-bound tests. No Easy MCP plugin, vendor SDK service or upstream
source update is required by the native runtime.

`Native\Gateway` surrounds every legacy/modern MCP tool execution before its
normal scope, capability, schema, approval and execution checks. An explicit
positive integer site ID is mandatory. Nested composite tools inherit the selected
site and cannot select another one. The gateway intersects network ownership,
current WordPress membership/capabilities, actor/site/operation/tool/module policy
and existing OAuth scopes. It audits before mutation and refuses when audit storage
fails. A finally block unwinds nested blog switches on success and exception.

`Native\Policy` stores owner-enrolled actor grants in network options. Site rules
can only narrow a grant. Critical requests are fingerprinted with network, actor,
grant revision, site, tool and canonical arguments. Redacted previews are queued
for a signed owner browser. Approvals expire and use a database compare-and-delete
claim. Generic REST cannot target policy, deployment, credentials or network APIs.
Unknown mutating third-party abilities require separate review. The bounded
in-process CLI rejects shell/eval/database/config access and routes supported calls
through tool checks. Runtime resources remain main-site scoped and require a grant
for that site; they are not a cross-site resource browsing API.

`Native\Control_Center` handles browser-only delegation, engine switches, site
management links, provider credential configuration, redacted exact approvals,
central audit and guarded retirement. Provider secrets reuse the upstream encrypted
credential stores and validation. They are never populated in form responses.

`Native\Package_Stager` supplies actor-bound one-use ZIP ingress into private local
storage. `Network\Plugin_Installer` remains the single integrated installer, with
network permission checks, pinned hashes, strict version increase, canonical ZIP
paths, duplicate/symlink/special-file rejection, preview-tree checks, private verified
backups, atomic network lock, durable recovery manifest, installed-file comparison,
separate runtime HTTP health and verified rollback/network activation restoration.

All third-party implementations and original hashes are inventoried. Themeisle SDK
bootstrap/telemetry and automatic remote skill replacement are disabled. Vendor
code is not silently refreshed. Review security advisories manually, diff against
the frozen source, adapt a controlled branch and rerun the full release matrix.

## Context boundary

`switch_to_blog()` switches WordPress data/capabilities, not the already-loaded PHP
plugin/theme code. Core content/media/settings work in selected site context, but
integrations active only on another subsite cannot be assumed loaded in the root
request. Network-active integrations must be tested individually. A future internal,
signed selected-site bootstrap bridge may be needed for those integrations; no
extra public MCP/OAuth server is introduced or claimed here.
