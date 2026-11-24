# ANDROMEDA Image Engine — Site recovery backup

This directory is a standalone snapshot of the existing owner-private ChatGPT Site, not the ANDROMEDA design plugin. Its exact Sites project identity is preserved in `.openai/hosting.json`. Do not register a new Site or repoint it to the GitHub backup repository.

## Run tests

With Node 24 or a compatible Node runtime: `npm test` (no dependencies or installation required). On macOS the supplemental test harness can also be run with `/System/Library/Frameworks/JavaScriptCore.framework/Versions/A/Helpers/jsc -m tests/worker.mjs`.

Recorded 2026-11-24: 5 native Web API tests and 29 supplemental assertions passed. All Cloudflare responses were mocked; no real image or paid service was invoked. The tests cover three MCP tools, multipart boundaries and binary references, input validation, missing secrets, authorization, cross-origin rejection and the per-instance rate limiter.

## Build and restore

`sh build.sh` creates the Sites Worker ESM layout: `dist/server/index.js` and `dist/.openai/hosting.json`. No Node runtime is required on the deployed Worker. Use the official Sites source helper to open the existing project using its newly issued repository credential (stdin only). Transfer the files from this backup into the opened checkout, preserving existing unrelated files and project ID. Run the tests and build, then use the source helper to commit/push to the configured Sites repository and package the artifact. The official save/deploy operation requires the exact pushed commit SHA and matching archive. Keep owner-only access and do not publish the private plugin until the requested verification is completed. The archive alone or a GitHub commit SHA is not a supported substitute for the configured Sites repository's HEAD. A source-only remote build and publish-on-push also require a reachable source repository.

## Secure configuration

Use the existing Site's native production runtime environment settings, not the application form, chat, GitHub, source or logs. Set `CLOUDFLARE_API_TOKEN` as a secret and `CLOUDFLARE_ACCOUNT_ID` as server-side configuration (secret if required by Sites). Apply the environment revision through the official deployment workflow. The credential entry UI was not verified in the current environment. Do not manually add placeholder secrets. `/api/status` only exposes a Boolean configuration status and the model name to the authenticated owner.

The provider request uses the official FLUX.2 Klein 4B multipart contract: https://developers.cloudflare.com/workers-ai/models/flux-2-klein-4b/ . No paid upgrade is performed; verify the account's free quota before any real generation. The rate limiter is per Worker isolate, not a durable global quota. Current code uses the verified owner's email and Sites-authenticated identity headers; production MCP authentication and browser behavior remain to be verified. The code does not log or return API credentials.

## Deployment blocker

The Sites repository host `git.chatgpt-team.site` failed resolution in this execution environment. The source helper reported `Could not resolve host: git.chatgpt-team.site` and a separate Node DNS lookup returned `ENOTFOUND`; `dig` was denied a socket bind by the sandbox. This establishes a local execution/network resolution blocker, not a proven global DNS outage. The Site is owner-private and has version 0, no live URL. No supported archive-only source replacement was identified in the Sites interface. Restore normal repository connectivity in a supported Sites execution environment, then resume the existing project. Do not bypass sandbox restrictions or alter DNS configuration.
