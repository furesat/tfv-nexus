/**
 * End-to-end acceptance tests (Playwright, real block editor + frontend).
 *
 *   WP_BASE_URL=http://localhost:8881 WP_USER=admin WP_PASS=... node tests/e2e/run.mjs
 *
 * Covers the 20 visual-editability acceptance checks from the project brief,
 * validates every design-library pattern in the editor and exercises the
 * interactive frontend (lightbox, slider, timeline, inquiry form).
 * Requires a disposable development site with the plugin active, the demo
 * installed and outgoing mail short-circuited. Set PW_CHROMIUM to a Chromium
 * binary if Playwright's own browser is not installed.
 */
import { chromium } from 'playwright';
import { mkdirSync } from 'node:fs';
import { dirname, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';

const BASE = process.env.WP_BASE_URL || 'http://localhost:8881';
const USER = process.env.WP_USER || 'admin';
const PASS = process.env.WP_PASS || 'admin-local-pw';
const HERE = dirname( fileURLToPath( import.meta.url ) );
const SHOTS = resolve( HERE, 'artifacts' );
const ART = resolve( HERE, '../../assets/demo' );
mkdirSync( SHOTS, { recursive: true } );

const results = [];
let failed = 0;
function check( id, name, ok, detail = '' ) {
	results.push( { id, name, ok, detail } );
	if ( ! ok ) {
		failed++;
	}
	console.log( `${ ok ? '✓' : '✗' } ${ id } ${ name }${ detail && ! ok ? ' — ' + detail : '' }` );
}

const browser = await chromium.launch( { executablePath: process.env.PW_CHROMIUM || undefined } );
const context = await browser.newContext( { viewport: { width: 1600, height: 1000 } } );
const page = await context.newPage();
const consoleErrors = [];
page.on( 'pageerror', ( e ) => consoleErrors.push( e.message ) );
page.on( 'console', ( m ) => {
	if ( m.type() === 'error' && ! /Failed to load resource|ERR_TUNNEL|favicon/.test( m.text() ) ) {
		consoleErrors.push( m.text() );
	}
} );

// ---------------------------------------------------------------- helpers
async function login() {
	await page.goto( `${ BASE }/wp-login.php` );
	await page.fill( '#user_login', USER );
	await page.fill( '#user_pass', PASS );
	await page.click( '#wp-submit' );
	await page.waitForURL( /wp-admin/ );
}

async function editorReady() {
	await page.waitForFunction( () => window.wp?.data?.select( 'core/editor' )?.getCurrentPostId?.(), null, { timeout: 60000 } );
	await page.evaluate( () => {
		const prefs = window.wp.data.dispatch( 'core/preferences' );
		prefs.set( 'core/edit-post', 'welcomeGuide', false );
		prefs.set( 'core', 'enableChoosePatternModal', false );
	} );
	// Close the starter-pattern modal if it is already open.
	const modal = page.locator( '.components-modal__screen-overlay button[aria-label="Close"]' );
	if ( await modal.count() ) {
		await modal.first().click().catch( () => {} );
	}
	await page.waitForSelector( 'iframe[name="editor-canvas"]' );
}

const canvas = () => page.frameLocator( 'iframe[name="editor-canvas"]' );

const blocks = () =>
	page.evaluate( () => {
		const flat = ( list ) => list.flatMap( ( b ) => [ b, ...flat( b.innerBlocks ) ] );
		return flat( window.wp.data.select( 'core/block-editor' ).getBlocks() ).map( ( b ) => ( {
			clientId: b.clientId,
			name: b.name,
			isValid: b.isValid,
			attributes: b.attributes,
			inner: b.innerBlocks.map( ( i ) => i.clientId ),
		} ) );
	} );

const firstBlock = async ( name ) => ( await blocks() ).find( ( b ) => b.name === name );

async function insertBlock( name, attributes = {}, inner = [] ) {
	return page.evaluate(
		( [ n, a, i ] ) => {
			const { createBlock } = window.wp.blocks;
			const block = createBlock( n, a, i.map( ( c ) => createBlock( c.name, c.attributes || {} ) ) );
			window.wp.data.dispatch( 'core/block-editor' ).insertBlocks( block );
			return block.clientId;
		},
		[ name, attributes, inner ]
	);
}

async function select( clientId ) {
	await page.evaluate( ( id ) => window.wp.data.dispatch( 'core/block-editor' ).selectBlock( id ), clientId );
	await page.evaluate( () => window.wp.data.dispatch( 'core/edit-post' ).openGeneralSidebar( 'edit-post/block' ) );
	await page.waitForTimeout( 250 );
}

// The floating block toolbar hides while typing; a mouse move brings it back.
async function wakeToolbar() {
	await page.mouse.move( 400, 500 );
	await page.mouse.move( 420, 520 );
	await page.waitForTimeout( 200 );
}

async function openPanel( title ) {
	const toggle = page.locator( '.components-panel__body-toggle', { hasText: title } ).first();
	await toggle.waitFor( { timeout: 10000 } );
	if ( ( await toggle.getAttribute( 'aria-expanded' ) ) !== 'true' ) {
		await toggle.click();
	}
}

async function save() {
	await page.evaluate( () => window.wp.data.dispatch( 'core/editor' ).savePost() );
	await page.waitForFunction( () => {
		const s = window.wp.data.select( 'core/editor' );
		return ! s.isSavingPost() && ! s.isEditedPostDirty();
	}, null, { timeout: 30000 } );
}

async function rest( path, options = {} ) {
	return page.evaluate( ( [ p, o ] ) => window.wp.apiFetch( { path: p, ...o } ), [ path, options ] );
}

// ---------------------------------------------------------------- run
try {
	await login();

	/* ---- Design library: every pattern must be valid in the editor ---- */
	await page.goto( `${ BASE }/wp-admin/post-new.php?post_type=page` );
	await editorReady();
	const patternReport = await page.evaluate( async () => {
		const patterns = await window.wp.apiFetch( { path: '/wp/v2/block-patterns/patterns' } );
		const flat = ( list ) => list.flatMap( ( b ) => [ b, ...flat( b.innerBlocks ) ] );
		return patterns
			.filter( ( p ) => p.name.startsWith( 'tfv/' ) )
			.map( ( p ) => {
				const parsed = flat( window.wp.blocks.parse( p.content ) );
				return { name: p.name, blocks: parsed.length, invalid: parsed.filter( ( b ) => ! b.isValid ).map( ( b ) => b.name ) };
			} );
	} );
	const badPatterns = patternReport.filter( ( p ) => p.invalid.length || ! p.blocks );
	check( 'P', `all ${ patternReport.length } design-library patterns parse as valid blocks in the editor`, patternReport.length >= 20 && ! badPatterns.length, JSON.stringify( badPatterns ) );

	/* ---- 13. Insert a reusable design section through the inserter UI ---- */
	await page.getByRole( 'button', { name: /block inserter/i } ).first().click();
	await page.getByRole( 'tab', { name: 'Patterns' } ).click();
	const search = page.getByPlaceholder( 'Search' ).first();
	await search.fill( 'Hero – Cinematic' );
	const option = page.getByRole( 'option', { name: /Hero – Cinematic/ } ).first();
	await option.waitFor( { timeout: 20000 } );
	await option.click();
	await page.waitForFunction( () => window.wp.data.select( 'core/block-editor' ).getBlocks().some( ( b ) => b.name === 'tfv/hero' ) );
	check( 13, 'insert a reusable design section from the pattern inserter', true );
	await page.getByRole( 'button', { name: /block inserter/i } ).first().click().catch( () => {} );
	await page.evaluate( () => window.wp.data.dispatch( 'core/editor' ).editPost( { title: 'E2E Acceptance' } ) );

	let hero = await firstBlock( 'tfv/hero' );
	await select( hero.clientId );

	/* ---- 2. Edit the hero heading inline ---- */
	const heading = canvas().locator( '.tfv-hero__heading' );
	await heading.click();
	await page.keyboard.press( 'ControlOrMeta+a' );
	await page.keyboard.type( 'Neue Überschrift E2E' );
	hero = await firstBlock( 'tfv/hero' );
	check( 2, 'edit the hero heading directly on the canvas', hero.attributes.heading === 'Neue Überschrift E2E', hero.attributes.heading );

	/* ---- 1. Replace the hero image (upload through the block toolbar) ---- */
	const oldImage = hero.attributes.imageUrl;
	await select( hero.clientId );
	// The image preview in the sidebar opens the WordPress Media Library, like for any core block.
	await page.locator( '.tfv-image-control__preview' ).first().click();
	await page.locator( '.media-modal input[type="file"]' ).first().setInputFiles( resolve( ART, 'inselbucht.jpg' ) );
	const selectButton = page.locator( '.media-modal .media-button-select' );
	await page.waitForFunction( () => {
		const button = document.querySelector( '.media-modal .media-button-select' );
		return button && ! button.disabled && document.querySelector( '.media-modal .attachment.selected:not(.uploading)' );
	}, null, { timeout: 60000 } );
	await selectButton.click();
	await page.waitForFunction(
		( old ) => {
			const b = window.wp.data.select( 'core/block-editor' ).getBlocks().find( ( x ) => x.name === 'tfv/hero' );
			return b && b.attributes.imageId > 0 && b.attributes.imageUrl !== old && ! b.attributes.imageUrl.startsWith( 'blob:' );
		},
		oldImage,
		{ timeout: 60000 }
	);
	hero = await firstBlock( 'tfv/hero' );
	check( 1, 'replace the hero image through the Media Library (upload + select)', hero.attributes.imageId > 0 && /inselbucht/.test( hero.attributes.imageUrl ), hero.attributes.imageUrl );

	/* ---- 3 + 4. Change button text and destination ---- */
	await select( hero.clientId );
	await openPanel( 'Buttons' );
	await page.getByLabel( 'Button text' ).first().fill( 'Jetzt buchen' );
	await page.getByLabel( 'Button link' ).first().fill( 'https://example.com/buchen' );
	hero = await firstBlock( 'tfv/hero' );
	check( 3, 'change button text', hero.attributes.buttons[ 0 ].text === 'Jetzt buchen' );
	check( 4, 'change button destination', hero.attributes.buttons[ 0 ].url === 'https://example.com/buchen' );

	/* ---- 5. Change background colors ---- */
	await openPanel( 'Overlay' );
	await page.getByRole( 'option', { name: /Navy/ } ).or( page.getByRole( 'button', { name: /Navy/ } ) ).first().click();
	hero = await firstBlock( 'tfv/hero' );
	const overlayOk = hero.attributes.overlayColor === '#0c2233';
	const cardsId = await insertBlock( 'tfv/cards', { align: 'wide' }, [
		{ name: 'tfv/card', attributes: { title: 'Karte A' } },
		{ name: 'tfv/card', attributes: { title: 'Karte B' } },
		{ name: 'tfv/card', attributes: { title: 'Karte C' } },
	] );
	await page.evaluate( ( id ) => window.wp.data.dispatch( 'core/block-editor' ).updateBlockAttributes( id, { backgroundColor: 'tfv-surface-alt' } ), cardsId );
	const bgClass = await canvas().locator( `#block-${ cardsId }` ).getAttribute( 'class' );
	check( 5, 'change background colors (hero overlay, section background from the design palette)', overlayOk && /has-tfv-surface-alt-background-color/.test( bgClass || '' ), `${ hero.attributes.overlayColor } ${ bgClass }` );

	/* ---- 6 + 7. Enable, time and disable animations ---- */
	await select( cardsId );
	await openPanel( 'Animation' );
	await page.getByLabel( 'Entrance effect' ).selectOption( 'slide-up' );
	let cards = await firstBlock( 'tfv/cards' );
	const enabled = cards.attributes.tfvAnimation?.entrance === 'slide-up';
	const duration = page.locator( '.tfv-animation-panel' ).getByRole( 'spinbutton', { name: 'Duration (ms)' } );
	await duration.fill( '1200' );
	await duration.blur();
	const delay = page.locator( '.tfv-animation-panel' ).getByRole( 'spinbutton', { name: 'Delay (ms)' } );
	await delay.fill( '150' );
	await delay.blur();
	cards = await firstBlock( 'tfv/cards' );
	check( 7, 'modify animation timing (duration and delay)', cards.attributes.tfvAnimation?.duration === 1200 && cards.attributes.tfvAnimation?.delay === 150, JSON.stringify( cards.attributes.tfvAnimation ) );
	await page.getByRole( 'button', { name: 'Play preview' } ).click();
	await page.getByRole( 'button', { name: 'Remove animation' } ).click();
	cards = await firstBlock( 'tfv/cards' );
	const disabled = cards.attributes.tfvAnimation === undefined;
	await page.getByLabel( 'Entrance effect' ).selectOption( 'fade' );
	cards = await firstBlock( 'tfv/cards' );
	check( 6, 'enable and disable animations from the block sidebar', enabled && disabled && cards.attributes.tfvAnimation?.entrance === 'fade' );

	/* ---- 8. Add content cards ---- */
	await select( cardsId );
	await canvas().locator( `#block-${ cardsId } .block-list-appender button` ).first().click();
	await page.waitForFunction( ( id ) => window.wp.data.select( 'core/block-editor' ).getBlock( id ).innerBlocks.length === 4, cardsId );
	cards = await firstBlock( 'tfv/cards' );
	const newCard = cards.inner[ 3 ];
	await canvas().locator( `#block-${ newCard } .tfv-card__title` ).click();
	await page.keyboard.type( 'Karte D' );
	const titles = async () => page.evaluate( ( id ) => window.wp.data.select( 'core/block-editor' ).getBlock( id ).innerBlocks.map( ( b ) => b.attributes.title ), cardsId );
	check( 8, 'add a content card with the + button and type its title', JSON.stringify( await titles() ) === JSON.stringify( [ 'Karte A', 'Karte B', 'Karte C', 'Karte D' ] ), JSON.stringify( await titles() ) );

	/* ---- 10. Reorder cards with the toolbar movers ---- */
	await select( newCard );
	await wakeToolbar();
	await page.getByRole( 'button', { name: /Move left/ } ).first().click();
	await page.getByRole( 'button', { name: /Move left/ } ).first().click();
	check( 10, 'reorder cards with the block toolbar', JSON.stringify( await titles() ) === JSON.stringify( [ 'Karte A', 'Karte D', 'Karte B', 'Karte C' ] ), JSON.stringify( await titles() ) );

	/* ---- 9. Remove a content card ---- */
	cards = await firstBlock( 'tfv/cards' );
	await select( cards.inner[ 3 ] );
	await wakeToolbar();
	await page.getByRole( 'toolbar', { name: 'Block tools' } ).getByRole( 'button', { name: 'Options' } ).click();
	await page.getByRole( 'menuitem', { name: /Delete/ } ).click();
	check( 9, 'remove a content card from the block menu', JSON.stringify( await titles() ) === JSON.stringify( [ 'Karte A', 'Karte D', 'Karte B' ] ), JSON.stringify( await titles() ) );

	/* ---- 11. Upload new gallery images ---- */
	const galleryId = await insertBlock( 'tfv/gallery', { align: 'wide' } );
	await canvas().locator( `#block-${ galleryId } input[type="file"]` ).first().setInputFiles( [ resolve( ART, 'weinberge.jpg' ), resolve( ART, 'bergpass.jpg' ) ] );
	await page.waitForFunction(
		( id ) => {
			const images = window.wp.data.select( 'core/block-editor' ).getBlock( id ).attributes.images;
			return images.length === 2 && images.every( ( i ) => i.id > 0 && ! i.url.startsWith( 'blob:' ) );
		},
		galleryId,
		{ timeout: 90000 }
	);
	await select( galleryId );
	await openPanel( 'Images' );
	await page.locator( '.components-form-file-upload input[type="file"]' ).first().setInputFiles( resolve( ART, 'wasserfaelle.jpg' ) );
	await page.waitForFunction( ( id ) => window.wp.data.select( 'core/block-editor' ).getBlock( id ).attributes.images.length === 3, galleryId, { timeout: 90000 } );
	check( 11, 'upload new gallery images (placeholder and “Upload more images”)', true );

	/* ---- 12. Modify responsive settings ---- */
	await openPanel( 'Layout' );
	const mobileCols = page.getByRole( 'spinbutton', { name: 'Columns (mobile)' } );
	await mobileCols.fill( '2' );
	await mobileCols.blur();
	const tabletCols = page.getByRole( 'spinbutton', { name: 'Columns (tablet)' } );
	await tabletCols.fill( '3' );
	await tabletCols.blur();
	let gallery = await firstBlock( 'tfv/gallery' );
	check( 12, 'modify responsive settings (columns on tablet and mobile)', gallery.attributes.columnsMobile === 2 && gallery.attributes.columnsTablet === 3 );

	/* ---- Per-section design fine-tuning (Styles tab) ---- */
	await select( cardsId );
	await page.getByRole( 'tab', { name: 'Styles' } ).click();
	await openPanel( 'Design fine-tuning' );
	const scale = page.locator( '.tfv-style-panel' ).getByRole( 'spinbutton', { name: 'Heading size (%)' } );
	await scale.fill( '120' );
	await scale.blur();
	const radius = page.locator( '.tfv-style-panel' ).getByRole( 'spinbutton', { name: 'Corner radius (px)' } );
	await radius.fill( '24' );
	await radius.blur();
	cards = await firstBlock( 'tfv/cards' );
	const canvasVars = await canvas().locator( `#block-${ cardsId }` ).evaluate( ( el ) => [ el.style.getPropertyValue( '--tfv-title-scale' ), el.style.getPropertyValue( '--tfv-radius' ) ] );
	check( 'D', 'fine-tune one section visually (heading size, corner radius) with live canvas preview', cards.attributes.tfvStyle?.titleScale === 120 && cards.attributes.tfvStyle?.radius === 24 && canvasVars[ 0 ] === '1.2' && canvasVars[ 1 ] === '24px', JSON.stringify( [ cards.attributes.tfvStyle, canvasVars ] ) );
	await page.getByRole( 'tab', { name: 'Settings' } ).click().catch( () => {} );

	/* ---- Connected listing for the dynamic content checks ---- */
	const listingId = await insertBlock( 'tfv/cards', { align: 'wide', source: 'collection', collection: 'tfv_tour', count: 24, orderBy: 'date', order: 'desc' } );
	await canvas().locator( `#block-${ listingId } .tfv-card` ).first().waitFor( { timeout: 30000 } );

	/* ---- 16. Save the page ---- */
	await page.evaluate( () => window.wp.data.dispatch( 'core/editor' ).editPost( { status: 'publish' } ) );
	await save();
	const postId = await page.evaluate( () => window.wp.data.select( 'core/editor' ).getCurrentPostId() );
	const link = await page.evaluate( () => window.wp.data.select( 'core/editor' ).getPermalink() );
	check( 16, 'save the page', !! postId );
	await page.screenshot( { path: resolve( SHOTS, 'editor-acceptance.png' ) } );

	/* ---- 17–19. Reopen the editor: everything persists, nothing is invalid ---- */
	await page.goto( `${ BASE }/wp-admin/post.php?post=${ postId }&action=edit` );
	await editorReady();
	await page.waitForFunction( () => window.wp.data.select( 'core/block-editor' ).getBlocks().length >= 4 );
	check( 17, 'reopen the editor', true );
	const all = await blocks();
	hero = all.find( ( b ) => b.name === 'tfv/hero' );
	cards = all.find( ( b ) => b.name === 'tfv/cards' );
	gallery = all.find( ( b ) => b.name === 'tfv/gallery' );
	const persisted =
		hero.attributes.heading === 'Neue Überschrift E2E' &&
		/inselbucht/.test( hero.attributes.imageUrl ) &&
		hero.attributes.buttons[ 0 ].text === 'Jetzt buchen' &&
		hero.attributes.buttons[ 0 ].url === 'https://example.com/buchen' &&
		hero.attributes.overlayColor === '#0c2233' &&
		cards.attributes.tfvAnimation?.entrance === 'fade' &&
		cards.attributes.backgroundColor === 'tfv-surface-alt' &&
		cards.inner.length === 3 &&
		gallery.attributes.images.length === 3 &&
		gallery.attributes.columnsMobile === 2;
	check( 18, 'all changes persist after reload', persisted, JSON.stringify( { h: hero.attributes.heading, c: cards.inner.length, g: gallery.attributes.images.length } ) );
	await page.waitForTimeout( 3000 );
	const invalid = all.filter( ( b ) => ! b.isValid ).map( ( b ) => b.name );
	const warnings = await canvas().locator( '.block-editor-warning' ).count();
	check( 19, 'no block validation errors or crashed blocks', invalid.length === 0 && warnings === 0, `${ JSON.stringify( invalid ) } warnings=${ warnings }` );

	/* ---- 14. Create new dynamic content through the editor UI ---- */
	await page.goto( `${ BASE }/wp-admin/post-new.php?post_type=tfv_tour` );
	await editorReady();
	const tourTitle = `E2E Tour ${ Date.now() }`;
	await canvas().locator( '.editor-post-title__input, h1[aria-label="Add title"]' ).first().click();
	await page.keyboard.type( tourTitle );
	await page.evaluate( () => window.wp.data.dispatch( 'core/edit-post' ).openGeneralSidebar( 'edit-post/document' ) );
	await openPanel( 'Details' );
	const panel = page.locator( '.tfv-collection-fields' );
	await panel.getByLabel( 'Price', { exact: true } ).fill( '1234' );
	await panel.getByLabel( 'Price prefix' ).fill( 'ab' );
	await panel.getByLabel( 'Duration' ).fill( '4 Tage' );
	await page.evaluate( () => window.wp.data.dispatch( 'core/editor' ).editPost( { status: 'publish', excerpt: 'Automatisch angelegte Testtour.' } ) );
	await save();
	const tourId = await page.evaluate( () => window.wp.data.select( 'core/editor' ).getCurrentPostId() );
	const tourMeta = await rest( `/wp/v2/tfv-tour/${ tourId }?context=edit` );
	check( 14, 'create a new collection entry (tour) with price and facts in the editor', tourMeta.meta.tfv_price === '1234' && tourMeta.meta.tfv_duration === '4 Tage', JSON.stringify( tourMeta.meta ) );

	/* ---- 15. Dynamic content updates automatically ---- */
	const front = await context.newPage();
	const frontErrors = [];
	front.on( 'pageerror', ( e ) => frontErrors.push( e.message ) );
	front.on( 'console', ( m ) => {
		if ( m.type() === 'error' && ! /Failed to load resource|ERR_TUNNEL|favicon/.test( m.text() ) ) {
			frontErrors.push( m.text() );
		}
	} );
	await front.goto( link, { waitUntil: 'networkidle' } );
	const cardText = async () => ( await front.locator( '.tfv-card', { hasText: tourTitle } ).first().innerText().catch( () => '' ) ).replace( /\s+/g, ' ' );
	const appeared = /1[.,]234/.test( await cardText() ) && /4 Tage/.test( await cardText() );
	await rest( `/wp/v2/tfv-tour/${ tourId }`, { method: 'POST', data: { meta: { tfv_price: '1500' } } } );
	await front.reload( { waitUntil: 'networkidle' } );
	const updated = /1[.,]500/.test( await cardText() );
	check( 15, 'a new tour appears in the connected listing and a price change shows up automatically', appeared && updated, await cardText() );

	/* ---- 20. Frontend matches the intended design ---- */
	const design = await front.evaluate( () => {
		const hero = document.querySelector( '.tfv-hero' );
		const h = document.querySelector( '.tfv-hero__heading' );
		const img = document.querySelector( '.tfv-hero__media img' );
		const track = document.querySelector( '.tfv-cards--grid .tfv-cards__track' );
		const gallery = document.querySelector( '.tfv-gallery--grid .tfv-gallery__list' );
		return {
			heroHeight: hero.getBoundingClientRect().height,
			viewport: window.innerHeight,
			headingText: h.textContent,
			headingSize: parseFloat( getComputedStyle( h ).fontSize ),
			headingFont: getComputedStyle( h ).fontFamily,
			imageCovers: img && getComputedStyle( img ).objectFit === 'cover' && img.naturalWidth > 0,
			buttonHref: document.querySelector( '.tfv-hero .tfv-button' ).getAttribute( 'href' ),
			cardColumns: getComputedStyle( track ).gridTemplateColumns.split( ' ' ).length,
			galleryColumns: getComputedStyle( gallery ).gridTemplateColumns.split( ' ' ).length,
			overflow: document.documentElement.scrollWidth > window.innerWidth + 1,
			sectionBg: getComputedStyle( document.querySelector( '.tfv-cards' ) ).backgroundColor,
		};
	} );
	const designOk =
		design.heroHeight >= design.viewport * 0.95 &&
		design.headingText === 'Neue Überschrift E2E' &&
		design.headingSize >= 64 &&
		design.imageCovers &&
		design.buttonHref === 'https://example.com/buchen' &&
		design.cardColumns === 3 &&
		design.galleryColumns === 3 &&
		! design.overflow &&
		design.sectionBg !== 'rgba(0, 0, 0, 0)';
	await front.screenshot( { path: resolve( SHOTS, 'frontend-acceptance.png' ), fullPage: true } );
	await front.setViewportSize( { width: 390, height: 844 } );
	await front.reload( { waitUntil: 'networkidle' } );
	const mobile = await front.evaluate( () => ( {
		galleryColumns: getComputedStyle( document.querySelector( '.tfv-gallery--grid .tfv-gallery__list' ) ).gridTemplateColumns.split( ' ' ).length,
		cardColumns: getComputedStyle( document.querySelector( '.tfv-cards--grid .tfv-cards__track' ) ).gridTemplateColumns.split( ' ' ).length,
		overflow: document.documentElement.scrollWidth > window.innerWidth + 1,
	} ) );
	await front.screenshot( { path: resolve( SHOTS, 'frontend-acceptance-mobile.png' ), fullPage: true } );
	check( 20, 'frontend matches the intended design on desktop and mobile', designOk && mobile.galleryColumns === 2 && mobile.cardColumns === 1 && ! mobile.overflow, JSON.stringify( { design, mobile } ) );
	check( 'F1', 'no JavaScript errors on the edited page', frontErrors.length === 0, JSON.stringify( frontErrors ) );

	/* ---- Interactive frontend on the demo page ---- */
	await front.setViewportSize( { width: 1440, height: 900 } );
	const demo = await rest( '/wp/v2/pages?slug=croatia-classic-tours&_fields=id,link' );
	if ( demo.length ) {
		await front.goto( demo[ 0 ].link, { waitUntil: 'networkidle' } );

		// Lightbox: open with keyboard, navigate with arrows, close with Escape, focus returns.
		const firstImage = front.locator( '.tfv-gallery__frame' ).first();
		await firstImage.scrollIntoViewIfNeeded();
		await firstImage.focus();
		await front.keyboard.press( 'Enter' );
		const dialog = front.locator( '.tfv-lightbox' );
		await front.waitForFunction( () => document.querySelector( '.tfv-lightbox' ).open );
		const src1 = await dialog.locator( 'img' ).getAttribute( 'src' );
		const counter1 = await dialog.locator( '.tfv-lightbox__counter' ).innerText();
		await front.keyboard.press( 'ArrowRight' );
		await front.waitForFunction( ( s ) => document.querySelector( '.tfv-lightbox img' ).getAttribute( 'src' ) !== s, src1 );
		const counter2 = await dialog.locator( '.tfv-lightbox__counter' ).innerText();
		const caption = await dialog.locator( 'figcaption' ).innerText();
		await front.keyboard.press( 'Escape' );
		await front.waitForFunction( () => ! document.querySelector( '.tfv-lightbox' ).open );
		const focusBack = await front.evaluate( () => document.activeElement.classList.contains( 'tfv-gallery__frame' ) );
		check( 'F2', 'lightbox: keyboard open, arrow navigation, caption, Escape, focus returns', /^1 \/ \d+/.test( counter1 ) && /^2 \/ \d+/.test( counter2 ) && caption.length > 3 && focusBack, `${ counter1 } ${ counter2 } "${ caption }" focus=${ focusBack }` );

		// Timeline: exclusive native accordion.
		const summaries = front.locator( '.tfv-timeline__summary' );
		await summaries.nth( 1 ).scrollIntoViewIfNeeded();
		await summaries.nth( 1 ).click();
		const openState = await front.evaluate( () => Array.from( document.querySelectorAll( '.tfv-timeline__details' ) ).map( ( d ) => d.open ) );
		check( 'F3', 'timeline steps expand and collapse (one open at a time)', openState[ 1 ] === true && openState[ 0 ] === false, JSON.stringify( openState ) );

		// Scroll-triggered animations reveal content.
		const hidden = await front.evaluate( async () => {
			window.scrollTo( 0, document.documentElement.scrollHeight );
			await new Promise( ( r ) => setTimeout( r, 400 ) );
			for ( let y = 0; y < document.documentElement.scrollHeight; y += 400 ) {
				window.scrollTo( 0, y );
				await new Promise( ( r ) => setTimeout( r, 80 ) );
			}
			await new Promise( ( r ) => setTimeout( r, 1500 ) );
			return Array.from( document.querySelectorAll( '[data-tfv-anim]' ) ).filter( ( el ) => getComputedStyle( el ).opacity === '0' ).length;
		} );
		check( 'F4', 'scroll animations reveal every animated element', hidden === 0, `${ hidden } still hidden` );

		// Inquiry form: validation and successful submission without reload.
		const form = front.locator( '.tfv-inquiry__form' );
		await form.scrollIntoViewIfNeeded();
		await form.locator( '[name="tfv_name"]' ).fill( 'E2E Test' );
		await form.locator( '[name="tfv_email"]' ).fill( 'e2e@example.com' );
		await form.locator( '[name="tfv_message"]' ).fill( 'Automatischer Test der Anfrage.' );
		await form.locator( '[name="tfv_consent"]' ).check();
		await front.waitForTimeout( 2200 );
		await form.locator( 'button[type="submit"]' ).click();
		const status = front.locator( '.tfv-inquiry__status' );
		await front.waitForFunction( () => document.querySelector( '.tfv-inquiry__status' ).textContent.trim().length > 0, null, { timeout: 20000 } );
		const statusClass = await status.getAttribute( 'class' );
		check( 'F5', 'inquiry form submits without reload and confirms success', /is-success/.test( statusClass ), `${ statusClass } ${ await status.innerText() }` );

		// Reduced motion: no hidden start states, no autoplaying motion.
		const calm = await browser.newContext( { reducedMotion: 'reduce', viewport: { width: 1440, height: 900 } } );
		const calmPage = await calm.newPage();
		await calmPage.goto( demo[ 0 ].link, { waitUntil: 'networkidle' } );
		const reduced = await calmPage.evaluate( () => ( {
			hidden: Array.from( document.querySelectorAll( '[data-tfv-anim]' ) ).filter( ( el ) => getComputedStyle( el ).opacity === '0' ).length,
			heroAnim: getComputedStyle( document.querySelector( '.tfv-hero__heading' ) ).animationName,
		} ) );
		check( 'F6', 'prefers-reduced-motion: content is visible immediately and hero animation is off', reduced.hidden === 0 && reduced.heroAnim === 'none', JSON.stringify( reduced ) );
		await calm.close();

		// No JavaScript: content stays visible and the gallery still works as plain images.
		const plain = await browser.newContext( { javaScriptEnabled: false, viewport: { width: 1440, height: 900 } } );
		const plainPage = await plain.newPage();
		await plainPage.goto( demo[ 0 ].link );
		const noJs = await plainPage.locator( '.tfv-card' ).first().isVisible();
		check( 'F7', 'without JavaScript all content remains visible', noJs );
		await plain.close();
	} else {
		check( 'F2', 'demo page available for interaction tests (install the demo first)', false );
	}

	/* ---- Carousel ---- */
	await page.goto( `${ BASE }/wp-admin/post.php?post=${ postId }&action=edit` );
	await editorReady();
	await page.waitForFunction( () => window.wp.data.select( 'core/block-editor' ).getBlocks().length >= 4 );
	await page.evaluate( () => {
		const store = window.wp.data.select( 'core/block-editor' );
		const listing = store.getBlocks().filter( ( b ) => b.name === 'tfv/cards' )[ 1 ];
		window.wp.data.dispatch( 'core/block-editor' ).updateBlockAttributes( listing.clientId, { layout: 'carousel', columns: 2 } );
	} );
	await save();
	await front.goto( link, { waitUntil: 'networkidle' } );
	const next = front.locator( '.tfv-slider__next' ).first();
	await next.scrollIntoViewIfNeeded();
	const before = await front.evaluate( () => document.querySelector( '.tfv-slider__track' ).scrollLeft );
	await next.click();
	await front.waitForTimeout( 900 );
	const after = await front.evaluate( () => ( {
		left: document.querySelector( '.tfv-slider__track' ).scrollLeft,
		prevDisabled: document.querySelector( '.tfv-slider__prev' ).disabled,
		activeDot: Array.from( document.querySelectorAll( '.tfv-slider__dot' ) ).findIndex( ( d ) => d.classList.contains( 'is-active' ) ),
	} ) );
	check( 'F8', 'carousel: next button scrolls, previous becomes available, position indicator follows', after.left > before && after.prevDisabled === false && after.activeDot === 1, JSON.stringify( { before, after } ) );

	/* ---- Third-party blocks (Kadence Blocks) keep working and accept animations ---- */
	const hasKadence = await page.evaluate( () => !! window.wp.blocks.getBlockType( 'kadence/advancedheading' ) );
	if ( hasKadence ) {
		await page.goto( `${ BASE }/wp-admin/post-new.php?post_type=page` );
		await editorReady();
		const kadenceId = await page.evaluate( () => {
			const { createBlock } = window.wp.blocks;
			const heading = createBlock( 'kadence/advancedheading', { content: 'Kadence neben TFV', uniqueID: 'tfvtest_1' } );
			const row = createBlock( 'kadence/rowlayout', { uniqueID: 'tfvtest_2', columns: 1, colLayout: 'equal' }, [ createBlock( 'kadence/column', { uniqueID: 'tfvtest_3' }, [ createBlock( 'core/paragraph', { content: 'Absatz in Kadence-Spalte' } ) ] ) ] );
			const hero = createBlock( 'tfv/hero', { heading: 'TFV neben Kadence', mediaType: 'gradient', height: 'medium' } );
			window.wp.data.dispatch( 'core/block-editor' ).insertBlocks( [ hero, heading, row ] );
			window.wp.data.dispatch( 'core/editor' ).editPost( { title: 'E2E Kadence', status: 'publish' } );
			return heading.clientId;
		} );
		await select( kadenceId );
		await openPanel( 'Animation' );
		await page.getByLabel( 'Entrance effect' ).selectOption( 'slide-up' );
		await page.waitForTimeout( 1500 );
		await save();
		const kadencePost = await page.evaluate( () => window.wp.data.select( 'core/editor' ).getCurrentPostId() );
		const kadenceLink = await page.evaluate( () => window.wp.data.select( 'core/editor' ).getPermalink() );
		await page.goto( `${ BASE }/wp-admin/post.php?post=${ kadencePost }&action=edit` );
		await editorReady();
		await page.waitForFunction( () => window.wp.data.select( 'core/block-editor' ).getBlocks().length >= 3 );
		await page.waitForTimeout( 2500 );
		const kadenceBlocks = await blocks();
		const kadenceInvalid = kadenceBlocks.filter( ( b ) => ! b.isValid ).map( ( b ) => b.name );
		const kadenceWarnings = await canvas().locator( '.block-editor-warning' ).count();
		await front.goto( kadenceLink, { waitUntil: 'networkidle' } );
		const kadenceFront = await front.evaluate( () => ( {
			animated: !! document.querySelector( '.wp-block-kadence-advancedheading[data-tfv-anim="slide-up"], [data-tfv-anim="slide-up"] .wp-block-kadence-advancedheading, [data-tfv-anim="slide-up"].kt-adv-headingtfvtest_1' ),
			row: !! document.querySelector( '.kb-row-layout-wrap, .kt-row-layout-inner, [class*="kb-row-layout"]' ),
			hero: !! document.querySelector( '.tfv-hero' ),
		} ) );
		check( 'K', 'Kadence Blocks and TFV blocks coexist: valid after reload, Kadence heading animated on the frontend', kadenceInvalid.length === 0 && kadenceWarnings === 0 && kadenceFront.animated && kadenceFront.row && kadenceFront.hero, JSON.stringify( { kadenceInvalid, kadenceWarnings, kadenceFront } ) );
		await rest( `/wp/v2/pages/${ kadencePost }?force=true`, { method: 'DELETE' } );
	} else {
		console.log( '– K skipped: Kadence Blocks is not active on this site' );
	}

	check( 'E', 'no JavaScript errors in the editor during the whole run', consoleErrors.length === 0, JSON.stringify( consoleErrors.slice( 0, 5 ) ) );

	// Cleanup.
	await rest( `/wp/v2/tfv-tour/${ tourId }?force=true`, { method: 'DELETE' } );
	await rest( `/wp/v2/pages/${ postId }?force=true`, { method: 'DELETE' } );
} catch ( error ) {
	failed++;
	console.log( '✗ ABORTED:', error.message.split( '\n' ).slice( 0, 6 ).join( '\n' ) );
	await page.screenshot( { path: resolve( SHOTS, 'failure.png' ) } ).catch( () => {} );
}

await browser.close();
console.log( `\n${ results.filter( ( r ) => r.ok ).length } passed, ${ failed } failed` );
process.exit( failed ? 1 : 0 );
