/**
 * Porsche site 8 private image source-integrity tests.
 * Run: node --test packages/studio/tests/js/porsche-manifest-integrity.test.mjs
 * Does not verify image pixels, live WP attachments or commercial licensing.
 */
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { test } from 'node:test';

const manifest = JSON.parse( readFileSync(
	new URL( '../../../../docs/projects/porsche-nordzypern/IMAGE_MANIFEST.json', import.meta.url ), 'utf8'
) );
const records = manifest.groups.flatMap( ( group ) => group.assets.map( ( asset ) => ( {
	...asset, group: group.title,
} ) ) );
const uploaded = records.filter( ( photo ) => photo.wordpressMediaId !== null );
const byId = Object.fromEntries( uploaded.map( ( photo ) => [ photo.wordpressMediaId, photo ] ) );

test( 'source catalogue is specifically scoped to Porsche site 8', () => {
	assert.equal( manifest.siteId, 8 );
	assert.ok( manifest.siteUrl.endsWith( '/porsche-kuzey-kibris/' ) );
	assert.ok( records.length > 0 );
} );

test( 'URLs, attachment IDs and import state stay unique and site scoped', () => {
	assert.equal( new Set( records.map( ( photo ) => photo.sourceUrl ) ).size, records.length );
	assert.equal( new Set( uploaded.map( ( photo ) => photo.wordpressMediaId ) ).size, uploaded.length );
	for ( const photo of records ) {
		assert.ok( /^https:\/\//.test( photo.sourceUrl ), 'Invalid source URL: ' + photo.group );
		assert.equal( photo.siteId, 8, 'Wrong site: ' + photo.group );
		assert.equal( photo.ingestion, photo.wordpressMediaId === null ? 'source-only' : 'uploaded' );
		if ( photo.wordpressMediaId !== null ) {
			assert.ok( Number.isInteger( photo.wordpressMediaId ) && photo.wordpressMediaId > 0 );
		}
	}
} );

test( 'Taycan 4 verified sources preserve their distinct paint evidence', () => {
	for ( const [ id, color ] of [ [ 97, 'oakgreenmetallic' ], [ 98, 'frozenbluemetallic' ], [ 99, 'shadegreenmetallic' ] ] ) {
		assert.ok( byId[ id ], 'Missing image ' + id );
		assert.ok( byId[ id ].group.includes( 'Taycan' ) );
		assert.equal( byId[ id ].verification?.color, color );
	}
} );

test( 'Macan GTS paint and upholstery confidence cannot be confused', () => {
	for ( const id of [ 200, 201, 202, 203, 205 ] ) {
		assert.ok( byId[ id ] );
		assert.ok( byId[ id ].group.includes( 'Macan GTS' ) );
	}
	assert.equal( byId[ 203 ].verification?.colorConfidence, 'verified-carmine-red' );
	for ( const id of [ 201, 202, 205 ] ) {
		assert.equal( byId[ id ].verification?.colorConfidence, 'unverified' );
	}
	assert.ok( ! byId[ 200 ].verification, 'Media 200 still needs source evidence' );
} );

test( 'Carrera T sources remain separate from generic Carrera photographs', () => {
	for ( const id of [ 212, 214 ] ) {
		assert.ok( byId[ id ] );
		assert.ok( byId[ id ].group.includes( '911 Carrera T' ) );
		assert.ok( ! byId[ id ].verification, 'Image is not yet independently verified in the manifest' );
	}
} );

test( 'Turbo 50 Years editorial media is never generic Carrera photo evidence', () => {
	for ( const id of [ 283, 284, 285, 286, 287, 288 ] ) {
		assert.ok( byId[ id ] );
		assert.ok( byId[ id ].group.includes( '911 Turbo 50 Years' ) );
	}
} );
