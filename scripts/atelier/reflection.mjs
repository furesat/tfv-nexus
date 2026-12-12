import { diagnose, propose } from './art-direction.mjs'
import { createHash } from 'node:crypto'
import { VIEWPORTS } from './capture.mjs'
import { changedCells } from './critic.mjs'

const fingerprint = (value) => createHash('sha256').update(JSON.stringify(value)).digest('hex')
const levels = ['base', 'tablet', 'mobile']
function shape(node) {
  // Ignore identity, color, typeface and copy. Keep reading order and responsive placement.
  const keys = [
    'display',
    'grid-template-columns',
    'grid-column',
    'grid-row',
    'order',
    'flex-direction',
    'text-align',
    'align-self',
  ]
  return [
    node.kind,
    node.tag,
    levels.map((k) => keys.map((p) => node.styles?.[k]?.[p])),
    (node.children || []).map(shape),
  ]
}
export function contrast(a, b) {
  function light(hex) {
    if (!/^#[a-f\d]{6}$/i.test(hex)) throw Error('Expected six-digit RGB')
    return hex
      .slice(1)
      .match(/../g)
      .map((s) => parseInt(s, 16) / 255)
      .reduce(
        (sum, c, i) =>
          sum + [0.2126, 0.7152, 0.0722][i] * (c <= 0.04045 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4),
        0,
      )
  }
  const x = light(a),
    y = light(b)
  return (Math.max(x, y) + 0.05) / (Math.min(x, y) + 0.05)
}

// Project-supplied compositions, not a sector-to-preset map. Never pick for the owner.
export function explore(dna, concepts, references = []) {
  for (const field of ['brand', 'audience', 'feeling', 'task', 'proof', 'basis']) {
    if (typeof dna?.[field] !== 'string' || !dna[field].trim()) throw Error('Missing brief field ' + field)
  }
  if (!Array.isArray(concepts) || !concepts.length || concepts.length > 32 || references.length > 100)
    throw Error('Exploration budget')
  const seen = new Set(references)
  return concepts.map(({ document, story, interaction, signature }) => {
    if (![story, interaction, signature].every((x) => typeof x === 'string' && x.trim()))
      throw Error('Describe the direction')
    const structure = fingerprint(shape(document.layout))
    const signals = seen.has(structure) ? ['REPEATED_STRUCTURE'] : []
    seen.add(structure)
    const { paper, ink, accent } = dna
    const ratios = [ink, accent].map((c) => contrast(paper, c))
    if (ratios.some((x) => x < 4.5)) signals.push('CHECK_BODY_PALETTE')
    return {
      structure,
      story,
      interaction,
      signature,
      signals,
      ratios,
      emotionalHypothesis: dna.feeling,
      review: [dna.audience, dna.task, dna.proof],
      brand: dna.brand,
      basis: dna.basis,
    }
  })
}

export function findings(views) {
  if (!Array.isArray(views) || views.length !== 3) throw Error('Incomplete capture')
  return VIEWPORTS.flatMap(({ name, width, height }, i) => {
    const v = views[i]
    if (
      v.viewport?.name !== name ||
      v.viewport.width !== width ||
      v.viewport.height !== height ||
      !/^[0-9a-f]{64}$/.test(v.sha256) ||
      !v.surface ||
      !v.composition ||
      !v.pixels ||
      v.surface.truncated ||
      v.composition.measurementIncomplete
    )
      throw Error('Unusable evidence for ' + name)
    changedCells(v.pixels, v.pixels)
    const issues = [...v.surface.issues, ...v.composition.findings]
    if (v.pixels.range < 4) issues.push({ code: 'CHECK_BLANK_VIEWPORT' })
    if (v.evidence.brokenImages) issues.push({ code: 'BROKEN_MEDIA' })
    if (v.blockedRequests) issues.push({ code: 'CHECK_BLOCKED_RESOURCES' })
    return issues.map(({ slot, code, index }) => ({ view: name, slot, code, index }))
  })
}

function regression(before, after, issue) {
  const known = new Set(findings(before).map(fingerprint))
  if (findings(after).some((x) => !known.has(fingerprint(x)))) return 'NEW_ISSUE'
  for (const [i, v] of before.entries()) {
    const next = after[i]
    if (['controls', 'h1', 'images'].some((k) => v.surface[k] !== next.surface[k])) return 'CONTENT_DRIFT'
    const slots = (view) => (view.regions || []).map((r) => [r.slot, r.tag]).sort()
    if (fingerprint(slots(v)) !== fingerprint(slots(next))) return 'REGION_DRIFT'
    if (v.blockedRequests || next.blockedRequests) return 'INCOMPLETE_RESOURCES'
    const changed = changedCells(v.pixels, next.pixels)
    const protectedView = issue.view === 'mobile' ? i < 2 : issue.view === 'tablet' && i === 0
    if (
      protectedView &&
      (changed.length ||
        v.sha256 !== next.sha256 ||
        v.samples.length !== next.samples.length ||
        v.samples.some((s, j) => s.sha256 !== next.samples[j].sha256))
    )
      return 'PROTECTED_VIEW_CHANGED'
    if (
      v.viewport.name === issue.view &&
      v.sha256 === next.sha256 &&
      v.samples.length === next.samples.length &&
      v.samples.every((s, j) => s.sha256 === next.samples[j].sha256)
    )
      return 'NO_VISIBLE_CHANGE'
  }
  return null
}

// render must be an isolated preview adapter. No writes to an existing WP page.
// Each attempt is immutable. A failed trial just leaves the best snapshot selected.
export async function reflect({
  document,
  render,
  scope,
  memory = [],
  budget = 2,
  deadlineMs = 120000,
  intent = {},
  critique,
}) {
  if (
    !Number.isInteger(budget) ||
    budget < 0 ||
    budget > 4 ||
    !Number.isFinite(deadlineMs) ||
    deadlineMs <= 0 ||
    deadlineMs > 300000
  )
    throw Error('Invalid budget')
  if (!['site', 'actor', 'brand'].every((k) => typeof scope?.[k] === 'string' && scope[k].trim()))
    throw Error('Missing memory scope')
  const key = fingerprint([scope.site, scope.actor, scope.brand])
  const lessons = memory
    .filter(
      (x) => x.key === key && typeof x.rule === 'string' && Array.isArray(x.after) && Array.isArray(x.before),
    )
    .slice(-30)
  const log = [],
    seen = new Set(),
    start = Date.now()
  const capture = async (doc, round) => {
    const sha = fingerprint(doc)
    if (seen.has(sha)) throw Error('Repeated candidate')
    seen.add(sha)
    const remaining = deadlineMs - (Date.now() - start)
    if (remaining <= 0) throw Error('Deadline')
    const signal = AbortSignal.timeout(Math.ceil(remaining))
    const views = await Promise.race([
      render(structuredClone(doc), round, signal),
      new Promise((_, reject) =>
        signal.addEventListener('abort', () => reject(Error('Deadline')), { once: true }),
      ),
    ])
    signal.throwIfAborted()
    const issues = [...findings(views), ...diagnose(views, intent)]
    if (
      round === 0 &&
      intent.reimagine?.reason?.trim() &&
      views.every((v) => intent.reimagine.images?.[v.viewport.name] === v.sha256)
    ) {
      issues.push({ code: 'REIMAGINE', view: 'desktop' })
    }
    return { document: doc, sha, views, issues, round }
  }
  let best = await capture(structuredClone(document), 0)
  function stop(reason) {
    return {
      best,
      log,
      reason,
      memory: lessons.slice(-30),
      visual_status: 'REVIEW_REQUIRED',
      publish_authority: 'NOT_GRANTED',
    }
  }
  for (let n = 1; n <= budget; n++) {
    const candidates = best.issues
      .map((issue) => ({
        issue,
        proposal: propose(
          best.document,
          issue,
          intent,
          (doc) => seen.has(fingerprint(doc)),
          best.views.find((v) => v.viewport.name === issue.view)?.regions,
        ),
      }))
      .filter((c) => c.proposal)
    const preferred =
      candidates.find(({ issue }) =>
        lessons.some((l) => l.rule === issue.code && l.slot === issue.slot && l.view === issue.view),
      ) || candidates[0]
    if (!preferred) return stop(best.issues.length ? 'DIRECTOR_REVIEW' : 'NO_MEASURED_DEFECT')
    const { issue, proposal: proposed } = preferred
    if (seen.has(fingerprint(proposed))) return stop('NO_PROGRESS')
    const entry = { before: best.sha, issue, round: n }
    log.push(entry)
    let trial
    try {
      trial = await capture(proposed, n)
    } catch (error) {
      entry.rollback = best.sha
      entry.failure = error.message
      return stop('PREVIEW_FAILED')
    }
    entry.after = trial.sha
    entry.regression = regression(best.views, trial.views, issue)
    const prior = new Set(best.issues.map(fingerprint))
    if (trial.issues.some((x) => !prior.has(fingerprint(x)))) entry.regression = 'NEW_ISSUE'
    if (
      !entry.regression &&
      [
        'REIMAGINE',
        'REPEATED_COMPOSITION',
        'UNIFORM_RHYTHM',
        'READING_ORDER',
        'DETACHED_ACTION',
        'LOST_HIERARCHY',
        'STRANDED_WORD',
        'TYPE_VOICE',
        'BRAND_COLOR',
      ].includes(issue.code)
    ) {
      // An aesthetic change needs a separate visual decision tied to both capture sets.
      const images = (x) => x.views.map((v) => v.sha256)
      const remaining = deadlineMs - (Date.now() - start)
      let decision
      if (critique && remaining > 0) {
        const signal = AbortSignal.timeout(Math.ceil(remaining))
        try {
          decision = await Promise.race([
            critique({ before: images(best), after: images(trial), round: n, signal }),
            new Promise((resolve) => signal.addEventListener('abort', () => resolve(null), { once: true })),
          ])
        } catch {
          decision = null
        }
      }
      if (
        decision?.keep !== 'after' ||
        typeof decision.observation !== 'string' ||
        !decision.observation.trim() ||
        !images(trial).every(
          (sha, i) => sha === decision.after?.[i] && images(best)[i] === decision.before?.[i],
        )
      )
        entry.regression = 'VISUAL_REVIEW_REQUIRED'
      else entry.observation = decision.observation.slice(0, 1000)
    }
    if (entry.regression || trial.issues.some((x) => fingerprint(x) === fingerprint(issue))) {
      entry.rollback = best.sha
      return stop('ROLLBACK')
    }
    const proof = (x) => x.views.map((v) => v.sha256)
    lessons.push({
      key,
      rule: issue.code,
      slot: issue.slot,
      view: issue.view,
      before: proof(best),
      after: proof(trial),
    })
    best = trial
    if (!best.issues.length) return stop('NO_MEASURED_DEFECT')
  }
  return stop('BUDGET')
}
