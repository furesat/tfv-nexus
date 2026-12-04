#!/usr/bin/env node
/** Offline evidence preparation for the connected Atelier agent. No model API calls. */
import { readFile, writeFile, mkdir } from 'node:fs/promises';
import { createHash } from 'node:crypto';
import { resolve, join } from 'node:path';
import { pathToFileURL } from 'node:url';
import { auditComposition } from './composition.mjs';
const sha256=bytes=>createHash('sha256').update(bytes).digest('hex');
function inspect(bytes){
	if(bytes.length<24||bytes.length>20*1024*1024||!bytes.subarray(0,8).equals(Buffer.from('89504e470d0a1a0a','hex'))||bytes.toString('ascii',12,16)!=='IHDR')throw Error('Expected bounded PNG bytes.');
	const width=bytes.readUInt32BE(16),height=bytes.readUInt32BE(20);
	if(width<256||height<256||width>4096||height>4096)throw Error('Image dimensions outside worker bounds.');
	return {sha256:sha256(bytes),width,height};
}
export async function prepareMirror({prototype,out}){
	const bytes=await readFile(prototype),artifact=inspect(bytes);
	await mkdir(out,{mode:0o700});
	await writeFile(join(out,'prototype.png'),bytes,{mode:0o600,flag:'wx'});
	const packet={artifact:{file:'prototype.png',...artifact},task:'Observe the supplied image. Describe visible structure, distinctive qualities and concrete problems. Do not infer hidden functionality or compliance.',context:'IMAGE_ONLY_PACKET',independence:'NOT_VERIFIED',model_calls:0,publish_authority:'NOT_GRANTED'};
	await writeFile(join(out,'mirror.json'),JSON.stringify(packet,null,2)+'\n',{mode:0o600,flag:'wx'});
	return packet;
}
export async function prepareBuildReview({prototype,captureDir,out}){
	const conceptBytes=await readFile(prototype),concept=inspect(conceptBytes);
	const manifest=JSON.parse(await readFile(join(captureDir,'capture.json'),'utf8'));
	if(manifest.status!=='CAPTURED'||!Array.isArray(manifest.viewports)||manifest.viewports.length!==3)throw Error('Complete capture manifest required.');
	const images=[];
	for(const name of ['desktop','tablet','mobile']){
		const matches=manifest.viewports.filter(v=>v.file===name+'.png');
		if(matches.length!==1)throw Error('Missing or duplicated viewport '+name);
		const bytes=await readFile(join(captureDir,name+'.png')),meta=inspect(bytes),entry=matches[0];
		if(meta.sha256!==entry.sha256||meta.sha256===concept.sha256||meta.width!==entry.viewport?.width||meta.height!==entry.viewport?.height)throw Error('Capture bytes changed, reused or invalid: '+name);
		const samples=[];
		if(entry.samples!==undefined){
			if(!Array.isArray(entry.samples)||entry.samples.length>3)throw Error('Invalid bounded screenshot samples.');
			for(const [i,sample] of entry.samples.entries()){
				const file=name+'-section-'+(i+1)+'.png';
				if(sample.file!==file||!Number.isInteger(sample.scrollY)||sample.scrollY<=0)throw Error('Invalid sample name or scroll position.');
				const sampleBytes=await readFile(join(captureDir,file)),sampleMeta=inspect(sampleBytes);
				if(sampleMeta.sha256!==sample.sha256||sampleMeta.width!==meta.width||sampleMeta.height!==meta.height)throw Error('Section capture bytes changed: '+file);
				samples.push({bytes:sampleBytes,meta:{file,...sampleMeta,scrollY:sample.scrollY}});
			}
		}
		const composition=entry.measurement?auditComposition(entry.measurement):null;
		images.push({name,bytes,samples,meta:{file:name+'.png',...meta,blockedRequests:entry.blockedRequests,composition,sectionSamples:samples.map(s=>s.meta)}});
	}
	if(new Set(images.map(x=>x.meta.sha256)).size!==3)throw Error('Duplicate viewport evidence.');
	await mkdir(out,{mode:0o700});
	await writeFile(join(out,'prototype.png'),conceptBytes,{mode:0o600,flag:'wx'});
	for(const image of images){
		await writeFile(join(out,image.meta.file),image.bytes,{mode:0o600,flag:'wx'});
		for(const sample of image.samples)await writeFile(join(out,sample.meta.file),sample.bytes,{mode:0o600,flag:'wx'});
	}
	const packet={concept:{file:'prototype.png',...concept},evidence:images.map(x=>x.meta),task:'Compare visible concept and implementation in all three viewports. Inspect lower-page section samples and composition signals when present. Distinguish intentional full-bleed art direction from unintended edge-aligned content. Identify specific fidelity problems and corrections; preserve creative character. Missing measurements are NOT_RUN. Do not claim functional, accessibility or editor verification.',status:'READY_FOR_AGENT_REVIEW',visual_status:'NOT_RUN',model_calls:0,publish_authority:'NOT_GRANTED'};
	await writeFile(join(out,'build-review.json'),JSON.stringify(packet,null,2)+'\n',{mode:0o600,flag:'wx'});
	return packet;
}
async function main(){
	const args=process.argv.slice(2);
	if(args.length===4&&args[0]==='--mirror'&&args[2]==='--out')return prepareMirror({prototype:resolve(args[1]),out:resolve(args[3])});
	if(args.length===5&&args[0]==='--review-build'&&args[3]==='--out')return prepareBuildReview({prototype:resolve(args[1]),captureDir:resolve(args[2]),out:resolve(args[4])});
	throw Error('Usage: --mirror prototype.png --out NEW_DIR OR --review-build prototype.png capture-directory --out NEW_DIR. Model API execution is not supported.');
}
if(process.argv[1]&&import.meta.url===pathToFileURL(resolve(process.argv[1])).href)main().catch(e=>{console.error('Atelier:',e.message);process.exitCode=1;});
