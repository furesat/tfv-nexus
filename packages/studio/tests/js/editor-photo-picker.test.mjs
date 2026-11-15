/**
 * Native Gutenberg editor tests for the configurator photo-rule code picker.
 * Run: node --test tests/js/editor-photo-picker.test.mjs
 *
 * No browser packages: register library-editor.js with a minimal Gutenberg
 * stub and inspect the exact editor-side controls and their callbacks.
 */
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { test } from 'node:test';
import { runInNewContext } from 'node:vm';

const source = readFileSync( new URL( '../../assets/js/library-editor.js', import.meta.url ), 'utf8' );

function editor( { steps, match = [] } ) {
	const registrations = {};
	const updated = [];
	const root = {
		name: 'tfv/configurator',
		clientId: 'root',
		innerBlocks: steps.map( ( step, si ) => ( {
			name: 'tfv/config-step', clientId: 'step' + si,
			attributes: { title: step.title, multiple: !! step.multiple },
			innerBlocks: step.options.map( ( option, oi ) => ( {
				name: 'tfv/config-option', clientId: 'opt' + si + '-' + oi,
				attributes: option,
			} ) ),
		} ) ),
	};
	const store = {
		getBlockParents( id ) {
			assert.equal( id, 'photo1' );
			return [ 'root' ];
		},
		getBlock( id ) { return id === 'root' ? root : null; },
	};
	const h = ( type, props, ...children ) => ( { type, props: props || {}, children: children.flat() } );
	const controls = {};
	for ( const name of [ 'PanelBody', 'CheckboxControl', 'Notice', 'TextControl',
		'SelectControl', 'RangeControl', 'TextareaControl', 'Button' ] ) {
		controls[ name ] = name;
	}
	const wp = {
		blocks: {
			registerBlockType( name, settings ) { registrations[ name ] = settings; },
			getBlockType() { return null; },
		},
		element: { createElement: h, Fragment: 'Fragment' },
		blockEditor: {
			InspectorControls: 'InspectorControls',
			RichText: 'RichText',
			MediaUploadCheck: 'MediaUploadCheck',
			MediaUpload: 'MediaUpload',
			InnerBlocks: Object.assign( 'InnerBlocks', { Content: 'InnerBlocks.Content' } ),
			useBlockProps() { return {}; },
		},
		components: controls,
		data: { useSelect( callback ) { return callback( ( name ) =>
			name === 'core/block-editor' ? store : null ); } },
	};
	const window = { wp, tfvStudioLibrary: {
		'tfv/config-photo': { title: 'Configurator image match', attributes: {}, mode: 'custom',
			controls: [] },
	} };
	runInNewContext( source, { window } );
	assert.ok( registrations[ 'tfv/config-photo' ] );
	const edit = registrations[ 'tfv/config-photo' ].edit( {
		clientId: 'photo1',
		attributes: { title: '911 Carrera T', match, images: [] },
		setAttributes( value ) { updated.push( value ); },
	} );
	function collect( node, name ) {
		if ( ! node || typeof node !== 'object' ) { return []; }
		const found = node.type === name ? [ node ] : [];
		return found.concat( ( node.children || [] ).flatMap( ( child ) => collect( child, name ) ) );
	}
	return { checkboxes: collect( edit, 'CheckboxControl' ),
		notices: collect( edit, 'Notice' ), updated };
}

test( 'editable option codes appear with step labels and can be selected', () => {
	const ui = editor( { steps: [
		{ title: 'Modell', options: [ { label: 'Carrera T', code: 'carrera-t' },
			{ label: 'Carrera', code: 'carrera' } ] },
		{ title: 'Farbe', options: [ { label: 'Weiß', code: 'weiss' } ] },
	] } );
	assert.equal( ui.checkboxes.length, 3 );
	assert.ok( ui.checkboxes[ 0 ].props.label.includes( 'Modell' ) );
	assert.ok( ui.checkboxes[ 2 ].props.label.includes( 'weiss' ) );
	ui.checkboxes[ 0 ].props.onChange( true );
	assert.deepEqual( JSON.parse( JSON.stringify( ui.updated[ 0 ] ) ), { match: [ 'carrera-t' ] } );
} );

test( 'unchecking one code preserves the remaining selected codes', () => {
	const ui = editor( { steps: [
		{ title: 'Modell', options: [ { code: 'carrera-t', label: 'Carrera T' } ] },
		{ title: 'Farbe', options: [ { code: 'weiss', label: 'Weiß' } ] },
	], match: [ 'carrera-t', 'weiss' ] } );
	ui.checkboxes[ 1 ].props.onChange( false );
	assert.deepEqual( JSON.parse( JSON.stringify( ui.updated[ 0 ] ) ), { match: [ 'carrera-t' ] } );
} );

test( 'unknown codes are highlighted and not silently deleted', () => {
	const ui = editor( { steps: [
		{ title: 'Modell', options: [ { code: 'carrera', label: 'Carrera' } ] },
	], match: [ 'carrera', 'unknown-code' ] } );
	assert.equal( ui.checkboxes.length, 1 );
	assert.equal( ui.notices.length, 1 );
	assert.ok( ui.notices[ 0 ].children.some( v => String( v ).includes( 'unknown-code' ) ) );
} );

test( 'duplicate codes produce an editor warning', () => {
	const ui = editor( { steps: [
		{ title: 'Modell', options: [ { code: 'same', label: 'A' }, { code: 'same', label: 'B' } ] },
	] } );
	assert.equal( ui.checkboxes.length, 1 );
	assert.ok( ui.notices.some( n => String( n.children ).includes( 'Duplicate' ) ) );
} );

test( 'two radio options in one photo rule are rejected with a warning', () => {
	const ui = editor( { steps: [
		{ title: 'Modell', options: [
			{ code: 'carrera', label: 'Carrera' }, { code: 'gts', label: 'GTS' },
		] },
	], match: [ 'carrera', 'gts' ] } );
	assert.ok( ui.notices.some( n => String( n.children ).includes( 'mutually exclusive' ) ) );
} );

test( 'German ß option codes and implicit labels use the WordPress frontend slug', () => {
	const ui = editor( { steps: [
		{ title: 'Farbe', options: [ { label: 'Weiß', code: 'Weiß' },
			{ label: 'Dunkelgrün', code: '' } ] },
	] } );
	assert.equal( ui.checkboxes.length, 2 );
	assert.ok( ui.checkboxes[ 0 ].props.label.includes( '(weiss)' ) );
	assert.ok( ui.checkboxes[ 1 ].props.label.includes( '(dunkelgrun)' ) );
	ui.checkboxes[ 0 ].props.onChange( true );
	assert.deepEqual( JSON.parse( JSON.stringify( ui.updated[ 0 ] ) ), { match: [ 'weiss' ] } );
} );
