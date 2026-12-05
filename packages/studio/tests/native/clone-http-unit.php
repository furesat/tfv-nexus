<?php
/** Pure PHP transport policy and archive structure checks. No external network. */
define('ABSPATH', __DIR__ . '/');
require __DIR__ . '/../../includes/native/class-clone-http.php';
require __DIR__ . '/../../includes/native/class-clone-local.php';
use TFV\Studio\Native\Clone_Http;
use TFV\Studio\Native\Clone_Local;
function wp_parse_url($u){return parse_url($u);}
$checks=0;
function check_clone($v,$message){global $checks;if(!$v)throw new RuntimeException($message);++$checks;}
function rejects_clone(callable $fn){try{$fn();return false;}catch(RuntimeException $e){return true;}}
foreach(array('8.8.8.8','1.1.1.1','93.184.216.34','2606:4700:4700::1111') as $ip){
 check_clone(Clone_Http::public_ip($ip),'public IP '.$ip);
}
foreach(array('0.0.0.0','10.1.2.3','100.64.0.1','127.0.0.1','169.254.169.254','172.31.0.1','192.0.0.9','192.0.2.1','192.168.1.2','198.18.0.1','198.51.100.1','203.0.113.1','224.1.2.3','240.0.0.1','255.255.255.255','::','::1','::ffff:127.0.0.1','fc00::1','fe80::1','2001:db8::1','2002:7f00:1::1','64:ff9b::a00:1','3fff::1') as $ip){
 check_clone(!Clone_Http::public_ip($ip),'blocked address '.$ip);
}
foreach(array('file:///etc/passwd','http://localhost/','http://127.0.0.1/','http://2130706433/','http://0177.0.0.1/','http://[::1]/','https://user:pass@public.example.com/','https://public.example.com:8443/','https://public.example.com/%0d%0a','http://foo.local/','https://public.example.com\\@evil.example.com/','https://foo.test/','https://%31%32%37.0.0.1/') as $url){
 check_clone(rejects_clone(fn()=>Clone_Http::parse($url)),'reject malformed or nonpublic URL '.$url);
}
$p=Clone_Http::parse('https://Public.Example.Com:443/path?q=1#fragment');
check_clone($p['url']==='https://public.example.com/path?q=1'&&$p['port']===443,'URL normalization');
check_clone(Clone_Http::relative('https://public.example.com/','//cdn.example.com/photo.jpg')==='https://cdn.example.com/photo.jpg','scheme-relative link');
check_clone(Clone_Http::relative('https://public.example.com/','javascript:alert(1)')==='','active URL refused');
check_clone(rejects_clone(fn()=>Clone_Http::fetch('https://outside.example.com/',array('source.example.com'),1024,microtime(true)+1)),'host denied before DNS');
check_clone(rejects_clone(fn()=>Clone_Http::fetch('https://source.example.com/',array('source.example.com'),1024,microtime(true)-1)),'expired deadline refused before DNS');
$zip=Clone_Local::zip(array('manifest.json'=>'{"ok":true}','pages/p-'.str_repeat('a',32).'.html'=>'<p>Text</p>'));
check_clone(substr($zip,0,4)==="PK\x03\x04"&&substr($zip,-22,4)==="PK\x05\x06",'ZIP signatures');
$end=unpack('Vsig/vdisk/vdisk2/vdiskcount/vcount/Vsize/Voffset/vcomment',substr($zip,-22));
check_clone($end['count']===2&&substr($zip,$end['offset'],4)==="PK\x01\x02"&&$end['offset']+$end['size']===strlen($zip)-22,'ZIP central directory');
check_clone(rejects_clone(fn()=>Clone_Local::zip(array('../bad.php'=>'bad'))),'unsafe ZIP member rejected');
echo json_encode(array('clone_http_zip_checks'=>$checks,'failed'=>0))."\n";
