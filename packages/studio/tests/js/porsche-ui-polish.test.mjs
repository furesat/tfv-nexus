/**
 * Porsche site-8 visual style regression checks.
 * This stylesheet must be applied only in that site's native Additional CSS.
 * Run: node --test tests/js/porsche-ui-polish.test.mjs
 */
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { test } from 'node:test';

const css = readFileSync(
	new URL( '../../../../docs/projects/porsche-nordzypern/UI_POLISH.css', import.meta.url ), 'utf8'
);

test( 'project styles are deliberately scoped to site 8 Additional CSS, not network root', () => {
	assert.ok( css.includes( 'Multisite site 8 ONLY' ) );
	assert.ok( css.includes( 'body .wp-site-blocks' ) );
	assert.ok( ! css.includes( 'wp-admin' ) || css.includes( 'unaffected' ) );
} );

test( 'native WordPress text links and navigation have no theme underlining', () => {
	assert.ok( css.includes( 'body .wp-site-blocks a:visited' ) );
	assert.ok( css.includes( 'body .wp-site-blocks .wp-block-navigation' ) );
	assert.ok( css.includes( 'text-decoration-line: none !important' ) );
	assert.ok( css.includes( 'border-bottom: 0 !important' ) );
} );

test( 'pointer focus loses generic square while keyboard focus stays visible', () => {
	assert.ok( css.includes( ':focus:not(:focus-visible)' ) );
	assert.ok( css.includes( ':focus-visible' ) );
	assert.ok( css.includes( 'outline: 2px solid var(--tfv-color-accent, currentColor)' ) );
	assert.ok( ! css.includes( 'outline: none !important' ) );
} );

test( 'selected configurator choice removes box stroke but keeps round status dot', () => {
	assert.ok( css.includes( '.tfv-cfg__option:is(.is-selected, :has(:checked))' ) );
	assert.ok( css.includes( 'border-color: transparent;' ) );
	assert.ok( css.includes( 'box-shadow: none;' ) );
	assert.ok( css.includes( '.tfv-cfg__option:is(.is-selected, :has(:checked))::after' ) );
	assert.ok( css.includes( 'border-radius: 50%' ) );
} );

test( 'color swatches remain round without square selected outlines', () => {
	assert.ok( css.includes( '.tfv-cfg__step--swatches .tfv-cfg__option:is(.is-selected, :has(:checked))' ) );
	assert.ok( css.includes( 'border-radius: 50%;' ) );
	assert.ok( css.includes( 'box-shadow: none;' ) );
} );

test( 'active gallery thumbnails use dots rather than black square borders', () => {
	assert.ok( css.includes( '.tfv-cfg__thumb[aria-current="true"]' ) );
	assert.ok( css.includes( '.tfv-cfg__thumb[aria-current="true"]::after' ) );
	assert.ok( css.includes( 'border: 0;' ) );
} );

test( 'native button links are not underlined and have rounded interaction shapes', () => {
	assert.ok( css.includes( '.wp-block-button__link' ) );
	assert.ok( css.includes( '.wp-element-button' ) );
	assert.ok( css.includes( 'border-radius: 999px;' ) );
} );

test( 'theme polish respects reduced motion preference', () => {
	assert.ok( css.includes( '@media (prefers-reduced-motion: reduce)' ) );
	assert.ok( css.includes( 'transition: none;' ) );
} );
