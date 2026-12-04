#!/usr/bin/env node
/** Aggregate explicitly named local capture manifests; never crawl or mutate a site. */
import { readFile,writeFile,mkdir } from 'node:fs/promises';
import { createHash } from 'node:crypto';
import { resolve,join } from 'node:path';
import { pathToFileURL } from 'node:url';
import { comparePageRhythm } from './composition.mjs';

export async function reviewSite({pages,out}){
	if(!Array.isArray(pages)||pages.length<2||pages.length>12)throw Error('Provide 2-12 explicit page captures.');
	const byViewport=new Map();
	const seen=new Set();
	for(const p of pages){
		if(!p||typeof p.id!=='string'||!/^[a-z0-9][a-z0-9-]{0,63}$/.test(p.id)||seen.has(p.id))throw Error('Page IDs must be unique slugs.');
		seen.add(p.id);
		const path=join(p.dir,'capture.json'),raw=await readFile(path);
		if(raw.length>4*1024*1024)throw Error('Capture manifest too large.');
		const capture=JSON.parse(raw);
		if(capture.status!=='CAPTURED'||!Array.isArray(capture.viewports)||capture.viewports.length!==3)throw Error('Complete three-viewport captures required.');
		for(const name of ['desktop','tablet','mobile']){
			const entries=capture.viewports.filter(v=>v.file===name+'.png'&&v.viewport?.name===name);
			if(entries.length!==1||!entries[0].measurement||entries[0].measurement.viewportWidth<200)throw Error('Missing composition measurements: '+p.id+'/'+name);
			const v=entries[0];
			const bytes=await readFile(join(p.dir,name+'.png'));
			if(createHash('sha256').update(bytes).digest('hex')!==v.sha256)throw Error('Screenshot hash mismatch: '+p.id+'/'+name);
			if(!byViewport.has(name))byViewport.set(name,[]);
			byViewport.get(name).push({id:p.id,measurement:v.measurement});
		}
	}
	const report={schema:'tfv.site-composition-report.v1',pages:pages.map(p=>p.id),viewports:Object.fromEntries([...byViewport].map(([name,measurements])=>[name,comparePageRhythm(measurements)])),provenance:'LOCAL_CAPTURE_MANIFESTS_NOT_SIGNED',limitations:'Measured DOM signals and representative screenshots; page identity and measurement authenticity require operator verification. No aesthetic score, functional verification or automatic publishing.',visual_status:'NOT_RUN',publish_authority:'NOT_GRANTED'};
	await mkdir(out,{mode:0o700});
	await writeFile(join(out,'site-composition.json'),JSON.stringify(report,null,2)+'\n',{mode:0o600,flag:'wx'});
	return report;
}
if(process.argv[1]&&import.meta.url===pathToFileURL(resolve(process.argv[1])).href){
	const args=process.argv.slice(2);
	(async()=>{
		if(args[0]!=='--out'||!args[1]||args.length<8||(args.length-2)%3!==0)throw Error('Usage: node scripts/atelier/site-qa.mjs --out NEW_DIR --page home CAPTURE_DIR --page technology CAPTURE_DIR ...');
		const pages=[];
		for(let i=2;i<args.length;i+=3){if(args[i]!=='--page')throw Error('Expected --page');pages.push({id:args[i+1],dir:resolve(args[i+2])});}
		await reviewSite({pages,out:resolve(args[1])});
	})().catch(e=>{console.error('Atelier site QA:',e.message);process.exitCode=1;});
}
