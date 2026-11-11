/**
 * Find custom CSS rules that change nothing on the live pages, without writing to the site.
 *
 * For every URL and view (desktop, mobile, mobile with the menu open) it puts the CSS into
 * the page in place of the current custom CSS, then turns the rules off one by one, in order,
 * and compares the computed style of the elements a rule matches and everything inside them.
 * A rule that changes nothing stays off while the next rules are tested, so of duplicate rules
 * one is kept. A rule that changes nothing on any page and view is reported as dead; the rest is written to
 * out.css. Rules with states (:hover, :focus, :active, ::before …) are always kept, since
 * the pages are not in those states.
 *
 *   node tests/e2e/css-prune.mjs current.css candidate.css out.css report.txt URL...
 *
 * current.css is the custom CSS now on the site (to find it in the page); candidate.css is
 * the CSS to prune. REPLACE_STYLES, APPEND_CSS, PREP_JS and MUTATE_JS work as in
 * css-compare.mjs, so a candidate can be pruned against a new plugin build. Compare the
 * result with css-compare.mjs before you use it. PW_CHROMIUM may point to a Chromium binary.
 */
import { chromium } from 'playwright';
import fs from 'fs';
const [ , , origFile, candFile, outFile, reportFile, ...urls ] = process.argv;
const read = ( f ) => ( f ? fs.readFileSync( f, 'utf8' ) : '' );
const orig = read( origFile ), cand = read( candFile );
const replaceMap = Object.entries( JSON.parse( read( process.env.REPLACE_STYLES ) || '{}' ) ).map( ( [ id, f ] ) => [ id, fs.readFileSync( f, 'utf8' ) ] );
const append = read( process.env.APPEND_CSS ), prep = read( process.env.PREP_JS ), mutate = read( process.env.MUTATE_JS );
const PROPS = [ 'color', 'background-color', 'background-image', 'margin-top', 'margin-right', 'margin-bottom', 'margin-left', 'padding-top', 'padding-right', 'padding-bottom', 'padding-left', 'font-size', 'font-weight', 'font-family', 'line-height', 'letter-spacing', 'text-decoration-line', 'text-align', 'text-shadow', 'text-transform', 'white-space', 'overflow-wrap', 'width', 'height', 'min-height', 'max-width', 'display', 'flex-direction', 'flex-wrap', 'flex-grow', 'flex-shrink', 'flex-basis', 'order', 'row-gap', 'column-gap', 'align-items', 'align-self', 'justify-content', 'grid-template-columns', 'grid-column-start', 'grid-row-start', 'border-top-left-radius', 'border-top-width', 'border-top-color', 'border-top-style', 'border-left-width', 'border-bottom-width', 'box-shadow', 'position', 'top', 'z-index', 'overflow-x', 'overflow-y', 'object-fit', 'object-position', 'opacity', 'transform', 'filter', 'box-sizing', 'scroll-margin-top', 'transition-duration', 'animation-name', 'outline-style', 'cursor', 'vertical-align' ];
const STATE = /:(hover|focus|focus-visible|focus-within|active|visited|target|checked)|::/;
// VIEWS="1440,1024,700,390,390m": widths to check; m = with the mobile menu open. Cover every breakpoint of the CSS.
const VIEWS = ( process.env.VIEWS || '1440,390,390m' ).split( ',' ).map( ( v ) => [ parseInt( v, 10 ), v.trim().endsWith( 'm' ) ] );
const b = await chromium.launch( { executablePath: process.env.PW_CHROMIUM || undefined } );
let total = 0;
const needed = new Set();
const seen = new Set();
const report = [];
for ( const url of urls ) {
	for ( const [ w, menu ] of VIEWS ) {
		const ctx = await b.newContext( { viewport: { width: w, height: 900 }, reducedMotion: 'reduce' } );
		const p = await ctx.newPage();
		await p.goto( url, { waitUntil: 'networkidle', timeout: 60000 } );
		await p.addStyleTag( { content: '*{transition:none!important;animation:none!important}' } );
		if ( menu ) {
			const btn = p.locator( '.wp-block-navigation__responsive-container-open' ).first();
			if ( ! ( await btn.isVisible().catch( () => false ) ) ) {
				await ctx.close();
				continue;
			}
			await btn.click();
			await p.waitForTimeout( 300 );
		}
		if ( prep ) await p.evaluate( prep );
		const res = await p.evaluate( ( [ orig, cand, map, append, mutate, PROPS, state ] ) => {
			const g = document.getElementById( 'global-styles-inline-css' );
			if ( ! g || ! g.textContent.includes( orig ) ) return null;
			g.textContent = g.textContent.replace( orig, () => '' );
			const c = document.createElement( 'style' );
			c.id = 'css-prune-candidate';
			c.textContent = cand;
			g.after( c );
			for ( const [ id, css ] of map ) {
				const el = document.getElementById( id );
				if ( ! el ) continue;
				if ( el.tagName === 'STYLE' ) { el.textContent = css; continue; }
				const st = document.createElement( 'style' ); st.textContent = css; el.after( st ); el.remove();
			}
			if ( append ) { const e = document.createElement( 'style' ); e.textContent = append; document.body.appendChild( e ); }
			if ( mutate ) ( 0, eval )( mutate );
			const leaves = [];
			const walk = ( list, prefix ) => { for ( const r of list ) { if ( r.cssRules && ! r.selectorText ) walk( r.cssRules, prefix + ( r.conditionText || r.media?.mediaText || '' ) + '|' ); else if ( r.selectorText ) leaves.push( [ prefix, r ] ); } };
			walk( c.sheet.cssRules, '' );
			const snap = ( els ) => els.map( ( e ) => { const cs = getComputedStyle( e ); return PROPS.map( ( k ) => cs.getPropertyValue( k ) ).join( '|' ); } );
			const out = [];
			leaves.forEach( ( [ prefix, r ], i ) => {
				const key = i + '';
				if ( new RegExp( state ).test( r.selectorText ) ) { out.push( [ key, 'state' ] ); return; }
				let els;
				try { els = Array.from( document.querySelectorAll( r.selectorText ) ); } catch ( e ) { out.push( [ key, 'state' ] ); return; }
				if ( ! els.length ) { out.push( [ key, 'none' ] ); return; }
				const scope = new Set();
				els.forEach( ( e ) => { scope.add( e ); e.querySelectorAll( '*' ).forEach( ( d ) => scope.add( d ) ); } );
				const list = Array.from( scope ).slice( 0, 4000 );
				// Cumulative: a rule that changes nothing stays off while the next rules are
				// tested, so of two duplicate rules only one is reported dead.
				const a = snap( list );
				const text = r.style.cssText;
				r.style.cssText = '';
				const z = snap( list );
				const changed = a.some( ( v, j ) => v !== z[ j ] );
				if ( changed ) r.style.cssText = text;
				out.push( [ key, changed ? 'needed' : 'idle' ] );
			} );
			return { count: leaves.length, out };
		}, [ orig, cand, replaceMap, append, mutate, PROPS, STATE.source ] );
		if ( ! res ) {
			report.push( `== ${ url } ${ w }: ORIGINAL CSS NOT FOUND` );
			await ctx.close();
			continue;
		}
		total = res.count;
		for ( const [ k, v ] of res.out ) {
			seen.add( k );
			if ( v === 'needed' || v === 'state' ) needed.add( k );
		}
		report.push( `== ${ url } ${ w }${ menu ? ' menu' : '' }: ${ res.out.filter( ( x ) => x[ 1 ] === 'needed' ).length } rules in use` );
		await ctx.close();
	}
}
// Rebuild the CSS from the candidate text, rule by rule, in the same order.
const p = await ( await b.newContext() ).newPage();
const css = await p.evaluate( ( [ cand, keep ] ) => {
	const s = document.createElement( 'style' ); s.textContent = cand; document.head.appendChild( s );
	let i = 0; const dead = [];
	const build = ( list ) => { let o = ''; for ( const r of list ) { if ( r.cssRules && ! r.selectorText ) { const inner = build( r.cssRules ); if ( inner ) o += r.cssText.slice( 0, r.cssText.indexOf( '{' ) ).trim() + '{' + inner + '}'; } else if ( r.selectorText ) { if ( keep.includes( i + '' ) ) o += r.cssText.replace( /\s*\n\s*/g, ' ' ); else dead.push( r.cssText ); i++; } else o += r.cssText; } return o; };
	const out = build( s.sheet.cssRules );
	return { out, dead };
}, [ cand, Array.from( needed ) ] );
await b.close();
fs.writeFileSync( outFile, css.out );
report.push( `dead rules: ${ css.dead.length } of ${ total }`, ...css.dead.map( ( d ) => '  ' + d ) );
fs.writeFileSync( reportFile, report.join( '\n' ) );
console.log( report.filter( ( l ) => l.startsWith( '==' ) || l.startsWith( 'dead' ) ).join( '\n' ) );
console.log( `${ cand.length } -> ${ css.out.length } bytes` );
