/**
 * Editor validation of everything that must stay native WordPress: the core
 * block converter output, an exported block theme and blueprint-built content.
 * The markup comes from tests/e2e/native-blocks.php (run through WP):
 *   php tests/e2e/native-blocks.php /home/user/wpdev/site > /tmp/native.json
 *   NATIVE_JSON=/tmp/native.json PW_CHROMIUM=/opt/pw-browsers/chromium node tests/e2e/native-blocks.mjs
 */
import { readFileSync } from 'node:fs';
import { chromium } from 'playwright';

const BASE = process.env.WP_BASE_URL || 'http://localhost:8881';
const items = JSON.parse( readFileSync( process.env.NATIVE_JSON, 'utf8' ) );
const browser = await chromium.launch( { executablePath: process.env.PW_CHROMIUM || undefined } );
const page = await ( await browser.newContext() ).newPage();
await page.goto( `${ BASE }/wp-login.php` );
await page.fill( '#user_login', process.env.WP_USER || 'admin' );
await page.fill( '#user_pass', process.env.WP_PASS || 'admin-local-pw' );
await Promise.all( [ page.waitForNavigation(), page.click( '#wp-submit' ) ] );
await page.goto( `${ BASE }/wp-admin/post-new.php?post_type=page` );
await page.waitForFunction( () => window.wp?.blocks?.getBlockTypes?.().length > 50, null, { timeout: 60000 } );
const result = await page.evaluate( ( list ) => {
	const invalid = [];
	const walk = ( blocks, name ) => blocks.forEach( ( b ) => {
		if ( ! b.isValid ) {
			invalid.push( `${ name }: ${ b.name } ${ ( b.validationIssues || [] ).map( ( i ) => i.args?.slice( 1 ).join( ' | ' ) ).join( ' ; ' ).slice( 0, 300 ) }` );
		}
		walk( b.innerBlocks || [], name );
	} );
	Object.entries( list ).forEach( ( [ name, markup ] ) => walk( window.wp.blocks.parse( markup ), name ) );
	return invalid;
}, items );
await browser.close();
console.log( `checked ${ Object.keys( items ).length }: ${ Object.keys( items ).join( ', ' ) }` );
if ( result.length ) {
	console.log( 'INVALID:\n' + result.join( '\n' ) );
	process.exit( 1 );
}
console.log( 'all valid' );
