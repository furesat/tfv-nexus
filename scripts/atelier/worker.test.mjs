import test from 'node:test';
import assert from 'node:assert/strict';
import { mkdtemp, mkdir, readFile, writeFile, rm } from 'node:fs/promises';
import { tmpdir } from 'node:os';
import { join } from 'node:path';
import { createHash } from 'node:crypto';
import { prepareMirror, prepareBuildReview } from './worker.mjs';

// Header fixtures exercise evidence handling, not image decoding or visual quality.
const fake=(width,height)=>{const b=Buffer.alloc(24);Buffer.from('89504e470d0a1a0a','hex').copy(b);b.write('IHDR',12);b.writeUInt32BE(width,16);b.writeUInt32BE(height,20);return b;};
test('mirror packet contains image but no creative brief and no model calls',async()=>{
	const dir=await mkdtemp(join(tmpdir(),'atelier-test-'));
	try{
		const prototype=join(dir,'concept.png'),out=join(dir,'mirror');
		const bytes=fake(1536,1024);await writeFile(prototype,bytes);
		const packet=await prepareMirror({prototype,out,vision:'PRIVATE_VISION',brief:'PRIVATE_BRIEF'});
		assert.equal(packet.model_calls,0);
		assert.equal(packet.independence,'NOT_VERIFIED');
		assert.doesNotMatch(JSON.stringify(packet),/PRIVATE_VISION|PRIVATE_BRIEF/);
		assert.deepEqual(await readFile(join(out,'prototype.png')),bytes);
		await assert.rejects(prepareMirror({prototype,out}),/EEXIST/);
	}finally{await rm(dir,{recursive:true,force:true});}
});
test('offline build packet rejects modified or duplicated capture evidence',async()=>{
	const dir=await mkdtemp(join(tmpdir(),'atelier-test-'));
	try{
		const captureDir=join(dir,'capture');await mkdir(captureDir);
		const prototype=join(dir,'prototype.png');await writeFile(prototype,fake(1536,1024));
		const viewports=[];
		for(const [name,width,height] of [['desktop',1440,900],['tablet',768,1024],['mobile',390,844]]){
			const bytes=fake(width,height),file=name+'.png';
			await writeFile(join(captureDir,file),bytes);
			viewports.push({file,viewport:{width,height},sha256:createHash('sha256').update(bytes).digest('hex')});
		}
		await writeFile(join(captureDir,'capture.json'),JSON.stringify({status:'CAPTURED',viewports}));
		const packet=await prepareBuildReview({prototype,captureDir,out:join(dir,'review')});
		assert.equal(packet.evidence.length,3);
		assert.equal(packet.visual_status,'NOT_RUN');
		assert.equal(packet.model_calls,0);
		await writeFile(join(captureDir,'mobile.png'),fake(400,844));
		await assert.rejects(prepareBuildReview({prototype,captureDir,out:join(dir,'bad')}),/changed/);
	}finally{await rm(dir,{recursive:true,force:true});}
});
test('worker has no external model API transport or key requirement',async()=>{
	const source=await readFile(new URL('./worker.mjs',import.meta.url),'utf8');
	assert.doesNotMatch(source,/\bfetch\s*\(|OPENAI_API_KEY|api\.openai\.com/);
});
