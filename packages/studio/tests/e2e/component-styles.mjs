/**
 * Customer round trip for component styles: change a setting by hand in
 * TFV Studio → Design → Components, save, reload, see it on the site, then
 * undo it with the undo button.
 *
 *   WP_BASE_URL=http://localhost:8881 WP_USER=admin WP_PASS=... CARDS_URL=/page-with-cards/ node tests/e2e/component-styles.mjs
 *
 * PW_CHROMIUM may point to a Chromium binary. Leaves the stored settings as it found them.
 */
import { chromium } from 'playwright';

const BASE = process.env.WP_BASE_URL || 'http://localhost:8881';
const USER = process.env.WP_USER || 'admin';
const PASS = process.env.WP_PASS || 'admin-local-pw';
const CARDS = process.env.CARDS_URL || '/';
const fails = [];
const check = ( ok, msg ) => {
	console.log( ( ok ? 'ok   ' : 'FAIL ' ) + msg );
	if ( ! ok ) {
		fails.push( msg );
	}
};

const browser = await chromium.launch( { executablePath: process.env.PW_CHROMIUM || undefined } );
const page = await ( await browser.newContext( { viewport: { width: 1280, height: 900 } } ) ).newPage();
await page.goto( `${ BASE }/wp-login.php` );
await page.fill( '#user_login', USER );
await page.fill( '#user_pass', PASS );
await page.click( '#wp-submit' );
await page.waitForLoadState( 'networkidle' );

const design = `${ BASE }/wp-admin/admin.php?page=tfv-studio-design`;
await page.goto( design );
const radius = page.locator( '#tfv-c-card-radius' );
const before = await radius.inputValue();
check( await page.locator( 'form.tfv-components' ).isVisible(), 'Components form is on the Design screen' );

// The customer opens Cards and types values by hand.
await page.evaluate( () => document.querySelectorAll( 'details.tfv-components__group' ).forEach( ( d ) => ( d.open = true ) ) );
await radius.fill( '23px' );
await page.fill( 'input[name="components[card][mobile][titleSize]"]', '15px' );
await page.click( 'form.tfv-components button[type=submit], form.tfv-components input[type=submit]' );
await page.waitForLoadState( 'networkidle' );
check( await page.locator( '.notice-success', { hasText: 'Component styles saved' } ).isVisible(), 'Save shows a success notice' );
check( '23px' === await page.locator( '#tfv-c-card-radius' ).inputValue(), 'Value is kept after reload' );

// A bad value is refused with a message and nothing is saved.
await page.evaluate( () => document.querySelectorAll( 'details.tfv-components__group' ).forEach( ( d ) => ( d.open = true ) ) );
await page.fill( '#tfv-c-card-radius', '1px;}body{display:none' );
await page.click( 'form.tfv-components button[type=submit], form.tfv-components input[type=submit]' );
await page.waitForLoadState( 'networkidle' );
check( await page.locator( '.notice-error' ).isVisible(), 'Unsafe value shows an error' );
check( '23px' === await page.locator( '#tfv-c-card-radius' ).inputValue(), 'Unsafe value is not saved' );

// The site shows it.
const front = await browser.newPage( { viewport: { width: 1280, height: 900 } } );
await front.goto( BASE + CARDS, { waitUntil: 'networkidle' } );
const root = await front.evaluate( () => getComputedStyle( document.documentElement ).getPropertyValue( '--tfv-card-radius' ).trim() );
check( '23px' === root, 'Front end has --tfv-card-radius: 23px (got "' + root + '")' );
const card = await front.evaluate( () => {
	const el = document.querySelector( '.tfv-cards--style-elevated .tfv-card, .tfv-cards--style-outline .tfv-card' );
	return el ? getComputedStyle( el ).borderTopLeftRadius : 'no elevated/outline card';
} );
check( '23px' === card || 'no elevated/outline card' === card, 'Card corner follows the setting (' + card + ')' );
await front.setViewportSize( { width: 390, height: 900 } );
await front.reload( { waitUntil: 'networkidle' } );
const mobile = await front.evaluate( () => getComputedStyle( document.documentElement ).getPropertyValue( '--tfv-card-title-size' ).trim() );
check( '15px' === mobile, 'Mobile value applies on a phone (got "' + mobile + '")' );

// Undo restores the previous state.
await page.goto( design );
await page.click( 'form.tfv-components__undo button[type=submit], form.tfv-components__undo input[type=submit]' );
await page.waitForLoadState( 'networkidle' );
check( before === await page.locator( '#tfv-c-card-radius' ).inputValue(), 'Undo restores the earlier value' );

await browser.close();
console.log( fails.length ? fails.length + ' failed' : 'all passed' );
process.exit( fails.length ? 1 : 0 );
