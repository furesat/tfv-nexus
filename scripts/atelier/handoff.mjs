/**
 * Connected client bridge. Adapters are trusted client code, never loaded
 * from a brief, URL or the WordPress database. The only ability calls here
 * are read-only. Each adapter preview must be private and disposable.
 */
import { mkdir, readFile, writeFile } from 'node:fs/promises'
import { join } from 'node:path'
import { capture, targetURL } from './capture.mjs'
import { prepareMirror, prepareBuildReview } from './worker.mjs'
import { reflect } from './reflection.mjs'
import { blindReviewer } from './blind.mjs'

const validHash = (s) => typeof s === 'string' && /^[a-f0-9]{64}$/.test(s)

export function verifyJournal(journal, request) {
  const h = journal?.handoff
  if (
    !Number.isSafeInteger(request.site_id) ||
    request.site_id < 1 ||
    !Number.isSafeInteger(request.actor) ||
    request.actor < 1 ||
    !Number.isSafeInteger(request.revision) ||
    request.revision < 1 ||
    !/^run_[a-z0-9]{12}$/.test(request.run_id) ||
    journal?.site_id !== request.site_id ||
    journal.actor !== request.actor ||
    journal.run_id !== request.run_id ||
    journal.revision !== request.revision ||
    !['HANDED_OFF', 'REPAIR_REQUIRED'].includes(journal.stage) ||
    journal.decision?.decision !== 'KEEP' ||
    h?.route !== 'creative-compiler' ||
    h.priority !== 'design-first' ||
    h.implementation_status !== 'CREATIVE_PREVIEW_READY_NOT_BUILT' ||
    !h.creative_layout ||
    !validHash(h.creative_layout_sha256) ||
    !validHash(h.prototype_sha256) ||
    ![h.selected_direction, h.selected_palette].every((n) => Number.isInteger(n) && n > 0 && n <= 32)
  )
    throw Error('Missing, stale or mismatched owner-selected Atelier handoff')
  return h
}

export async function reflectHandoff({
  request,
  ability,
  preview,
  origin,
  chromium,
  prototype,
  out,
  intent,
  critique,
  reviewPair,
  memory = [],
  budget = 2,
  deadlineMs = 120000,
}) {
  if (reviewPair && critique) throw Error('Choose a single review adapter')
  const { site_id, run_id, actor, brand } = request
  const allowed = targetURL(origin).origin
  const read = async () =>
    verifyJournal(await ability('tfv-studio/atelier-status', { site_id, run_id }), request)
  const handoff = await read()
  await mkdir(out, { mode: 0o700 })
  const mirror = await prepareMirror({ prototype, out: join(out, 'mirror') })
  if (mirror.artifact.sha256 !== handoff.prototype_sha256) throw Error('Different prototype')
  const frozen = join(out, 'mirror', 'prototype.png')
  const attempts = []
  const result = await reflect({
    document: handoff.creative_layout,
    scope: { site: String(site_id), actor: String(actor), brand },
    intent,
    critique: reviewPair ? blindReviewer({ out, attempts, review: reviewPair }) : critique,
    memory,
    budget,
    deadlineMs,
    render: async (document, n, signal) => {
      signal.throwIfAborted()
      await read()
      const compiled = await ability('tfv-studio/atelier-preview-creative', { site_id, run_id, document })
      if (
        !compiled?.ready_for_guarded_draft_preview ||
        compiled.publish_authority !== 'NOT_GRANTED' ||
        !validHash(compiled.document_sha256) ||
        compiled.scope_class !== 'tfv-atelier-' + compiled.document_sha256.slice(0, 20) ||
        (!n && compiled.document_sha256 !== handoff.creative_layout_sha256) ||
        attempts.some((a) => a.document === compiled.document_sha256)
      )
        throw Error('Unusable or repeated compiler preview')
      signal.throwIfAborted()
      const dir = join(out, 'capture-' + n)
      const lease = await preview(compiled, signal)
      if (typeof lease?.dispose !== 'function') throw Error('Disposable preview required')
      try {
        signal.throwIfAborted()
        if (lease.site_id !== site_id || targetURL(lease.url).origin !== allowed)
          throw Error('Preview scope mismatch')
        await capture({ url: lease.url, out: dir, chromium, signal, expectedScope: compiled.scope_class })
      } finally {
        await lease.dispose()
      }
      const packet = await prepareBuildReview({
        prototype: frozen,
        captureDir: dir,
        out: join(out, 'review-' + n),
      })
      if (packet.concept.sha256 !== handoff.prototype_sha256) throw Error('Prototype changed')
      const manifest = JSON.parse(await readFile(join(dir, 'capture.json'), 'utf8'))
      if (manifest.viewports.some((v, i) => v.sha256 !== packet.evidence[i].sha256))
        throw Error('Evidence changed')
      attempts.push({
        round: n,
        document: compiled.document_sha256,
        images: packet.evidence.map((e) => e.sha256),
      })
      return manifest.viewports
    },
  })
  // Never advance the journal, authorize publication or reuse results after concurrent edits.
  await read()
  const { best, ...trace } = result
  const receipt = {
    ...trace,
    attempts,
    selected: best.round,
    issues: best.issues,
    independence: 'NOT_VERIFIED',
    site_id,
    run_id,
    revision: request.revision,
  }
  await writeFile(join(out, 'receipt.json'), JSON.stringify(receipt, null, 2), { flag: 'wx', mode: 0o600 })
  await writeFile(join(out, 'selected.json'), JSON.stringify(best.document, null, 2), {
    flag: 'wx',
    mode: 0o600,
  })
  return receipt
}
