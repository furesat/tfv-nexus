#!/usr/bin/env python3
"""Real WP Multisite tests. Requires a disposable staging install; never accepts production.
Usage: python3 run.py --wp-root PATH --private PATH --credentials PATH [--php PATH]
The server binds localhost:18974. Test-only users, fixtures and private backups are retained.
"""
import argparse, concurrent.futures, hashlib, http.cookiejar, json, os, re, shlex, shutil, signal, subprocess, tempfile, time, urllib.error, urllib.parse, urllib.request
from pathlib import Path

p=argparse.ArgumentParser(description=__doc__)
for key in ('wp-root','private','credentials'): p.add_argument('--'+key,required=True,type=Path)
p.add_argument('--php',default='/opt/homebrew/opt/php@8.3/bin/php')
a=p.parse_args(); a.php=str(Path(shutil.which(a.php) or a.php).resolve()); wp=a.wp_root.resolve(); private=a.private.resolve(); driver=Path(__file__).with_name('driver.php').resolve()
base='http://localhost:18974'; fixture=wp/'wp-content/plugins/nexus-fixture'; css=fixture/'style.css'; path='plugins/nexus-fixture/style.css'
before='body { color: red; }\n'; after='body { color: blue; }\n'; external='body { color: green; }\n'
results=[]; processes=[]
def sha(s): return hashlib.sha256(s.encode()).hexdigest()
def command(action, args=None, extra=None):
    env=os.environ.copy(); env.update(TFV_TEST_ACTION=action,TFV_TEST_ARGS=json.dumps(args or {}),TFV_TEST_WP_ROOT=str(wp),TFV_TEST_PHP_CLI=a.php); env.update(extra or {})
    return [a.php,'-d','pcre.jit=0',str(driver)],env

def call(action,args=None,extra=None):
    cmd,env=command(action,args,extra); r=subprocess.run(cmd,env=env,text=True,capture_output=True,timeout=45)
    if r.returncode or 'TFV_RESULT=' not in r.stdout: raise RuntimeError(r.stdout+r.stderr)
    return json.loads(r.stdout.split('TFV_RESULT=')[-1])
def check(name, ok, detail=None):
    results.append({'test':name,'pass':bool(ok),'detail':detail}); print(('PASS ' if ok else 'FAIL ')+name,flush=True)
def error(r,code): return isinstance(r,dict) and r.get('error')==code

def opener(): return urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
authenticated=opener(); anonymous=opener()
def request(client,url,data=None):
    try:
        r=client.open(base+url,urllib.parse.urlencode(data).encode() if data is not None else None,timeout=30)
    except urllib.error.HTTPError as e:r=e
    return r.code,r.read().decode(errors='replace'),r.url

def review(token,site='',client=None):return request(client or authenticated,site+'/wp-admin/tools.php?page=tfv-nexus',{'tfv_nexus_token':token})
def decision(token,approve=True,site='',nonce=None,client=None):
    action='tfv_nexus_approve' if approve else 'tfv_nexus_reject'
    if nonce is None:
        status,html,_=review(token,site,client)
        form=next((f for f in re.findall(r'<form\b[^>]*>.*?</form>',html,re.S) if 'name="action" value="'+action+'"' in f),None)
        if not form:raise RuntimeError('Approval form missing: '+html[-1200:])
        nonce=re.search(r'name="_wpnonce" value="([^"]+)"',form)[1]
    return request(client or authenticated,site+'/wp-admin/admin-post.php',{'action':action,'tfv_nexus_token':token,'_wpnonce':nonce})
def preview(old=before,new=after,target=path,**actor): return call('preview',dict(actor,input={'path':target,'expected_sha256':sha(old),'new_content':new}))
def apply(pre,**actor):return call('apply',dict(actor,input={'preview_token':pre['preview_token'],'confirmation':pre['confirmation']}))
def rollback(applied,**actor):return call('rollback',dict(actor,input={'backup_id':applied['backup_id'],'expected_sha256':applied['sha256']}))

