#!/usr/bin/env node
/** Disposable container entrypoint. Never run this on the host. */
import { chromium } from 'playwright';
import { createHash } from 'node:crypto';
const chunks=[];
let size=0;
for await(const chunk of process.stdin){
	size+=chunk.length;
	if(size>2*1024*1024)throw Error('Input budget exceeded');
	chunks.push(chunk);
}
const input=JSON.parse(Buffer.concat(chunks).toString('utf8'));
if(typeof input.html!=='string'||input.html.length>500000)throw Error('Invalid prototype');
const origin='https://atelier.invalid';
const viewports=[{name:'desktop',width:1440,height:900},{name:'tablet',width:768,height:1024},{name:'mobile',width:390,height:844}];
const browser=await chromium.launch({headless:true,chromiumSandbox:true,timeout:15000});
const result=[];
try{
	for(const viewport of viewports){
		const context=await browser.newContext({viewport:{width:viewport.width,height:viewport.height},serviceWorkers:'block',acceptDownloads:false,deviceScaleFactor:1});
		try{
			let blocked=0;
			let served=false;
			await context.route('**/*',async route=>{
				const request=route.request();
				if(!served&&request.url()===origin+'/'&&request.method()==='GET'&&request.isNavigationRequest()){
					served=true;
					return route.fulfill({status:200,contentType:'text/html; charset=utf-8',headers:{
						'Content-Security-Policy':"default-src 'none'; script-src 'unsafe-inline'; style-src 'unsafe-inline'; img-src data: blob:; font-src data:; media-src data: blob:; connect-src 'none'; frame-src 'none'; worker-src 'none'; object-src 'none'; base-uri 'none'; form-action 'none'; sandbox allow-scripts",
						'X-Content-Type-Options':'nosniff',
						'Referrer-Policy':'no-referrer'
					},body:input.html});
				}
				blocked++;
				return route.abort();
			});
			if(typeof context.routeWebSocket!=='function')throw Error('WebSocket interception required');
			await context.routeWebSocket('**/*',ws=>ws.close());
			const page=await context.newPage();
			context.on('page',p=>{if(p!==page)p.close().catch(()=>{});});
			await page.goto(origin+'/',{waitUntil:'domcontentloaded',timeout:12000});
			await page.locator('body').waitFor({state:'visible',timeout:5000});
			await page.evaluate(()=>Promise.race([document.fonts.ready,new Promise(resolve=>setTimeout(resolve,1500))]));
			const metrics=await page.evaluate(()=>({width:innerWidth,height:innerHeight,horizontalOverflow:document.documentElement.scrollWidth>innerWidth+2,scrollHeight:document.documentElement.scrollHeight}));
			const bytes=await page.screenshot({fullPage:false,animations:'disabled',timeout:10000});
			if(bytes.length>5*1024*1024)throw Error('Screenshot budget exceeded');
			result.push({viewport,metrics,blockedRequests:blocked,sha256:createHash('sha256').update(bytes).digest('hex'),png:bytes.toString('base64')});
		}finally{await context.close();}
	}
}finally{await browser.close();}
process.stdout.write(JSON.stringify({status:'CAPTURED',viewports:result}));
