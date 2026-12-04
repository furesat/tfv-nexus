/**
 * Measured composition signals, not an aesthetic score.
 * The DOM collector runs in a real browser. The evaluator is pure/offline.
 * None of these heuristics grants release permission.
 */
export function collectComposition(){
	const root=document.querySelector('main,[role="main"]')||document.body;
	const w=document.documentElement.clientWidth;
	const h=document.documentElement.scrollHeight;
	const visible=el=>{
		const r=el.getBoundingClientRect(),s=getComputedStyle(el);
		return r.width>0&&r.height>0&&s.display!=='none'&&s.visibility!=='hidden'&&s.opacity!=='0'&&!el.closest('[hidden],[aria-hidden="true"]');
	};
	const rect=r=>({x:Math.round(r.left),right:Math.round(r.right),y:Math.round(r.top+scrollY),bottom:Math.round(r.bottom+scrollY),width:Math.round(r.width),height:Math.round(r.height)});
	const identify=(el,i)=>({index:i,tag:el.tagName.toLowerCase(),label:(el.textContent||'').trim().replace(/\s+/g,' ').slice(0,100)});
	const textBounds=el=>{
		const range=document.createRange();range.selectNodeContents(el);
		const r=range.getBoundingClientRect();
		return r.width&&r.height?r:el.getBoundingClientRect();
	};
	const all=[...root.querySelectorAll('h1,h2,h3,h4,p,li,button,a.wp-block-button__link,[role="button"],input,select,textarea')].filter(el=>visible(el)&&!el.closest('nav,[role="navigation"],#wpadminbar')&&!(el.tagName==='LI'&&el.querySelector('li')));
	const items=all.slice(0,500).map((el,i)=>{
		const s=getComputedStyle(el),isControl=el.matches('button,a.wp-block-button__link,[role="button"],input,select,textarea');
		const r=isControl?el.getBoundingClientRect():textBounds(el);
		return {...identify(el,i),...rect(r),kind:isControl?'control':/^H[1-4]$/.test(el.tagName)?'heading':'text',fontSize:Math.round(parseFloat(s.fontSize)||0),textAlign:s.textAlign,direction:s.direction,position:s.position,chars:(el.textContent||'').trim().length};
	});
	const shell=[...document.querySelectorAll('header,footer,[role="banner"],[role="contentinfo"]')].filter(visible).filter(el=>!root.contains(el)||el===root).slice(0,12).map(el=>{
		const r=el.getBoundingClientRect();
		const content=[...el.querySelectorAll('h1,h2,h3,p,a,button')].filter(visible).map(x=>textBounds(x)).filter(x=>x.width>0);
		return {tag:el.tagName.toLowerCase(),...rect(r),contentLeft:content.length?Math.round(Math.min(...content.map(x=>x.left))):null};
	});
	// Inspect actual first-level semantic sections, not arbitrary nested wrappers.
	let sections=[...root.children].filter(el=>visible(el)&&el.matches('section,article,.wp-block-group,.wp-block-cover,.wp-block-columns'));
	if(sections.length===1){
		const nested=[...sections[0].children].filter(el=>visible(el)&&el.matches('section,article,.wp-block-group,.wp-block-cover,.wp-block-columns'));
		if(nested.length>1)sections=nested;
	}
	const structure=sections.slice(0,40).map((el,i)=>{
		const s=getComputedStyle(el),r=rect(el.getBoundingClientRect());
		const heading=[...el.querySelectorAll('h1,h2,h3')].find(visible);
		const media=[...el.querySelectorAll('img,video,canvas,figure')].filter(visible).length;
		const controls=[...el.querySelectorAll('button,input,select,textarea,a.wp-block-button__link')].filter(visible).length;
		return {index:i,...r,heading:heading?(heading.textContent||'').trim().slice(0,100):'',media,controls,display:s.display,background:s.backgroundColor,kind:media&&controls?'media-control':media?'media':controls?'control':'text'};
	});
	return {schema:'tfv.composition.v1',viewportWidth:w,viewportHeight:innerHeight,documentHeight:h,scrollWidth:document.documentElement.scrollWidth,items,shell,sections:structure,truncated:all.length>500||sections.length>40};
}

const median=values=>{
	const v=[...values].sort((a,b)=>a-b);
	return v.length?v[Math.floor(v.length/2)]:null;
};
const finite=n=>typeof n==='number'&&Number.isFinite(n);

