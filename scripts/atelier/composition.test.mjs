import test from 'node:test';
import assert from 'node:assert/strict';
import { auditComposition,comparePageRhythm } from './composition.mjs';

const item=(index,kind,x,right,y,bottom,extra={})=>({index,kind,tag:kind==='control'?'button':'p',label:'Fixture text',x,right,y,bottom,width:right-x,height:bottom-y,chars:100,fontSize:20,textAlign:'left',direction:'ltr',position:'static',...extra});
const measurement=(items,extras={})=>({schema:'tfv.composition.v1',viewportWidth:1440,viewportHeight:900,documentHeight:2400,scrollWidth:1440,items,shell:[{tag:'footer',y:1900,contentLeft:64}],sections:[],truncated:false,...extras});
const codes=r=>r.findings.map(x=>x.code);

test('detect edge text and CTA-footer collision from supplied geometry',()=>{
	const result=auditComposition(measurement([item(0,'text',64,600,100,150),item(1,'text',0,1200,900,930),item(2,'control',0,220,1852,1900)]));
	assert.equal(result.referenceInset,64);
	assert.ok(codes(result).includes('EDGE_TEXT'));
	assert.ok(codes(result).includes('EDGE_CONTROL'));
	assert.ok(codes(result).includes('CTA_FOOTER_JOIN'));
	assert.ok(codes(result).includes('LONG_TEXT_MEASURE')===false);
	assert.equal(result.visual_status,'NOT_RUN');
	assert.equal(result.publish_authority,'NOT_GRANTED');
});
test('large display typography remains advisory and a full-width button is not automatically wrong',()=>{
	const result=auditComposition(measurement([item(0,'heading',80,1360,100,250,{fontSize:140}),item(1,'control',0,1440,500,550)]));
	assert.deepEqual(codes(result),['HEADING_SCALE_REVIEW']);
	assert.equal(result.findings[0].severity,'P3');
});
test('overflow signals remain separate from creative alignment',()=>{
	const result=auditComposition(measurement([item(0,'text',-10,1490,100,150)],{scrollWidth:1490}));
	assert.ok(codes(result).includes('DOCUMENT_HORIZONTAL_OVERFLOW'));
	assert.ok(codes(result).includes('CONTENT_OUTSIDE_VIEWPORT'));
});
test('cross-page rhythm and alignment drift are advisory, not proof of cloning',()=>{
	const sections=['text','media','control'].map(kind=>({kind,display:'block',media:kind==='media'?1:0,controls:kind==='control'?1:0}));
	const report=comparePageRhythm([{id:'technology',measurement:measurement([item(0,'text',64,600,100,150)],{sections})},{id:'collections',measurement:measurement([item(0,'text',128,650,100,150)],{sections})}]);
	assert.ok(codes(report).includes('REPEATED_SECTION_RHYTHM'));
	assert.ok(codes(report).includes('CROSS_PAGE_INSET_DRIFT'));
	assert.equal(report.status,'ADVISORY_ONLY');
	assert.equal(report.publish_authority,'NOT_GRANTED');
	assert.throws(()=>comparePageRhythm([{id:'a',measurement:measurement([])},{id:'a',measurement:measurement([])}]),/Unique/);
});
test('bounded and incomplete input is reported honestly',()=>{
	assert.throws(()=>auditComposition({schema:'tfv.composition.v1'}),/Invalid/);
	assert.equal(auditComposition(measurement([],{truncated:true})).measurementIncomplete,true);
});
