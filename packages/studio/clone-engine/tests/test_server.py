import json
import sys
import tempfile
import threading
import unittest
from http.client import HTTPConnection
from http.server import HTTPServer
from pathlib import Path
sys.path.insert(0,str(Path(__file__).resolve().parents[1]))
from server import Jobs,handler
from clone_site import CloneError
from test_clone import Fixture,ROOT

class ServerTests(unittest.TestCase):
 def setUp(self):
  self.tmp=tempfile.TemporaryDirectory();self.jobs=Jobs(Path(self.tmp.name),'t'*48)
  self.identity={'site_id':22,'actor_id':1}
  self.job=self.jobs.capture({**self.identity,'url':ROOT,'authorized':True,'asset_hosts':['cdn.example.com']},Fixture())
  self.request={**self.identity,'job_id':self.job['job_id']}
 def tearDown(self): self.tmp.cleanup()
 def test_report_and_private_storage(self):
  self.assertEqual(len(self.job['pages']),2);self.assertEqual(self.job['asset_count'],5);self.assertNotIn('storage',self.job);self.assertNotIn('archive_path',self.job)
  p=Path(self.tmp.name)/self.job['job_id']/'snapshot.zip';self.assertTrue(p.is_file());self.assertEqual(p.stat().st_mode & 0o777,0o600)
 def test_actor_binding(self):
  for args in [{**self.request,'actor_id':2},{**self.request,'site_id':1},{**self.request,'job_id':'../../etc/passwd'}]:
   with self.assertRaises(CloneError): self.jobs.report(args)
 def test_page_and_bounds(self):
  page=self.jobs.page({**self.request,'page_index':0,'limit':2});self.assertEqual(len(page['items']),2);self.assertGreaterEqual(page['total_items'],2)
  for args in [{'page_index':20},{'page_index':0,'limit':26},{'page_index':0,'offset':-1}]:
   with self.assertRaises(CloneError): self.jobs.page({**self.request,**args})
 def test_verify_integrity(self):
  self.assertTrue(self.jobs.verify(self.request)['valid']);p=Path(self.tmp.name)/self.job['job_id']/'snapshot.zip';data=p.read_bytes();p.write_bytes(bytes([data[0]^1])+data[1:]);self.assertFalse(self.jobs.verify(self.request)['valid'])
 def test_authorization_and_identity(self):
  for args in [{**self.identity,'authorized':False},{'authorized':True,'site_id':0,'actor_id':1}]:
   with self.assertRaises(CloneError): self.jobs.capture({**args,'url':ROOT},Fixture())
 def test_http_token_and_report(self):
  server=HTTPServer(('127.0.0.1',0),handler(self.jobs));thread=threading.Thread(target=server.serve_forever,daemon=True);thread.start()
  try:
   for token,status in [('bad',401),('t'*48,200)]:
    conn=HTTPConnection('127.0.0.1',server.server_port,timeout=3);conn.request('POST','/v1/report',json.dumps(self.request),{'Content-Type':'application/json','Authorization':'Bearer '+token});r=conn.getresponse();self.assertEqual(r.status,status);data=json.loads(r.read());conn.close();self.assertEqual('job_id' in data,status==200)
  finally:
   server.shutdown();thread.join();server.server_close()

if __name__=='__main__':unittest.main(verbosity=2)
