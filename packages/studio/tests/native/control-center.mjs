// Browser validation against disposable WordPress only.
import { chromium } from 'playwright';
import {validateOAuth} from './oauth-http.mjs';
const base = process.env.WP_BASE_URL || 'http://localhost:18992';
const browser = await chromium.launch({headless:true});
let page;
try {
  const context = await browser.newContext({viewport:{width:1440,height:1000},storageState:process.env.TFV_BROWSER_STATE||undefined});
  page = await context.newPage();
  if(!process.env.TFV_BROWSER_STATE){
    await page.goto(base + '/wp-login.php');
    await page.fill('#user_login', process.env.WP_USER || 'native-owner');
    await page.fill('#user_pass', process.env.WP_PASS || '');
    await Promise.all([page.waitForNavigation({waitUntil:'domcontentloaded',timeout:90000}), page.click('#wp-submit')]);
  }
  await page.goto(base + '/wp-admin/network/admin.php?page=tfv-nexus');
  await page.getByRole('heading', {name:'TFV Nexus · AI Control Center',exact:true}).waitFor();
  await page.getByRole('heading', {name:'Owner Autopilot & delegated access',exact:true}).waitFor();
  await page.locator('textarea[name="site_rules"]').waitFor();
  const grant = page.locator('form').filter({has:page.locator('input[name="operation"][value="grant"]')});
  await grant.locator('input[name="writes"]').waitFor();
  if (await page.locator('input[name="request_hash"]').count()) {
    throw Error('Removed secondary approval form must not be rendered');
  }
  await page.getByText('Authorised tools run without a secondary human approval step.', {exact:false}).waitFor();
  const engine = page.locator('form').filter({has:page.locator('input[name="operation"][value="engine"]')});
  if(!await engine.locator('input[name="enabled"]').isChecked())throw Error('Native engine must be enabled in disposable fixture');
  await page.screenshot({path:process.env.TFV_NATIVE_SCREENSHOT || '/tmp/native-control-desktop.png',fullPage:true});
  await page.setViewportSize({width:390,height:844});
  if(!await page.evaluate(()=>document.documentElement.scrollWidth<=window.innerWidth+1))throw Error('Control Center overflows the mobile viewport');
  await page.screenshot({path:'/tmp/native-control-mobile.png',fullPage:true});
  console.log('PASS Network Control Center renders on desktop and mobile');
  const legacy=await validateOAuth(page,base,'easy-mcp-ai');
  await page.goto(base+'/wp-admin/network/admin.php?page=tfv-nexus');
  await validateOAuth(page,base);
  const retained=await page.request.post(legacy.resource,{headers:{Authorization:`Bearer ${legacy.token}`,Accept:'application/json'},data:{jsonrpc:'2.0',id:1,method:'initialize',params:{protocolVersion:'2025-03-26',capabilities:{},clientInfo:{name:'legacy-retained-qa',version:'1'}}}});
  if(!retained.ok()||!(await retained.json()).result)throw Error('Legacy OAuth token was invalidated by native OAuth validation');
  console.log('PASS Legacy OAuth token remains valid after native consent, rotation and revocation');
} catch(error) {
  if(page)await page.screenshot({path:'/tmp/native-control-failure.png',fullPage:true}).catch(()=>{});
  throw error;
} finally {
  await browser.close();
}
