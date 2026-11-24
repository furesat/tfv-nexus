# ANDROMEDA Image Engine on Cloudflare Workers

This standalone MCP deployment uses the tested ANDROMEDA image validation and multipart construction with the native Workers AI binding. It has no dependency on ChatGPT Sites or the ANDROMEDA design plugin. Cloudflare’s MIT-licensed `@cloudflare/workers-oauth-provider` handles authorization, consent, browser-bound GitHub state, S256 PKCE, token issuance, refresh, resource discovery and dynamic client registration. GitHub login is checked against the verified numeric account ID `197773282` (`furesat`). The Worker discards GitHub access tokens after the identity lookup.

## Free-plan deployment

1. Sign into the intended Cloudflare account and confirm **Workers Free**, including available Workers AI allocation. Use a new independent Worker name, `andromeda-image-engine-mcp`, and confirm it is available in the account. Enable the account's free `workers.dev` subdomain if necessary. The final origin is `https://andromeda-image-engine-mcp.<actual-subdomain>.workers.dev`. Use your exact origin in every setting below, with no trailing slash.
2. In the verified GitHub account, create a dedicated OAuth App under **Settings → Developer settings → OAuth Apps**. Enter name `ANDROMEDA Image Engine`, homepage `<origin>`, and authorization callback URL `<origin>/github/callback`. GitHub OAuth App Device Flow can remain off. Generate its client secret in GitHub. Keep it in the owner’s secret manager and the Worker secret entry only.
3. From this directory with Node 22 or newer, run `npm ci` and `npm test`. Authenticate Wrangler in your trusted browser with `npx wrangler login` and check the intended account with `npx wrangler whoami`. Create a Workers KV namespace with `npx wrangler kv namespace create andromeda-image-engine-oauth`.
4. Copy `wrangler.jsonc` to the gitignored `wrangler.production.jsonc`. Set `vars.ORIGIN` to the exact production HTTPS origin, replace the all-zero KV namespace ID with the new namespace ID, and set `WORKERS_FREE_PLAN_CONFIRMED` to `yes` after checking the plan. If Wrangler sees multiple accounts, set top-level `account_id` to the intended account's ID. Leave `GITHUB_OWNER_ID` pinned to `197773282`. The Workers AI binding requires no Cloudflare inference token.
5. Run `npx wrangler deploy --config wrangler.production.jsonc`. The new Worker answers with HTTP 503 while secrets are missing. Enter the GitHub OAuth values using the hidden `npx wrangler secret put GITHUB_CLIENT_ID --config wrangler.production.jsonc` and `npx wrangler secret put GITHUB_CLIENT_SECRET --config wrangler.production.jsonc` prompts, or the Worker’s secret settings in Cloudflare. There is no need to paste credentials into chat. Keep **Workers Free**. Nothing here subscribes to a plan or provisions R2.

## Exact OAuth settings

| ChatGPT connection setting | Value |
| --- | --- |
| Name | ANDROMEDA Image Engine |
| MCP server URL / protected resource | `<origin>/mcp` |
| Authentication | OAuth |
| Client registration | DCR / automatic registration |
| Client ID and secret | Leave manual values empty. ChatGPT obtains the downstream client ID through DCR. |
| OAuth issuer | `<origin>` |
| Authorization URL | `<origin>/authorize` |
| Token URL | `<origin>/token` |
| Registration URL | `<origin>/register` |
| Redirect URI to GitHub | `<origin>/github/callback` |
| Downstream redirect URI | Use the exact ChatGPT-generated callback. The Worker accepts the stable `https://chatgpt.com/connector_platform_oauth_redirect` and `https://chatgpt.com/connector/oauth/<callback-id>`. |
| Scopes | `images:generate offline_access` |
| Grant | Authorization code + S256 PKCE. Refresh tokens expire 30 days after grant creation. |

The GitHub OAuth App client ID and secret authenticate the Worker to GitHub. ChatGPT uses the separate DCR registration, bound to the exact redirect URI and resource. Only a successful GitHub sign-in as the configured owner can issue a grant. Consent and authorization cookies are browser-bound. To revoke a ChatGPT connection, disconnect it there and use the revocation endpoint returned by OAuth discovery if revoking its token directly. To invalidate all existing grants immediately, bind a fresh empty KV namespace and redeploy. Removing a GitHub login grant alone does not revoke previously issued Worker refresh tokens.

## ChatGPT image delivery

The three image tools link to an MCP Apps preview. The card renders the original MCP image block, can save its unmodified bytes through the host, and can send a new reference-generation request. For images up to 512 × 512 and 1 MB, use the returned `referenceId` directly in `reference_images`. The preview scales larger reference inputs locally while preserving the original download. `view_image` opens an existing asset by `asset_id` without running inference. Assets and the UI resource use the same owner-only OAuth protection.

For an existing ChatGPT connection, open its settings in [ChatGPT Plugins](https://chatgpt.com/plugins), select **Refresh**, and test in a new chat. The tool list should include `view_image`.

## Verification after deployment

- Send anonymous requests to `/mcp` and `/mcp/assets/<uuid>`. Both must reject the request. Check that `/.well-known/oauth-protected-resource/mcp` advertises the same issuer and that `/.well-known/oauth-authorization-server` advertises `/register`, S256 and refresh tokens.
- In a normal ChatGPT conversation, add a custom MCP server with the settings above and authorize with the owner’s GitHub account. Confirm that `generate_image`, `edit_image`, and `generate_from_reference` are discovered. An OAuth sign-in as a different GitHub account must be denied before a code is issued.
- Check remaining Workers AI quota, then try one 512 × 512 generation with seed 17. Use an image below 512 × 512 and 1 MB as the input to an edit and to reference generation. Save the resulting MCP image bytes, or retrieve the linked asset with MCP `resources/read`. An HTTP client with the OAuth bearer token may download the asset from its returned URL. The image URL deliberately returns 401 in a browser without that token. The inline image remains available to the calling client even if KV asset storage is temporarily unavailable. Download links expire after 24 hours and are scoped to the owner.
- Check plan usage after the tests. The app reserves estimated units for every attempt under an 8,000-neuron UTC-day cap and allows three requests per minute across isolates. Only the provider’s explicit temporary-capacity error is retried once. Account-wide Workers Free enforcement covers usage by other apps, and provider quota errors block further inference until 00:00 UTC. SQLite Durable Objects and KV are available on Workers Free. Running on a Paid account would invalidate the account-wide free-only guarantee.

`npm test` runs a real workerd runtime with the OAuth library, KV, and SQLite Durable Objects. GitHub responses and inference are fixtures, so the local test is not evidence of a deployed connection or successful production inference.

## References

- [Cloudflare GitHub OAuth MCP example](https://github.com/cloudflare/ai/tree/main/demos/remote-mcp-github-oauth)
- [Cloudflare Workers OAuth Provider (MIT)](https://github.com/cloudflare/workers-oauth-provider)
- [Official Workers AI FLUX.2 Klein 4B model](https://developers.cloudflare.com/workers-ai/models/flux-2-klein-4b/)
- [Workers AI free allowance and pricing](https://developers.cloudflare.com/workers-ai/platform/pricing/)
- [Workers Durable Objects pricing and Free eligibility](https://developers.cloudflare.com/durable-objects/platform/pricing/)
- [ChatGPT MCP authentication](https://developers.openai.com/plugins/build/auth)
