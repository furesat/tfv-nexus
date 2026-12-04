#!/usr/bin/env node
/** Host controller for a disposable offline creative browser container. */
import { readFile, mkdir, writeFile, lstat } from 'node:fs/promises';
import { spawn } from 'node:child_process';
import { randomBytes, createHash } from 'node:crypto';
import { resolve, join } from 'node:path';
import { pathToFileURL } from 'node:url';

const MAX_OUTPUT=24*1024*1024;
const MAX_INPUT=500000;
const VIEWPORTS={desktop:[1440,900],tablet:[768,1024],mobile:[390,844]};
const digest=bytes=>createHash('sha256').update(bytes).digest('hex');

/** Accept only an explicitly selected immutable local image; never pull it automatically. */
export function dockerArgs({image,name,runner}){
	if(typeof image!=='string'||!/^[a-z0-9][a-z0-9./:_-]*@sha256:[a-f0-9]{64}$/.test(image))throw Error('Use an audited local renderer image pinned by SHA-256 digest.');
	if(!/^tfv-atelier-[a-f0-9]{24}$/.test(name))throw Error('Invalid container name.');
	if(typeof runner!=='string'||runner.length>32000)throw Error('Invalid bundled runner.');
	return ['run','--rm','--interactive','--pull=never','--name',name,
		'--network=none','--read-only','--cap-drop=ALL','--security-opt=no-new-privileges:true',
		'--user=10001:10001','--pids-limit=128','--memory=1536m','--memory-swap=1536m','--cpus=1.5',
		'--shm-size=128m','--tmpfs=/tmp:rw,nosuid,nodev,size=256m,mode=1777',
		'--env=HOME=/tmp','--env=TMPDIR=/tmp','--workdir=/opt/atelier',
		'--entrypoint=node',image,'--input-type=module','-e',runner];
}
export function validateResult(value){
	if(value?.status!=='CAPTURED'||!Array.isArray(value.viewports)||value.viewports.length!==3)throw Error('Incomplete renderer result.');
	const result=[], seen=new Set();
	for(const item of value.viewports){
		const {name,width,height}=item.viewport||{};
		if(!Object.hasOwn(VIEWPORTS,name)||seen.has(name)||width!==VIEWPORTS[name][0]||height!==VIEWPORTS[name][1])throw Error('Unexpected viewport.');
		seen.add(name);
		if(typeof item.png!=='string'||item.png.length>7*1024*1024)throw Error('Invalid PNG payload.');
		const bytes=Buffer.from(item.png,'base64');
		if(bytes.length<24||bytes.length>5*1024*1024||!bytes.subarray(0,8).equals(Buffer.from('89504e470d0a1a0a','hex'))||bytes.toString('ascii',12,16)!=='IHDR'||bytes.readUInt32BE(16)!==width||bytes.readUInt32BE(20)!==height||digest(bytes)!==item.sha256)throw Error('Invalid capture evidence.');
		const metrics=item.metrics||{};
		result.push({name,bytes,viewport:{name,width,height},sha256:item.sha256,metrics:{
			width:Number.isInteger(metrics.width)?metrics.width:null,
			height:Number.isInteger(metrics.height)?metrics.height:null,
			horizontalOverflow:typeof metrics.horizontalOverflow==='boolean'?metrics.horizontalOverflow:null,
			scrollHeight:Number.isInteger(metrics.scrollHeight)?metrics.scrollHeight:null
		},blockedRequests:Number.isInteger(item.blockedRequests)?item.blockedRequests:null});
	}
	return result;
}
function remove(name){
	return new Promise(resolve=>{
		const proc=spawn('docker',['rm','--force',name],{stdio:'ignore',shell:false});
		const timeout=setTimeout(()=>{proc.kill('SIGKILL');resolve(false);},5000);
		proc.once('error',()=>{clearTimeout(timeout);resolve(false);});
		proc.once('close',code=>{clearTimeout(timeout);resolve(code===0);});
	});
}
/** No bind mounts, host credentials, docker socket, or network in the container. */
export async function render({image,html,runner}){
	if(typeof html!=='string'||Buffer.byteLength(html)>MAX_INPUT||!html.trim())throw Error('Prototype must contain at most 500 KB of HTML.');
	const name='tfv-atelier-'+randomBytes(12).toString('hex');
	const args=dockerArgs({image,name,runner});
	let failure=null;
	try{
		return await new Promise((resolve,reject)=>{
			const proc=spawn('docker',args,{stdio:['pipe','pipe','pipe'],shell:false});
			const chunks=[];
			let bytes=0,finished=false;
			const fail=message=>{
				if(finished)return;
				finished=true;
				proc.kill('SIGKILL');
				reject(Error(message));
			};
			const timer=setTimeout(()=>fail('Sandbox exceeded 90-second deadline.'),90000);
			proc.stdout.on('data',chunk=>{
				bytes+=chunk.length;
				if(bytes>MAX_OUTPUT)return fail('Sandbox output budget exceeded.');
				chunks.push(chunk);
			});
			// Do not echo arbitrary renderer output into the host terminal.
			proc.stderr.resume();
			proc.stdin.on('error',()=>fail('Renderer input failed.'));
			proc.once('error',()=>{clearTimeout(timer);fail('Docker runner unavailable.');});
			proc.once('close',code=>{
				clearTimeout(timer);
				if(finished)return;
				finished=true;
				if(code!==0)return reject(Error('Sandbox failed closed. Check trusted image and Chromium sandbox compatibility.'));
				try{resolve(validateResult(JSON.parse(Buffer.concat(chunks).toString('utf8'))));}
				catch{reject(Error('Renderer evidence rejected.'));}
			});
			proc.stdin.end(JSON.stringify({html}));
		});
	}catch(e){failure=e;throw e;}
	finally{
		// On abnormal termination the Docker client may have left the container alive.
		if(failure){
			const removed=await remove(name);
			if(!removed)console.error('Cleanup not confirmed. Inspect Docker container: '+name);
		}
	}
}
export async function run({input,out,image,renderer=render}){
	const source=await lstat(input);
	if(!source.isFile()||source.size>MAX_INPUT)throw Error('Use a regular HTML file within the input budget.');
	const html=await readFile(input,'utf8');
	if(Buffer.byteLength(html)>MAX_INPUT||!html.trim())throw Error('Prototype input rejected.');
	const runner=await readFile(new URL('./sandbox-browser.mjs',import.meta.url),'utf8');
	await mkdir(out,{mode:0o700});
	try{
		const results=await renderer({image,html,runner});
		const viewports=[];
		for(const entry of results){
			const file=entry.name+'.png';
			await writeFile(join(out,file),entry.bytes,{mode:0o600,flag:'wx'});
			viewports.push({file,viewport:entry.viewport,sha256:entry.sha256,metrics:entry.metrics,blockedRequests:entry.blockedRequests});
		}
		const manifest={status:'CAPTURED',sourceSha256:digest(Buffer.from(html)),rendererImage:image,viewports,network:'CONTAINER_DISABLED',model_calls:0,wordpress_writes:0,visual_status:'NOT_REVIEWED',publish_authority:'NOT_GRANTED'};
		await writeFile(join(out,'capture.json'),JSON.stringify(manifest,null,2)+'\n',{mode:0o600,flag:'wx'});
		return manifest;
	}catch(e){
		await writeFile(join(out,'failure.json'),JSON.stringify({status:'FAILED',visual_status:'NOT_RUN',publish_authority:'NOT_GRANTED'})+'\n',{mode:0o600,flag:'wx'});
		throw e;
	}
}
async function main(){
	const args=process.argv.slice(2);
	if(args.length!==6||args[0]!=='--html'||args[2]!=='--image'||args[4]!=='--out')throw Error('Usage: --html concept.html --image LOCAL_PINNED_IMAGE --out NEW_DIR');
	await run({input:resolve(args[1]),image:args[3],out:resolve(args[5])});
}
if(process.argv[1]&&import.meta.url===pathToFileURL(resolve(process.argv[1])).href)main().catch(e=>{console.error('Atelier sandbox:',e.message);process.exitCode=1;});
