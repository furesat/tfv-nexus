#!/usr/bin/env python3
"""Create a new disposable loopback Multisite from previously downloaded official archives.
Never points at an existing WordPress installation. No network access is used by this script.
"""
import argparse,json,os,secrets,shutil,subprocess,tarfile,zipfile
from pathlib import Path
p=argparse.ArgumentParser(description=__doc__)
for name in ('runtime','wordpress-archive','sqlite-archive','wp-cli','php'):p.add_argument('--'+name,required=True,type=Path)
a=p.parse_args();runtime=a.runtime.resolve();wp=runtime/'wordpress';private=runtime/'private'
if wp.exists() or private.exists():raise SystemExit('Use a new runtime directory; existing installations are never overwritten.')
runtime.mkdir(parents=True,exist_ok=True);private.mkdir(mode=0o700)
with tarfile.open(a.wordpress_archive) as archive:
    for member in archive.getmembers():
        target=(runtime/member.name).resolve()
        if not target.is_relative_to(wp) or member.issym() or member.islnk():raise SystemExit('Unexpected WordPress archive entry')
    archive.extractall(runtime)
with zipfile.ZipFile(a.sqlite_archive) as archive:
    destination=wp/'wp-content/plugins'
    for name in archive.namelist():
        if not (destination/name).resolve().is_relative_to(destination.resolve()):raise SystemExit('Unsafe SQLite archive')
    archive.extractall(destination)
plugin=Path(__file__).resolve().parents[2]
shutil.copytree(plugin,wp/'wp-content/plugins/tfv-guarded-files')
dropin=(wp/'wp-content/plugins/sqlite-database-integration/db.copy').read_text().replace('{SQLITE_PLUGIN}','sqlite-database-integration/load.php')
(wp/'wp-content/db.php').write_text(dropin)
fixture=wp/'wp-content/plugins/nexus-fixture';fixture.mkdir()
(fixture/'style.css').write_text('body { color: red; }\n');(fixture/'settings.json').write_text('{"enabled":true}\n');(fixture/'main.php').write_text("<?php echo 'original';\n")
(runtime/'outside.css').write_text('outside\n');(fixture/'link.css').symlink_to(runtime/'outside.css')
values={'DB_NAME':'nexus_test','DB_USER':'unused','DB_PASSWORD':'unused','DB_HOST':'unused','DB_CHARSET':'utf8','DB_COLLATE':'','WP_ENVIRONMENT_TYPE':'staging','TFV_GUARDED_FILES_BACKUP_DIR':str(private)}
for name in ('AUTH_KEY','SECURE_AUTH_KEY','LOGGED_IN_KEY','NONCE_KEY','AUTH_SALT','SECURE_AUTH_SALT','LOGGED_IN_SALT','NONCE_SALT'):values[name]=secrets.token_hex(32)
config='<?php\n'+''.join('define('+repr(k)+','+repr(v)+');\n' for k,v in values.items())
config+="define('TFV_NEXUS_ISOLATED_TESTS',true);\ndefine('TFV_GUARDED_FILES_PHP_CLI',getenv('TFV_TEST_LINT_CLI') ?: (getenv('TFV_TEST_PHP_CLI') ?: "+repr(str(a.php.resolve()))+"));\n"
config+="define('WP_ALLOW_MULTISITE',true);\ndefine('TFV_GUARDED_FILES_WRITE_ENABLED',true);\ndefine('TFV_GUARDED_FILES_ALLOWED_ROOTS',array('plugins/nexus-fixture'));\ndefine('AUTOMATIC_UPDATER_DISABLED',true);\ndefine('DISABLE_WP_CRON',true);\ndefine('WP_HTTP_BLOCK_EXTERNAL',true);\ndefine('WP_DEBUG',true);\ndefine('WP_DEBUG_LOG',true);\ndefine('WP_DEBUG_DISPLAY',false);\n$table_prefix='wp_';\nif(!defined('ABSPATH')) define('ABSPATH',__DIR__.'/');\nrequire_once ABSPATH . 'wp-settings.php';\n"
(wp/'wp-config.php').write_text(config)
password=secrets.token_urlsafe(24);credentials=private/'credentials.json';credentials.write_text(json.dumps({'user':'nexus-owner','password':password}));credentials.chmod(0o600)
def cli(*args):
    r=subprocess.run([str(a.php.resolve()),str(a.wp_cli.resolve()),'--path='+str(wp),*args],capture_output=True,text=True,timeout=90)
    # Never print the admin password or the full command.
    print(r.stdout)
    if r.returncode:raise SystemExit(r.stderr)
cli('core','multisite-install','--url=http://localhost:18974','--title=Nexus isolated staging','--admin_user=nexus-owner','--admin_password='+password,'--admin_email=nexus@example.test','--skip-email')
network="define('MULTISITE',true);\ndefine('SUBDOMAIN_INSTALL',false);\ndefine('DOMAIN_CURRENT_SITE','localhost:18974');\ndefine('PATH_CURRENT_SITE','/');\ndefine('SITE_ID_CURRENT_SITE',1);\ndefine('BLOG_ID_CURRENT_SITE',1);\n$base='/';\n"
(wp/'wp-config.php').write_text(config.replace("$table_prefix='wp_';",network+"$table_prefix='wp_';"))
cli('option','update','siteurl','http://localhost:18974');cli('option','update','home','http://localhost:18974')
cli('plugin','activate','tfv-guarded-files','--network');cli('site','create','--slug=second','--title=Second','--email=nexus@example.test')
print('Disposable Multisite ready:',wp)
