// Browser validation against disposable WordPress only.
import { chromium } from 'playwright';
import {validateOAuth} from './oauth-http.mjs';
const base = process.env.WP_BASE_URL || 'http://localhost:18992';
const browser = await chromium.launch({headless:true});
try {
  const page = await browser.newPage({viewport:{width:1440,height:1000}});
  await page.goto(base + '/wp-login.php');
  await page.fill('#user_login', process.env.WP_USER || 'native-owner');
  await page.fill('#user_pass', process.env.WP_PASS || '');
  await Promise.all([page.waitForNavigation({waitUntil:'domcontentloaded',timeout:90000}), page.click('#wp-submit')]);
  await page.goto(base + '/wp-admin/network/admin.php?page=tfv-nexus');
  await page.getByRole('heading', {name:'TFV Nexus · AI Control Center',exact:true}).waitFor();
  await page.getByRole('heading', {name:'Owner Autopilot & delegated access',exact:true}).waitFor();
  await page.locator('textarea[name="site_rules"]').waitFor();
  await page.locator('input[name="request_hash"]').waitFor();
  const engine = page.locator('form').filter({has:page.locator('input[name="operation"][value="engine"]')});
  if(!await engine.locator('input[name="enabled"]').isChecked())throw Error('Native engine must be enabled in disposable fixture');
  await page.screenshot({path:process.env.TFV_NATIVE_SCREENSHOT || '/tmp/native-control-desktop.png',fullPage:true});
  await page.setViewportSize({width:390,height:844});
  if(!await page.evaluate(()=>document.documentElement.scrollWidth<=window.innerWidth+1))throw Error('Control Center overflows the mobile viewport');
  await page.screenshot({path:'/tmp/native-control-mobile.png',fullPage:true});
  console.log('PASS Network Control Center renders on desktop and mobile');
  await validateOAuth(page,base);
} finally {
  await browser.close();
}
