# Nexus Atelier Visual Lab

Connected-agent workflow only. No separate paid model API, key, API account,
or autonomous external model worker. WordPress remains the authority for site
selection, customer content, skill gates and deployment.

## Creative and review flow

The active ChatGPT or Claude client performs Genesis and Director roles,
using its existing tools and subscription limits. Generate a visual prototype
only when actual image tools are available. Otherwise create a local visual
prototype with existing authorized design tools and mark unavailable evidence.
Never substitute an invented screenshot.

For a separate review, open a fresh client conversation with just the image
and the review packet. This can be done by the operator or a client that
actually supports separate contexts. Nexus does not open conversations.
If the same context performs both roles, report a single-model-role-procedure.

Prepare an image-only packet offline (Node 20+):

    node scripts/atelier/worker.mjs --mirror /private/path/prototype.png --out /private/path/mirror-01

The script copies actual PNG bytes and records their hash and dimensions.
It never calls a model, generates images, or claims reviewer independence.
No additional model API fees are introduced; existing client limits apply.


## Creative Sandbox: local HTML, CSS and JavaScript exploration

The connected artist writes a standalone HTML document with inline CSS/JS and
embedded data assets. No fixed layout or aesthetic vocabulary is required.
The document is a disposable experiment, not a WordPress import or a
production component.

    node scripts/atelier/sandbox.mjs --html concept.html --image LOCAL_RENDERER@sha256:VERIFIED_DIGEST --out /private/path/experiment-01

Prerequisites: an operator-managed trusted local Docker engine and an audited
renderer image, already present and pinned by digest. The image must contain
Node.js, Playwright (including routeWebSocket), Chromium and required OS
libraries, with Playwright resolvable in /opt/atelier and a browser usable
as UID/GID 10001 with Chromium sandboxing enabled. Do not mount the Docker
socket into a WordPress service or grant the plugin container-management
permissions. A reproducible image build and actual compatibility/security
tests are still required; no verified renderer image is supplied here.

The controller uses no host mounts, no automatic image pulls, no host
credential forwarding, a read-only container filesystem, a private
temporary filesystem, no network, a non-root identity, dropped capabilities,
no-new-privileges, bounded memory/CPU/processes, a 90-second deadline and
bounded input/output. Chromium runs with sandboxing explicitly enabled.
A synthetic document origin, CSP and browser interception further restrict
prototype access; only inline scripts/styles and embedded media are supported.
This is defense in depth, not a proof of absolute containment. Use an
isolated machine for untrusted code. If Chromium fails under the host's
security policy, stop rather than disabling its sandbox or granting extra
capabilities. No source code executes on the WordPress server.

On success: desktop/tablet/mobile PNGs, source hash, renderer identity, capture
hashes and basic layout measurements. The visual status is NOT_REVIEWED until
a connected agent actually sees the images. On failure: a failed-evidence
record, no claim of successful rendering. Each experiment has a new output
directory; previous attempts remain unchanged. The artist can refine or
discard experiments without touching existing sites. Transfer only
authorized, non-confidential evidence to the Atelier journal.

The offline unit tests use mocked renderer output and test the command and
evidence contract; they do not prove that Docker or Chromium actually runs.
No additional model API is used.

## Capture implemented draft

Requires Playwright with Chromium and routeWebSocket support. Run only on an
authorized, trusted staging URL, with no privileged browsing session. Optionally
provide an existing locally secured TFV_BROWSER_STATE file for a restricted
test user. Do not commit storage state.

    node scripts/atelier/capture.mjs --url 'https://staging.example.org/draft-preview' --out /private/path/capture-01

Captures first-viewport desktop, tablet and mobile PNGs, up to three lower-page scroll samples per viewport, measured DOM composition geometry, headings and broken-image signals. The capture records advisory edge-aligned text/buttons, CTA/footer joins, long text measures and heading scale. Preserve intentional full-bleed art direction; inspect findings in actual screenshots. It blocks intercepted cross-origin traffic,
non-read methods and WebSockets; this is **not a security sandbox**. Redirects
and GET-side effects remain possible; use staging only. External resources
may be missing because of the network policy. Never use to run unknown code.
Scroll samples are not exhaustive full-page coverage; inspect unsampled sections, keyboard and forms separately.

