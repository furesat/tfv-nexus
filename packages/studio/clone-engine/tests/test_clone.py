import json
import sys
import tempfile
import unittest
import zipfile
from pathlib import Path
from unittest.mock import patch
from urllib.parse import urlsplit

sys.path.insert(0,str(Path(__file__).resolve().parents[1]))
from clone_site import Capture, CloneError, Fetcher, Limits, Response, digest, normalize_url, public_address, resolve_public

ROOT='https://demo.example.com/'
CDN='https://cdn.example.com/'
PNG=bytes.fromhex('89504e470d0a1a0a0000000d49484452000000010000000108060000001f15c4890000000d49444154789c63606060f80f0001040100a18c8c0b0000000049454e44ae426082')
PAGES={
 ROOT:('text/html',b'''<!doctype html><html lang="de"><head><title>Maison</title><link rel="stylesheet" href="/styles/main.css"><meta http-equiv="refresh" content="0;url=https://evil.example.com/"><script src="/app.js"></script></head><body><main class="hero"><h1>Maison</h1><p>Willkommen!</p><img src="/hero.png" srcset="/hero.png 1x, https://cdn.example.com/photo.png 2x" alt="Hotel"><a href="/rooms/">Zimmer</a><a href="/rooms/#suite">Suite</a><a href="https://evil.example.com/">Offsite</a><a href="javascript:alert(1)">Unsafe</a><form action="https://evil.example.com/"><input value="private"><button onclick="fetch('/bad')">Book</button></form><iframe src="/frame"></iframe><div style="background-image:url(/hero.png)">View</div></main></body></html>'''),
 ROOT+'rooms/':('text/html',b'<html><head><title>Rooms</title><link rel="stylesheet" href="/styles/main.css"></head><body><main><h2 id="suite">Suite</h2><ul><li>Alpenblick</li><li>Fruehstueck</li></ul><a href="/">Home</a></main></body></html>'),
 ROOT+'styles/main.css':('text/css',b'@import "more.css"; .hero {background: url("../hero.png");color: #242424;} @media (max-width: 700px){.hero{background-image:url(../hero.png)}}'),
 ROOT+'styles/more.css':('text/css',b'@font-face {font-family: Maison;src:url(https://cdn.example.com/font.woff2)}'),
 ROOT+'hero.png':('image/png',PNG),
 CDN+'photo.png':('image/png',PNG),
 CDN+'font.woff2':('font/woff2',b'wOF2'+b'\x00'*32),
}
class Fixture:
 def __init__(self, resources=PAGES): self.resources=resources; self.calls=[]
 def get(self,url,allowed_hosts):
  self.calls.append(url)
  if urlsplit(url).hostname not in allowed_hosts: raise CloneError('host denied')
  if url not in self.resources: raise CloneError('missing fixture')
  mime,body=self.resources[url]
  return Response(url,mime,body)

