/** Calibrate against the current brief. Never infer a brand or emotional response from RGB. */
export function measureRegions() {
  const root = document.querySelector('main') || document.body
  const regions = []
  for (const node of root.querySelectorAll('[class*="tfv-atelier-"]')) {
    const slot = node.className.match(/\btfv-atelier-[a-f0-9]{20}-([a-z0-9-]+)\b/)?.[1]
    if (!slot || node.querySelector('[class*="tfv-atelier-"]')) continue
    const el = node.querySelector('h1,h2,h3,p,a,img')
    if (!el || !el.getClientRects().length) continue
    const box = el.getBoundingClientRect(),
      style = getComputedStyle(el)
    if (!box.width || !box.height || style.visibility === 'hidden') continue
    const range = document.createRange()
    range.selectNodeContents(el)
    const r = el.matches('p,h1,h2,h3') ? range.getBoundingClientRect() : box
    regions.push({
      slot,
      tag: el.tagName.toLowerCase(),
      x: Math.round(r.x),
      y: Math.round(r.y + scrollY),
      w: Math.round(r.width),
      h: Math.round(r.height),
      size: parseFloat(style.fontSize),
      family: style.fontFamily.split(',')[0].replace(/["']/g, '').trim(),
      color: style.color,
    })
    if (regions.length >= 64) break
  }
  return regions
}

function shape(regions, width) {
  // Coarse positional relationships. Ignore labels, actual text and palette.
  return regions.map((r) => [
    r.tag,
    Math.round(((r.x + r.w / 2) * 4) / width),
    Math.round((r.w * 4) / width),
  ])
}
export function geometry(views) {
  return views.map((v) => shape(v.regions || [], v.viewport.width))
}
const same = (a, b) => JSON.stringify(a) === JSON.stringify(b)
const distance = (a, b) => Math.max(0, b.y - a.y - a.h, a.y - b.y - b.h, b.x - a.x - a.w, a.x - b.x - b.w)
const rgb = (hex) =>
  'rgb(' +
  hex
    .slice(1)
    .match(/../g)
    .map((s) => parseInt(s, 16))
    .join(', ') +
  ')'

export function diagnose(views, intent = {}) {
  const issues = []
  if (
    intent.avoid?.some((layout) => same(layout, geometry(views))) &&
    views.every((v) => v.regions?.length >= 3)
  )
    issues.push({ code: 'REPEATED_COMPOSITION', view: 'desktop' })
  for (const v of views) {
    const view = v.viewport.name
    const regions = v.regions || []
    const get = (slot) => regions.find((x) => x.slot === slot)
    const note = (code, slot) => issues.push({ code, slot, view })
    for (const [slot, role] of Object.entries(intent.roles || {})) {
      const el = get(slot)
      if (!el) {
        note('MISSING_REGION', slot)
        continue
      }
      const target = { ...role, ...role[view] }
      if (target.minSize && el.size < target.minSize) note('TYPE_TOO_SMALL', slot)
      if (target.family && el.family !== target.family) note('TYPE_VOICE', slot)
      if (target.accent && /^#[a-f0-9]{6}$/i.test(target.accent) && el.color !== rgb(target.accent))
        note('BRAND_COLOR', slot)
      if (target.leads && get(target.leads) && el.size <= get(target.leads).size)
        note('LOST_HIERARCHY', slot)
      const partner = get(target.near)
      if (partner && distance(el, partner) > target.maxGap) note('DETACHED_ACTION', slot)
      if (el.x < target.inset || v.viewport.width - el.x - el.w < target.inset) note('MISSING_MARGIN', slot)
    }
    const sequence = intent[view]?.order
    if (
      sequence?.length &&
      sequence.some((s, i) => i && get(s) && get(sequence[i - 1]) && get(s).y < get(sequence[i - 1]).y)
    )
      note('READING_ORDER')
    if (intent[view]?.varyRhythm) {
      const ordered = regions.filter((r) => r.tag === 'p' || r.tag === 'img').sort((a, b) => a.y - b.y)
      const gaps = ordered.slice(1).map((r, i) => r.y - ordered[i].y - ordered[i].h)
      if (gaps.length >= 3 && Math.min(...gaps) >= 0 && Math.max(...gaps) - Math.min(...gaps) <= 2)
        note('UNIFORM_RHYTHM')
    }
  }
  return issues
}
export function propose(document, issue, intent = {}, seen = () => false) {
  const { code, slot, view } = issue
  const level = view === 'desktop' ? 'base' : view
  const next = structuredClone(document)
  const find = (node) => (node.id === slot ? node : node.children?.map(find).find(Boolean))
  const node = find(next.layout)
  const role = intent.roles?.[slot]
  const target = { ...role, ...role?.[view] }
  const apply = (el, style) => {
    el.styles ??= {}
    el.styles[level] = { ...el.styles[level], ...style }
    return next
  }
  if (node?.kind === 'slot') {
    if (code === 'TEXT_OVERFLOW')
      return apply(node, { 'min-width': '0', 'white-space': 'normal', 'overflow-wrap': 'anywhere' })
    if (code === 'CHECK_CONTRAST' && target.readableInk) return apply(node, { color: target.readableInk })
    if (code === 'BRAND_COLOR') return apply(node, { color: target.accent })
    if (code === 'TYPE_VOICE') return apply(node, { 'font-family': target.family })
    if (code === 'TYPE_TOO_SMALL') return apply(node, { 'font-size': target.minSize + 'px' })
    if (code === 'LOST_HIERARCHY' && target.displaySize)
      return apply(node, { 'font-size': target.displaySize })
    if (code === 'MISSING_MARGIN')
      return apply(node, {
        'padding-left': target.inset + 'px',
        'padding-right': target.inset + 'px',
        'box-sizing': 'border-box',
      })
    if (code === 'DETACHED_ACTION' && target.align)
      return apply(node, { 'align-self': target.align, 'justify-self': 'start' })
  }
  if (
    ![
      'READING_ORDER',
      'REPEATED_COMPOSITION',
      'UNIFORM_RHYTHM',
      'DETACHED_ACTION',
      'LOST_HIERARCHY',
      'REIMAGINE',
    ].includes(code)
  )
    return
  // Only layouts cross this boundary. Content and unresolved feature blockers remain invariant.
  for (const alternative of (intent.alternatives || []).slice(0, 32)) {
    if (!alternative.for?.includes(code) || !alternative.layout) continue
    const trial = { ...next, layout: structuredClone(alternative.layout) }
    if (!seen(trial)) return trial
  }
}
