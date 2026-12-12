// Free-form rectangular scores. A cell names a native region, "." reserves space.
// Authors supply independent scores per viewport, with one accessible DOM order.
export function arrange(rows, ids) {
  const cells = rows.map((row) => row.trim().split(/\s+/))
  const width = cells[0]?.length
  if (
    !width ||
    width > 24 ||
    cells.length > 24 ||
    cells.some((row) => row.length !== width || row.some((id) => id !== '.' && !ids.includes(id)))
  )
    throw Error('Invalid grid')
  const placements = {}
  for (const id of ids) {
    const points = []
    cells.forEach((row, y) =>
      row.forEach((value, x) => {
        if (value === id) points.push([x, y])
      }),
    )
    if (!points.length) throw Error('Missing region ' + id)
    const [left, top] = [0, 1].map((i) => Math.min(...points.map((p) => p[i])))
    const [right, bottom] = [0, 1].map((i) => Math.max(...points.map((p) => p[i])))
    if ((right - left + 1) * (bottom - top + 1) !== points.length)
      throw Error('Non-rectangular region ' + id)
    placements[id] = {
      'grid-column': left + 1 + ' / ' + (right + 2),
      'grid-row': top + 1 + ' / ' + (bottom + 2),
    }
  }
  return { columns: 'repeat(' + width + ', minmax(0, 1fr))', placements }
}

export function compose({ regions, plans, surface = {}, styles = {}, id = 'scene' }) {
  const ids = regions.map((r) => r.id)
  if (new Set(ids).size !== ids.length || !ids.length || ids.length > 63 || !plans.base)
    throw Error('Invalid regions')
  const layout = {
    kind: 'group',
    id,
    styles: {},
    children: ids.map((key) => ({ id: key, kind: 'slot', content_id: key, styles: {} })),
  }
  for (const k of ['base', 'tablet', 'mobile']) {
    const grid = plans[k] && arrange(plans[k], ids)
    layout.styles[k] = {
      ...(grid ? { display: 'grid', 'grid-template-columns': grid.columns } : {}),
      ...surface[k],
    }
    for (const node of layout.children)
      node.styles[k] = { ...grid?.placements[node.id], ...styles[node.id]?.[k] }
  }
  return {
    schema: 'tfv.creative-layout.v1',
    layout,
    content: structuredClone(regions),
    unresolved_features: [],
  }
}

// Provisional type scale from line capacity and the author's display intent.
// Real faces, scripts and wrapping must be checked in the browser.
export function displayScale({ text, share, emWidth = 0.55, lines = 2, min = 32, max = 144 }) {
  if (!text.trim() || !(share > 0 && share <= 1 && emWidth > 0 && lines >= 1 && max >= min && min > 0))
    throw Error('Invalid type target')
  const chars = Math.max(...text.split(/\s+/).map((w) => [...w].length), [...text].length / lines)
  return 'clamp(' + min + 'px, ' + ((100 * share) / (chars * emWidth)).toFixed(2) + 'vw, ' + max + 'px)'
}
