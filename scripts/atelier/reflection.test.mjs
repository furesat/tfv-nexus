import test from 'node:test'
import assert from 'node:assert/strict'
import { arrange, compose, displayScale } from './compose.mjs'
import { contrast, explore, reflect, findings } from './reflection.mjs'
import { VIEWPORTS } from './capture.mjs'
import { changedCells } from './critic.mjs'
import { briefs, concepts } from './lab/briefs.mjs'

const document = compose({ regions: [{ id: 'title' }], plans: { base: ['title'] } })
const scope = { site: 'site', actor: 'editor', brand: 'brand' }
function views(broken = false) {
  return VIEWPORTS.map((viewport, i) => ({
    viewport,
    sha256: String(i + (broken && i === 2 ? 3 : 0)).repeat(64),
    samples: [],
    blockedRequests: 0,
    pixels: { range: 100, grid: Array(108).fill(24) },
    composition: { findings: [] },
    evidence: { brokenImages: 0 },
    surface: {
      images: 1,
      controls: 1,
      h1: 1,
      issues: broken && i === 2 ? [{ code: 'TEXT_OVERFLOW', slot: 'title', index: 0 }] : [],
    },
  }))
}
test('matrix allows voids but rejects collisions, partial scores and non-rectangular cells', () => {
  assert.equal(arrange(['a .', 'a b'], ['a', 'b']).placements.a['grid-row'], '1 / 3')
  for (const rows of [['a b', 'a a'], ['a'], ['a b', 'b'], ['a c']])
    assert.throws(() => arrange(rows, ['a', 'b']))
  assert.throws(() => displayScale({ text: '', share: 1 }))
  assert.notEqual(displayScale({ text: 'Leaf', share: 1 }), displayScale({ text: 'Leaf', share: 0.5 }))
})
test('actual placements survive relabeling and recoloring', () => {
  const d = briefs[0],
    options = concepts(d, 1),
    clone = structuredClone(options[0])
  clone.document.layout.styles.base.background = '#fff'
  clone.story = 'different words'
  assert.deepEqual(explore(d, [options[0], clone])[1].signals, ['REPEATED_STRUCTURE'])
  for (const brief of briefs)
    assert.equal(new Set(explore(brief, concepts(brief, 1)).map((x) => x.structure)).size, 4)
  assert.equal(contrast('#ffffff', '#000000'), 21)
  assert.throws(() => contrast('red', '#111111'))
})
test('pixel grid marks the changed cell, missing and truncated evidence fail closed', () => {
  const v = views()
  v[1].pixels.grid[3] = 56
  assert.deepEqual(changedCells(v[0].pixels, v[1].pixels), [1])
  assert.throws(() => findings(v.slice(1)))
  v[0].surface.truncated = true
  assert.throws(() => findings(v))
})
test('measured improvement, preserved input, scoped memory and no obligatory iteration', async () => {
  const r = await reflect({ document, scope, render: async (_, n) => views(n === 0) })
  assert.equal(r.best.round, 1)
  assert.equal(r.best.document.layout.children[0].styles.mobile['overflow-wrap'], 'anywhere')
  assert.deepEqual(document.layout.children[0].styles.mobile, {})
  assert.equal(r.memory.length, 1)
  assert.equal(r.publish_authority, 'NOT_GRANTED')
  let count = 0
  const keep = await reflect({
    document,
    scope: { ...scope, site: 'other' },
    memory: r.memory,
    render: async () => {
      count++
      return views()
    },
  })
  assert.equal(count, 1)
  assert.equal(keep.memory.length, 0)
})
test('failed render, layout regressions, missing pixels and stagnation restore original', async () => {
  for (const type of ['exception', 'desktop', 'lost', 'new', 'stale', 'unchanged']) {
    const r = await reflect({
      document,
      scope,
      render: async (_, n) => {
        if (!n) return views(true)
        if (type === 'exception') throw Error('preview')
        const v = views()
        if (type === 'desktop') v[0].sha256 = 'a'.repeat(64)
        if (type === 'lost') v[1].surface.controls = 0
        if (type === 'new') v[1].surface.issues.push({ code: 'BROKEN_IMAGE' })
        if (type === 'stale') v[2].sha256 = '5'.repeat(64)
        if (type === 'unchanged') return views(true)
        return v
      },
    })
    assert.equal(r.best.round, 0)
    assert.equal(r.memory.length, 0)
    assert.equal(r.log[0].rollback, r.best.sha)
  }
  await assert.rejects(reflect({ document, scope, budget: 5 }))
  const result = await reflect({ document, scope, budget: 0, render: async () => views(true) })
  assert.equal(result.reason, 'BUDGET')
})

import { direct } from './direct.mjs'
test('owner-facing handoff keeps four IDs, preview documents and contrast evidence', () => {
  const dna = briefs[1],
    choices = concepts(dna, 12)
  const packet = direct({ dna, choices, palettes: [dna] })
  assert.equal(packet.directions[3].id, 'direction-4')
  assert.equal(packet.directions[1].document.content[1].document.nodes[0].media_id, 12)
  assert.match(packet.directions[0].structure_sha256, /^[a-f0-9]{64}$/)
  assert.ok(packet.paletteChecks[0].text > 4.5)
  assert.equal(packet.visual_status, 'NOT_RUN')
  for (const n of [1, 2, 3, 5, 9]) {
    const packet = direct({
      dna,
      choices: Array.from({ length: n }, (_, i) => choices[i % choices.length]),
    })
    assert.equal(packet.directions.length, n)
  }
  assert.throws(() => direct({ dna, choices: [] }))
})

