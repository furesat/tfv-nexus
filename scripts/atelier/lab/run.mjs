import { chromium } from 'playwright'
import { createServer } from 'node:http'
import { mkdir, readFile, writeFile } from 'node:fs/promises'
import { join, resolve } from 'node:path'
import assert from 'node:assert/strict'
import { briefs, concepts } from './briefs.mjs'
import { preview } from './render.mjs'
import { reflect, findings } from '../reflection.mjs'
import { direct } from '../direct.mjs'
import { capture, VIEWPORTS } from '../capture.mjs'
import { changedCells } from '../critic.mjs'

const out = resolve(process.argv[2])
await mkdir(out, { mode: 0o700 })
const save = (name, data) =>
  writeFile(join(out, name + '.json'), JSON.stringify(data, null, 2), { flag: 'wx', mode: 0o600 })
const browser = await chromium.launch()
const editor = {},
  history = [],
  comparisons = []
let html
const server = createServer((req, res) => {
  res.setHeader('content-type', 'text/html; charset=utf-8')
  res.end(html)
})
await new Promise((r) => server.listen(0, '127.0.0.1', r))
const url = 'http://127.0.0.1:' + server.address().port + '/'

// Verify keyboard activation, not only the presence of a fragment.
async function exercise() {
  const page = await browser.newPage({ viewport: { width: 390, height: 844 } })
  try {
    await page.goto(url)
    await page.keyboard.press('Tab')
    await page.keyboard.press('Tab')
    assert.ok(await page.locator('main a').evaluate((el) => el === document.activeElement))
    await page.keyboard.press('Enter')
    await page.waitForURL(url + '#details')
    assert.ok(await page.locator('#details').evaluate((el) => el.getBoundingClientRect().top < innerHeight))
    await page.locator('footer a').click()
    await page.waitForURL(url + '#top')
  } finally {
    await page.close()
  }
}

async function strip(name, arms) {
  const page = await browser.newPage()
  const images = []
  for (const arm of arms)
    for (const { name: view } of VIEWPORTS) {
      images.push((await readFile(join(out, arm, view + '.png'))).toString('base64'))
    }
  const bytes = await page.evaluate(async (images) => {
    const canvas = document.createElement('canvas')
    canvas.width = 1060
    canvas.height = 244
    const ctx = canvas.getContext('2d')
    ctx.fillStyle = '#eee'
    ctx.fillRect(0, 0, 1060, 244)
    for (const [i, data] of images.entries()) {
      const img = new Image()
      img.src = 'data:image/png;base64,' + data
      await img.decode()
      const width = [240, 168, 104][i % 3]
      ctx.drawImage(
        img,
        Math.floor(i / 3) * 530 + [0, 246, 420][i % 3],
        6,
        width,
        (width * img.height) / img.width,
      )
    }
    return canvas.toDataURL('image/jpeg', 0.76).split(',')[1]
  }, images)
  await page.close()
  await writeFile(join(out, name + '.jpg'), Buffer.from(bytes, 'base64'))
  if (process.env.TFV_LAB_SHEETS === '1') console.log('SHEET-' + name + ' ' + bytes)
}

try {
  for (const d of briefs) {
    const choices = concepts(d, 1)
    const exploration = direct({ dna: d, choices, references: history }).directions
    await save(d.id + '-directions', exploration)
    history.push(exploration[1].structure_sha256)
    const arms = []
    for (const [id, index] of [
      ['reference', 0],
      ['proposal', 1],
    ]) {
      const prefix = d.id + '-' + id
      const attempts = []
      const render = async (document, round, signal) => {
        signal.throwIfAborted()
        const result = preview(d, document, id === 'reference')
        assert.equal(result.audit, 100)
        html = result.html
        const dir = prefix + '-' + round
        editor[dir] = result.markup
        const views = await capture({ url, out: join(out, dir), chromium })
        await exercise()
        attempts.push({
          dir,
          source:
            id === 'reference'
              ? process.env.TFV_REFERENCE_ROOT
                ? '067587e'
                : 'same-checkout'
              : 'candidate',
          wp: result.version,
          theme: result.style,
          editability: result.audit,
          keyboard: 'fragment and return',
          bytes: Buffer.byteLength(html),
          issues: findings(views),
        })
        return views
      }
      const result = await reflect({
        document: exploration[index].document,
        render,
        scope: { site: 'fixture', actor: 'lab', brand: d.id },
        budget: id === 'reference' ? 0 : 1,
      })
      const { best, ...journal } = result
      const selected = attempts[best.round]
      await save(prefix + '-review', {
        ...journal,
        attempts,
        selected: selected.dir,
        document: best.document,
      })
      console.log(prefix, selected.dir, selected.bytes, JSON.stringify(selected.issues), journal.reason)
      arms.push({ selected, views: best.views })
    }
    await strip(
      d.id,
      arms.map((a) => a.selected.dir),
    )
    const comparison = arms[0].views.map((v, i) => ({
      view: v.viewport.name,
      changedCells: changedCells(v.pixels, arms[1].views[i].pixels),
      domReadyMs: arms.map((a) => a.views[i].surface.domReadyMs),
      checks: arms.map((a) => a.views[i].surface.checked),
      height: arms.map((a) => a.views[i].measurement.documentHeight),
    }))
    console.log(
      'OBSERVED',
      d.id,
      JSON.stringify(
        comparison.map((x) => [x.view, x.changedCells.length, x.domReadyMs, x.checks, x.height]),
      ),
    )
    comparisons.push({ brief: d.id, arms: arms.map((a) => a.selected), comparison })
  }
  await save('comparison', comparisons)
  await writeFile(process.env.TREE_JSON, JSON.stringify(editor), { flag: 'wx', mode: 0o600 })
  assert.deepEqual(
    comparisons
      .filter((c) =>
        c.arms[1].issues.some((i) =>
          [
            'TEXT_OVERFLOW',
            'DOCUMENT_HORIZONTAL_OVERFLOW',
            'BROKEN_IMAGE',
            'CONTENT_OUTSIDE_VIEWPORT',
            'CHECK_CONTRAST',
          ].includes(i.code),
        ),
      )
      .map((c) => c.brief),
    [],
  )
} finally {
  server.close()
  await browser.close()
}