export function auditComposition(data){
	if(!data||data.schema!=='tfv.composition.v1'||!finite(data.viewportWidth)||data.viewportWidth<200||!finite(data.documentHeight)||!finite(data.scrollWidth)||!Array.isArray(data.items)||!Array.isArray(data.shell)||!Array.isArray(data.sections)||data.items.length>500||data.shell.length>12||data.sections.length>40)throw Error('Invalid bounded composition measurement.');
	const w=data.viewportWidth;
	const items=data.items.filter(x=>x&&['heading','text','control'].includes(x.kind)&&[x.x,x.right,x.y,x.bottom,x.width,x.height,x.fontSize,x.chars].every(finite)&&x.width>0&&x.height>0);
	const findings=[];
	const push=(code,severity,item,detail)=>{if(findings.length<80)findings.push({code,severity,detail,...(item?{tag:item.tag,label:String(item.label||'').slice(0,100),index:item.index,y:item.y,rect:{x:item.x,right:item.right,bottom:item.bottom}}:{})});};
	if(data.scrollWidth>w+2)push('DOCUMENT_HORIZONTAL_OVERFLOW','P1',null,'Document scroll width exceeds viewport by '+Math.round(data.scrollWidth-w)+'px; inspect intentional artwork separately.');
	const aligned=items.filter(x=>x.kind!=='control'&&x.chars>=8&&['left','start','justify'].includes(x.textAlign)&&x.direction!=='rtl');
	const positive=aligned.filter(x=>x.x>=Math.max(12,w*.015)&&x.x<=w*.2).map(x=>x.x);
	const shellInset=median(data.shell.map(x=>x.contentLeft).filter(x=>finite(x)&&x>=12&&x<=w*.2));
	const reference=median(positive)??shellInset;
	for(const item of items){
		if(item.x < -2||item.right>w+2)push('CONTENT_OUTSIDE_VIEWPORT','P1',item,'Rendered content or control crosses the horizontal viewport; inspect clipping and reachable overflow.');
		if(item.kind==='control'&&item.width>=24&&item.width<w*.95&&(item.x<=3||item.right>=w-3))push('EDGE_CONTROL','P2',item,'Control touches viewport edge. Check intentional full-bleed treatment and shared content inset.');
		if(item.kind!=='control'&&item.chars>=8&&['left','start','justify'].includes(item.textAlign)&&item.direction!=='rtl'&&item.x>=-2&&item.x<=3)push('EDGE_TEXT','P2',item,reference!==null?'Text starts at viewport edge while the observed content inset is about '+Math.round(reference)+'px.':'Text starts at viewport edge. Review intentional edge alignment.');
		if(item.kind==='text'&&item.chars>=90&&item.width>w*.88&&item.fontSize>0&&item.width/item.fontSize>52)push('LONG_TEXT_MEASURE','P2',item,'Wide text line relative to font size; assess actual reading comfort.');
		if(item.kind==='heading'&&item.fontSize>w*.085&&item.chars>30)push('HEADING_SCALE_REVIEW','P3',item,'Large heading relative to viewport; retain deliberate display typography if hierarchy and wrapping work.');
	}
	const footer=data.shell.find(x=>x.tag==='footer'&&finite(x.y));
	if(footer){
		const controls=items.filter(x=>x.kind==='control'&&x.bottom<=footer.y+2&&footer.y-x.bottom<=8&&x.position!=='fixed'&&x.position!=='sticky');
		for(const item of controls)push('CTA_FOOTER_JOIN','P2',item,'Control ends within 8px of footer. Review transition and section breathing space.');
	}
	return {schema:'tfv.composition-audit.v1',status:findings.length?'REVIEW_REQUIRED':'NO_SIGNALS_DETECTED',viewportWidth:w,referenceInset:reference,findings,inspectedItems:items.length,measurementIncomplete:!!data.truncated||items.length!==data.items.length,visual_status:'NOT_RUN',publish_authority:'NOT_GRANTED'};
}

export function comparePageRhythm(pages){
	if(!Array.isArray(pages)||pages.length>12)throw Error('Provide at most 12 labeled page measurements.');
	const ids=new Set();
	const summaries=pages.map(p=>{
		if(!p||typeof p.id!=='string'||!/^[a-z0-9][a-z0-9-]{0,63}$/.test(p.id)||ids.has(p.id)||!p.measurement)throw Error('Unique page IDs and measurements required.');
		ids.add(p.id);
		const audit=auditComposition(p.measurement);
		const structure=p.measurement.sections;
		const signature=structure.map(s=>[s.kind,s.display,s.media>0?'image':'no-image',s.controls>0?'interactive':'static'].join(':'));
		return {id:p.id,viewportWidth:audit.viewportWidth,referenceInset:audit.referenceInset,signature,audit};
	});
	const findings=[];
	for(let i=0;i<summaries.length;i++)for(let j=i+1;j<summaries.length;j++){
		const a=summaries[i],b=summaries[j];
		if(a.viewportWidth!==b.viewportWidth)continue;
		if(a.signature.length>=3&&a.signature.length===b.signature.length&&a.signature.every((s,k)=>s===b.signature[k]))findings.push({code:'REPEATED_SECTION_RHYTHM',severity:'P3',pages:[a.id,b.id],detail:'Same coarse section-type sequence. Review whether shared structure serves distinct page purposes; this is not proof of a copied design.'});
		if(a.referenceInset!==null&&b.referenceInset!==null&&Math.abs(a.referenceInset-b.referenceInset)>Math.max(24,a.viewportWidth*.025))findings.push({code:'CROSS_PAGE_INSET_DRIFT',severity:'P2',pages:[a.id,b.id],detail:'Observed text alignment reference differs by '+Math.abs(a.referenceInset-b.referenceInset)+'px; check deliberate variation versus accidental wrapper loss.'});
	}
	return {schema:'tfv.site-composition.v1',status:'ADVISORY_ONLY',pages:summaries,findings,visual_status:'NOT_RUN',publish_authority:'NOT_GRANTED'};
}