import { diagnose, geometry, propose } from './art-direction.mjs'
test('brief-specific diagnosis and reversible changes cover hierarchy, rhythm, composition and brand', () => {
  const v = views()
  for (const item of v)
    item.regions = Array.from({ length: 4 }, (_, i) => ({
      slot: ['title', 'text', 'image', 'action'][i],
      tag: 'p',
      x: 0,
      y: 50 * i,
      w: 200,
      h: 30,
      size: 14,
      family: 'Body',
      color: 'rgb(0, 0, 0)',
    }))
  const intent = {
    roles: {
      title: {
        leads: 'text',
        minSize: 25,
        family: 'Poster',
        displaySize: '3em',
        inset: 20,
        accent: '#224466',
        near: 'action',
        maxGap: 40,
        align: 'end',
      },
    },
    avoid: [geometry(v)],
    mobile: { order: ['text', 'title'], varyRhythm: true },
  }
  const issues = diagnose(v, intent)
  const codes = new Set(issues.map((x) => x.code))
  assert.deepEqual(
    [...codes].sort(),
    [
      'TYPE_TOO_SMALL',
      'TYPE_VOICE',
      'BRAND_COLOR',
      'LOST_HIERARCHY',
      'DETACHED_ACTION',
      'MISSING_MARGIN',
      'READING_ORDER',
      'UNIFORM_RHYTHM',
      'REPEATED_COMPOSITION',
    ].sort(),
  )
  intent.alternatives = [{ for: [...codes], layout: { ...document.layout, id: 'replacement' } }]
  for (const issue of issues) {
    const trial = propose(document, issue, intent)
    assert.deepEqual(trial.content, document.content)
    assert.notDeepEqual(trial.layout, document.layout)
  }
  assert.deepEqual(diagnose(v), [])
})
test('complete reimagination requires exact evidence and a second decision, cannot replace copy', async () => {
  const first = views()
  const intent = {
    reimagine: {
      reason: 'Opening obscures the purpose',
      images: Object.fromEntries(first.map((v) => [v.viewport.name, v.sha256])),
    },
    alternatives: [{ for: ['REIMAGINE'], layout: { ...document.layout, id: 'alternative' }, content: [] }],
  }
  const render = async (_, n) => {
    const v = views()
    if (n) v[0].sha256 = 'a'.repeat(64)
    return v
  }
  for (const keep of ['before', 'after', null]) {
    const r = await reflect({
      document,
      scope,
      render,
      intent,
      critique: keep
        ? async ({ before, after }) => ({
            before,
            after,
            keep,
            observation: 'Synthetic vote for test only',
          })
        : undefined,
    })
    assert.equal(r.best.round, keep === 'after' ? 1 : 0)
    assert.deepEqual(r.best.document.content, document.content)
  }
  intent.reimagine.images.mobile = 'wrong'
  assert.equal((await reflect({ document, scope, render, intent })).log.length, 0)
})

test('the measured layout pass recomposes a repeated scene without a supplied alternative', () => {
  const regions = ['lead', 'photo', 'detail', 'action'].map((id, i) => ({
    id,
    slot: id,
    w: [320, 600, 400, 150][i],
  }))
  const doc = compose({ regions, plans: { base: regions.map((r) => r.id) } })
  const issue = { code: 'REPEATED_COMPOSITION', view: 'desktop' }
  const config = { width: 1000, gap: 20 }
  assert.equal(propose(doc, issue, {}, undefined, regions), undefined)
  const result = propose(doc, issue, { desktop: { reflow: config } }, undefined, regions)
  assert.deepEqual(result.content, doc.content)
  const slots = result.layout.children
  assert.deepEqual(
    slots.map((s) => s.id),
    regions.map((r) => r.id),
  )
  assert.deepEqual(
    slots.map((s) => s.styles.base['grid-row']),
    ['1 / 2', '1 / 2', '2 / 3', '2 / 3'],
  )
  assert.deepEqual(
    slots.map((s) => s.styles.base['grid-column']),
    ['1 / 9', '9 / 25', '1 / 18', '18 / 25'],
  )
  for (const order of [['photo'], ['lead', 'lead', 'detail', 'action']])
    assert.equal(propose(doc, issue, { desktop: { order, reflow: config } }, undefined, regions), undefined)
  assert.equal(propose(doc, issue, { desktop: { reflow: config } }, undefined, regions.slice(1)), undefined)
  assert.equal(doc.layout.children[0].styles.base['grid-column'], '1 / 2')
})

test('a visual trial cannot hide a measured paragraph to fix overflow', async () => {
  const result = await reflect({
    document,
    scope,
    render: async (_, n) => {
      const v = views(!n)
      v[2].regions = n ? [] : [{ slot: 'title', tag: 'p' }]
      return v
    },
  })
  assert.equal(result.log[0].regression, 'REGION_DRIFT')
  assert.equal(result.best.round, 0)
})
