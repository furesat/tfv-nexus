/**
 * Validates the markup edit-block-tree writes in the real block editor
 * (see tests/e2e/tree-markup.php):
 *   WP_ROOT=… php tests/e2e/tree-markup.php > /tmp/tree-markup.json
 *   TREE_JSON=/tmp/tree-markup.json WP_PASS=… PW_CHROMIUM=/opt/pw-browsers/chromium node tests/e2e/tree-editor.mjs
 * A block the editor calls invalid is a block
 * the customer cannot edit.
 */
import { readFileSync, chmodSync } from 'node:fs';
import { chromium } from 'playwright';

const BASE = process.env.WP_BASE_URL || 'http://localhost:8881';
const items = JSON.parse( readFileSync( process.env.TREE_JSON, 'utf8' ) );
const browser = await chromium.launch( { executablePath: process.env.PW_CHROMIUM || undefined } );
const page = await ( await browser.newContext() ).newPage();
await page.goto( `${ BASE }/wp-login.php` );
await page.fill( '#user_login', process.env.WP_USER || 'admin' );
await page.fill( '#user_pass', process.env.WP_PASS || '' );
await Promise.all( [ page.waitForNavigation( { waitUntil: 'domcontentloaded', timeout: 90000 } ), page.click( '#wp-submit' ) ] );
if ( process.env.TFV_BROWSER_STATE ) {
	await page.context().storageState( { path: process.env.TFV_BROWSER_STATE } );
	chmodSync( process.env.TFV_BROWSER_STATE, 0o600 );
}
await page.goto( `${ BASE }/wp-admin/post-new.php?post_type=page` );
await page.waitForFunction( () => window.wp?.blocks?.getBlockTypes?.().length > 50, null, { timeout: 60000 } );
const result = await page.evaluate( ( list ) => {
	const invalid = [];
	const counts = {};
	const walk = ( blocks, name ) => blocks.forEach( ( b ) => {
		counts[ name ] = ( counts[ name ] || 0 ) + 1;
		if ( ! b.isValid || b.name === 'core/missing' || b.name === 'core/freeform' ) {
			invalid.push( `${ name }: ${ b.name } ${ ( b.validationIssues || [] ).map( ( i ) => i.args?.slice( 1 ).join( ' | ' ) ).join( ' ; ' ).slice( 0, 300 ) }` );
		}
		walk( b.innerBlocks || [], name );
	} );
	Object.entries( list ).forEach( ( [ name, markup ] ) => {
		if ( markup.startsWith( 'ERROR:' ) ) {
			invalid.push( `${ name }: ${ markup }` );
			return;
		}
		walk( window.wp.blocks.parse( markup ), name );
	} );
	return { invalid, counts };
}, items );
await browser.close();
console.log( `checked ${ Object.keys( items ).length } cases, ${ Object.values( result.counts ).reduce( ( a, b ) => a + b, 0 ) } blocks` );
if ( result.invalid.length ) {
	console.log( 'INVALID:\n' + result.invalid.join( '\n' ) );
	process.exit( 1 );
}
console.log( 'all valid in the block editor' );
