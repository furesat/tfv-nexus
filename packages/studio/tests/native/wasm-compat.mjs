// Optional offline PHP compatibility runner. Uses cached php-wasm packages only.
import fs from 'node:fs';
import path from 'node:path';
import {createRequire} from 'node:module';
const base=process.env.TFV_PHP_WASM_PACKAGE;
if(!base)throw Error('TFV_PHP_WASM_PACKAGE must point to a package.json with @php-wasm dependencies');
const require=createRequire(base);
const {PHP,loadPHPRuntime}=await import(require.resolve('@php-wasm/universal'));
const version=process.argv[2]||'7.4';
const {getPHPLoaderModule}=await import(require.resolve('@php-wasm/node-'+version.replace('.','-')));
const php=new PHP(await loadPHPRuntime(await getPHPLoaderModule()));
const root=path.resolve(process.env.WP_ROOT);const plugin=path.resolve(import.meta.dirname,'../..');
function copy(source,dest){
 const st=fs.statSync(source);
 if(st.isDirectory()){
  php.mkdir(dest);
  for(const entry of fs.readdirSync(source)){
   if(['node_modules','vendor','dist','release','.git','debug.log'].includes(entry)&&!source.endsWith('/native'))continue;
   copy(path.join(source,entry),dest+'/'+entry);
  }
 }else if(st.isFile())php.writeFile(dest,fs.readFileSync(source));
}
// Core and SQLite adapter; native source is supplied separately, never via symlink.
php.mkdir('/wordpress');
for(const entry of fs.readdirSync(root)){
 if(entry==='wp-content')continue;
 copy(path.join(root,entry),'/wordpress/'+entry);
}
php.mkdir('/wordpress/wp-content');php.mkdir('/wordpress/wp-content/plugins');
for(const entry of ['db.php','database','themes','languages']){
 const src=path.join(root,'wp-content',entry);if(fs.existsSync(src))copy(src,'/wordpress/wp-content/'+entry);
}
copy(path.join(root,'wp-content/plugins/sqlite-database-integration'),'/wordpress/wp-content/plugins/sqlite-database-integration');
copy(plugin,'/wordpress/wp-content/plugins/tfv-dynamic-studio');
const legacy=path.join(root,'wp-content/plugins/easy-mcp-ai');if(fs.existsSync(legacy))copy(legacy,'/wordpress/wp-content/plugins/easy-mcp-ai');
// The audit runner uses a disposable database copy, never the source DB.
let response;try{response=await php.run({code:`<?php putenv('WP_ROOT=/wordpress');putenv('TFV_NATIVE_REPORT=/native-report.json');require '/wordpress/wp-content/plugins/tfv-dynamic-studio/tests/native/run.php';`});}catch(error){if(!error.response)throw error;response=error.response;}
console.log(response.text);if(response.errors)console.error(response.errors);
fs.writeFileSync(process.env.TFV_WASM_LOG||('/tmp/native-wasm-'+version+'.log'),response.text+'\n'+response.errors);
if(php.fileExists('/native-report.json'))fs.writeFileSync(process.env.TFV_WASM_REPORT||('/tmp/native-wasm-'+version+'.json'),php.readFileAsText('/native-report.json'));
php.exit();process.exitCode=response.exitCode;
