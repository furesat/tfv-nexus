/**
 * Compare a live page before and after a CSS change, without writing to the site.
 *
 * For every URL it opens the page (desktop, mobile, mobile with the menu open),
 * records the computed style of every element, then replaces the custom CSS in
 * the page (global-styles-inline-css) with a candidate, optionally adds block
 * style classes and their generated CSS, and records again. Every property that
 * changed is reported. Use it when moving custom CSS into block styles:
 *
 *   node tests/e2e/css-compare.mjs current.css candidate.css [variations.css|""] [defs.json|""] report.txt URL...
 *
 * defs.json: [{ "cls": "cct-section", "name": "cct-section", "blocks": ["core/group"] }] adds
 * is-style-<name> and is-style-<name>--sim to blocks with the class; variations.css holds the
 * CSS WordPress generates for those styles (with --sim suffixes). Leave both empty after the
 * styles are live. PW_CHROMIUM may point to a Chromium binary.
 *
 * Optional environment variables, for changes beyond custom CSS:
 *   APPEND_CSS=file   CSS added at the end of the page after the swap (e.g. a new plugin build and the
 *                     CSS of component styles), so it wins over the stylesheets already on the page.
 *   REPLACE_STYLES=file  JSON {"element id": "css file"}: stylesheets on the page (e.g. tfv-cards-style-2-inline-css,
 *                     tfv-nm-languages-css) replaced in place by a new build, keeping their position in the cascade.
 *   PREP_JS=file      JavaScript run before the first snapshot, for DOM changes that are invisible on the
 *                     current page (e.g. removing hidden leftover menu items), so elements stay aligned.
 *   MUTATE_JS=file    JavaScript run after the swap: the markup changes the conversion makes (classes,
 *                     colour classes and inline styles that new block settings render).
 */
import { chromium } from 'playwright';
import fs from 'fs';
const [ , , origFile, candFile, varFile, defsFile, outFile, ...urls ] = process.argv;
const read = ( f ) => ( f ? fs.readFileSync( f, 'utf8' ) : '' );
const orig = read( origFile ), cand = read( candFile ), vars = read( varFile );
const replaceMap = Object.entries( JSON.parse( read( process.env.REPLACE_STYLES ) || '{}' ) ).map( ( [ id, f ] ) => [ id, fs.readFileSync( f, 'utf8' ) ] );
const append = read( process.env.APPEND_CSS ), prep = read( process.env.PREP_JS ), mutate = read( process.env.MUTATE_JS );
const defs = JSON.parse( defsFile ? fs.readFileSync( defsFile, 'utf8' ) : '[]' ).map( ( d ) => [ d.cls, d.name, d.blocks.map( ( b ) => 'wp-block-' + b.split( '/' )[ 1 ] ) ] );
const PROPS = [ 'color','background-color','background-image','margin-top','margin-right','margin-bottom','margin-left','padding-top','padding-right','padding-bottom','padding-left','font-size','font-weight','line-height','letter-spacing','text-decoration-line','text-align','width','height','display','row-gap','column-gap','align-items','justify-content','grid-template-columns','border-top-left-radius','border-top-right-radius','border-top-width','border-top-color','border-left-width','border-left-color','border-bottom-width','border-bottom-color','box-shadow','position','top','max-width','font-family','border-top-style' ];
// VIEWS="1440,1024,700,390,390m": widths to check; m = with the mobile menu open. Cover every breakpoint of the CSS.
const VIEWS = ( process.env.VIEWS || '1440,390,390m' ).split( ',' ).map( ( v ) => [ parseInt( v, 10 ), v.trim().endsWith( 'm' ) ] );
const b = await chromium.launch( { executablePath: process.env.PW_CHROMIUM || undefined } );
const snap = ( p ) => p.evaluate( ( PROPS ) => Array.from( document.querySelectorAll( 'body *' ) ).filter( ( e ) => ! [ 'SCRIPT', 'STYLE' ].includes( e.tagName ) ).map( ( e ) => { const cs = getComputedStyle( e ); return [ e.tagName + '.' + Array.from( e.classList ).filter( ( c ) => ! c.startsWith( 'is-style' ) ).slice( 0, 3 ).join( '.' ), PROPS.map( ( k ) => cs.getPropertyValue( k ) ) ]; } ), PROPS );
const report = [];
for ( const url of urls ) for ( const [ w, menu ] of VIEWS ) {
	const ctx = await b.newContext( { viewport: { width: w, height: 900 }, reducedMotion: 'reduce' } ); const p = await ctx.newPage();
	await p.goto( url, { waitUntil: 'networkidle', timeout: 60000 } );
	await p.addStyleTag( { content: '*{transition:none!important;animation:none!important}' } );
	if ( menu ) { const btn = p.locator( '.wp-block-navigation__responsive-container-open' ).first(); if ( ! ( await btn.isVisible().catch( () => false ) ) ) { await ctx.close(); continue; } await btn.click(); await p.waitForTimeout( 300 ); }
	if ( prep ) await p.evaluate( prep );
	await p.waitForTimeout( 200 );
	const A = await snap( p );
	const ok = await p.evaluate( ( [ f, t, vars, defs ] ) => {
		const s = document.getElementById( 'global-styles-inline-css' ); if ( ! s.textContent.includes( f ) ) return false;
		s.textContent = s.textContent.replace( f, () => t );
		for ( const [ cls, name, blocks ] of defs ) document.querySelectorAll( '.' + cls ).forEach( ( e ) => { if ( blocks.some( ( bc ) => e.classList.contains( bc ) ) ) e.classList.add( 'is-style-' + name, 'is-style-' + name + '--sim' ); } );
		const v = document.createElement( 'style' ); v.id = 'block-style-variation-styles-inline-css'; v.textContent = vars; s.after( v ); return true;
	}, [ orig, cand, vars, defs ] );
	if ( ! ok ) { report.push( `== ${ url } ${ w }: ORIGINAL CSS NOT FOUND` ); await ctx.close(); continue; }
	if ( replaceMap.length ) await p.evaluate( ( map ) => { for ( const [ id, css ] of map ) { const el = document.getElementById( id ); if ( ! el ) continue; if ( el.tagName === 'STYLE' ) { el.textContent = css; continue; } const st = document.createElement( 'style' ); st.textContent = css; el.after( st ); el.remove(); } }, replaceMap );
	if ( append ) await p.evaluate( ( css ) => { const e = document.createElement( 'style' ); e.id = 'css-compare-append'; e.textContent = css; document.body.appendChild( e ); }, append );
	if ( mutate ) await p.evaluate( mutate );
	await p.waitForTimeout( 150 );
	const C = await snap( p ); let n = 0;
	A.forEach( ( a, i ) => a[ 1 ].forEach( ( v, k ) => { if ( C[ i ] && v !== C[ i ][ 1 ][ k ] ) { n++; report.push( `${ url } ${ w }${ menu ? 'm' : '' } ${ a[ 0 ] } ${ PROPS[ k ] }: ${ v } -> ${ C[ i ][ 1 ][ k ] }` ); } } ) );
	report.push( `== ${ url } ${ w }${ menu ? ' menu' : '' }: ${ n } differences` ); await ctx.close();
}
await b.close(); fs.writeFileSync( outFile, report.join( '\n' ) ); console.log( report.filter( ( l ) => l.startsWith( '==' ) ).join( '\n' ) );
