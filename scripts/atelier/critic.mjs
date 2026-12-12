// Browser functions are serialized by Playwright. Keep them self-contained.
export function inspectSurface() {
  const root = document.querySelector('main') || document.body
  const issues = []
  const visible = (el) => el.getClientRects().length && getComputedStyle(el).visibility === 'visible'
  const controls = [...root.querySelectorAll('a,button,input,select,textarea')].filter(visible)
  const items = [...root.querySelectorAll('h1,h2,h3,p,a,button,img')].filter(visible)
  let checked = 0
  for (const [index, el] of items.slice(0, 500).entries()) {
    const rect = el.getBoundingClientRect()
    const slot = el
      .closest('[class*="tfv-atelier-"]')
      ?.className.match(/\btfv-atelier-[a-f0-9]{20}-([a-z0-9-]+)\b/)?.[1]
    const flag = (code, detail) => issues.push({ code, slot, index, detail })
    if (el.matches('img')) {
      if (!el.hasAttribute('alt')) flag('MISSING_ALT')
      if (el.complete && !el.naturalWidth) flag('BROKEN_IMAGE')
      continue
    }
    if (el.matches('a,button')) {
      if (!el.innerText.trim() && !el.getAttribute('aria-label') && !el.querySelector('img[alt]'))
        flag('CHECK_NAME')
      if (rect.width < 24 || rect.height < 24) flag('CHECK_TARGET_SIZE')
      const href = el.getAttribute('href')
      if (href?.startsWith('#') && !document.getElementById(href.slice(1))) flag('CHECK_FRAGMENT')
    }
    const style = getComputedStyle(el)
    if (el.matches('h1,h2,h3,p') && el.scrollWidth > el.clientWidth + 2 && el.clientWidth > 0)
      flag('TEXT_OVERFLOW', el.scrollWidth - el.clientWidth)
    // Restrict contrast tests to opaque, solid surfaces and simple text.
    if (!el.innerText.trim() || el.children.length) continue
    let bg,
      uncertain = false
    for (let n = el; n; n = n.parentElement) {
      const s = getComputedStyle(n)
      if (s.opacity !== '1' || s.mixBlendMode !== 'normal' || s.filter !== 'none') uncertain = true
      if (!bg && s.backgroundImage !== 'none') uncertain = true
      if (!bg && s.backgroundColor !== 'rgba(0, 0, 0, 0)') bg = s.backgroundColor
    }
    if (uncertain || !bg?.startsWith('rgb(') || !style.color.startsWith('rgb(')) continue
    const luma = (rgb) =>
      rgb
        .match(/\d+/g)
        .map(Number)
        .map((v) => v / 255)
        .reduce(
          (sum, c, i) =>
            sum + [0.2126, 0.7152, 0.0722][i] * (c <= 0.04045 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4),
          0,
        )
    const a = luma(bg),
      b = luma(style.color)
    const ratio = (Math.max(a, b) + 0.05) / (Math.min(a, b) + 0.05)
    const large = parseFloat(style.fontSize) >= (Number(style.fontWeight) >= 700 ? 18.67 : 24)
    checked++
    if (ratio < (large ? 3 : 4.5)) flag('CHECK_CONTRAST', Number(ratio.toFixed(2)))
  }
  const nav = performance.getEntriesByType('navigation')[0]
  return {
    issues,
    checked,
    truncated: items.length > 500,
    controls: controls.length,
    h1: root.querySelectorAll('h1').length,
    images: root.querySelectorAll('img').length,
    domReadyMs: nav?.domContentLoadedEventEnd,
    resources: performance.getEntriesByType('resource').length,
  }
}

// Run in a separate blank page, not in the page being measured.
export async function inspectPixels(base64) {
  const image = new Image()
  image.src = 'data:image/png;base64,' + base64
  await image.decode()
  const canvas = document.createElement('canvas')
  canvas.width = 96
  canvas.height = 96
  const ctx = canvas.getContext('2d')
  ctx.drawImage(image, 0, 0, 96, 96)
  const { data } = ctx.getImageData(0, 0, 96, 96)
  const cells = Array.from({ length: 36 }, () => [0, 0, 0])
  let minimum = 255,
    maximum = 0
  for (let i = 0; i < 96 * 96; i++) {
    const cell = cells[Math.floor(i / 1536) * 6 + Math.floor((i % 96) / 16)]
    for (let c = 0; c < 3; c++) cell[c] += data[i * 4 + c] / 256
    const light = data[i * 4] * 0.2126 + data[i * 4 + 1] * 0.7152 + data[i * 4 + 2] * 0.0722
    minimum = Math.min(minimum, light)
    maximum = Math.max(maximum, light)
  }
  return { grid: cells.flat().map(Math.round), range: Math.round(maximum - minimum) }
}

export function changedCells(a, b) {
  if (
    ![a, b].every(
      (x) => x?.grid?.length === 108 && x.grid.every((v) => Number.isInteger(v) && v >= 0 && v <= 255),
    )
  )
    throw Error('Missing RGB grid')
  return Array.from({ length: 36 }, (_, i) => i).filter((i) =>
    [0, 1, 2].some((c) => Math.abs(a.grid[i * 3 + c] - b.grid[i * 3 + c]) > 12),
  )
}
