import test from 'node:test'
import assert from 'node:assert/strict'
import { verifyJournal } from './handoff.mjs'

const request = { site_id: 4, actor: 8, run_id: 'run_123456abcdef', revision: 7 }
const journal = {
  ...request,
  stage: 'HANDED_OFF',
  decision: { decision: 'KEEP' },
  handoff: {
    route: 'creative-compiler',
    priority: 'design-first',
    implementation_status: 'CREATIVE_PREVIEW_READY_NOT_BUILT',
    selected_direction: 2,
    selected_palette: 1,
    creative_layout: { layout: {} },
    creative_layout_sha256: 'a'.repeat(64),
    prototype_sha256: 'b'.repeat(64),
  },
}
test('preview bridge rejects cross-site, actor, stale revision, blocked compiler and missing decisions', () => {
  assert.equal(verifyJournal(journal, request), journal.handoff)
  for (const delta of [
    { actor: 7 },
    { site_id: 1 },
    { revision: 8 },
    { run_id: 'run_123456abcdefg' },
    { stage: 'EXPLORING' },
    { decision: { decision: 'REFINE' } },
  ])
    assert.throws(() => verifyJournal({ ...journal, ...delta }, request))
  for (const delta of [
    { selected_direction: 0 },
    { selected_palette: 0 },
    { priority: 'editability-first' },
    { implementation_status: 'COMPILER_FIDELITY_BLOCKED' },
  ])
    assert.throws(() => verifyJournal({ ...journal, handoff: { ...journal.handoff, ...delta } }, request))
})