## Compare concept and implementation

    node scripts/atelier/worker.mjs --review-build /private/path/attempt-01/02-prototype.png /private/path/capture-01 --out /private/path/review-01

The script checks file hashes and prepares a local review packet. Supply its images to the connected client for actual visual evaluation. The packet itself contains no model judgment. Fix the draft and capture again in a new directory.

## Whole-site composition review

Capture each authorized staging route separately. Then compare explicit page
captures with:

    node scripts/atelier/site-qa.mjs --out /private/path/site-review-01 --page home /private/path/home-capture --page technology /private/path/technology-capture

The report highlights coarse repeated section rhythm and content-inset drift
at each viewport, not aesthetic quality or a clone verdict. Inspect all page
screens and distinguish deliberate variation from missing wrappers. Route
labels and manifests are operator-supplied, not signed proof of page identity.
Never equate a report with visual review, accessibility or release approval.

## Connect to the WordPress journal

1. Start a site-scoped select-skills run and follow owner priority choices.
2. Read atelier-status. Use atelier-transition with start, then intuition;
   each transition requires its current revision and exact confirmation.
3. Attach the actual concept image through authorized site media operations
   only if disclosure is acceptable. Media Library uploads may have public
   URLs even when the page is private; never upload confidential previews to
   production.
4. Record prototype, critique and decide using actual connected-client output. Report whether review occurred in a separate context or the same conversation; never claim server-verified calls.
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

Offline tests exercise image-only packet preparation, evidence hashes, no model API transport and overwrite refusal. Capture policy tests exercise URL and method filtering. They do not run Chromium or Docker. Run Studio PHP single/multisite,
MCP, browser editor tests and PHPCS separately before release.

## Responsive direction and reflection

Node 20+ and the existing Playwright setup suffice. Use the existing
select-skills, get-design-knowledge and project-design-choice flow on the
authorized target. Keep the palette contrast checks and owner decisions.
The worker never creates a site, grants permissions or calls a model.

    node scripts/atelier/direct.mjs private-brief.json > private-directions.json

Input fields are dna (brand, audience, feeling, task, proof, basis, paper,
ink, accent), choices (one or more objects with signature, story, interaction and
a Creative Compiler document), optional references (structure hashes) and
palettes (paper, ink, accent triples, six-digit RGB). Record the real basis
and sources separately. Emotional impact remains a hypothesis. A choice
can instead use composition with regions, plans, surface and styles.
See lab/briefs.mjs for executable examples. The grid rows use space-separated
region IDs and dots for empty space. DOM order stays in regions. Each
breakpoint uses the same content exactly once. Arbitrary nested documents
can bypass this generator and go directly to the existing compiler.

Pass each structure_sha256 alongside the existing eight advisory axes in
atelier compare. It detects some superficial variations despite renaming.
No fingerprint can establish originality. Check actual responsive reading
and focus order. Do not select or publish based on hashes.

### Run a connected review

After an actual prototype, independent critique when available, KEEP and
creative handoff, use the exported reflectHandoff in handoff.mjs. Supply
the authorized run_id, numeric site_id, actor, current revision and brand
in request. The client provides two trusted functions, never from project
content. For example, in the connected client:

```js
import { reflectHandoff } from './scripts/atelier/handoff.mjs'
import { chromium } from 'playwright'
const receipt = await reflectHandoff({
  request, prototype, out, chromium, origin: isolatedPreviewOrigin,
  ability: (name, args) => client.callAbility(name, args),
  preview: (compiled, signal) => staging.openDisposablePreview(compiled, signal),
  budget: 2, deadlineMs: 120000, memory: priorReceipt?.memory || []
})
```

The example names client and staging are host interfaces, not bundled
services. ability returns the unwrapped WordPress response. preview leases
a private isolated rendering of the supplied native markup and scoped CSS
and returns site_id, url, and async dispose(). Keep the preview ephemeral,
use the supplied AbortSignal and implement expiry on the host. A timeout
cannot force a non-cooperative adapter to stop. Never pass a public page
writer. The browser has no privileged session. Keep outputs private.
A new receipt requires a new output directory. Failed initial checks stop
the run. Failed repairs leave the previous selected document intact.

