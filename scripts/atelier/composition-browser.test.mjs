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

test('actual mobile overflow is repaired without desktop or tablet drift',{skip:process.env.TFV_REQUIRE_BROWSER!=='1',timeout:120000},async()=>{
  const {chromium}=await import('playwright')
  const {reflect}=await import('./reflection.mjs')
  const dir=await mkdtemp(join(tmpdir(),'atelier-repair-'))
  let styles
  const server=createServer((req,res)=>{
    res.setHeader('content-type','text/html; charset=utf-8')
    res.end('<!doctype html><style>body{margin:30px;background:white} h1{font:30px sans-serif}@media(max-width:600px){h1{white-space:inherit}section{'+styles+'}}</style><main><section class="tfv-atelier-0123456789abcdef0123-title"><h1>Small gatherings at the edge of the woods</h1></section></main>')
  })
  await new Promise(resolve=>server.listen(0,'127.0.0.1',resolve))
  try {
    const url='http://127.0.0.1:'+server.address().port
    const document={layout:{children:[{kind:'slot',id:'title',styles:{mobile:{'white-space':'nowrap'}}}]}}
    const result=await reflect({document,scope:{brand:'test',site:'local',actor:'lab'},render:async(doc,n)=>{
      styles=Object.entries(doc.layout.children[0].styles.mobile).map(pair=>pair.join(':')).join(';')
      return capture({url,out:join(dir,String(n)),chromium})
    }})
    assert.equal(result.best.round,1,JSON.stringify(result.log))
    assert.ok(!result.best.issues.some(x=>x.code==='TEXT_OVERFLOW'))
    assert.equal(result.memory.length,1)
  } finally {
    await new Promise(resolve=>server.close(resolve))
    await rm(dir,{recursive:true,force:true})
  }
})

test('connected preview checks the rendered scope and disposes a mismatched preview',{skip:process.env.TFV_REQUIRE_BROWSER!=='1',timeout:120000},async()=>{
  const {chromium}=await import('playwright')
  const {reflectHandoff}=await import('./handoff.mjs')
  const {createHash}=await import('node:crypto')
  const {writeFile}=await import('node:fs/promises')
  const dir=await mkdtemp(join(tmpdir(),'atelier-handoff-'))
  const sha='a'.repeat(64), scope='tfv-atelier-'+sha.slice(0,20)
  const server=createServer((req,res)=>{
    res.setHeader('content-type','text/html; charset=utf-8')
    res.end('<!doctype html><main class="'+(req.url==='/preview'?scope:'other')+'"><h1>Review a draft</h1></main>')
  })
  await new Promise(resolve=>server.listen(0,'127.0.0.1',resolve))
  try {
    const origin='http://127.0.0.1:'+server.address().port
    const prototype=join(dir,'concept.png')
    const browser=await chromium.launch()
    try {
      const page=await browser.newPage()
      await page.setContent('<h1>Separate concept art</h1>')
      await writeFile(prototype,await page.screenshot())
    } finally {await browser.close()}
    const request={site_id:4,actor:8,run_id:'run_123456abcdef',revision:7,brand:'studio'}
    const journal={...request,stage:'HANDED_OFF',decision:{decision:'KEEP'},handoff:{
      route:'creative-compiler',priority:'design-first',implementation_status:'CREATIVE_PREVIEW_READY_NOT_BUILT',
      selected_direction:2,selected_palette:1,creative_layout:{layout:{}},creative_layout_sha256:sha,
      prototype_sha256:createHash('sha256').update(await readFile(prototype)).digest('hex')
    }}
    let disposed=0
    const attempt=path=>reflectHandoff({
      prototype,origin,request,chromium,out:join(dir,path),
      ability:async name=>{
        if(name==='tfv-studio/atelier-status')return journal
        assert.equal(name,'tfv-studio/atelier-preview-creative')
        return {ready_for_guarded_draft_preview:true,publish_authority:'NOT_GRANTED',document_sha256:sha,scope_class:scope}
      },
      preview:async()=>({site_id:4,url:origin+'/'+path,dispose:async()=>{disposed++}})
    })
    await assert.rejects(attempt('mismatch'),/expected compiled layout/)
    const result=await attempt('preview')
    assert.equal(disposed,2)
    assert.equal(result.publish_authority,'NOT_GRANTED')
    assert.equal(result.attempts[0].images.length,3)
    assert.equal(result.independence,'NOT_VERIFIED')
  }finally{
    await new Promise(resolve=>server.close(resolve))
    await rm(dir,{recursive:true,force:true})
  }
})

