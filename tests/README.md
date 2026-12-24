# Tests

Three PHPUnit suites, all run under PHPUnit 9.6 (the version the WordPress
core test framework supports — it still uses PHPUnit ≤9 APIs), and tests of
the blocks' scripts on Node's own test runner.

## Unit suite (`tests/Unit/`)

Pure functions only — **no WordPress, no database**. The few WP functions
the code calls (`__`, `wp_strip_all_tags`) are stubbed in
`tests/bootstrap.php`. Fast (~15ms).

```bash
composer test          # or: composer test:unit
```

## Integration suite (`tests/integration/`)

Boots a real WordPress + MySQL, loads this plugin (WooCommerce absent —
the code under test is WC-free and the plugin self-guards), and exercises
`create()`, `Entity_Hydrator`, and the CSV exporter against real data.

### One-time setup

Install the WP test library, a throwaway WP core, and a test database.
The script uses `curl` (no Subversion required):

```bash
bin/install-wp-tests.sh <db-name> <db-user> <db-pass> [db-host] [wp-version]
```

`db-host` accepts `host`, `host:port`, or `host:/path/to/mysqld.sock`.
`wp-version` defaults to 7.2, the readme's "Tested up to". CI also runs
the suites on 6.9, the readme's "Requires at least", and on 7.1.

### Running against Local by Flywheel

Local's MySQL listens on a socket and its client isn't on `PATH`, so add
it and pass the socket as the host. Use a **dedicated** DB name — the
suite drops and recreates its tables:

```bash
MYSQLBIN=$(dirname "$(ls ~/Library/Application\ Support/Local/lightning-services/mysql-*/bin/darwin/bin/mysqladmin | head -1)")
SOCK=$(ls ~/Library/Application\ Support/Local/run/*/mysql/mysqld.sock | head -1)
PHP=$(ls ~/Library/Application\ Support/Local/lightning-services/php-8.2*/bin/darwin/bin/php | tail -1)

export PATH="$MYSQLBIN:$PATH"
export WP_TESTS_DIR="$TMPDIR/wp-tests-lib" WP_CORE_DIR="$TMPDIR/wp-core"

bin/install-wp-tests.sh wp_phpunit_tests root root "localhost:$SOCK" 7.2
"$PHP" vendor/bin/phpunit -c phpunit-integration.xml.dist   # == composer test:integration
```

Run on PHP 8.2 or 8.3 — PHPUnit 9.6 predates PHP 8.4.

### Environment variables

- `WP_TESTS_DIR` — WP test library location (default
  `$TMPDIR/wordpress-tests-lib`).
- `WP_CORE_DIR` — throwaway WP core location (default `$TMPDIR/wordpress`).

CI (the "Shared CI / PHPUnit" jobs, from shelterkit-dev's `ci-plugin.yml`)
runs the same script against a MySQL service container.

## WooCommerce suite (`tests/wc/`)

Same WP + MySQL foundation as the integration suite, but **WooCommerce is
loaded and installed** (`WC_Install::install()`), so the plugin's WC
integration runs against the real WC runtime — order → entity mapping
(`Order_Handler` / `Product_Mapper`), the cart-item-vs-order-meta channel,
and the create abilities' `internal` permission. Tests drive the *real*
flow (`$order->update_status( 'completed' )`) rather than calling the
processor directly, which also exercises the hook wiring.

```bash
composer test:wc        # phpunit -c phpunit-wc.xml.dist
```

### Where WooCommerce comes from

`tests/wc/bootstrap.php` resolves WC from, in order:

1. `WC_PLUGIN_DIR` env var, if set;
2. `$WP_CORE_DIR/wp-content/plugins/woocommerce` (CI installs it there);
3. the sibling `woocommerce/` plugin next to this one.

So on **Local by Flywheel** nothing extra is needed — the sibling plugin
is found automatically (run with the same `PATH`/socket setup as the
integration suite, then `composer test:wc`). For **CI** (or any bare WP
core), install it first:

```bash
bin/install-woocommerce.sh [version]   # default: latest; CI pins WC_VERSION
```

CI runs this in the `wc-tests` job (single PHP 8.3 — the WC seam doesn't
vary by PHP minor; entity logic is matrix-tested in the integration job).

## JavaScript (`tests/js/`)

Tests of the blocks' scripts, on Node's own test runner: nothing to install,
Node 20 or later.

```bash
npm run test:js
```

The scripts import modules by name, which only a page's import map
resolves. `tests/js/hooks.mjs` points WordPress's at the stand-ins in
`tests/js/stubs/`, which are just enough for a store to load, and the
plugin's shared modules at their files. A test sets the context its getters
and actions read with `setScope()`.

`tests/fixtures/form-state.json` lists cases the forms' scripts and their
server state (`Form_State`) must agree on. `tests/js/form-state.test.mjs`
checks the scripts against it, and `tests/Unit/FormStateTest.php` the PHP.
Add a case there, and both languages are checked against it.
