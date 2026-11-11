/** Optional real Chrome approval smoke test. Requires playwright, a fresh setup.py installation, and no listener on localhost:18974. */
const { chromium } = require(process.env.PLAYWRIGHT_MODULE || 'playwright');
const fs = require('node:fs');
const path = require('node:path');
const { spawn, spawnSync } = require('node:child_process');
const crypto = require('node:crypto');
const wp = path.resolve(process.env.TFV_TEST_WP_ROOT);
const privateDir = path.resolve(process.env.TFV_TEST_PRIVATE);
const php = process.env.TFV_TEST_PHP_CLI;
const base = 'http://localhost:18974';
const checks = [];
function check(name, value) { checks.push({test:name, pass:!!value}); if (!value) throw new Error(name); }
function call(action, input = {}) {
  const r = spawnSync(php, ['-d','pcre.jit=0',path.join(__dirname,'driver.php')], {encoding:'utf8', env:{...process.env, TFV_TEST_ACTION:action, TFV_TEST_ARGS:JSON.stringify(input)}});
  if (r.status || !r.stdout.includes('TFV_RESULT=')) throw new Error(r.stdout+r.stderr);
  return JSON.parse(r.stdout.split('TFV_RESULT=').pop());
}
(async () => {
  let server, browser;
  try {
    const info = call('info');
    check('dedicated loopback Multisite',info.multisite && info.home===base && info.private===privateDir);
    const target=path.join(wp,'wp-content/plugins/nexus-fixture/style.css');
    const original=fs.readFileSync(target,'utf8');
    const next='body { color: purple; }\n';
    const pre=call('preview',{input:{path:'plugins/nexus-fixture/style.css',expected_sha256:crypto.createHash('sha256').update(original).digest('hex'),new_content:next}});
    check('browser test preview created',!!pre.preview_token);
    const log=fs.openSync(path.join(privateDir,'browser-server.log'),'a');
    server=spawn(php,['-S','localhost:18974','-t',wp],{detached:true,stdio:['ignore',log,log],env:{...process.env,PHP_CLI_SERVER_WORKERS:'2'}});
    for(let i=0;i<100;i++){try{if((await fetch(base+'/wp-login.php')).ok)break;}catch{}await new Promise(r=>setTimeout(r,50));}
    browser=await chromium.launch({headless:true,executablePath:process.env.CHROME_BINARY || '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome'});
    const page=await browser.newPage({viewport:{width:1440,height:1100}});
    await page.route('**/*',route=>new URL(route.request().url()).hostname==='localhost'?route.continue():route.abort());
    const errors=[];page.on('pageerror',e=>errors.push(e.message));
    await page.goto(base+'/wp-login.php');
    const credentials=JSON.parse(fs.readFileSync(path.join(privateDir,'credentials.json'),'utf8'));
    await page.getByLabel('Username or Email Address').fill(credentials.user);
    await page.getByLabel('Password',{exact:true}).fill(credentials.password);
    await Promise.all([page.waitForURL('**/wp-admin/**'),page.getByRole('button',{name:'Log In',exact:true}).click()]);
    check('Chrome cookie login',page.url().includes('/wp-admin/'));
    await page.goto(base+'/wp-admin/tools.php?page=tfv-nexus');
    await page.getByLabel('Preview token',{exact:true}).fill(pre.preview_token);
    await page.getByRole('button',{name:'Review preview',exact:true}).click();
    await page.getByRole('heading',{name:'Review the proposed file change'}).waitFor();
    check('Chrome renders exact file and SHA',(await page.locator('body').innerText()).includes(pre.old_sha256));
    await page.screenshot({path:process.env.TFV_TEST_SCREENSHOT || path.join(privateDir,'approval-screen.png'),fullPage:true});
    await page.getByRole('button',{name:'Approve this preview',exact:true}).click();
    check('Chrome approval recorded',call('record',{token:pre.preview_token}).approved);
    const applied=call('apply',{input:{preview_token:pre.preview_token,confirmation:pre.confirmation}});
    check('Chrome-approved token applies',applied.applied && fs.readFileSync(target,'utf8')===next);
    const rolled=call('rollback',{input:{backup_id:applied.backup_id,expected_sha256:applied.sha256}});
    check('browser smoke change rolled back',rolled.rolled_back && fs.readFileSync(target,'utf8')===original);
    await page.goto(base+'/');
    check('frontend loads after browser workflow',(await page.title()).length>0);
    check('no browser JavaScript exceptions',errors.length===0);
  } finally {
    if(browser)await browser.close();
    if(server)try{process.kill(-server.pid,'SIGTERM');}catch{}
    fs.writeFileSync(path.join(privateDir,'browser-results.json'),JSON.stringify({checks},null,2));
    console.log(JSON.stringify({checks}));
  }
})().catch(e=>{console.error(e.message);process.exitCode=1;});
