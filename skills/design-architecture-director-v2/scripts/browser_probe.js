/* Read-only probe. Evaluate captureStudioState() through the host-approved browser. */
function captureStudioState() {
  const visible = el => { const r=el.getBoundingClientRect(),s=getComputedStyle(el);return r.width>0&&r.height>0&&s.visibility!=='hidden'&&s.display!=='none'; };
  const width=document.documentElement.clientWidth;
  return {
    url:location.href, lang:document.documentElement.lang, title:document.title,
    viewport:{width:innerWidth,height:innerHeight},
    document:{client_width:width,scroll_width:document.documentElement.scrollWidth},
    images:Array.from(document.images).map(i=>({src:i.currentSrc||i.src,loaded:i.complete&&i.naturalWidth>0,alt:i.getAttribute('alt'),decorative:i.getAttribute('alt')===''||i.getAttribute('aria-hidden')==='true'||!!i.closest('[aria-hidden="true"]'),natural_width:i.naturalWidth,natural_height:i.naturalHeight})),
    headings:Array.from(document.querySelectorAll('h1,h2,h3')).filter(visible).map(el=>{const r=el.getBoundingClientRect(),s=getComputedStyle(el);return{text:el.textContent.trim(),tag:el.tagName,x:r.x,y:r.y,width:r.width,height:r.height,font:s.fontFamily,size:s.fontSize,style:s.fontStyle};}),
    overflow:Array.from(document.querySelectorAll('header *,main *,footer *')).filter(visible).filter(el=>{const r=el.getBoundingClientRect();return r.right>width+1||r.left< -1;}).slice(0,50).map(el=>({tag:el.tagName,id:el.id,class_name:typeof el.className==='string'?el.className:'',text:el.textContent.trim().slice(0,100)})),
    controls:Array.from(document.querySelectorAll('button,input,select,a[href]')).filter(visible).map(el=>({tag:el.tagName,id:el.id,label:el.getAttribute('aria-label')||el.textContent.trim().slice(0,100),expanded:el.getAttribute('aria-expanded'),pressed:el.getAttribute('aria-pressed'),href:el.getAttribute('href')})),
    active_id:document.activeElement?document.activeElement.id:null,
    description:document.querySelector('meta[name="description"]')?.content||'',
    craft:captureCraft()
  };
}

/* MARS 1.0.3 craft floor: how deep, layered, typographically ranged and hand-made the page is. */
function captureCraft() {
  const vis=el=>{const r=el.getBoundingClientRect(),s=getComputedStyle(el);return r.width>0&&r.height>0&&s.visibility!=='hidden'&&s.display!=='none';};
  const W=document.documentElement.clientWidth;
  let blocks=[...document.querySelectorAll('main > *, body > section, body > header, body > footer, body > div > section, main > div > section')].filter(vis);
  blocks=blocks.filter(b=>!blocks.some(o=>o!==b&&o.contains(b)));
  if(blocks.length<3)blocks=[...document.body.querySelectorAll(':scope > *, :scope > * > *')].filter(vis).filter(e=>e.getBoundingClientRect().height>200&&e.getBoundingClientRect().width>W*0.6);
  const sections=blocks.map(b=>{
    const kids=[...b.querySelectorAll('*')].filter(vis);
    const layered=kids.some(k=>{const s=getComputedStyle(k);return (s.position==='absolute'||s.position==='sticky'||s.transform!=='none'||+s.zIndex>0)&&k.getBoundingClientRect().width>60;});
    return {tag:b.tagName,height:Math.round(b.getBoundingClientRect().height),layered};
  });
  const sizes=new Set();
  [...document.querySelectorAll('h1,h2,h3,h4,h5,p,a,li,span,figcaption,small,button,label,dd,dt,td,th,blockquote')].filter(vis)
    .forEach(e=>{if((e.innerText||'').trim())sizes.add(Math.round(parseFloat(getComputedStyle(e).fontSize)));});
  const drawn=[...document.querySelectorAll('svg,canvas,video')].filter(vis).filter(e=>{const r=e.getBoundingClientRect();return r.width>=48&&r.height>=48;}).length;
  const fs=[...sizes].sort((a,b)=>a-b);
  return {page_height:document.documentElement.scrollHeight,viewport_height:innerHeight,sections,font_sizes:fs,
    drawn,words:(document.body.innerText||'').split(/\s+/).filter(Boolean).length};
}
if(typeof module!=='undefined')module.exports={captureStudioState,captureCraft};