test('actual low contrast is corrected and remeasured, blind packets omit the key',{skip:process.env.TFV_REQUIRE_BROWSER!=='1',timeout:120000},async()=>{
  const {chromium}=await import('playwright')
  const {reflect}=await import('./reflection.mjs')
  const {blindPair}=await import('./blind.mjs')
  const dir=await mkdtemp(join(tmpdir(),'atelier-ink-'))
  let color
  const server=createServer((req,res)=>{
    res.setHeader('content-type','text/html; charset=utf-8')
    res.end('<!doctype html><body style="background:white"><main><section class="tfv-atelier-0123456789abcdef0123-copy" style="color:'+color+'"><p>Details of the journey</p></section></main>')
  })
  await new Promise(resolve=>server.listen(0,'127.0.0.1',resolve))
  try{
    const url='http://127.0.0.1:'+server.address().port
    const document={layout:{children:[{kind:'slot',id:'copy',styles:{base:{color:'#cccccc'}}}]}}
    const result=await reflect({document,scope:{brand:'test',site:'local',actor:'lab'},intent:{roles:{copy:{readableInk:'#202020'}}},render:async(doc,n)=>{
      color=doc.layout.children[0].styles.base.color
      return capture({url,out:join(dir,String(n)),chromium})
    }})
    assert.equal(result.best.round,1)
    assert.ok(!result.best.issues.some(x=>x.code==='CHECK_CONTRAST'))
    const decode=await blindPair({before:join(dir,'0'),after:join(dir,'1'),out:join(dir,'pair')})
    assert.equal(decode({choice:'tie'}).keep,'before')
    assert.notEqual(decode({choice:'X'}).keep,decode({choice:'Y'}).keep)
  }finally{
    await new Promise(resolve=>server.close(resolve))
    await rm(dir,{recursive:true,force:true})
  }
})

test('measured one-word ending changes only the requested viewport and waits for review',
  { skip: process.env.TFV_REQUIRE_BROWSER !== '1', timeout: 120000 }, async () => {
    const { chromium } = await import('playwright')
    const { reflect } = await import('./reflection.mjs')
    const dir = await mkdtemp(join(tmpdir(), 'atelier-title-'))
    let maxWidth
    const server = createServer((req, res) => {
      res.setHeader('content-type', 'text/html; charset=utf-8')
      res.end('<!doctype html><style>body{margin:40px}h1{font:26px monospace;margin:0}@media(max-width:600px){section{font:26px monospace;width:14.5ch;max-width:' +
        maxWidth + '}}</style><main><section class="tfv-atelier-0123456789abcdef0123-title"><h1>Blue Lake Club Tour</h1></section></main>')
    })
    await new Promise(resolve => server.listen(0, '127.0.0.1', resolve))
    try {
      const url = 'http://127.0.0.1:' + server.address().port
      const document = {layout:{children:[{kind:'slot',id:'title',styles:{mobile:{}}}]}}
      const { blindReviewer } = await import('./blind.mjs')
      const { readdir } = await import('node:fs/promises')
      const attempts = []
      const lines = []
      let files
      const result = await reflect({
        document, scope: {brand:'test',site:'local',actor:'lab'},
        intent: {roles:{title:{mobile:{balance:true}}}},
        critique: blindReviewer({out:dir, attempts, review: async ({dir:packet}) => {
          files = (await readdir(packet)).sort()
          return {choice:'tie', observation:'Fixture only'}
        }}),
        render: async (doc, n) => {
          maxWidth = doc.layout.children[0].styles.mobile['max-width'] || 'none'
          const v = await capture({url,out:join(dir,'capture-'+n),chromium})
          attempts.push({round:n,images:v.map(x => x.sha256)})
          lines.push(v[2].regions[0].lineWords)
          return v
        }
      })
      assert.deepEqual(lines, [[3,1],[2,2]])
      assert.deepEqual(files, ['X','Y','task.txt'])
      assert.equal(result.log[0].regression, 'VISUAL_REVIEW_REQUIRED')
      assert.equal(result.best.round, 0)
    } finally {
      await new Promise(resolve => server.close(resolve))
      await rm(dir, {recursive:true,force:true})
    }
  })
