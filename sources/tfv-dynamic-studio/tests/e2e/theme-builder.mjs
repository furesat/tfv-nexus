/**
 * Block validation of the Theme Builder designs and page templates in the real
 * block editor (local dev site only):
 *   PW_CHROMIUM=/opt/pw-browsers/chromium node tests/e2e/theme-builder.mjs
 */
import { chromium } from 'playwright';

const BASE = process.env.WP_BASE_URL || 'http://localhost:8881';
const browser = await chromium.launch( { executablePath: process.env.PW_CHROMIUM || undefined } );
const page = await ( await browser.newContext() ).newPage();
await page.goto( `${ BASE }/wp-login.php` );
await page.fill( '#user_login', process.env.WP_USER || 'admin' );
await page.fill( '#user_pass', process.env.WP_PASS || 'admin-local-pw' );
await Promise.all( [ page.waitForNavigation(), page.click( '#wp-submit' ) ] );
await page.goto( `${ BASE }/wp-admin/post-new.php?post_type=page` );
await page.waitForFunction( () => window.wp?.blocks?.getBlockTypes?.().length > 50, null, { timeout: 60000 } );

const result = await page.evaluate( async () => {
	const patterns = await window.wp.apiFetch( { path: '/wp/v2/block-patterns/patterns' } );
	const templates = await window.wp.apiFetch( { path: '/wp/v2/templates?per_page=100' } );
	const items = patterns
		.filter( ( p ) => /^tfv\/(header|footer|atelier|riviera)-/.test( p.name ) )
		.map( ( p ) => [ p.name, p.content ] )
		.concat( templates.filter( ( t ) => t.slug.startsWith( 'tfv-' ) ).map( ( t ) => [ 'template ' + t.slug, t.content.raw ] ) );
	const invalid = [];
	const walk = ( blocks, name ) => blocks.forEach( ( b ) => {
		if ( ! b.isValid ) {
			invalid.push( `${ name }: ${ b.name }` );
		}
		walk( b.innerBlocks || [], name );
	} );
	items.forEach( ( [ name, content ] ) => walk( window.wp.blocks.parse( content ), name ) );
	return { checked: items.map( ( i ) => i[ 0 ] ), invalid };
} );
await browser.close();
console.log( `checked ${ result.checked.length }: ${ result.checked.join( ', ' ) }` );
if ( result.invalid.length ) {
	console.log( 'INVALID:\n' + result.invalid.join( '\n' ) );
	process.exit( 1 );
}
console.log( 'all valid' );