Inspect review-N PNGs in a fresh context. The blind packet in mirror
contains only a prototype and neutral task. A separate context is not
guaranteed. Recheck functionality, editor persistence, template parts,
global styles and any excluded assets on the actual staged site. Only
after real checks use the existing journal transitions build-review,
repair-plan, another build-review, finish-review and feedback as appropriate.
The worker never advances a journal. preview rollback means choosing an
earlier immutable document, not restoring an active WordPress database.
Memory stores only measured wrap outcomes and ranks matching issues
within the supplied site, actor and brand. Scope is not access control.
Do not share receipt files between tenants.

### Reproduce the laboratory

Use the disposable MySQL, WordPress and Playwright job in
.github/workflows/atelier-worker.yml. Never point TFV_LAB at a working
site. lab/check.mjs additionally compiles all four proposals per brief
when run with TFV_LAB=disposable, WP_HOST and WP_ROOT on the local fixture.
The laboratory saves and removes its drafts and attachment fixtures.
The editor check leaves only disposable draft copies in the CI database.
All output in this job is synthetic. Disable TFV_LAB_SHEETS outside CI.
No production screenshots or client inputs belong in logs or Git.

    node --test scripts/atelier/*.test.mjs
    TFV_REQUIRE_BROWSER=1 node --test scripts/atelier/composition-browser.test.mjs

The browser repair and lease tests exercise real Chromium with controlled
fixtures. The latter uses a stub ability transport. Test the actual connected
client adapter separately before relying on its isolation or cleanup.

## Perceptual review

Pass an optional intent to reflect or reflectHandoff. Map slot IDs to roles.
For example a headline role can specify leads (the body slot ID), displaySize,
family, minSize, accent, readableInk and inset. For an action, near, maxGap
and align describe its intended relationship to the text. Use viewport names
to override these fields. A viewport may declare an order of slot IDs and
varyRhythm. These are brief-specific hypotheses. No style is imposed by default.

Use geometry(previousViews) in intent.avoid only for real layouts you want
to challenge. For composition, rhythm or order, provide an array of alternatives
with for (issue codes) and layout (a new Creative Compiler tree). Only the layout
is tried. Content and blockers stay in the original document. For a complete
restart, supply intent.reimagine with a reason and images mapping viewport
names to the current SHA-256 values. The code never chooses a layout from
a previous client's history.

A fresh review is mandatory for subjective changes. Inside the critique
callback, use blindPair from blind.mjs with the two capture directories and
a new private output path. Show only X, Y and task.txt to the reviewer.
Return the result of the private decoder called with choice and observation.
The callback gets hashes plus the trial round, and can resolve the earlier
round from the hashes. Ties, timeouts, missing reviews, unchanged pixels,
new findings and damage to protected larger views keep the earlier document.
A callback cannot certify reviewer independence. The journal and site still
need their existing separate checks. Lessons prioritize previously useful
issue, slot and viewport combinations within scope, never prior page layouts.

### From observation to a new composition

Set a heading role's mobile.balance to true to flag a final word stranded
after a line of three or more words. The browser measures words with Range
without saving text. A width adjustment is tried only on a measured finding.
Leave intentional solitary words alone by omitting the preference.

For flat scenes, set a viewport's reflow to an object such as
`{ "width": 980, "gap": 28, "measures": { "photo": 520 }, "breakBefore": ["notes"] }`.
Width is available content width in CSS pixels. The pass packs the actual
measured regions in order, allocating proportional spans. Optional measures
express desired emphasis. Use an order containing all slot IDs or leave the
DOM sequence in place. Nested scenes need a supplied alternative. The pass
only runs after a relevant finding or an evidence-bound request to reimagine.
No supplied template is required. Check reading and tab order in the result.
Both word balance and composition still require fresh paired visual review.

For the connected path pass `reviewPair: async ({dir, signal}) => ...` to
reflectHandoff instead of building packets in a critique callback. The bridge
resolves captures against the attempt log and checks the hashes. Forward only
the contents of dir to a fresh evaluator. The trusted adapter must isolate
the evaluator from the parent directory and return a choice (X, Y, tie) and
an observation. No missing or indecisive review can promote a subjective edit.
