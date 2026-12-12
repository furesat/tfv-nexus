import { chromium } from 'playwright'
import { mkdir, writeFile } from 'node:fs/promises'
import { inspectSurface } from '../critic.mjs'
import { VIEWPORTS } from '../capture.mjs'
import assert from 'node:assert/strict'
import { createHash } from 'node:crypto'

const base = 'http://127.0.0.1:9411/'
const browser = await chromium.launch()
const dir = '/tmp/roadbook-artifacts'
await mkdir(dir, { recursive: true })
const observations = []
try {
  for (const { name, width, height } of VIEWPORTS) {
    const page = await browser.newPage({ viewport: { width, height }, reducedMotion: 'reduce' })
    const response = await page.goto(base, { waitUntil: 'domcontentloaded' })
    console.log(
      'opened',
      response.status(),
      await page.title(),
      (await page.locator('body').innerText()).slice(0, 350),
    )
    for (const [index, slug] of ['home', 'route', 'plan'].entries()) {
      if (index)
        await Promise.all([
          page.waitForNavigation({ waitUntil: 'domcontentloaded' }),
          page.locator('main a.wp-block-button__link').first().click(),
        ])
      await page.evaluate(async () => {
        await document.fonts.ready
        await Promise.all(
          [...document.images].map((el) => {
            el.loading = 'eager'
            return el.decode()
          }),
        )
      })
      const bytes = await page.screenshot({ fullPage: true, animations: 'disabled' })
      const file = slug + '-' + name
      await writeFile(dir + '/' + file + '.png', bytes)
      const jpeg = await page.screenshot({ type: 'jpeg', quality: 76, animations: 'disabled' })
      console.log('FRAME-' + file + ' ' + jpeg.toString('base64'))
      const facts = await page.evaluate(() => {
        const r = document.querySelector('main')?.getBoundingClientRect()
        return {
          heading: document.querySelector('h1')?.innerText,
          width: document.documentElement.scrollWidth,
          height: r?.height,
          menu: [...document.querySelectorAll('header nav a')].map((a) => a.textContent.trim()),
          title: document.title,
          font: document.fonts.check('700 36px Display'),
          hasTokens: document.body.innerHTML.includes('@@'),
        }
      })
      console.log('MEASURE', file, JSON.stringify(facts))
      const surface = await page.evaluate(inspectSurface)
      console.log('SURFACE', file, JSON.stringify(surface))
      assert.equal(surface.h1, 1)
      assert.ok(!surface.issues.some((i) => ['MISSING_ALT', 'BROKEN_IMAGE', 'CHECK_CONTRAST', 'CHECK_FRAGMENT'].includes(i.code)))
      for (const w of [320, 600, 820, 1080]) {
        await page.setViewportSize({ width: w, height })
        assert.ok(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 2), file + ' overflows at ' + w)
      }
      await page.setViewportSize({ width, height })
      observations.push({
        file,
        ...facts,
        surface,
        sha256: createHash('sha256').update(bytes).digest('hex'),
      })
      assert.equal(facts.hasTokens, false)
      assert.ok(facts.width <= width + 2)
      assert.ok(facts.heading)
      assert.deepEqual(facts.menu, ['Start', 'Route', 'Plan'])
      assert.ok(facts.font)
      if (slug === 'home') {
        assert.equal(await page.locator('main img').count(), 1)
        continue
      }
      if (slug === 'route') {
        assert.equal(await page.locator('main details').count(), 3)
        for (const summary of await page.locator('main summary').all()) {
          await summary.focus()
          await page.keyboard.press('Enter')
        }
        assert.equal(await page.locator('main details[open]').count(), 3)
      } else {
        const boxes = page.locator('main input[type=checkbox]')
        assert.equal(await boxes.count(), 5)
        await boxes.first().check()
        await page.reload({ waitUntil: 'domcontentloaded' })
        assert.ok(await boxes.first().isChecked())
        await boxes.first().uncheck()
        for (const [label, h] of [
          ['Route', 'The roadbook'],
          ['Start', 'Take the long way.'],
        ]) {
          await Promise.all([
            page.waitForNavigation({ waitUntil: 'domcontentloaded' }),
            page.locator('header nav a').filter({ hasText: label }).first().click(),
          ])
          assert.equal((await page.locator('main h1').textContent()).trim(), h)
        }
      }
    }
    await page.close()
  }
} finally {
  await writeFile(dir + '/observations.json', JSON.stringify(observations, null, 2))
  await browser.close()
}
