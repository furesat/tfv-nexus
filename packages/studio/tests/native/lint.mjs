// Offline parse compatibility using the real PHP WebAssembly parser.
import fs from 'node:fs';
import path from 'node:path';
import {createRequire} from 'node:module';
const require=createRequire(process.env.TFV_PHP_WASM_PACKAGE);
const {PHP,loadPHPRuntime}=await import(require.resolve('@php-wasm/universal'));
const version=process.argv[2]||'7.4';
const {getPHPLoaderModule}=await import(require.resolve('@php-wasm/node-'+version.replace('.','-')));
const php=new PHP(await loadPHPRuntime(await getPHPLoaderModule()));
const root=path.resolve(import.meta.dirname,'../..');
php.mkdir('/source');let count=0;
function copy(dir){for(const ent of fs.readdirSync(dir,{withFileTypes:true})){
  if(['node_modules','dist','release','.git'].includes(ent.name))continue;
  const name=path.join(dir,ent.name);
  if(ent.isDirectory())copy(name);
  else if(ent.isFile()&&name.endsWith('.php')){php.writeFile('/source/'+(++count)+'.php',fs.readFileSync(name));}
}}
copy(root);
const result=await php.run({code:`<?php $bad=array();foreach(glob('/source/*.php') as $file){try{token_get_all(file_get_contents($file),TOKEN_PARSE);}catch(Throwable $e){$bad[]=array('file'=>basename($file),'message'=>$e->getMessage());}}echo json_encode(array('php'=>PHP_VERSION,'files'=>count(glob('/source/*.php')),'errors'=>$bad));`});
const report=JSON.parse(result.text);console.log(JSON.stringify(report));
if(process.env.TFV_LINT_REPORT)fs.writeFileSync(process.env.TFV_LINT_REPORT,JSON.stringify(report,null,2));
php.exit();process.exitCode=report.errors.length?1:0;
