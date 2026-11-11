/**
 * Owner round trip for the agent skill settings: switch a skill off and make
 * another always-on in TFV Studio → AI & MCP, save, reload, then restore.
 *
 *   WP_BASE_URL=http://localhost:8881 WP_USER=admin WP_PASS=... node tests/e2e/skills-admin.mjs
 */
import { chromium } from 'playwright';

const BASE = process.env.WP_BASE_URL || 'http://localhost:8881';
const fails = [];
const check = ( ok, msg ) => {
	console.log( ( ok ? 'ok   ' : 'FAIL ' ) + msg );
	if ( ! ok ) fails.push( msg );
};
const browser = await chromium.launch( { executablePath: process.env.PW_CHROMIUM || undefined } );
const page = await ( await browser.newContext() ).newPage();
await page.goto( `${ BASE }/wp-login.php` );
await page.fill( '#user_login', process.env.WP_USER || 'admin' );
await page.fill( '#user_pass', process.env.WP_PASS || 'admin-local-pw' );
await page.click( '#wp-submit' );
await page.waitForLoadState( 'networkidle' );

const url = `${ BASE }/wp-admin/admin.php?page=tfv-studio-ai`;
await page.goto( url );
const rows = await page.locator( 'input[name="always_on[]"]' ).count();
check( 7 === rows, 'Seven skills listed (' + rows + ')' );
const off = page.locator( '#tfv-skill-off-creative-art-director' );
const on = page.locator( '#tfv-skill-on-native-interactive-block-architect' );
const before = { off: await off.isChecked(), on: await on.isChecked() };
await off.check();
await on.check();
await page.click( 'form:has(input[name="action"][value="tfv_studio_skills"]) [type=submit]' );
await page.waitForLoadState( 'networkidle' );
check( await page.locator( '.notice-success', { hasText: 'Agent skills saved' } ).isVisible(), 'Save shows a notice' );
check( await page.locator( '#tfv-skill-off-creative-art-director' ).isChecked(), 'Switched-off skill is kept' );
check( await page.locator( '#tfv-skill-on-native-interactive-block-architect' ).isChecked(), 'Always-on skill is kept' );

// Restore.
await page.locator( '#tfv-skill-off-creative-art-director' ).setChecked( before.off );
await page.locator( '#tfv-skill-on-native-interactive-block-architect' ).setChecked( before.on );
await page.click( 'form:has(input[name="action"][value="tfv_studio_skills"]) [type=submit]' );
await page.waitForLoadState( 'networkidle' );
check( before.off === await page.locator( '#tfv-skill-off-creative-art-director' ).isChecked(), 'Settings restored' );
await browser.close();
console.log( fails.length ? fails.length + ' failed' : 'all passed' );
process.exit( fails.length ? 1 : 0 );
