/**
 * Staging-only Gutenberg customer-edit / save / reopen / responsive smoke test.
 * Needs a disposable WordPress installation and built TFV Studio plugin.
 *
 * WP_BASE_URL=http://localhost:8881 WP_USER=admin WP_PASS=... node tests/e2e/depth-scene.mjs
 * Draft test page is deleted in finally; never run this against production.
 */
import { chromium } from 'playwright';

const BASE = process.env.WP_BASE_URL || 'http://localhost:8881';
const USER = process.env.WP_USER || 'admin';
const PASS = process.env.WP_PASS || '';
const checks = [];
const check = ( ok, message ) => {
	console.log( `${ ok ? 'ok' : 'FAIL' } ${ message }` );
	if ( ! ok ) {
		checks.push( message );
	}
};
if ( ! process.env.WP_PASS || ! process.env.WP_BASE_URL ) {
	throw new Error( 'This staging-only test requires explicit WP_BASE_URL and WP_PASS.' );
}
const host = new URL( BASE ).hostname.toLowerCase();
if ( host !== 'localhost' && host !== '127.0.0.1' && ! host.endsWith( '.test' ) && ! host.endsWith( '.localhost' ) ) {
	throw new Error( 'Only explicit local/disposable staging hosts are permitted.' );
}

const browser = await chromium.launch( {
	executablePath: process.env.PW_CHROMIUM || undefined,
} );
const context = await browser.newContext( { viewport: { width: 1440, height: 900 } } );
const page = await context.newPage();
let postId = 0;
const editorReady = async () => {
	await page.waitForFunction(
		() => window.wp?.data?.select( 'core/editor' )?.getCurrentPostId?.(),
		null,
		{ timeout: 60000 }
	);
};
const api = ( route, options = {} ) =>
	page.evaluate(
		( [ path, args ] ) => window.wp.apiFetch( { path, ...args } ),
		[ route, options ]
	);
try {
	await page.goto( BASE + '/wp-login.php' );
	await page.fill( '#user_login', USER );
	await page.fill( '#user_pass', PASS );
	await page.click( '#wp-submit' );
	await page.waitForURL( /wp-admin/, { timeout: 30000 } );

	await page.goto( BASE + '/wp-admin/post-new.php?post_type=page' );
	await editorReady();
	check(
		await page.evaluate( () => !!window.wp.blocks.getBlockType( 'tfv/depth-scene' ) ),
		'Depth Scene is registered in Gutenberg'
	);
	const draft = await api( '/wp/v2/pages', {
		method: 'POST',
		data: {
			title: 'TFV Depth Scene staging check',
			status: 'draft',
			content: '<!-- wp:tfv/depth-scene {"headline":"Original title","tilt":20,"motion_enabled":false} /-->',
		},
	} );
	postId = draft.id;
	await page.goto( BASE + '/wp-admin/post.php?post=' + postId + '&action=edit' );
	await editorReady();
	const block = await page.evaluate( () =>
		window.wp.data.select( 'core/block-editor' ).getBlocks().find( ( b ) => b.name === 'tfv/depth-scene' )
	);
	check( !!block?.isValid, 'Saved Depth Scene loads as valid block' );
	if ( ! block ) {
		throw new Error( 'Depth Scene block missing after draft load' );
	}
	await page.evaluate( ( id ) =>
		window.wp.data.dispatch( 'core/block-editor' ).selectBlock( id ),
		block.clientId
	);
	const controls = await page.evaluate( () => {
		const s = window.wp.blocks.getBlockType( 'tfv/depth-scene' );
		return Object.keys( s.attributes );
	} );
	check(
		[ 'headline', 'poster', 'poster_alt', 'tilt', 'motion_enabled' ].every( ( x ) => controls.includes( x ) ),
		'Every contract field has a Gutenberg attribute'
	);

	// Human-style editing through the Inspector sidebar.
	const contentPanel = page.locator( '.components-panel__body-toggle', { hasText: 'Scene content' } ).first();
	await contentPanel.waitFor( { timeout: 15000 } );
	if ( ( await contentPanel.getAttribute( 'aria-expanded' ) ) !== 'true' ) {
		await contentPanel.click();
	}
	const headlineControl = page.getByRole( 'textbox', { name: 'Headline' } ).first();
	await headlineControl.waitFor( { timeout: 15000 } );
	await headlineControl.fill( 'Edited in Gutenberg' );
	await page.evaluate( () => window.wp.data.dispatch( 'core/editor' ).savePost() );
	await page.waitForFunction( () => {
		const e = window.wp.data.select( 'core/editor' );
		return ! e.isSavingPost() && ! e.isEditedPostDirty();
	}, null, { timeout: 30000 } );
	await page.reload();
	await editorReady();
	const saved = await page.evaluate( () =>
		window.wp.data.select( 'core/block-editor' ).getBlocks().find( ( b ) => b.name === 'tfv/depth-scene' )
	);
	check( saved?.isValid && saved.attributes.headline === 'Edited in Gutenberg', 'Edited headline persists after save and reload' );

	// Frontend preview in a logged-in session.
	const preview = BASE + '/?page_id=' + postId + '&preview=true';
	await page.goto( preview );
	const front = page.locator( '.tfv-depth-scene' );
	await front.waitFor( { timeout: 15000 } );
	check( await front.locator( '.tfv-depth-scene__headline' ).innerText() === 'Edited in Gutenberg', 'Frontend renders Gutenberg-edited heading' );
	await page.setViewportSize( { width: 390, height: 844 } );
	const mobile = await front.evaluate( ( root ) => {
		const surface = root.querySelector( '.tfv-depth-scene__surface' );
		return { blockWidth: root.getBoundingClientRect().width, windowWidth: window.innerWidth, height: surface.getBoundingClientRect().height };
	} );
	check( mobile.blockWidth <= mobile.windowWidth + 1 && mobile.height > 0, 'Mobile layout fits viewport and remains visible' );
	await page.emulateMedia( { reducedMotion: 'reduce' } );
	const reduced = await front.locator( '.tfv-depth-scene__surface' ).evaluate( ( x ) => getComputedStyle( x ).transitionDuration );
	check( reduced.split( ',' ).every( ( value ) => parseFloat( value ) === 0 ), 'Reduced-motion visitors receive no 2.5D transition' );
} finally {
	try {
		if ( postId ) {
			await page.goto( BASE + '/wp-admin/post.php?post=' + postId + '&action=edit' );
			await editorReady();
			await api( '/wp/v2/pages/' + postId + '?force=true', { method: 'DELETE' } );
		}
	} finally {
		await browser.close();
	}
}
if ( checks.length ) {
	throw new Error( checks.length + ' Depth Scene staging checks failed: ' + checks.join( '; ' ) );
}
console.log( 'Depth Scene staged editability smoke checks passed.' );
