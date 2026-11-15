/**
 * Source regression check: native thumbnail navigation stays available on
 * narrow mobile/tablet screens, where models often have exterior and interior
 * photographs for the same exact combination.
 *
 * Run: node --test tests/js/configurator-mobile-css.test.mjs
 */
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { test } from 'node:test';

const css = readFileSync( new URL( '../../assets/css/library.css', import.meta.url ), 'utf8' );
test( 'configurator mobile gallery keeps thumbnails visible', () => {
	const mobile = css.slice( css.indexOf( '@media (max-width:900px){.tfv-cfg' ) );
	assert.ok( mobile.includes( '.tfv-cfg__thumbs{display:flex;' ) );
	assert.ok( ! mobile.includes( '.tfv-cfg__thumbs{display:none}' ) );
} );
test( 'keyboard focus remains visible on photo thumbnail buttons', () => {
	assert.ok( css.includes( '.tfv-cfg__thumb:focus-visible{outline:3px solid ' ) );
} );

test( 'large preview allows vertical native panning while JS handles horizontal photo gestures', () => {
	assert.ok( css.includes( '.tfv-cfg__image{display:block;width:100%;height:100%;object-fit:var(--tfv-cfg-fit,cover);touch-action:pan-y pinch-zoom;' ) );
} );

test( 'reduced-motion users do not receive configurator image or thumbnail transitions', () => {
	assert.ok( css.includes( '@media(prefers-reduced-motion:reduce){.tfv-cfg__image,.tfv-cfg__thumb,.tfv-cfg__nav{transition:none}}' ) );
} );

test( 'large gallery navigation has 44px accessible buttons with proper hidden and focus styles', () => {
	assert.ok( css.includes( '.tfv-cfg__nav{position:absolute;' ) );
	assert.ok( css.includes( 'width:44px;height:44px;' ) );
	assert.ok( css.includes( '.tfv-cfg__nav[hidden],.tfv-cfg__counter[hidden]{display:none}' ) );
	assert.ok( css.includes( '.tfv-cfg__nav:focus-visible{outline:3px solid ' ) );
} );

test( 'vehicle framing and responsive gallery proportions are driven by Gutenberg CSS variables', () => {
	assert.ok( css.includes( 'object-fit:var(--tfv-cfg-fit,cover)' ) );
	assert.ok( css.includes( 'aspect-ratio:var(--tfv-cfg-ratio,16/9)' ) );
	assert.ok( css.includes( '.tfv-cfg__stage{aspect-ratio:var(--tfv-cfg-mobile-ratio,16/8)}' ) );
} );
test( 'short mobile screens keep vehicle option form reachable', () => {
	assert.ok( css.includes( '@media(max-width:900px) and (max-height:620px){.tfv-cfg__visual{position:static;top:auto}}' ) );
} );

test( 'unavailable photo thumbnails have an explicit noninteractive visual state', () => {
	assert.ok( css.includes( '.tfv-cfg__thumb:disabled{opacity:.25;cursor:not-allowed;border-color:transparent}' ) );
} );

test( 'hidden failed images cannot reappear due to author display styles', () => {
	assert.ok( css.includes( '.tfv-cfg__image[hidden]{display:none}' ) );
} );
test( 'network recovery action is readable, accessible and hidden until an error', () => {
	assert.ok( css.includes( '.tfv-cfg__retry{position:absolute;' ) );
	assert.ok( css.includes( '.tfv-cfg__retry[hidden]{display:none}' ) );
	assert.ok( css.includes( 'min-height:44px;' ) );
	assert.ok( css.includes( '.tfv-cfg__retry:focus-visible{outline:3px solid ' ) );
} );

test( 'thumbnail HTTP failure shows accessible numbered fallback without a broken icon', () => {
	assert.ok( css.includes( '.tfv-cfg__thumb--placeholder{display:grid;place-items:center;' ) );
} );

test( 'soft selection design is native Gutenberg opt-in, not a network-wide override', () => {
	assert.ok( css.includes( '.tfv-cfg.tfv-cfg--soft-selection .tfv-cfg__option{' ) );
	assert.ok( css.includes( '.tfv-cfg.tfv-cfg--soft-selection .tfv-cfg__option.is-selected' ) );
	assert.ok( css.includes( '.tfv-cfg.tfv-cfg--soft-selection .tfv-cfg__step--swatches' ) );
	assert.ok( css.includes( '.tfv-cfg.tfv-cfg--soft-selection .tfv-cfg__thumb[aria-current=true]::after' ) );
	assert.ok( css.includes( '.tfv-cfg.tfv-cfg--soft-selection .tfv-cfg__option:has(:focus-visible)' ) );
} );