server=None
try:
    info=call('info'); check('real WordPress Multisite boot and network plugin',info['multisite'] and info['active'],info)
    assert info['multisite'] and info['active'] and info['home']==base and Path(info['private']).resolve()==private, 'Dedicated loopback Multisite required'
    check('six abilities registered in native registry',sum(x.startswith('tfv-guarded-files/') for x in info['abilities'])==6)
    users=call('users')
    for role in ('site-admin','editor'):
        check(role+' lacks Multisite permission',not call('info',{'user':users[role]})['permission'])
        r=call('ability',{'user':users[role],'name':'inspect-file','input':{'path':path}})
        check(role+' denied by native ability execute',isinstance(r,dict) and 'error' in r,r)
    check('other super admin has permission',call('info',{'user':users['other-owner']})['permission'])
    # Refuse any pre-existing fixture that is not the documented test root.
    assert fixture.name=='nexus-fixture' and fixture.parent==wp/'wp-content/plugins'
    css.write_text(before)
    env=os.environ.copy();env['PHP_CLI_SERVER_WORKERS']='4';env['TFV_TEST_PHP_CLI']=a.php
    log=(private/'http-server.log').open('w'); server=subprocess.Popen([a.php,'-d','pcre.jit=0','-S','localhost:18974','-t',str(wp)],env=env,stdout=log,stderr=log,start_new_session=True)
    for _ in range(100):
        try:
            if request(anonymous,'/wp-login.php')[0]==200:break
        except OSError:time.sleep(.05)
    credentials=json.loads(a.credentials.read_text()); request(authenticated,'/wp-login.php')
    status,html,url=request(authenticated,'/wp-login.php',{'log':credentials['user'],'pwd':credentials['password'],'wp-submit':'Log In','redirect_to':base+'/wp-admin/','testcookie':'1'})
    check('cookie login reaches real admin',status==200 and 'wp-admin' in url)
    status,front,_=request(anonymous,'/');check('frontend healthy before change',status==200)
    pre=preview(); token=pre['preview_token']; check('preview preserves source and flags network effect',css.read_text()==before and pre['network_wide_effect'])
    check('apply without human approval refused',error(apply(pre),'tfv_guarded_approval'))
    check('other site cannot read token',call('record',{'site':2,'token':token}) is False)
    check('other actor cannot read token',call('record',{'user':users['other-owner'],'token':token}) is False)
    status,html,_=review(token); check('approval UI renders exact SHA and escaped excerpt',status==200 and pre['old_sha256'] in html and 'color: blue' in html)
    check('invalid nonce approval refused',decision(token,nonce='invalid')[0]==403)
    check('invalid nonce leaves preview unapproved',not call('record',{'token':token})['approved'])
    anonymous_decision=decision(token,nonce='invalid',client=anonymous)
    check('anonymous approval cannot authorize token',not call('record',{'token':token})['approved'] and (anonymous_decision[0] in (400,403) or 'wp-login.php' in anonymous_decision[2]))
    check('cross-site approval form hides foreign token','Approve this preview' not in review(token,'/second')[1])
    status,_,_=decision(token);check('valid browser POST approves',status==200 and call('record',{'token':token})['approved'])
    check('wrong confirmation refused',error(call('apply',{'input':{'preview_token':token,'confirmation':'APPLY wrong'}}),'tfv_guarded_confirmation'))
    applied=apply(pre);check('approved apply writes exact bytes',applied.get('applied') and css.read_text()==after,applied)
    manifest=json.loads((private/(applied['backup_id']+'.json')).read_text())
    check('durable backup and audit scope', (private/(applied['backup_id']+'.bak')).read_text()==before and manifest['state']=='applied' and manifest['user']==1 and manifest['site']==1)
    check('private file permissions',all((private/(applied['backup_id']+ext)).stat().st_mode&0o777==0o600 for ext in ('.bak','.json')))
    check('token replay refused',error(apply(pre),'tfv_guarded_expired'))
    check('history scoped to actor',not call('list_changes',{'user':users['other-owner']})['changes'])
    check('history scoped to site',not call('list_changes',{'site':2})['changes'])
    check('foreign actor rollback refused',error(rollback(applied,user=users['other-owner']),'tfv_guarded_backup'))
    check('foreign site rollback refused',error(rollback(applied,site=2),'tfv_guarded_backup'))
    css.write_text(external);check('rollback preserves intervening deployment',error(rollback(applied),'tfv_guarded_stale') and css.read_text()==external)
    css.write_text(after);check('rollback restores original',rollback(applied).get('rolled_back') and css.read_text()==before)
    check('rollback replay refused',error(rollback(applied),'tfv_guarded_backup'))
    pre=preview(); decision(pre['preview_token'],False);check('rejected preview cannot apply',error(apply(pre),'tfv_guarded_expired'))
    payload='</pre><script>window.nexusTest=1</script>';escaped=preview(new=payload);html=review(escaped['preview_token'])[1]
    check('approval excerpts escape executable HTML',payload not in html and '&lt;script&gt;' in html);decision(escaped['preview_token'],False)
    pre=preview(); call('expire',{'token':pre['preview_token']});check('expired token unavailable to approval',call('record',{'token':pre['preview_token']}) is False)
    pre=preview();decision(pre['preview_token']);css.write_text(external);check('stale preview preserves newer bytes',error(apply(pre),'tfv_guarded_stale') and css.read_text()==external);css.write_text(before)
    cases=[('../wp-config.php','path'),('plugins/nexus-fixture/link.css','symlink'),('plugins/tfv-guarded-files/tfv-guarded-files.php','path'),('plugins/nexus-fixture/.env','path'),('plugins/not-allowed/a.css','allowlist'),('plugins/nexus-fixture/vendor/a.css','path'),('plugins/nexus-fixture/no.zip','type')]
    for target,code in cases:check('deny '+target,error(preview(target=target),'tfv_guarded_'+code))
    check('invalid JSON refused',error(preview('{"enabled":true}\n','{broken','plugins/nexus-fixture/settings.json'),'tfv_guarded_json'))
    check('invalid PHP refused by real child CLI',error(preview("<?php echo 'original';\n",'<?php function broken( {','plugins/nexus-fixture/main.php'),'tfv_guarded_lint'))
    check('valid PHP passes real lint','preview_token' in preview("<?php echo 'original';\n","<?php echo 'valid';\n",'plugins/nexus-fixture/main.php'))
    pre=preview();decision(pre['preview_token']);private.chmod(0o755)
    check('insecure backup permissions fail closed',error(apply(pre),'tfv_guarded_backup') and css.read_text()==before);private.chmod(0o700)
    # A distinct PHP worker holds the same OS file lock while apply executes.
    ready=private/'lock-ready';release=private/'lock-release'
    for f in (ready,release):f.unlink(missing_ok=True)
    cmd,env=command('hold-lock',{'path':path,'ready':str(ready),'release':str(release)})
    holder=subprocess.Popen(cmd,env=env,stdout=subprocess.PIPE,stderr=subprocess.PIPE,text=True);processes.append(holder)
    for _ in range(200):
        if ready.exists():break
        time.sleep(.01)
    assert ready.exists()
    r=apply(pre);check('independent PHP worker lock excludes apply',error(r,'tfv_nexus_conflict') and css.read_text()==before,r);release.touch();holder.communicate(timeout=20)
    check('apply succeeds after competing lock releases',apply(pre).get('applied') and css.read_text()==after)
    css.write_text(before)
    # Two independently approved previews contend for the same original SHA.
    one=preview(new=after);two=preview(new=external);decision(one['preview_token']);decision(two['preview_token'])
    with concurrent.futures.ThreadPoolExecutor(2) as pool:race=list(pool.map(apply,[one,two]))
    winners=[x for x in race if x.get('applied')];losers=[x for x in race if not x.get('applied')]
    check('simultaneous apply has one winner',len(winners)==1 and len(losers)==1 and losers[0].get('error') in ('tfv_nexus_conflict','tfv_guarded_stale'),race)
    check('winner rollback restores original',rollback(winners[0]).get('rolled_back') and css.read_text()==before)
    status,_,_=request(anonymous,'/');check('frontend healthy after rollback',status==200)
    # An external deployment changes a PHP file during the validator child process.
    phpfile=fixture/'main.php';original="<?php echo 'original';\n";new="<?php echo 'valid';\n";intervening="<?php echo 'external';\n"
    phpfile.write_text(original);pre=preview(original,new,'plugins/nexus-fixture/main.php');decision(pre['preview_token'])
    shim=private/'lint-with-external-write.sh';shim.write_text('#!/bin/sh\nprintf '+"\"%s\\n\" \"<?php echo 'external';\" > "+shlex.quote(str(phpfile))+ '\nexec '+shlex.quote(a.php)+' "$@"\n');shim.chmod(0o700)
    r=call('apply',{'input':{'preview_token':pre['preview_token'],'confirmation':pre['confirmation']}},{'TFV_TEST_LINT_CLI':str(shim)})
    check('deployment during PHP lint is preserved',error(r,'tfv_guarded_stale') and phpfile.read_text()==intervening,r)
    phpfile.write_text(original)
    pre=preview(original,new,'plugins/nexus-fixture/main.php');decision(pre['preview_token']);applied=apply(pre)
    r=call('rollback',{'input':{'backup_id':applied['backup_id'],'expected_sha256':applied['sha256']}},{'TFV_TEST_LINT_CLI':str(shim)})
    check('deployment during rollback lint is preserved',error(r,'tfv_guarded_stale') and phpfile.read_text()==intervening,r)
    phpfile.write_text(original)
    # Swap a path component after the initial canonical check, during lint.
    nested=fixture/'nested';nested.mkdir(exist_ok=True);target=nested/'main.php';target.write_text(original)
    outside=private/'outside';outside.mkdir(exist_ok=True);(outside/'main.php').write_text(original)
    pre=preview(original,new,'plugins/nexus-fixture/nested/main.php');decision(pre['preview_token'])
    swap=private/'lint-with-symlink.sh';saved=fixture/'nested-saved'
    swap.write_text('#!/bin/sh\nmv '+shlex.quote(str(nested))+' '+shlex.quote(str(saved))+'\nln -s '+shlex.quote(str(outside))+' '+shlex.quote(str(nested))+'\nexec '+shlex.quote(a.php)+' "$@"\n');swap.chmod(0o700)
    try:
        r=call('apply',{'input':{'preview_token':pre['preview_token'],'confirmation':pre['confirmation']}},{'TFV_TEST_LINT_CLI':str(swap)})
        check('symlink swap during lint cannot escape root',error(r,'tfv_guarded_symlink') and (outside/'main.php').read_text()==original,r)
    finally:
        if nested.is_symlink(): nested.unlink();saved.rename(nested)
    # Make the target directory unwritable after validation starts.
    pre=preview(original,new,'plugins/nexus-fixture/main.php');decision(pre['preview_token'])
    unwritable=private/'lint-with-write-failure.sh';unwritable.write_text('#!/bin/sh\nchmod 0555 '+shlex.quote(str(fixture))+'\nexec '+shlex.quote(a.php)+' "$@"\n');unwritable.chmod(0o700)
    try:
        r=call('apply',{'input':{'preview_token':pre['preview_token'],'confirmation':pre['confirmation']}},{'TFV_TEST_LINT_CLI':str(unwritable)})
        check('failed atomic write preserves live source',error(r,'tfv_guarded_atomic') and phpfile.read_text()==original,r)
    finally:fixture.chmod(0o755)
    # A syntax-valid fatal edit makes in-WordPress rollback unavailable.
    recovery=fixture/'recovery.php';healthy='<?php // Healthy recovery fixture.\n';broken='<?php throw new RuntimeException("TFV isolated recovery fixture");\n'
    recovery.write_text(healthy);mu=wp/'wp-content/mu-plugins';mu.mkdir(exist_ok=True);loader=mu/'nexus-recovery-fixture.php'
    assert not loader.exists(), 'Reserved recovery fixture already exists'
    loader.write_text("<?php require WP_CONTENT_DIR . '/plugins/nexus-fixture/recovery.php';\n")
    try:
        pre=preview(healthy,broken,'plugins/nexus-fixture/recovery.php');decision(pre['preview_token']);applied=apply(pre)
        check('syntax-valid runtime failure can be staged',applied.get('applied'),applied)
        check('runtime failure makes frontend unavailable',request(anonymous,'/')[0]==500)
        cmd,env=command('rollback',{'input':{'backup_id':applied['backup_id'],'expected_sha256':applied['sha256']}})
        failed_boot=subprocess.run(cmd,env=env,capture_output=True,text=True,timeout=30)
        check('WordPress rollback unavailable when boot fails',failed_boot.returncode!=0 and 'TFV_RESULT=' not in failed_boot.stdout)
        backup=(private/(applied['backup_id']+'.bak')).read_bytes()
        assert hashlib.sha256(backup).hexdigest()==sha(healthy) and hashlib.sha256(recovery.read_bytes()).hexdigest()==applied['sha256']
        # Operator-style recovery uses the private backup without loading WordPress.
        handle,temp=tempfile.mkstemp(prefix='.nexus-recovery-',dir=recovery.parent)
        with os.fdopen(handle,'wb') as out:out.write(backup)
        os.chmod(temp,recovery.stat().st_mode&0o777);os.replace(temp,recovery)
        check('out-of-band recovery restores SHA and frontend',recovery.read_text()==healthy and request(anonymous,'/')[0]==200 and call('info')['active'])
    finally:
        recovery.write_text(healthy);loader.unlink()
finally:
    private.chmod(0o700)
    for process in processes:
        if process.poll() is None:process.terminate();process.wait(timeout=10)
    if server:

        if server.poll() is None: os.killpg(server.pid,signal.SIGTERM)
        server.wait(timeout=10)
    report={'environment':locals().get('info'),'tests':results,'passed':sum(x['pass'] for x in results),'failed':sum(not x['pass'] for x in results)}
    (private/'test-results.json').write_text(json.dumps(report,indent=2));print(json.dumps({k:report[k] for k in ('passed','failed')}))
raise SystemExit(bool(report['failed']))
