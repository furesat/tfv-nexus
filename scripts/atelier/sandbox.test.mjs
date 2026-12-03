import test from 'node:test';
import assert from 'node:assert/strict';
import { mkdtemp, writeFile, readFile, rm, symlink } from 'node:fs/promises';
import { tmpdir } from 'node:os';
import { join } from 'node:path';
import { createHash } from 'node:crypto';
import { dockerArgs, validateResult, run } from './sandbox.mjs';

const image='local/atelier@sha256:'+'a'.repeat(64);
const name='tfv-atelier-'+'a'.repeat(24);
const fixture=()=>({status:'CAPTURED',viewports:[['desktop',1440,900],['tablet',768,1024],['mobile',390,844]].map(([name,width,height])=>{
	const bytes=Buffer.alloc(24);
	Buffer.from('89504e470d0a1a0a','hex').copy(bytes);
	bytes.write('IHDR',12);bytes.writeUInt32BE(width,16);bytes.writeUInt32BE(height,20);
	return {viewport:{name,width,height},png:bytes.toString('base64'),sha256:createHash('sha256').update(bytes).digest('hex')};
})});
test('controller requires immutable image and restrictive container settings',()=>{
	const args=dockerArgs({image,name,runner:'// fixed runner'});
	for(const flag of ['--pull=never','--network=none','--read-only','--cap-drop=ALL','--security-opt=no-new-privileges:true','--user=10001:10001','--pids-limit=128','--memory=1536m','--cpus=1.5'])assert.ok(args.includes(flag),flag);
	assert.ok(!args.some(a=>/^(--privileged|--mount|-v|--volume|--env-file)/.test(a)));
	assert.throws(()=>dockerArgs({image:'renderer:latest',name,runner:'x'}),/pinned/);
	assert.throws(()=>dockerArgs({image,name:'--privileged',runner:'x'}),/name/);
});
test('reject invalid, incomplete or manipulated evidence',()=>{
	assert.equal(validateResult(fixture()).length,3);
	const bad=fixture();bad.viewports[0].sha256='fake';
	assert.throws(()=>validateResult(bad),/evidence/);
	const duplicate=fixture();duplicate.viewports[1]=duplicate.viewports[0];
	assert.throws(()=>validateResult(duplicate),/viewport/);
	assert.throws(()=>validateResult({status:'CAPTURED',viewports:[]}),/Incomplete/);
});
test('local controller saves separate evidence and rejects symlinks or overwrite',async()=>{
	const dir=await mkdtemp(join(tmpdir(),'atelier-sandbox-'));
	try{
		const input=join(dir,'concept.html'),out=join(dir,'capture');
		await writeFile(input,'<main>Experimental visual concept</main>');
		const renderer=async args=>{assert.equal(args.image,image);assert.match(args.html,/Experimental/);assert.match(args.runner,/chromiumSandbox:true/);return validateResult(fixture());};
		const result=await run({input,out,image,renderer});
		assert.equal(result.viewports.length,3);
		assert.equal(result.model_calls,0);
		assert.equal(result.wordpress_writes,0);
		assert.equal(result.visual_status,'NOT_REVIEWED');
		assert.equal((await readFile(join(out,'desktop.png'))).length,24);
		await assert.rejects(run({input,out,image,renderer}),/EEXIST/);
		const link=join(dir,'link.html');await symlink(input,link);
		await assert.rejects(run({input:link,out:join(dir,'bad'),image,renderer}),/regular HTML/);
		await assert.rejects(run({input,out:join(dir,'failure'),image,renderer:async()=>{throw Error('offline');}}),/offline/);
		assert.equal(JSON.parse(await readFile(join(dir,'failure','failure.json'),'utf8')).status,'FAILED');
	}finally{await rm(dir,{recursive:true,force:true});}
});
