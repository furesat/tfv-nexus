/**
 * Playwright smoke tests for a disposable, already seeded local Multisite.
 * NEVER point this script at production. No writes or test cleanup on the site.
 *
 * Example:
 * CCT_TEST_BASE_URL=http://localhost:8888 node tests/e2e/language-cutover.mjs
 */
import assert from 'node:assert/strict';
import { chromium } from 'playwright';

const base = process.env.CCT_TEST_BASE_URL;
if (!base) {
  throw new Error('CCT_TEST_BASE_URL is required (local disposable network only).');
}
const parsed = new URL(base);
if (!['localhost', '127.0.0.1', '::1', '[::1]'].includes(parsed.hostname)) {
  throw new Error('Refusing to execute against any non-local host.');
}
const origin = parsed.origin;
const browser = await chromium.launch({ headless: true });
const languages = ['de', 'en', 'fr', 'hr'];
const tours = ['istrien-classic', 'kvarner-bucht'];
try {
  const errors = [];
  const context = await browser.newContext({
    ignoreHTTPSErrors: true,
    storageState: process.env.WP_AUTH_STATE || undefined,
  });
  const page = await context.newPage();
  page.on('pageerror', error => errors.push(error.message));
  page.on('console', message => {
    if (message.type() === 'error') errors.push(message.text());
  });
  for (const lang of languages) {
    const paths = ['/', ...tours.map(slug => `/reisen/${slug}/`)];
    for (const path of paths) {
      const url = `${origin}/${lang}${path}`;
      const response = await page.goto(url, { waitUntil: 'networkidle' });
      assert.equal(response.status(), 200, `HTTP 200 required: ${url}`);
      const body = await page.locator('body').innerText();
      assert.doesNotMatch(body, /(?:PHP Warning|PHP Fatal error|Deprecated:|Notice: Undefined)/i, url);
      assert.ok((await page.title()).trim().length > 0, `Missing title: ${url}`);
      for (const other of languages) {
        const switchLink = page.locator(`.tfv-nm-lang[lang="${other}"]`);
        assert.equal(await switchLink.count(), 1, `Language switcher: ${url} / ${other}`);
        const href = await switchLink.getAttribute('href');
        assert.ok(new URL(href, origin).pathname.startsWith(`/${other}/`), href);
        if (path !== '/') {
          assert.ok(new URL(href, origin).pathname.endsWith(path), `Wrong translated page: ${href}`);
        }
      }
    }
  }
  for (const [header, expected] of [['fr-FR,fr;q=0.9', '/fr/'], ['it-IT,it;q=0.9', '/en/']]) {
    const response = await context.request.get(`${origin}/`, {
      headers: { 'Accept-Language': header },
      maxRedirects: 0,
    });
    assert.equal(response.status(), 302);
    assert.equal(new URL(response.headers().location).pathname, expected);
    assert.match(response.headers().vary || '', /Accept-Language/i);
    assert.match(response.headers()['cache-control'] || '', /private/i);
  }
  const ids = process.env.CCT_TEST_TOUR_POST_IDS;
  if (ids && process.env.WP_AUTH_STATE) {
    const map = JSON.parse(ids);
    for (const lang of languages) {
      for (const id of map[lang] || []) {
        await page.goto(`${origin}/${lang}/wp-admin/post.php?post=${id}&action=edit`, { waitUntil: 'networkidle' });
        const valid = await page.evaluate(() => {
          const editor = globalThis.wp?.data?.select('core/block-editor');
          return editor && editor.getBlocks().every(block => block.isValid !== false);
        });
        assert.equal(valid, true, `Invalid editor blocks ${lang} #${id}`);
      }
    }
  } else {
    console.log('EDITOR CHECK NOT RUN: provide WP_AUTH_STATE and CCT_TEST_TOUR_POST_IDS.');
  }
  assert.deepEqual(errors, [], `JS errors: ${errors.join(' | ')}`);
  console.log('PASS: local DE/EN/FR/HR home, eight tour pages, switcher and root language routing.');
} finally {
  await browser.close();
}