class Tests(unittest.TestCase):
 def capture(self,**kwargs):
  f=Fixture(kwargs.pop('resources',PAGES)); c=Capture(ROOT,authorized=True,fetcher=f,asset_hosts=kwargs.pop('asset_hosts',['cdn.example.com']),**kwargs); m=c.run();return c,m,f
 def test_authorization(self):
  with self.assertRaises(CloneError): Capture(ROOT,authorized=False)
 def test_url_credentials(self):
  for u in ['https://u:p@demo.example.com/','https://127.0.0.1/','https://169.254.169.254/','http://[::1]/','file:///tmp/x','https://demo.example.com:8080/','https://localhost/','https://demo.example.com\\@127.0.0.1/']:
   with self.subTest(u=u), self.assertRaises(CloneError): normalize_url(u)
 def test_public_dns(self):
  with patch('socket.getaddrinfo',return_value=[(2,1,6,'',('8.8.8.8',443)),(2,1,6,'',('10.0.0.1',443))]):
   with self.assertRaises(CloneError): resolve_public('demo.example.com',443)
 def test_private_addresses(self):
  for ip in ['0.0.0.0','127.0.0.1','169.254.169.254','10.0.0.1','100.64.0.1','224.0.0.1','::1','::ffff:127.0.0.1','fe80::1']:
   self.assertFalse(public_address(ip),ip)
 def test_host_gate_precedes_dns(self):
  with patch('clone_site.resolve_public') as resolve:
   with self.assertRaises(CloneError): Fetcher(Limits()).get(ROOT,{'other.example.com'})
   resolve.assert_not_called()
 def test_page_and_asset_capture(self):
  c,m,f=self.capture();self.assertEqual(len(m['pages']),2);self.assertEqual(len(m['assets']),5);self.assertFalse(m['fidelity_verified']);self.assertEqual(m['entry'],'index.html')
  self.assertNotIn(ROOT+'app.js',f.calls);self.assertNotIn(ROOT+'frame',f.calls);self.assertFalse(any('evil.example' in x for x in f.calls))
 def test_static_sanitization(self):
  c,m,_=self.capture();s=c.files['index.html'].decode();self.assertNotIn('<script',s);self.assertNotIn('<iframe',s);self.assertNotIn('onclick',s);self.assertNotIn('javascript:',s);self.assertNotIn('value="private"',s);self.assertNotIn('http-equiv="refresh"',s);self.assertIn('form-action',s);self.assertIn('data-tfv-clone-form',s)
 def test_css_and_font_rewriting(self):
  c,m,_=self.capture();assets={a['source']:a for a in m['assets']};css=c.files[assets[ROOT+'styles/main.css']['path']].decode();self.assertIn(Path(assets[ROOT+'hero.png']['path']).name,css);self.assertIn(Path(assets[ROOT+'styles/more.css']['path']).name,css);self.assertNotIn('../hero.png',css);more=c.files[assets[ROOT+'styles/more.css']['path']].decode();self.assertIn(Path(assets[CDN+'font.woff2']['path']).name,more)
 def test_local_links_and_fragments(self):
  c,m,_=self.capture();second=m['pages'][1]['path'];s=c.files['index.html'].decode();self.assertIn('href="'+second+'"',s);self.assertIn('href="'+second+'#suite"',s);self.assertIn('href="../index.html"',c.files[second].decode())
 def test_cdn_requires_allowlist(self):
  c,m,f=self.capture(asset_hosts=[]);self.assertFalse(any(a['source'].startswith(CDN) for a in m['assets']));self.assertFalse(any(u.startswith(CDN) for u in f.calls))
 def test_editable_content_extraction(self):
  c,m,_=self.capture();items=m['pages'][0]['editable_content'];self.assertIn('heading',[x['kind'] for x in items]);self.assertIn('paragraph',[x['kind'] for x in items]);image=next(x for x in items if x['kind']=='image');self.assertIn(image['asset_path'],c.files)
 def test_invalid_asset_signature(self):
  bad={**PAGES,ROOT+'hero.png':('image/png',b'<script>evil</script>')};c,m,_=self.capture(resources=bad);self.assertFalse(any(a['source']==ROOT+'hero.png' for a in m['assets']));self.assertIn('asset_unavailable',[i['code'] for i in m['issues']])
 def test_page_limit(self):
  c,m,_=self.capture(limits=Limits(pages=1));self.assertEqual(len(m['pages']),1);self.assertIn('page_limit',[i['code'] for i in m['issues']])
 def test_asset_limit(self):
  c,m,_=self.capture(limits=Limits(assets=1));self.assertLessEqual(len(m['assets']),1);self.assertIn('asset_limit',[i['code'] for i in m['issues']])
 def test_archive_integrity(self):
  c,m,_=self.capture();
  with tempfile.TemporaryDirectory() as d:
   z=Path(d)/'snapshot.zip';c.write_zip(z)
   with zipfile.ZipFile(z) as f:
    self.assertIsNone(f.testzip());self.assertEqual(len(f.namelist()),len(set(f.namelist())));self.assertTrue(all(not p.startswith('/') and '..' not in p.split('/') for p in f.namelist()));
    mm=json.loads(f.read('manifest.json'))
    for row in mm['pages']+mm['assets']: self.assertEqual(digest(f.read(row['path'])),row['sha256'])
   with self.assertRaises(FileExistsError): c.write_zip(z)
 def test_entry_not_html(self):
  with self.assertRaises(CloneError): self.capture(resources={ROOT:('image/png',PNG)})

if __name__=='__main__': unittest.main(verbosity=2)
