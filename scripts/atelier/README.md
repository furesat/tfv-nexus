# Nexus Atelier Visual Lab

Optional **external** runtime. WordPress remains the authority for site selection,
content editability, existing skill gates and deployment. The worker does not
execute generated PHP/JS on WordPress, or create, approve or publish pages.

## Two execution modes

- Connected agent: use available image generation and browser tools, then record
  the resulting local images and observations using Nexus Atelier abilities.
  No additional API subscription is required by the WordPress journal itself.
- External worker: an operator explicitly invokes the standalone Node runner.
  Each role uses a separate stateless API request. This is context separation,
  not proof of independent human expertise or separate underlying models.
  API charges apply; a ChatGPT subscription does not provide API credits.

## Generate a concept and critique

Requires Node 20+, a separately configured OpenAI API account, and supported
text/vision and image model IDs. Put API keys in the local environment, never
the repository, WordPress options, prompts, or handoff records. The brief and
images will be sent to the configured provider; only use authorized material.
The code sets store:false on Responses calls; provider retention policies still apply.

Set OPENAI_API_KEY, ATELIER_MODEL, ATELIER_REVIEW_MODEL (optional, defaults to
ATELIER_MODEL) and ATELIER_IMAGE_MODEL. Choose an image model supporting PNG
1536x1024 output through the Images API. Run from repository root:

    node scripts/atelier/worker.mjs --execute brief.txt --out /private/path/attempt-01

Each new attempt needs a new output directory. Output:
1. First creative vision
2. Actual PNG artboard and its SHA-256
3. Mirror observations (image input only; no brief, intent, or prior response ID)
4. Director verdict: KEEP, REFINE, REIMAGINE
5. Journal import packet (manual transfer; not a WordPress write)
6. Provider response IDs/model names/usage when returned

The worker makes at most four requests in one invocation. No autonomous retry,
publication, or hidden background execution. On REFINE/REIMAGINE, review the
reason and explicitly initiate another attempt. The model's opinion does not
certify visual originality. PNG header checks are basic, not full decoding.

API references:
- https://developers.openai.com/api/reference/resources/responses/methods/create
- https://developers.openai.com/api/reference/resources/images/methods/generate

## Capture implemented draft

Requires Playwright with Chromium and routeWebSocket support. Run only on an
authorized, trusted staging URL, with no privileged browsing session. Optionally
provide an existing locally secured TFV_BROWSER_STATE file for a restricted
test user. Do not commit storage state.

    node scripts/atelier/capture.mjs --url 'https://staging.example.org/draft-preview' --out /private/path/capture-01

Captures first-viewport desktop, tablet and mobile PNGs plus measured overflow,
headings and broken-image signals. It blocks intercepted cross-origin traffic,
non-read methods and WebSockets; this is **not a security sandbox**. Redirects
and GET-side effects remain possible; use staging only. External resources
may be missing because of the network policy. Never use to run unknown code.
Full-page capture, keyboard and form tests remain separate requirements.

## Compare concept and implementation

    node scripts/atelier/worker.mjs --review-build /private/path/attempt-01/02-prototype.png /private/path/capture-01 --out /private/path/review-01

The comparison checks the captured file hashes, then submits the concept and
three screenshots for a fresh visual review. It reports observations and
prioritized corrections, not automated proof of fidelity or accessibility.
Fix the actual draft and capture again in a new directory.

## Connect to the WordPress journal

1. Start a site-scoped select-skills run and follow owner priority choices.
2. Read atelier-status. Use atelier-transition with start, then intuition;
   each transition requires its current revision and exact confirmation.
3. Attach the actual concept image through authorized site media operations
   only if disclosure is acceptable. Media Library uploads may have public
   URLs even when the page is private; never upload confidential previews to
   production.
4. Record prototype, critique and decide using the worker output. Report
   model provenance as external/reported; never claim server-verified calls.
5. After KEEP and owner choices, record handoff with editable content map and
   native compiler IR (where supported). Missing components require reviewed
   staging implementation; do not silently flatten or substitute the design.
6. Build a draft using existing authorized Nexus operations. Capture and
   compare. Record the actual draft page ID and separate screenshot in
   build-review. Repeat fixes and capture if necessary.
7. Record feedback and inspect normal editor, accessibility, functional and
   publication gates. No Atelier action grants release permission.

## Tests

    node --test scripts/atelier/*.test.mjs

Mock provider tests exercise context separation, evidence hashes, failures and
overwrite refusal. Capture policy tests exercise URL and method filtering.
They do not call paid APIs or run Chromium. Run Studio PHP single/multisite,
MCP, browser editor tests and PHPCS separately before release.
