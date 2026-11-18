#!/usr/bin/env node
/**
 * Non-destructive source-vs-WordPress design comparison across viewports.
 *
 * Compares semantic content, computed typography, geometry and sampled screenshot pixels.
 * Writes paired screenshots for human visual review. A successful
 * machine report is never a claim of 100% visual or behavioral fidelity.
 *
 * Usage:
 *   node bin/compare-design.mjs <source URL> <WordPress preview URL> [out-dir]
 *
 * Env:
 *   PW_CHROMIUM, PLAYWRIGHT_STORAGE_STATE (optional authenticated preview),
 *   TFV_PIXEL_MAX_DIFFERENCE (default 0.03 or 3%)
 */
import { mkdirSync, writeFileSync } from 'node:fs';
import { resolve, join } from 'node:path';
import { chromium } from 'playwright';

const [ , , sourceUrl, targetUrl, outputArg = './design-comparison' ] = process.argv;
if ( !sourceUrl || !targetUrl || ![ sourceUrl, targetUrl ].every( u => /^https?:\/\/|^file:\/\//i.test( u ) ) ) {
    console.error( 'Usage: node bin/compare-design.mjs <source-url> <wordpress-preview-url> [output-directory]' );
    process.exit( 2 );
}
const outDir = resolve( outputArg );
mkdirSync( outDir, { recursive: true } );
const viewports = [
    { name: 'desktop', width: 1440, height: 900 },
    { name: 'tablet', width: 768, height: 1024 },
    { name: 'mobile', width: 390, height: 844 },
];
const browser = await chromium.launch( {
    headless: true,
    executablePath: process.env.PW_CHROMIUM || undefined,
} );
async function capture( context, url, prefix, viewport ) {
    const page = await context.newPage();
    await page.setViewportSize( { width: viewport.width, height: viewport.height } );
    await page.goto( url, { waitUntil: 'domcontentloaded', timeout: 45000 } );
    try { await page.waitForLoadState( 'networkidle', { timeout: 6000 } ); } catch { /* Sites can poll continuously. */ }
    try { await page.evaluate( () => document.fonts.ready ); } catch { /* Keep rendering even if a font fails. */ }
    const snap = await page.evaluate( () => {
        const root = document.querySelector( 'main' ) || document.querySelector( '[role="main"]' ) || document.body;
        const tags = [ 'h1','h2','h3','h4','h5','h6','p','li','a','button','img' ];
        const nodes = Array.from( root.querySelectorAll( tags.join( ',' ) ) ).slice( 0, 500 );
        const seen = Object.create( null );
        const items = [];
        for ( const el of nodes ) {
            const rect = el.getBoundingClientRect();
            const css = getComputedStyle( el );
            if ( rect.width <= 0 || rect.height <= 0 || css.display === 'none' || css.visibility === 'hidden' ) continue;
            const tag = el.tagName.toLowerCase();
            const isImage = tag === 'img';
            const value = isImage ? ( el.getAttribute( 'alt' ) || '' ) : el.textContent.replace( /\s+/g, ' ' ).trim();
            if ( !value && !isImage ) continue;
            const normalized = value.slice( 0, 180 );
            const raw = tag + ':' + normalized;
            const nth = seen[ raw ] || 0;
            seen[ raw ] = nth + 1;
            const key = raw + '#' + nth;
            items.push( {
                key, tag, value: normalized,
                x: Math.round( rect.x ), y: Math.round( rect.y + window.scrollY ),
                width: Math.round( rect.width ), height: Math.round( rect.height ),
                font: css.fontFamily, size: css.fontSize, weight: css.fontWeight,
                lineHeight: css.lineHeight, letterSpacing: css.letterSpacing,
                color: css.color, background: css.backgroundColor,
                imageLoaded: !isImage || ( el.complete && el.naturalWidth > 0 ),
            } );
        }
        return { url: location.href, title: document.title, items };
    } );
    const screenshot = await page.screenshot( { path: join( outDir, `${viewport.name}-${prefix}.png` ), fullPage: true, animations: 'disabled' } );
    await page.close();
    return { snapshot: snap, png: screenshot.toString( 'base64' ) };
}
function compare( source, target ) {
    const original = new Map( source.items.map( item => [ item.key, item ] ) );
    const imported = new Map( target.items.map( item => [ item.key, item ] ) );
    const issues = [];
    let matched = 0;
    for ( const [ key, a ] of original ) {
        const b = imported.get( key );
        if ( !b ) {
            issues.push( { kind: 'missing', key, message: 'Source text/image not present in the WordPress preview' } );
            continue;
        }
        matched++;
        for ( const prop of [ 'font', 'size', 'weight', 'lineHeight', 'letterSpacing', 'color' ] ) {
            if ( a[ prop ] !== b[ prop ] ) {
                issues.push( { kind: 'computed-style', key, property: prop, source: a[ prop ], wordpress: b[ prop ] } );
            }
        }
        for ( const prop of [ 'x', 'y', 'width', 'height' ] ) {
            if ( Math.abs( a[ prop ] - b[ prop ] ) > 10 ) {
                issues.push( { kind: 'geometry', key, property: prop, source: a[ prop ], wordpress: b[ prop ] } );
            }
        }
        if ( !b.imageLoaded ) issues.push( { kind: 'broken-image', key } );
    }
    for ( const [ key ] of imported ) if ( !original.has( key ) ) issues.push( { kind: 'extra', key } );
    return { original: original.size, imported: imported.size, matched, issues };
}
/**
 * Sample full-page screenshots with a 4px grid and 20/channel tolerance.
 * Pixel comparison is evidence, not a replacement for human evaluation.
 */
async function comparePixels( context, sourcePng, wordpressPng ) {
    const page = await context.newPage();
    try {
        return await page.evaluate( async ( images ) => {
            const load = ( value ) => new Promise( ( resolve, reject ) => {
                const img = new Image();
                img.onload = () => resolve( img );
                img.onerror = () => reject( Error( 'Unable to decode comparison screenshot' ) );
                img.src = 'data:image/png;base64,' + value;
            } );
            const [ a, b ] = await Promise.all( images.map( load ) );
            const width = Math.min( a.naturalWidth, b.naturalWidth );
            const height = Math.min( a.naturalHeight, b.naturalHeight );
            const heightDifference = Math.abs( a.naturalHeight - b.naturalHeight ) / Math.max( 1, a.naturalHeight, b.naturalHeight );
            const canvas = document.createElement( 'canvas' );
            canvas.width = width;
            canvas.height = height;
            const ctx = canvas.getContext( '2d', { willReadFrequently: true } );
            if ( !ctx || !width || !height ) throw Error( 'Invalid screenshot geometry' );
            ctx.drawImage( a, 0, 0 );
            const imgA = ctx.getImageData( 0, 0, width, height ).data;
            ctx.clearRect( 0, 0, width, height );
            ctx.drawImage( b, 0, 0 );
            const imgB = ctx.getImageData( 0, 0, width, height ).data;
            const step = 4;
            let sampled = 0;
            let mismatched = 0;
            for ( let y = 0; y < height; y += step ) {
                for ( let x = 0; x < width; x += step ) {
                    const i = ( y * width + x ) * 4;
                    sampled++;
                    if ( Math.abs( imgA[i] - imgB[i] ) > 20 ||
                        Math.abs( imgA[i + 1] - imgB[i + 1] ) > 20 ||
                        Math.abs( imgA[i + 2] - imgB[i + 2] ) > 20 ) mismatched++;
                }
            }
            return {
                sample_step: step,
                sampled_pixels: sampled,
                mismatched_pixels: mismatched,
                mismatch_ratio: sampled ? mismatched / sampled : 1,
                source_height: a.naturalHeight,
                wordpress_height: b.naturalHeight,
                height_mismatch_ratio: heightDifference,
            };
        }, [ sourcePng, wordpressPng ] );
    } finally {
        await page.close();
    }
}
const rawTolerance = Number( process.env.TFV_PIXEL_MAX_DIFFERENCE ?? '0.03' );
if ( !Number.isFinite( rawTolerance ) || rawTolerance < 0 || rawTolerance > 1 ) {
    throw new Error( 'TFV_PIXEL_MAX_DIFFERENCE must be between 0 and 1' );
}
const results = [];
try {
    for ( const viewport of viewports ) {
        const ctxOptions = process.env.PLAYWRIGHT_STORAGE_STATE ? { storageState: process.env.PLAYWRIGHT_STORAGE_STATE } : {};
        const context = await browser.newContext( { ...ctxOptions, viewport: { width: viewport.width, height: viewport.height } } );
        const original = await capture( context, sourceUrl, 'source', viewport );
        const wordpress = await capture( context, targetUrl, 'wordpress', viewport );
        const analysis = compare( original.snapshot, wordpress.snapshot );
        const pixel = await comparePixels( context, original.png, wordpress.png );
        if ( pixel.mismatch_ratio > rawTolerance || pixel.height_mismatch_ratio > rawTolerance ) {
            analysis.issues.push( {
                kind: 'pixel-difference',
                sample_mismatch_ratio: pixel.mismatch_ratio,
                height_mismatch_ratio: pixel.height_mismatch_ratio,
                allowed_ratio: rawTolerance,
            } );
        }
        results.push( { viewport, ...analysis, pixels: pixel } );
        await context.close();
    }
} finally {
    await browser.close();
}
const report = {
    version: 'tfv.design-diff.v1',
    generated_at: new Date().toISOString(),
    source: sourceUrl, target: targetUrl,
    result: 'human_review_required',
    machine_issues: results.reduce( ( total, x ) => total + x.issues.length, 0 ),
    note: 'Sampled screenshot pixel comparisons detect obvious visual drift, but cannot prove semantic, interaction, animation or accessibility parity. Review paired screenshots and WordPress editability audit.',
    viewports: results,
};
writeFileSync( join( outDir, 'report.json' ), JSON.stringify( report, null, 2 ) + '\n' );
for ( const item of results ) {
    console.log( `${item.viewport.name}: ${item.matched}/${item.original} matched, ${item.issues.length} machine-detected differences, ${( item.pixels.mismatch_ratio * 100 ).toFixed( 1 )}% sampled pixel drift` );
}
console.log( `Screenshots and report: ${outDir}` );
if ( report.machine_issues ) process.exitCode = 1;
