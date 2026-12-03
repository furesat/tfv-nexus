import test from 'node:test';
import assert from 'node:assert/strict';
import { mkdtemp, readFile, rm } from 'node:fs/promises';
import { tmpdir } from 'node:os';
import { join } from 'node:path';
import { execute, roleRequests } from './worker.mjs';

test('mirror gets only pixels, never the brief, vision or prior response id', () => {
	const req=roleRequests({brief:'SECRET_BRIEF',vision:'SECRET_VISION',image:Buffer.from('test'),reviewModel:'review'}).mirror();
	assert.equal(req.input[0].content.length,1);
	assert.equal(req.input[0].content[0].type,'input_image');
	assert.equal(req.store,false);
	assert.equal(req.previous_response_id,undefined);
	assert.doesNotMatch(JSON.stringify(req),/SECRET_BRIEF|SECRET_VISION/);
});

test('worker records fresh role calls, image hash, review and director decision; no actual API calls in this test',async()=>{
	const dir=await mkdtemp(join(tmpdir(),'atelier-test-'));
	try {
		const out=join(dir,'run'), calls=[];
		// Header-only fixture: intentionally tests orchestration, not image decoding or visual quality.
		const png=Buffer.alloc(24);
		Buffer.from('89504e470d0a1a0a','hex').copy(png);
		png.write('IHDR',12);png.writeUInt32BE(1024,16);png.writeUInt32BE(768,20);
		const response=(id,text)=>({status:'completed',id,output:[{type:'message',content:[{type:'output_text',text}]}]});
		const request=async(path,body)=>{
			calls.push({path,body});
			switch(calls.length){
				case 1:return response('genesis','Unique spatial idea');
				case 2:return {data:[{b64_json:png.toString('base64')}]};
				case 3:return response('mirror','Visible hierarchy');
				case 4:return response('director',JSON.stringify({decision:'KEEP',reason:'Preserve the visible composition.'}));
				default:throw Error('Unexpected request');
			}
		};
		await execute({brief:'Private brief',out,model:'text',reviewModel:'vision',imageModel:'image',request});
		assert.equal(calls.length,4);
		assert.equal(calls[2].body.input[0].content[0].type,'input_image');
		assert.doesNotMatch(JSON.stringify(calls[2]),/Private brief|Unique spatial idea/);
		const prov=JSON.parse(await readFile(join(out,'06-provenance.json'),'utf8'));
		assert.equal(prov.status,'COMPLETED');
		assert.equal(prov.browser_status,'NOT_RUN');
		assert.equal(prov.publish_authority,'NOT_GRANTED');
		assert.equal(prov.calls[2].response_id,'mirror');
		const packet=JSON.parse(await readFile(join(out,'05-journal-packet.json'),'utf8'));
		assert.equal(packet.decision.decision,'KEEP');
		assert.match(packet.prototype.sha256,/^[a-f0-9]{64}$/);
		await assert.rejects(execute({brief:'x',out,model:'text',imageModel:'image',request}),/EEXIST/);
	}finally{await rm(dir,{recursive:true,force:true});}
});

test('provider failure produces failure record and never continues',async()=>{
	const dir=await mkdtemp(join(tmpdir(),'atelier-test-'));
	try{
		const out=join(dir,'failed');let count=0;
		await assert.rejects(execute({brief:'x',out,model:'text',imageModel:'image',request:async()=>{count++;throw Error('offline');}}),/offline/);
		assert.equal(count,1);
		const prov=JSON.parse(await readFile(join(out,'06-provenance.json'),'utf8'));
		assert.equal(prov.status,'FAILED');
	}finally{await rm(dir,{recursive:true,force:true});}
});
