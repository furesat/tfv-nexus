#!/usr/bin/env node
/**
 * Owner-run, read-only capture of an authorized WordPress draft.
 * Requires Playwright and its Chromium installation. No login automation,
 * remote publishing, uploads or credentials written by this script.
 */
import { mkdir, readFile, writeFile } from 'node:fs/promises';
import { createHash } from 'node:crypto';
import { resolve, join } from 'node:path';
import { pathToFileURL } from 'node:url';
import { measureRegions } from './art-direction.mjs';
import { inspectPixels, inspectSurface } from './critic.mjs';
import { collectComposition, auditComposition } from './composition.mjs';

export const VIEWPORTS = Object.freeze([
	{ name:'desktop', width:1440, height:900 },
	{ name:'tablet', width:768, height:1024 },
	{ name:'mobile', width:390, height:844 },
]);

export function targetURL(value) {
	const url = new URL(value);
	if (url.username || url.password || url.hash) throw new Error('Do not supply credentials or fragments in a URL.');
	if (url.protocol !== 'https:' && !(url.protocol === 'http:' && ['localhost','127.0.0.1','[::1]'].includes(url.hostname))) throw new Error('Use HTTPS or a local HTTP development installation.');
	return url;
}
export function allowedRequest(target, value, method) {
	try {
		const url=new URL(value);
		return url.origin===target.origin && ['GET','HEAD'].includes(method);
	} catch { return false; }
}
export async function capture({url, out, storageState, chromium, signal, expectedScope}) {
	const target=targetURL(url);
	signal?.throwIfAborted();
	if(expectedScope!==undefined&&!/^tfv-atelier-[a-f0-9]{20}$/.test(expectedScope))throw Error('Invalid scope');
	await mkdir(out,{mode:0o700});
	const results=[];
	let browser;
	const abort=()=>{browser?.close().catch(()=>{});};
	try {
		browser=await chromium.launch({headless:true});
		signal?.addEventListener('abort',abort,{once:true});
		for (const viewport of VIEWPORTS) {
			signal?.throwIfAborted();
			const context=await browser.newContext({
				viewport:{width:viewport.width,height:viewport.height},
				deviceScaleFactor:1,
				serviceWorkers:'block',
				reducedMotion:'reduce',
				...(storageState?{storageState}:{}),
			});
			try {
				let blocked=0;
				await context.route('**/*',route=>{
					const req=route.request();
					if (allowedRequest(target,req.url(),req.method())) return route.continue();
					blocked++;
					return route.abort();
				});
				// Stop WebSockets, too, rather than allowing a separate mutation channel.
				if (typeof context.routeWebSocket !== 'function') throw new Error('A Playwright release supporting routeWebSocket is required.');
				await context.routeWebSocket('**/*',ws=>ws.close());
				const page=await context.newPage();
				const response=await page.goto(target.href,{waitUntil:'domcontentloaded',timeout:30000});
				if (!response || !response.ok() || new URL(page.url()).origin!==target.origin || /\/wp-login\.php/i.test(new URL(page.url()).pathname)) throw new Error('Draft unavailable or authorization required.');
				await page.locator('body').waitFor({state:'visible',timeout:15000});
				await page.evaluate(()=>Promise.race([document.fonts.ready,new Promise(resolve=>setTimeout(resolve,3000))]));
				await page.evaluate(()=>Promise.race([
					Promise.allSettled([...document.images].filter(el=>el.loading!=='lazy').map(el=>el.decode())),
					new Promise(resolve=>setTimeout(resolve,3000)),
				]));
				if(expectedScope){
					const root=page.locator('.'+expectedScope);
					if(await root.count()!==1 || !await root.isVisible())throw Error('Draft lacks the expected compiled layout');
				}
				const evidence=await page.evaluate(()=>{
					const doc=document.documentElement;
					return {
						title:document.title,
						horizontalOverflow:doc.scrollWidth>innerWidth+2,
						viewportWidth:innerWidth,
						documentHeight:doc.scrollHeight,
						headings:[...document.querySelectorAll('h1,h2,h3')].slice(0,40).map(x=>({level:x.tagName,text:(x.textContent||'').trim().slice(0,160)})),
						brokenImages:[...document.images].filter(x=>x.complete&&x.naturalWidth===0).length,
						imageCount:document.images.length,
					};
				});
				const bytes=await page.screenshot({fullPage:false,animations:'disabled',timeout:30000});
				const pixelPage=await context.newPage();
				const pixels=await pixelPage.evaluate(inspectPixels,bytes.toString('base64'));
				const surface=await page.evaluate(inspectSurface);
				const regions=await page.evaluate(measureRegions);
				const file=viewport.name+'.png';
				await writeFile(join(out,file),bytes,{mode:0o600,flag:'wx'});
				const measurement=await page.evaluate(collectComposition);
				const composition=auditComposition(measurement);
				// Review lower sections as well as the hero. Bound screenshots per
				// viewport; include representative positions and the footer.
				const maxY=Math.max(0,measurement.documentHeight-viewport.height);
				const offsets=[...new Set([Math.round(maxY/3),Math.round(maxY*2/3),maxY])].filter(y=>y>0);
				const samples=[];
				for(const y of offsets){
					await page.evaluate(value=>window.scrollTo({top:value,behavior:'instant'}),y);
					const actualY=await page.evaluate(()=>Math.round(scrollY));
					if(actualY<=0||samples.some(s=>s.scrollY===actualY))continue;
					const sample=await page.screenshot({fullPage:false,animations:'disabled',timeout:30000});
					const name=viewport.name+'-section-'+(samples.length+1)+'.png';
					await writeFile(join(out,name),sample,{mode:0o600,flag:'wx'});
					samples.push({file:name,pixels:await pixelPage.evaluate(inspectPixels,sample.toString('base64')),sha256:createHash('sha256').update(sample).digest('hex'),scrollY:actualY});
				}
				results.push({viewport,file,pixels,surface,regions,sha256:createHash('sha256').update(bytes).digest('hex'),blockedRequests:blocked,evidence,measurement,composition,samples});
			} finally { await context.close(); }
		}
	} finally {
		signal?.removeEventListener('abort',abort);
		if(browser) await browser.close();
		await writeFile(join(out,'capture.json'),JSON.stringify({
			status:results.length===VIEWPORTS.length?'CAPTURED':'INCOMPLETE',
			capturedAt:new Date().toISOString(),
			targetOrigin:target.origin,
			// Preview tokens, query strings and credentials are deliberately omitted.
			viewports:results,
			limitations:'Read-only GET/HEAD, same-origin traffic only; external assets and writes blocked. Representative scroll samples, not exhaustive full-page coverage. DOM measurements are advisory; no interaction, accessibility, authentication-role or visual-quality certification.',
		},null,2)+'\n',{mode:0o600,flag:'wx'});
	}
	return results;
}
async function main(){
	const args=process.argv.slice(2);
	if(args.length!==4 || args[0]!=='--url' || args[2]!=='--out') throw new Error('Usage: node scripts/atelier/capture.mjs --url AUTHORIZED_DRAFT_URL --out NEW_DIRECTORY');
	const storageState=process.env.TFV_BROWSER_STATE ? JSON.parse(await readFile(resolve(process.env.TFV_BROWSER_STATE),'utf8')):undefined;
	const {chromium}=await import('playwright');
	await capture({url:args[1],out:resolve(args[3]),storageState,chromium});
}
if(process.argv[1] && import.meta.url===pathToFileURL(resolve(process.argv[1])).href) {
	main().catch(e=>{console.error('Atelier capture:',e.message);process.exitCode=1;});
}
