# Disposable WordPress Multisite tests

These are targeted development tests, run manually. They are not wired to CI. Results from 2026-11-11: [report](../../../../docs/testing/2026-11-11/REPORT.md).

Requires Python 3.9+, a native PHP CLI with PDO SQLite/JSON/session/filter/ctype, official WordPress 6.9.8 and SQLite Database Integration 2.2.15 archives, and WP-CLI. Keep downloaded runtimes and test data outside the repository. `setup.py` creates a **new** installation, refuses an existing one, blocks external WordPress HTTP requests and writes an explicit test-only marker. `driver.php` accepts CLI only and requires that marker plus `staging`. `run.py` verifies the dedicated loopback URL and private directory before changing fixtures.

From the repository root (replace the paths below with local absolute paths):

```sh
python3 plugins/tfv-guarded-files/tests/wordpress/setup.py \
  --runtime /path/to/new-disposable-runtime \
  --wordpress-archive /path/to/wordpress-6.9.8.tar.gz \
  --sqlite-archive /path/to/sqlite-database-integration.zip \
  --wp-cli /path/to/wp-cli.phar \
  --php /path/to/php83

python3 plugins/tfv-guarded-files/tests/wordpress/run.py \
  --wp-root /path/to/new-disposable-runtime/wordpress \
  --private /path/to/new-disposable-runtime/private \
  --credentials /path/to/new-disposable-runtime/private/credentials.json \
  --php /path/to/php74
```

Run again with `--php /path/to/php83` for that runtime. Save `private/test-results.json` separately after each run because the next run overwrites it. The runner uses port 18974 and starts/stops its own PHP HTTP worker group. Do not run two suites concurrently. It deliberately tests a fatal fixture and out-of-band recovery; use only its dedicated disposable installation. Test users, private backups and manifests are retained. No system service or production installation is needed.

For the optional Chrome workflow, provide Playwright through your existing Node installation (or its absolute module path):

```sh
TFV_TEST_WP_ROOT=/path/to/new-disposable-runtime/wordpress \
TFV_TEST_PRIVATE=/path/to/new-disposable-runtime/private \
TFV_TEST_PHP_CLI=/path/to/php83 \
PLAYWRIGHT_MODULE=/path/to/node_modules/playwright \
node plugins/tfv-guarded-files/tests/wordpress/browser.cjs
```

The default Chrome executable is the macOS application path; set `CHROME_BINARY` on another platform. It writes `browser-results.json` and `approval-screen.png` under the private directory. `TFV_TEST_SCREENSHOT` can select another screenshot path. Browser approval is automated using the disposable owner's credentials.

## PHP 7.4 isolated build used on macOS arm64

Sources: [PHP release metadata](https://www.php.net/releases/index.php?json&version=7.4.33), [official source archive](https://museum.php.net/php7/php-7.4.33.tar.xz), [WordPress archive](https://wordpress.org/wordpress-6.9.8.tar.gz), [SQLite plugin](https://downloads.wordpress.org/plugin/sqlite-database-integration.2.2.15.zip), [WP-CLI](https://raw.githubusercontent.com/wp-cli/builds/gh-pages/phar/wp-cli.phar).

After verifying/extracting the PHP archive, inside its build directory:

```sh
SQLITE_CFLAGS="-I$(xcrun --show-sdk-path)/usr/include" \
SQLITE_LIBS=-lsqlite3 \
./configure --prefix="$PWD/../php74" --disable-all --disable-cgi \
  --enable-cli --enable-json --enable-filter --enable-session \
  --enable-tokenizer --enable-ctype --enable-pdo --with-sqlite3 --with-pdo-sqlite
make -j4 EXTRA_LDFLAGS_PROGRAM=-lresolv
```

Use `sapi/cli/php` directly; **do not run `make install`**. A first configure attempt needed explicit SQLite flags because pkg-config was absent, and the native linker needed `-lresolv`; neither required changing installed tools. Run the original isolated suite with:

```sh
/path/to/php74 -n -d pcre.jit=0 plugins/tfv-guarded-files/tests/run.php
```

SQLite staging and native ability execution are useful compatibility coverage. Deployment-equivalent MySQL/MariaDB and Easy MCP transport/grants remain separate release gates.
