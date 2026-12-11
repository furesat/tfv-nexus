# Resumable Native PHP Clone Project (rc18)

The legacy one-shot capture retains its three private snapshots per site for backward compatibility. The project pipeline does **not** consume those slots or require a daily pause. One active project per non-main, explicitly noindex destination site, with a durable queue of up to 500 approved public URLs. Each step is a separate MCP request; no daemon, scheduler, SSH or extra service. Only one capture/transfer unit at a time across the WordPress network under the shared clone lease.

## Flow

1. clone_project_start: authorize source/asset reproduction, set explicit destination site_id, approved aliases/CDN hosts, optional seed URLs and max_pages (up to 500).
2. clone_project_step: perform one bounded unit by default, or pass max_units (1–5) to advance several units of the same page: capture one queued page and its available assets, import one hash-verified raster image, or create and verify one Gutenberg draft. No second capture starts in that request; additional units start only while the soft time budget has room. Every successful unit commits a checkpoint. Call again to continue. No daily limit; the capture request/byte/time limits remain (22 seconds, 24 resource-fetch attempts, 2 MiB ZIP). Network/PHP hard timeouts still apply. Image import is a separate bounded single-image operation (256 KiB captured bytes, 8 megapixels), using normal WordPress media handling. Imported public-source media use normal publicly reachable upload URLs; noindex is not authentication.
3. clone_project_enqueue: add up to 100 explicit approved URLs per call without restarting the project, useful for pages that navigation did not expose.
4. clone_project_status: paginated queue, verified/partial/failed/blocked/alias counts, current progress and revision. The owning actor can omit project_id to recover the active project identifier. A drained queue is not proof of full fidelity.
5. clone_project_verify: independently recheck draft title, stored markup hash, ownership and unpublished status in a bounded window. Imported original raster bytes are verified at import/reuse. This is not a later full media audit or screenshot comparison.
6. clone_project_retry: retry failed capture (three automatic attempts before failure), unblock a transfer, or explicitly skip a blocked unit to continue. Partial completed drafts are never silently overwritten.
7. clone_project_close: explicit confirm discards the queue/active snapshot, retaining all imported drafts/attachments. No automatic cleanup of WordPress objects.

## Recovery and resource use

Site/actor-bound checkpoint is one non-autoloaded option limited to 4 MiB of JSON representation. Only one active private batch ZIP; release after draft verification and retain source/draft/archive hashes and counts. No public archive URL. Stable generated object slugs plus ownership marker in the same post insert permit safe retry after lost checkpoints. An existing modified or unrelated object blocks rather than overwrites. WordPress media API may leave an orphan temporary/uploaded file after a hard process crash; no automatic destructive cleanup. Exact source redirects deduplicated when already transferred. Existing posts are never modified. No-index site is required again at every mutation step.

## Limits and acceptance

This version moves **semantic editable draft content** plus supported captured raster images. It does not preserve complete source DOM, menu/URL relationships, apply CSS, import fonts or all image variants, execute JavaScript, or reconstruct layout/pixel parity. The current bounded crawler skips query links and unsupported/oversized assets; report missing items and partial pages rather than claiming success. The 500-address frontier is a design limit, not a tested 500-page production migration. Full acceptance requires CI on supported PHP versions and an authorized live staging test, including interrupted requests, source coverage, storage and host resource usage.
