# Evidence integrity, V2.1

## Artifacts, not strings
Use `schema_version: "2.1"`. Keep per-project evidence files under the project's workspace. Every record has unique ID, kind, workspace-relative path, SHA-256, source digest, actual run ID and timezone timestamp. Paths escaping through `..`, absolute paths or symlinks are rejected. Do not use placeholder paths, invented timestamps or test names as proof.

`source` records must identify the exact path and bytes in the sealed source inventory. Copied or unrelated snippets cannot be implementation anchors. Use `design_artifact` for authored storyboards/plans outside the implementation inventory. `read_receipt` JSON records identify the `resource`, `content_sha256` and `reason` for a file/section actually opened; only these IDs may appear in research.read_ids. A generated receipt does not itself prove a person/model read something: record it only after the read.

`browser_dom` contains actual `url`, `lang`, `viewport: {width,height}`, `document: {client_width,scroll_width}` and `images`. `browser_screenshot` is actual PNG/JPEG bytes. Pair them with the same real `capture_id` and `run_id`. CSS viewport comes from the DOM; do not infer it from screenshot pixel size or a requested resize. Full-page capture pixel height is not viewport height. If the host emits JPEG, preserve its true file type.

Set `project.routes: [{url, lang}, ...]` for language paths such as /de/ and /tr/ or a multi-page site. `studio.py init --route de=https://example.test/de/ --route tr=https://example.test/tr/` records the explicit scope. Repeat per required page/locale; responsive and locale gates cover every declared route. The fallback is project.url in each requested language. Do not broaden scope to any same-domain URL or test only the homepage of a multi-page delivery.

Screenshots must decode, not merely carry header dimensions. Normal browser PNGs have a dependency-free complete stream/CRC check; Pillow is used when available and required for JPEG/other PNG modes. If decoding support is unavailable, report it and keep image verification incomplete. Do not replace the capture with an invented PNG header. These checks still do not prove that a browser really captured the image.

`interaction_log` and `test_log` JSON contain nonempty `tests` with `name`, PASS/FAIL and concrete `observed` values. Record actual steps, target, expected/observed outcome and capabilities. A FAIL case cannot support a PASS check. `design_review` JSON contains `review_mode` (self-critique / independent-agent / human), concrete observations and `artifact_ids` that resolve to the reviewed implementation/screens. `rights_record` identifies each asset, author/source, exact license evidence and permitted usage; an overall provider license is not asset identity proof.

## Binding and limits
PASS/FAIL references must resolve to existing, unchanged files and the current source digest. Old evidence can remain in history but cannot certify a changed implementation. Verification without a workspace cannot validate artifact bytes and cannot approve release. V2.0 sample manifests remain legacy data; use the old structural validator only for historical comparisons, never as the delivery gate.

The verifier checks file existence, hashes, typed payloads, scope and consistency. It cannot prove that a browser really executed, that the model did not fabricate a file, that a review was independent, that a license is legally sufficient or that a design is beautiful. Keep this boundary explicit. Do not reword its output into “emotion verified” or “fraud-proof”. Use real host traces and review when available.

## Commands
```sh
python3 scripts/studio.py init --brief 'User brief' --kind new-site --target static --languages de,tr --source index.html --name 'Project' --purpose 'Visitor outcome' --run-id ACTUAL_RUN_ID --author ACTUAL_AUTHOR --url https://actual-target/ --workspace PROJECT_ROOT --manifest PROJECT_ROOT/design-manifest.json
python3 scripts/studio.py seal-source --workspace PROJECT_ROOT --manifest PROJECT_ROOT/design-manifest.json
python3 scripts/studio.py evidence --workspace PROJECT_ROOT --manifest PROJECT_ROOT/design-manifest.json --kind browser_dom --path evidence/mobile-de.json --id DOM-01 --capture-id ACTUAL_CAPTURE_ID
python3 scripts/studio.py evidence --workspace PROJECT_ROOT --manifest PROJECT_ROOT/design-manifest.json --kind browser_screenshot --path evidence/mobile-de.jpg --id SHOT-01 --capture-id ACTUAL_CAPTURE_ID
python3 scripts/validate_studio_manifest.py --workspace PROJECT_ROOT --input PROJECT_ROOT/design-manifest.json
```
Replace uppercase placeholders only with actual values. Commands record operations; they do not execute the browser or write role recommendations for the assistant.
