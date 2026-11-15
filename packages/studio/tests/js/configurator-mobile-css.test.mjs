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
	assert.ok( css.includes( '.tfv-cfg__image{display:block;width:100%;height:100%;object-fit:cover;touch-action:pan-y pinch-zoom;' ) );
} );

test( 'reduced-motion users do not receive configurator image or thumbnail transitions', () => {
	assert.ok( css.includes( '@media(prefers-reduced-motion:reduce){.tfv-cfg__image,.tfv-cfg__thumb{transition:none}}' ) );
} );
