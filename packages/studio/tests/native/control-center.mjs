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
  await page.getByRole('heading', {name:'Owner & delegated access',exact:true}).waitFor();
  await page.locator('textarea[name="site_rules"]').waitFor();
  // Owner Autopilot has no obsolete secondary request approval form.
  // Check delegated access and owner-only engine controls instead.
  if (!await page.locator('input[name="operation"][value="grant"]').count()) throw Error('Delegated access grant form is missing');
  if (await page.locator('input[name="request_hash"]').count()) throw Error('Obsolete secondary approval field unexpectedly present');
  const engine = page.locator('form').filter({has:page.locator('input[name="operation"][value="engine"]')});
  if(!await engine.locator('input[name="enabled"]').isChecked())throw Error('Native engine must be enabled in disposable fixture');
  await page.screenshot({path:process.env.TFV_NATIVE_SCREENSHOT || '/tmp/native-control-desktop.png',fullPage:true});
  await page.setViewportSize({width:390,height:844});
  if(!await page.evaluate(()=>document.documentElement.scrollWidth<=window.innerWidth+1))throw Error('Control Center overflows the mobile viewport');
  await page.screenshot({path:'/tmp/native-control-mobile.png',fullPage:true});
  console.log('PASS Network Control Center renders on desktop and mobile');
  // Test the actual Network Admin tools page, not the former site-admin redirect.
  await page.setViewportSize({width:1440,height:1000});
  const toolsLink = page.getByRole('link',{name:'Manage network tools',exact:true});
  const expectedPath = '/wp-admin/network/admin.php?page=tfv-nexus-mcp-tools';
  const href = await toolsLink.getAttribute('href');
  if (!href || !href.includes(expectedPath)) throw Error('Tools link must target Network Admin');
  await toolsLink.click();
  await page.getByRole('heading',{name:'Tools',exact:true}).waitFor();
  await page.getByRole('button',{name:'Reset to recommended',exact:true}).waitFor();
  if (!page.url().includes(expectedPath)) throw Error('Tools screen left Network Admin');
  const config = await page.evaluate(()=>window.easyMcpAi);
  if (!config || !config.restUrl || !config.nonce) throw Error('Tools application bootstrap missing');
  const headers = {'X-WP-Nonce':config.nonce};
  const endpoint = config.restUrl.replace(/\/$/,'') + '/tools';
  const response = await page.request.get(endpoint,{headers});
  if (!response.ok()) throw Error('Network tools catalogue request failed: '+response.status());
  const catalogue = (await response.json()).data.policy.tools;
  for (const name of ['wp_update_custom_css','wp_replace_in_post','wp_delete_page']) {
    const row = catalogue.find(item=>item.name===name);
    if (!row || row.requireApproval !== false || row.approvalLocked !== true) throw Error('Owner direct approval policy not reflected for '+name);
  }
  const tool = catalogue.find(row=>row.name==='wp_list_pages');
  if (!tool || !tool.available || tool.locked) throw Error('Expected editable read tool is missing');
  try {
    const changed = await page.request.patch(endpoint+'/policy',{headers,data:{tools:{wp_list_pages:{enabled:!tool.enabled}}}});
    if (!changed.ok()) throw Error('Network tools policy save failed: '+changed.status()+' '+await changed.text());
    const row = (await changed.json()).data.policy.tools.find(row=>row.name==='wp_list_pages');
    if (!row || row.enabled===tool.enabled) throw Error('Network tool toggle did not persist');
  } finally {
    const restored = await page.request.patch(endpoint+'/policy',{headers,data:{tools:{wp_list_pages:{enabled:tool.enabled}}}});
    if (!restored.ok()) throw Error('Network tool fixture could not be restored');
  }
  console.log('PASS Network Admin tools screen loads and saves a real tool policy');
  await page.screenshot({path:'/tmp/native-control-tools.png',fullPage:true});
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
