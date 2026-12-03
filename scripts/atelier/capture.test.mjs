import test from 'node:test';
import assert from 'node:assert/strict';
import { targetURL, allowedRequest, VIEWPORTS } from './capture.mjs';

test('capture validates origin and rejects credentials',()=>{
	assert.throws(()=>targetURL('file:///etc/passwd'));
	assert.throws(()=>targetURL('http://example.org'));
	assert.throws(()=>targetURL('https://user:pass@example.org'));
	assert.throws(()=>targetURL('https://example.org/#token'));
	assert.equal(targetURL('http://127.0.0.1:8000').hostname,'127.0.0.1');
});
test('capture permits only same-origin read requests',()=>{
	const base=targetURL('https://example.org/?preview=true');
	assert.equal(allowedRequest(base,'https://example.org/wp-content/image.png','GET'),true);
	assert.equal(allowedRequest(base,'https://example.org/wp-json/','POST'),false);
	assert.equal(allowedRequest(base,'https://example.org:8443/a','GET'),false);
	assert.equal(allowedRequest(base,'https://example.org.evil.test/a','GET'),false);
	assert.equal(allowedRequest(base,'https://other.example.org/a','GET'),false);
	assert.equal(allowedRequest(base,'file:///etc/passwd','GET'),false);
});
test('desktop, tablet and mobile are explicit, distinct viewports',()=>{
	assert.deepEqual(VIEWPORTS.map(v=>v.name),['desktop','tablet','mobile']);
	assert.equal(new Set(VIEWPORTS.map(v=>v.width)).size,3);
});
