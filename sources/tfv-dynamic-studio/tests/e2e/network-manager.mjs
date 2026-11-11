/**
 * Authenticated, read-only Network Admin E2E smoke test. Run against a throwaway
 * Multisite installation: WP_NETWORK_ADMIN_URL and WP_AUTH_STATE are required.
 * Does NOT edit sites or click confirmation buttons.
 */
import { chromium } from 'playwright';
import assert from 'node:assert/strict';

const url = process.env.WP_NETWORK_ADMIN_URL;
const state = process.env.WP_AUTH_STATE;
if (!url || !state) {
  throw new Error('Supply WP_NETWORK_ADMIN_URL and WP_AUTH_STATE for a disposable test network.');
}
const browser = await chromium.launch({ headless: true });
try {
  const context = await browser.newContext({ storageState: state });
  const page = await context.newPage();
  await page.goto(`${url.replace(/\/$/, '')}/admin.php?page=tfv-network-manager`);
  assert.equal(await page.getByRole('heading', { name: 'TFV Network Manager' }).count(), 1);
  await page.getByRole('link', { name: 'Sites & Languages' }).click();
  assert.equal(await page.getByRole('heading', { name: 'Network sites' }).count(), 1);
  await page.getByRole('link', { name: 'Design Synchronization' }).click();
  assert.equal(await page.getByRole('heading', { name: 'WordPress Site Editor synchronization' }).count(), 1);
  assert.equal(await page.locator('select[name="payload[kind]"]').count(), 1);
  await page.getByRole('link', { name: 'Content Migration' }).click();
  assert.equal(await page.getByRole('heading', { name: 'Publish reviewed draft' }).count(), 1);
  assert.equal(await page.getByRole('heading', { name: 'Find draft page IDs' }).count(), 1);
  await page.getByRole('link', { name: 'AI & MCP Permissions' }).click();
  assert.equal(await page.getByText(/AI write status:/).count(), 1);
  console.log('Read-only Network Admin E2E checks passed.');
} finally {
  await browser.close();
}
