import test from 'node:test';
import assert from 'node:assert/strict';
import { createServer } from 'node:http';
import { mkdtemp,readFile,rm } from 'node:fs/promises';
import { tmpdir } from 'node:os';
import { join } from 'node:path';
import { capture } from './capture.mjs';
import { reviewSite } from './site-qa.mjs';

test('Chromium measures actual edge-aligned text and CTA, captures lower sections and compares pages',{skip:process.env.TFV_REQUIRE_BROWSER!=='1',timeout:120000},async()=>{
	const {chromium}=await import('playwright');
	const dir=await mkdtemp(join(tmpdir(),'atelier-composition-browser-'));
	const server=createServer((req,res)=>{
		const inset=req.url==='/other'?128:64;
		const broken=req.url!=='/other';
		res.setHeader('content-type','text/html');
		res.end('<!doctype html><html lang="de"><head><meta charset="utf-8"><style>body{margin:0;font:20px Arial}h1,p{margin:0}header,footer,.hero{padding:40px '+inset+'px;background:#eee}section{min-height:400px}.content{padding:40px '+(broken?0:inset)+'px}button{width:180px;height:48px;display:block}.last{min-height:400px;display:flex;align-items:flex-end}</style></head><body><header><a href="/">Test</a></header><main><section class="hero"><h1>Research laboratory</h1><p>First section content for comparison.</p></section><section class="content"><p>Visible technology text begins here.</p></section><section class="last" style="padding-left:'+(broken?0:inset)+'px"><button type="button">Formlabor öffnen</button></section></main><footer><p>Footer content</p></footer></body></html>');
	});
	await new Promise(resolve=>server.listen(0,'127.0.0.1',resolve));
	try{
		const url='http://127.0.0.1:'+server.address().port;
		const a=await capture({url:url+'/',out:join(dir,'a'),chromium});
		const b=await capture({url:url+'/other',out:join(dir,'b'),chromium});
		const desktop=a.find(x=>x.viewport.name==='desktop');
		assert.ok(desktop.composition.findings.some(x=>x.code==='EDGE_TEXT'));
		assert.ok(desktop.composition.findings.some(x=>x.code==='EDGE_CONTROL'));
		assert.ok(desktop.composition.findings.some(x=>x.code==='CTA_FOOTER_JOIN'));
		assert.ok(desktop.samples.length>0);
		assert.ok((await readFile(join(dir,'a',desktop.samples.at(-1).file))).length>24);
		assert.ok(!b.find(x=>x.viewport.name==='desktop').composition.findings.some(x=>x.code==='EDGE_TEXT'));
		const report=await reviewSite({pages:[{id:'home',dir:join(dir,'a')},{id:'other',dir:join(dir,'b')}],out:join(dir,'report')});
		assert.ok(report.viewports.desktop.findings.some(x=>x.code==='REPEATED_SECTION_RHYTHM'));
		assert.equal(report.visual_status,'NOT_RUN');
	}finally{
		await new Promise(resolve=>server.close(resolve));
		await rm(dir,{recursive:true,force:true});
	}
});
