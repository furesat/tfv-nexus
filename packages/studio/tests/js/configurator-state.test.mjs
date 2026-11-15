/**
 * Dependency and URL-state regression tests for the public configurator script.
 * Run: node --test tests/js/configurator-state.test.mjs
 *
 * This intentionally needs no browser or third-party packages. It models only
 * the form controls and DOM methods used by assets/js/configurator.js.
 */
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { test } from 'node:test';
import { runInNewContext } from 'node:vm';

const source = readFileSync( new URL( '../../assets/js/configurator.js', import.meta.url ), 'utf8' );

function node() {
	return {
		textContent: '',
		get innerHTML() { return this._innerHTML || ''; },
		set innerHTML( value ) { this._innerHTML = value; this.children = []; },
		hidden: false,
		disabled: false,
		children: [],
		appendChild( child ) {
			this.children.push( child );
			if ( this.isThumbs ) { child.mockLeft = ( this.children.length - 1 ) * 100; }
		},
		setAttribute( name, value ) { this.attrs ||= {}; this.attrs[ name ] = value; },
		removeAttribute( name ) { if ( name === 'src' ) { this.src = ''; } else if ( this.attrs ) { delete this.attrs[ name ]; } },
		focus() { this.focused = true; },
		getBoundingClientRect() { return this.isThumbs ? { left: 0, width: 140 } : { left: this.mockLeft || 0, width: 90 }; },
		addEventListener( name, fn ) {
			this.events ||= {};
			this.events[ name ] = fn;
		},
		classList: { toggle() {} },
		querySelectorAll( selector ) { return selector === 'button' ? this.children : []; },
	};
}

function fixture( definitions, url = 'https://example.test/config/', photo = {} ) {
	const steps = [];
	const options = [];
	for ( const definition of definitions ) {
		const step = {
			attrs: {
				'data-tfv-cfg-step': definition.multiple ? 'multiple' : 'single',
				...( definition.imageSource ? { 'data-tfv-cfg-images': '1' } : {} ),
			},
			opts: [],
			getAttribute( key ) { return this.attrs[ key ] ?? null; },
			hasAttribute( key ) { return this.attrs[ key ] !== undefined; },
			querySelectorAll( selector ) { return selector === '[data-tfv-cfg-option]' ? this.opts : []; },
			querySelector( selector ) {
				if ( selector === '[data-tfv-cfg-value]' ) {
					return node();
				}
				if ( selector === '.tfv-cfg__step-title' ) {
					return { firstChild: { textContent: definition.title || 'Option' } };
				}
				return null;
			},
		};
		steps.push( step );
		for ( const item of definition.options ) {
			const control = {
				checked: !! item.default,
				events: {},
				addEventListener( type, callback ) { this.events[ type ] = callback; },
			};
			const attrs = {
				...( item.images !== undefined ? { 'data-images': JSON.stringify( item.images ) } : {} ),
				'data-tfv-cfg-option': item.code,
				'data-label': item.label || item.code,
				'data-requires': ( item.requires || [] ).join( ' ' ),
				'data-excludes': ( item.excludes || [] ).join( ' ' ),
			};
			const option = {
				attrs,
				control,
				step,
				getAttribute( key ) { return this.attrs[ key ] ?? null; },
				hasAttribute( key ) { return this.attrs[ key ] !== undefined; },
				querySelector( selector ) {
					return selector === '[data-tfv-cfg-input]' ? control : null;
				},
				closest() { return step; },
				classList: { toggle() {} },
			};
			options.push( option );
			step.opts.push( option );
		}
	}
	const stage = { tagName: 'IMG', src: '', alt: '', hidden: true, events: {},
		addEventListener( type, callback ) { this.events[ type ] = callback; },
		removeAttribute( key ) { if ( key === 'src' ) { this.src = ''; } } };
	const rules = ( photo.rules || [] ).map( ( rule ) => ( {
		getAttribute( key ) {
			if ( key === 'data-match' ) { return rule.match.join( ' ' ); }
			if ( key === 'data-images' ) { return JSON.stringify( rule.images ); }
			return null;
		},
	} ) );
	const fields = {
		'.tfv-cfg__image': stage,
		'[data-tfv-cfg-thumbs]': node(),
		'[data-tfv-cfg-prev]': node(),
		'[data-tfv-cfg-next]': node(),
		'[data-tfv-cfg-counter]': node(),
		'[data-tfv-cfg-retry]': node(),
		'[data-tfv-cfg-notice]': node(),
		'[data-tfv-cfg-image-status]': node(),
		'[data-tfv-cfg-summary]': node(),
		'[data-tfv-cfg-total]': node(),
		'[data-tfv-cfg-message]': node(),
		'[data-tfv-cfg-undo]': node(),
		'[data-tfv-cfg-reset]': node(),
		'[data-tfv-cfg-share]': node(),
	};
	const strip = fields[ '[data-tfv-cfg-thumbs]' ];
	strip.isThumbs = true;
	strip.scrollLeft = 0;
	strip.scrollTo = function ( options ) {
		this.lastScroll = options;
		this.scrollLeft = options.left;
	};
	const root = {
		getAttribute( key ) {
			return key === 'data-tfv-cfg' ? JSON.stringify( { base: photo.base || [], i18n: { noImage: 'Preview unavailable', imageLoadFailed: 'Image could not be loaded', imageOf: photo.countText || 'Image %1$d of %2$d', noPhoto: 'No photo exists for this configuration' } } ) : null;
		},
		querySelectorAll( selector ) {
			if ( selector === '[data-tfv-cfg-step]' ) {
				return steps;
			}
			if ( selector === '[data-tfv-cfg-photo]' ) { return rules; }
			return selector === '[data-tfv-cfg-option]' ? options : [];
		},
		querySelector( selector ) { return fields[ selector ] || null; },
		classList: { add() {} },
	};
	const document = {
		readyState: 'complete',
		documentElement: { lang: 'de' },
		querySelectorAll( selector ) {
			return selector === '[data-tfv-cfg]' ? [ root ] : [];
		},
		createElement() { return node(); },
	};
	const window = {
		location: { href: url },
		history: {
			state: null,
			replaceState( state, unused, next ) {
				window.location.href = next;
			},
		},
		Intl,
		matchMedia: () => ( { matches: !! photo.reducedMotion } ),
	};
	runInNewContext( source, { document, window, navigator: {}, Intl, URL } );
	const codes = () => options.filter( ( option ) => option.control.checked )
		.map( ( option ) => option.attrs[ 'data-tfv-cfg-option' ] );
	function change( code, checked ) {
		const item = options.find( ( option ) => option.attrs[ 'data-tfv-cfg-option' ] === code );
		assert.ok( item, 'option exists: ' + code );
		if ( checked && item.step.attrs[ 'data-tfv-cfg-step' ] === 'single' ) {
			item.step.opts.forEach( ( option ) => { option.control.checked = false; } );
		}
		item.control.checked = checked;
		item.control.events.change();
	}
	function button( action ) {
		fields[ '[data-tfv-cfg-' + action + ']' ].events.click();
	}
	return { codes, change, button, url: () => window.location.href, image: () => stage.src,
		notice: () => fields[ '[data-tfv-cfg-notice]' ].hidden,
		imageStatus: () => fields[ '[data-tfv-cfg-image-status]' ].textContent,
		galleryCount: () => fields[ '[data-tfv-cfg-counter]' ].textContent,
		retryVisible: () => ! fields[ '[data-tfv-cfg-retry]' ].hidden,
		galleryControlsHidden: () => fields[ '[data-tfv-cfg-prev]' ].hidden && fields[ '[data-tfv-cfg-next]' ].hidden,
		swipe( dx, dy = 0 ) {
			stage.events.touchstart( { touches: [ { clientX: 100, clientY: 100 } ] } );
			stage.events.touchend( { changedTouches: [ { clientX: 100 + dx, clientY: 100 + dy } ] } );
		},
		cancelSwipe() { stage.events.touchcancel(); },
		startTouches( touches ) { stage.events.touchstart( { touches } ); },
		endTouches( changedTouches ) { stage.events.touchend( { changedTouches } ); },
		imageError() { stage.events.error(); },
		clickThumb( index ) {
			const b = fields[ '[data-tfv-cfg-thumbs]' ].children[ index ];
			assert.ok( b, 'photo thumbnail exists' );
			b.events.click();
		},
		imageNotice: () => fields[ '[data-tfv-cfg-notice]' ].textContent,
		photoHidden: () => stage.hidden,
		photoButtons: () => fields[ '[data-tfv-cfg-thumbs]' ].children,
		photoButtonsSnapshot: () => fields[ '[data-tfv-cfg-thumbs]' ].children.slice(),
		stripScroll: () => fields[ '[data-tfv-cfg-thumbs]' ].scrollLeft,
		stripScrollBehavior: () => fields[ '[data-tfv-cfg-thumbs]' ].lastScroll?.behavior,
		keyThumb( index, key ) {
			let prevented = false;
			const b = fields[ '[data-tfv-cfg-thumbs]' ].children[ index ];
			assert.ok( b, 'photo thumbnail exists' );
			b.events.keydown( { key, preventDefault() { prevented = true; } } );
			return prevented;
		},
	};
}
const model = [
	{ title: 'Model', options: [
		{ code: 'carrera', default: true },
		{ code: 'gts', requires: [ 'sportabgas' ] },
	] },
	{ title: 'Farbe', options: [
		{ code: 'silver', default: true },
		{ code: 'red' },
	] },
	{ title: 'Räder', options: [
		{ code: 'wheels', default: true },
		{ code: 'rs', excludes: [ 'winter' ] },
	] },
	{ title: 'Pakete', multiple: true, options: [
		{ code: 'sportabgas' },
		{ code: 'winter' },
		{ code: 'chrono' },
	] },
];

test( 'required package is added for GTS and unchecking it removes dependent GTS', () => {
	const app = fixture( model );
	assert.deepEqual( app.codes(), [ 'carrera', 'silver', 'wheels' ] );
	app.change( 'gts', true );
	assert.ok( app.codes().includes( 'sportabgas' ) );
	app.change( 'sportabgas', false );
	assert.deepEqual( app.codes(), [ 'carrera', 'silver', 'wheels' ] );
} );

test( 'later selections win conflicts, Undo and Reset remain consistent', () => {
	const app = fixture( model );
	app.change( 'winter', true );
	app.change( 'rs', true );
	assert.ok( app.codes().includes( 'rs' ) );
	assert.ok( ! app.codes().includes( 'winter' ) );
	app.button( 'undo' );
	assert.ok( app.codes().includes( 'wheels' ) );
	assert.ok( app.codes().includes( 'winter' ) );
	app.button( 'reset' );
	assert.deepEqual( app.codes(), [ 'carrera', 'silver', 'wheels' ] );
} );

test( 'sharing an incomplete URL restores all dependencies', () => {
	const app = fixture( model, 'https://example.test/config/?cfg=gts,red,rs,chrono' );
	assert.ok( app.codes().includes( 'gts' ) );
	assert.ok( app.codes().includes( 'sportabgas' ) );
	assert.ok( app.codes().includes( 'red' ) );
	assert.ok( new URL( app.url() ).searchParams.get( 'cfg' ).includes( 'sportabgas' ) );
} );

test( 'malformed conflicting shared links normalize to a valid combination', () => {
	const app = fixture( model, 'https://example.test/config/?cfg=carrera,silver,rs,winter' );
	assert.ok( ! ( app.codes().includes( 'rs' ) && app.codes().includes( 'winter' ) ) );
} );

test( 'transitive dependencies cascade on selection and on uncheck', () => {
	const app = fixture( [
		{ title: 'Model', options: [
			{ code: 'fallback', default: true },
			{ code: 'a', requires: [ 'b' ] },
		] },
		{ title: 'Extras', multiple: true, options: [
			{ code: 'b', requires: [ 'c' ] },
			{ code: 'c' },
		] },
	] );
	app.change( 'a', true );
	assert.deepEqual( app.codes(), [ 'a', 'b', 'c' ] );
	app.change( 'c', false );
	assert.deepEqual( app.codes(), [ 'fallback' ] );
} );

test( 'cyclic requirements are safely rejected', () => {
	const app = fixture( [
		{ title: 'Model', options: [
			{ code: 'default', default: true },
			{ code: 'a', requires: [ 'b' ] },
		] },
		{ title: 'Extra', multiple: true, options: [
			{ code: 'b', requires: [ 'a' ] },
		] },
	] );
	app.change( 'a', true );
	assert.deepEqual( app.codes(), [ 'default' ] );
} );

test( 'Taycan Cross Turismo requires Offroad and reverts when Offroad is removed', () => {
	const app = fixture( [
		{ title: 'Modell', options: [
			{ code: 'limousine', default: true },
			{ code: 'cross-turismo', requires: [ 'offroad' ] },
		] },
		{ title: 'Pakete', multiple: true, options: [
			{ code: 'offroad' },
			{ code: 'panorama' },
		] },
	] );
	app.change( 'cross-turismo', true );
	assert.ok( app.codes().includes( 'offroad' ) );
	app.change( 'offroad', false );
	assert.deepEqual( app.codes(), [ 'limousine' ] );
} );

test( 'Macan Turbo requires Luftfederung, including share URL restore', () => {
	const definitions = [
		{ title: 'Modell', options: [
			{ code: 'macan', default: true },
			{ code: 'macan-turbo', requires: [ 'luftfederung' ] },
		] },
		{ title: 'Pakete', multiple: true, options: [
			{ code: 'luftfederung' },
			{ code: 'offroad', excludes: [ 'rad-turbo-aero' ] },
		] },
		{ title: 'Räder', options: [
			{ code: 'rad-macan', default: true },
			{ code: 'rad-turbo-aero', excludes: [ 'offroad' ] },
		] },
	];
	const app = fixture( definitions, 'https://example.test/config/?cfg=macan-turbo,rad-turbo-aero' );
	assert.ok( app.codes().includes( 'macan-turbo' ) );
	assert.ok( app.codes().includes( 'luftfederung' ) );
	app.change( 'luftfederung', false );
	assert.ok( app.codes().includes( 'macan' ) );
	assert.ok( ! app.codes().includes( 'macan-turbo' ) );
} );


test( 'exact photo rules follow model + paint changes, with safe fallback', () => {
	const app = fixture( model, 'https://example.test/config/', {
		base: [ { src: 'default-car.jpg', alt: 'Illustrative default' } ],
		rules: [
			{ match: [ 'carrera', 'silver' ], images: [ { src: 'carrera-silver.jpg', alt: 'Carrera silver' } ] },
			{ match: [ 'gts', 'red' ], images: [ { src: 'gts-red.jpg', alt: 'GTS red' } ] },
			{ match: [ 'carrera', 'silver', 'chrono' ], images: [ { src: 'carrera-silver-chrono.jpg' } ] },
		],
	} );
	assert.equal( app.image(), 'carrera-silver.jpg' );
	assert.equal( app.notice(), true );
	app.change( 'chrono', true );
	assert.equal( app.image(), 'carrera-silver-chrono.jpg' );
	app.change( 'gts', true );
	assert.equal( app.image(), 'default-car.jpg' );
	assert.equal( app.notice(), false );
	app.change( 'red', true );
	assert.equal( app.image(), 'gts-red.jpg' );
	assert.equal( app.notice(), true );
	app.change( 'silver', true );
	assert.equal( app.image(), 'default-car.jpg' );
	assert.equal( app.notice(), false );
} );

test( 'Undo, Reset and URL restore re-evaluate photo rules, not stale last-step images', () => {
	const opts = { base: [ { src: 'default.jpg' } ], rules: [
		{ match: [ 'carrera', 'silver' ], images: [ { src: 'carrera.jpg' } ] },
		{ match: [ 'gts', 'red' ], images: [ { src: 'gts-red.jpg' } ] },
	] };
	const shared = fixture( model, 'https://example.test/config/?cfg=gts,red,wheels,sportabgas', opts );
	assert.equal( shared.image(), 'gts-red.jpg' );
	shared.change( 'silver', true );
	assert.equal( shared.image(), 'default.jpg' );
	shared.button( 'undo' );
	assert.equal( shared.image(), 'gts-red.jpg' );
	shared.button( 'reset' );
	assert.equal( shared.image(), 'carrera.jpg' );
} );

test( 'no matching or invalid mapping cannot leak another model photograph', () => {
	const app = fixture( model, 'https://example.test/config/', {
		base: [ { src: 'neutral.jpg' } ],
		rules: [
			{ match: [ 'unknown-code' ], images: [ { src: 'incorrect.jpg' } ] },
			{ match: [ 'gts', 'red' ], images: [ { src: 'other-car.jpg' } ] },
		],
	} );
	assert.equal( app.image(), 'neutral.jpg' );
	assert.equal( app.notice(), false );
} );

test( 'when no default image exists, a matching photo can appear then clears on mismatch', () => {
	const app = fixture( model, 'https://example.test/config/', {
		rules: [
			{ match: [ 'carrera', 'silver' ], images: [ { src: 'car.jpg', alt: 'Real Carrera' } ] },
		],
	} );
	assert.equal( app.image(), 'car.jpg' );
	app.change( 'gts', true );
	assert.equal( app.image(), '' );
	assert.equal( app.notice(), false );
	app.button( 'undo' );
	assert.equal( app.image(), 'car.jpg' );
} );



test( 'photo changes and missing images announce a useful screen reader status', () => {
	const app = fixture( model, 'https://example.test/config/', {
		rules: [
			{ match: [ 'carrera', 'silver' ], images: [
				{ src: 'carrera.jpg', alt: 'Porsche Carrera in silver' },
			] },
		],
	} );
	assert.equal( app.imageStatus(), 'Image 1 of 1: Porsche Carrera in silver' );
	app.change( 'gts', true );
	assert.equal( app.imageStatus(), 'No photo exists for this configuration' );
	app.button( 'undo' );
	assert.equal( app.imageStatus(), 'Image 1 of 1: Porsche Carrera in silver' );
} );


test( 'mobile swipe stays within selected gallery and ignores page scrolling', () => {
	const app = fixture( model, 'https://example.test/config/', {
		base: [ { src: 'fallback.jpg' } ],
		rules: [ { match: [ 'carrera', 'silver' ], images: [
			{ src: 'front.jpg', alt: 'Front' }, { src: 'rear.jpg', alt: 'Rear' },
		] } ],
	} );
	assert.equal( app.image(), 'front.jpg' );
	app.swipe( -110 );
	assert.equal( app.image(), 'rear.jpg' );
	app.swipe( 110 );
	assert.equal( app.image(), 'front.jpg' );
	app.swipe( -110, 110 ); // Vertical scroll must not switch photos.
	assert.equal( app.image(), 'front.jpg' );
	app.swipe( -20 ); // Incidental small touch movement.
	assert.equal( app.image(), 'front.jpg' );
	app.change( 'gts', true );
	assert.equal( app.image(), 'fallback.jpg' );
	app.swipe( -110 ); // No second photo or cross-model leakage.
	assert.equal( app.image(), 'fallback.jpg' );
} );


test( 'photo gallery arrow keys switch preview, selected state and keyboard focus', () => {
	const app = fixture( model, 'https://example.test/config/', {
		rules: [ { match: [ 'carrera', 'silver' ], images: [
			{ src: 'front.jpg', alt: 'Front view' },
			{ src: 'side.jpg', alt: 'Side view' },
			{ src: 'interior.jpg', alt: 'Interior view' },
		] } ],
	} );
	assert.equal( app.photoButtons().length, 3 );
	assert.equal( app.photoButtons()[ 0 ].attrs[ 'aria-current' ], 'true' );
	assert.equal( app.keyThumb( 0, 'Tab' ), false );
	assert.equal( app.image(), 'front.jpg' );
	assert.equal( app.keyThumb( 0, 'ArrowRight' ), true );
	assert.equal( app.image(), 'side.jpg' );
	assert.equal( app.photoButtons()[ 1 ].focused, true );
	assert.equal( app.photoButtons()[ 1 ].attrs[ 'aria-current' ], 'true' );
	assert.equal( app.photoButtons()[ 0 ].attrs[ 'aria-current' ], 'false' );
	assert.equal( app.keyThumb( 1, 'ArrowLeft' ), true );
	assert.equal( app.image(), 'front.jpg' );
	assert.equal( app.keyThumb( 0, 'ArrowLeft' ), true );
	assert.equal( app.image(), 'interior.jpg' );
	assert.equal( app.imageStatus(), 'Image 3 of 3: Interior view' );
} );

test( 'swiping after a gallery becomes unavailable cannot bring back an old variant', () => {
	const app = fixture( model, 'https://example.test/config/', {
		rules: [ { match: [ 'carrera', 'silver' ], images: [
			{ src: 'white-front.jpg' },
			{ src: 'white-rear.jpg' },
		] } ],
	} );
	app.swipe( -110 );
	assert.equal( app.image(), 'white-rear.jpg' );
	app.change( 'gts', true );
	assert.equal( app.image(), '' );
	assert.equal( app.photoHidden(), true );
	app.swipe( -110 );
	assert.equal( app.image(), '' );
	assert.equal( app.photoHidden(), true );
	app.button( 'undo' );
	assert.equal( app.image(), 'white-front.jpg' );
	assert.equal( app.photoHidden(), false );
} );


test( 'broken image automatically picks another verified photo from the same gallery', () => {
	const app = fixture( model, 'https://example.test/config/', {
		rules: [ { match: [ 'carrera', 'silver' ], images: [
			{ src: 'broken-front.jpg', alt: 'Front photo' },
			{ src: 'valid-rear.jpg', alt: 'Rear photo' },
		] } ],
	} );
	assert.equal( app.image(), 'broken-front.jpg' );
	app.imageError();
	assert.equal( app.image(), 'valid-rear.jpg' );
	assert.equal( app.photoHidden(), false );
	assert.equal( app.notice(), true );
	assert.equal( app.imageNotice(), '' );
	assert.equal( app.imageStatus(), 'Image 2 of 2: Rear photo' );
	assert.equal( app.photoButtons()[ 1 ].attrs[ 'aria-current' ], 'true' );
	assert.equal( app.photoButtons()[ 0 ].attrs[ 'aria-current' ], 'false' );
	app.change( 'gts', true );
	assert.equal( app.image(), '' );
	app.swipe( -100 );
	assert.equal( app.image(), '' );
} );

test( 'a failed single image cannot leak back after other model or Undo', () => {
	const app = fixture( model, 'https://example.test/config/', {
		rules: [ { match: [ 'carrera', 'silver' ], images: [ { src: 'broken.jpg' } ] } ],
	} );
	app.imageError();
	assert.equal( app.image(), '' );
	assert.equal( app.photoHidden(), true );
	app.change( 'gts', true );
	assert.equal( app.image(), '' );
	app.button( 'undo' );
	assert.equal( app.image(), 'broken.jpg' ); // Retry, never show another trim.
} );


test( 'automatic fallback in an illustrative gallery keeps the model disclaimer', () => {
	const app = fixture( model, 'https://example.test/config/', {
		base: [ { src: 'fallback-front.jpg' }, { src: 'fallback-rear.jpg' } ],
		rules: [ { match: [ 'gts', 'red' ], images: [ { src: 'gts.jpg' } ] } ],
	} );
	assert.equal( app.notice(), false );
	app.imageError();
	assert.equal( app.image(), 'fallback-rear.jpg' );
	assert.equal( app.photoHidden(), false );
	assert.equal( app.notice(), false );
	assert.equal( app.imageNotice(), 'Preview unavailable' );
} );


test( 'photo gallery status reports count and description for swipe and keyboard', () => {
	const app = fixture( model, 'https://example.test/config/', {
		rules: [ { match: [ 'carrera', 'silver' ], images: [
			{ src: 'front.jpg', alt: 'Front exterior' },
			{ src: 'side.jpg', alt: 'Side exterior' },
			{ src: 'rear.jpg' },
		] } ],
	} );
	assert.equal( app.imageStatus(), 'Image 1 of 3: Front exterior' );
	app.swipe( -110 );
	assert.equal( app.imageStatus(), 'Image 2 of 3: Side exterior' );
	app.keyThumb( 1, 'ArrowRight' );
	assert.equal( app.imageStatus(), 'Image 3 of 3' );
} );


test( 'selected thumbnail scrolls into view without moving document; new gallery resets strip', () => {
	const app = fixture( model, 'https://example.test/config/', {
		base: [ { src: 'fallback.jpg' } ],
		rules: [ { match: [ 'carrera', 'silver' ], images: [
			{ src: '1.jpg' }, { src: '2.jpg' }, { src: '3.jpg' }, { src: '4.jpg' },
		] } ],
	} );
	assert.equal( app.stripScroll(), 0 ); // Initial rendering does not jump.
	app.swipe( -110 );
	assert.ok( app.stripScroll() > 0 );
	app.keyThumb( 1, 'ArrowRight' );
	assert.ok( app.stripScroll() > 0 );
	app.change( 'gts', true );
	assert.equal( app.image(), 'fallback.jpg' );
	assert.equal( app.stripScroll(), 0 ); // Gallery change reveals first thumbnail.
	app.button( 'undo' );
	assert.equal( app.stripScroll(), 0 );
} );

test( 'no mapped photo and no base never claims a standard view is displayed', () => {
	const app = fixture( model, 'https://example.test/config/', {
		rules: [ { match: [ 'carrera', 'silver' ], images: [ { src: 'correct.jpg' } ] } ],
	} );
	assert.equal( app.notice(), true );
	app.change( 'gts', true );
	assert.equal( app.photoHidden(), true );
	assert.equal( app.image(), '' );
	assert.equal( app.notice(), false );
	assert.equal( app.imageNotice(), 'No photo exists for this configuration' );
	assert.equal( app.imageStatus(), 'No photo exists for this configuration' );
	app.button( 'undo' );
	assert.equal( app.image(), 'correct.jpg' );
	assert.equal( app.notice(), true );
} );

test( 'empty legacy gallery exposes an honest missing-photo notice', () => {
	const app = fixture( model );
	assert.equal( app.photoHidden(), true );
	assert.equal( app.image(), '' );
	assert.equal( app.notice(), false );
	assert.equal( app.imageNotice(), 'No photo exists for this configuration' );
	assert.equal( app.imageStatus(), 'No photo exists for this configuration' );
} );

test( 'a real standard fallback retains illustrative disclaimer', () => {
	const app = fixture( model, 'https://example.test/config/', {
		base: [ { src: 'reference.jpg' } ],
		rules: [ { match: [ 'gts', 'red' ], images: [ { src: 'gts.jpg' } ] } ],
	} );
	assert.equal( app.image(), 'reference.jpg' );
	assert.equal( app.notice(), false );
	assert.equal( app.imageNotice(), 'Preview unavailable' );
} );


test( 'all unavailable gallery images show the error without leaking old or wrong car photos', () => {
	const app = fixture( model, 'https://example.test/config/', {
		rules: [ { match: [ 'carrera', 'silver' ], images: [
			{ src: 'broken-front.jpg', alt: 'Front' }, { src: 'broken-rear.jpg', alt: 'Rear' },
		] } ],
	} );
	app.imageError();
	assert.equal( app.image(), 'broken-rear.jpg' );
	app.imageError();
	assert.equal( app.image(), '' );
	assert.equal( app.photoHidden(), true );
	assert.equal( app.notice(), false );
	assert.equal( app.imageStatus(), 'Image could not be loaded' );
	app.swipe( -100 );
	assert.equal( app.image(), '' );
	app.change( 'gts', true );
	assert.equal( app.image(), '' );
	app.button( 'undo' );
	assert.equal( app.image(), 'broken-front.jpg' ); // Intentional retry of same exact mapping.
} );

test( 'automatic recovery skips duplicate broken URLs and never enters an endless loop', () => {
	const app = fixture( model, 'https://example.test/config/', {
		rules: [ { match: [ 'carrera', 'silver' ], images: [
			{ src: 'broken.jpg' }, { src: 'broken.jpg' }, { src: 'valid.jpg' },
		] } ],
	} );
	app.imageError();
	assert.equal( app.image(), 'valid.jpg' );
	assert.equal( app.imageStatus(), 'Image 3 of 3' );
	assert.equal( app.notice(), true );
} );


test( 'a different model gallery clears failure tracking so original photo can retry on Undo', () => {
	const app = fixture( model, 'https://example.test/config/', {
		rules: [
			{ match: [ 'carrera', 'silver' ], images: [
				{ src: 'carrera-first.jpg' }, { src: 'carrera-second.jpg' },
			] },
			{ match: [ 'gts', 'red' ], images: [ { src: 'gts-red.jpg' } ] },
		],
	} );
	app.imageError();
	assert.equal( app.image(), 'carrera-second.jpg' );
	app.change( 'gts', true );
	app.change( 'red', true );
	assert.equal( app.image(), 'gts-red.jpg' );
	app.button( 'undo' );
	assert.equal( app.image(), '' ); // Unknown GTS+silver combo has no fallback.
	app.button( 'undo' );
	assert.equal( app.image(), 'carrera-first.jpg' ); // Original photo may be retried.
	assert.equal( app.photoButtons()[ 0 ].attrs[ 'aria-current' ], 'true' );
} );


test( 'incomplete photo rule entries are filtered without suppressing a valid exact match', () => {
	const app = fixture( model, 'https://example.test/config/', {
		base: [ { src: 'fallback.jpg' } ],
		rules: [ { match: [ 'carrera', 'silver' ], images: [
			null, { src: '' }, { alt: 'missing source' },
			{ src: 'exact-front.jpg', alt: 'Real front' },
			{ src: 'exact-side.jpg', alt: 'Real side' },
		] } ],
	} );
	assert.equal( app.image(), 'exact-front.jpg' );
	assert.equal( app.notice(), true );
	assert.equal( app.photoButtons().length, 2 );
	app.swipe( -110 );
	assert.equal( app.image(), 'exact-side.jpg' );
	assert.equal( app.imageStatus(), 'Image 2 of 2: Real side' );
} );

test( 'a mapping whose every photo is invalid does not masquerade as a verified image', () => {
	const app = fixture( model, 'https://example.test/config/', {
		base: [ { src: 'illustrative.jpg' }, { src: '' } ],
		rules: [
			{ match: [ 'carrera', 'silver' ], images: [ null, { src: '' } ] },
		],
	} );
	assert.equal( app.image(), 'illustrative.jpg' );
	assert.equal( app.notice(), false );
	assert.equal( app.photoButtons().length, 0 );
} );

test( 'removed gallery buttons cannot restore a photograph from the prior car', () => {
	const app = fixture( model, 'https://example.test/config/', {
		base: [ { src: 'reference.jpg' } ],
		rules: [ { match: [ 'carrera', 'silver' ], images: [
			{ src: 'carrera-front.jpg' }, { src: 'carrera-back.jpg' },
		] } ],
	} );
	const oldButtons = app.photoButtonsSnapshot();
	app.change( 'gts', true );
	assert.equal( app.image(), 'reference.jpg' );
	oldButtons[ 1 ].events.click();
	assert.equal( app.image(), 'reference.jpg' );
	let prevented = false;
	oldButtons[ 0 ].events.keydown( { key: 'ArrowRight', preventDefault() { prevented = true; } } );
	assert.equal( prevented, false );
	assert.equal( app.image(), 'reference.jpg' );
	app.button( 'undo' );
	assert.equal( app.image(), 'carrera-front.jpg' );
} );


test( 'touch gestures track one finger and ignore a different finger ending', () => {
	const app = fixture( model, 'https://example.test/config/', {
		rules: [ { match: [ 'carrera', 'silver' ], images: [
			{ src: 'first.jpg' }, { src: 'second.jpg' },
		] } ],
	} );
	app.startTouches( [ { identifier: 7, clientX: 100, clientY: 100 } ] );
	app.endTouches( [ { identifier: 9, clientX: 0, clientY: 100 } ] );
	assert.equal( app.image(), 'first.jpg' );
	app.endTouches( [ { identifier: 7, clientX: 0, clientY: 100 } ] );
	assert.equal( app.image(), 'first.jpg' ); // The unrelated touchend cleared the origin.
	app.startTouches( [ { identifier: 7, clientX: 100, clientY: 100 } ] );
	app.endTouches( [ { identifier: 7, clientX: 0, clientY: 100 } ] );
	assert.equal( app.image(), 'second.jpg' );
} );

test( 'multitouch and empty touchend do not change photo or leave a delayed swipe', () => {
	const app = fixture( model, 'https://example.test/config/', {
		rules: [ { match: [ 'carrera', 'silver' ], images: [
			{ src: 'one.jpg' }, { src: 'two.jpg' },
		] } ],
	} );
	app.startTouches( [ { identifier: 1, clientX: 120, clientY: 80 } ] );
	app.startTouches( [
		{ identifier: 1, clientX: 120, clientY: 80 },
		{ identifier: 2, clientX: 20, clientY: 80 },
	] );
	app.endTouches( [ { identifier: 1, clientX: 0, clientY: 80 } ] );
	assert.equal( app.image(), 'one.jpg' );
	app.startTouches( [ { identifier: 1, clientX: 120, clientY: 80 } ] );
	app.endTouches( [] );
	app.endTouches( [ { identifier: 1, clientX: 0, clientY: 80 } ] );
	assert.equal( app.image(), 'one.jpg' );
} );


test( 'old image-source configurators still show a standard photo if chosen photo entry is invalid', () => {
	const app = fixture( [
		{ imageSource: true, title: 'Farbe', options: [
			{ code: 'silver', default: true, images: [ { src: '' }, null ] },
			{ code: 'red', images: [ { src: 'real-red.jpg', alt: 'Real red car' } ] },
		] },
	], 'https://example.test/legacy/', {
		base: [ { src: 'standard.jpg', alt: 'Standard example' } ],
	} );
	assert.equal( app.image(), 'standard.jpg' );
	assert.equal( app.notice(), false );
	app.change( 'red', true );
	assert.equal( app.image(), 'real-red.jpg' );
	assert.equal( app.notice(), true );
	app.button( 'undo' );
	assert.equal( app.image(), 'standard.jpg' );
	assert.equal( app.notice(), false );
} );


test( 'selected photo navigation respects reduced-motion browser preference', () => {
	const gallery = [ { src: 'front.jpg' }, { src: 'back.jpg' } ];
	const reduced = fixture( model, 'https://example.test/config/', {
		reducedMotion: true,
		rules: [ { match: [ 'carrera', 'silver' ], images: gallery } ],
	} );
	reduced.swipe( -110 );
	assert.equal( reduced.image(), 'back.jpg' );
	assert.equal( reduced.stripScrollBehavior(), 'auto' );
	const animated = fixture( model, 'https://example.test/config/', {
		rules: [ { match: [ 'carrera', 'silver' ], images: gallery } ],
	} );
	animated.swipe( -110 );
	assert.equal( animated.stripScrollBehavior(), 'smooth' );
} );


test( 'visible gallery arrows and counter work only when multiple verified photos exist', () => {
	const app = fixture( model, 'https://example.test/config/', {
		rules: [ { match: [ 'carrera', 'silver' ], images: [
			{ src: 'front.jpg' }, { src: 'rear.jpg' }, { src: 'cabin.jpg' },
		] } ],
	} );
	assert.equal( app.galleryControlsHidden(), false );
	assert.equal( app.galleryCount(), 'Image 1 of 3' );
	app.button( 'next' );
	assert.equal( app.image(), 'rear.jpg' );
	assert.equal( app.galleryCount(), 'Image 2 of 3' );
	app.button( 'prev' );
	assert.equal( app.image(), 'front.jpg' );
	app.button( 'prev' );
	assert.equal( app.image(), 'cabin.jpg' );
	assert.equal( app.galleryCount(), 'Image 3 of 3' );
	app.change( 'gts', true );
	assert.equal( app.galleryControlsHidden(), true );
	assert.equal( app.galleryCount(), '' );
	app.button( 'next' );
	assert.equal( app.image(), '' );
} );

test( 'gallery arrows skip a broken photo and hide after only one image is usable', () => {
	const app = fixture( model, 'https://example.test/config/', {
		rules: [ { match: [ 'carrera', 'silver' ], images: [
			{ src: 'bad.jpg' }, { src: 'good.jpg' }, { src: 'other.jpg' },
		] } ],
	} );
	app.imageError();
	assert.equal( app.image(), 'good.jpg' );
	app.button( 'prev' );
	assert.equal( app.image(), 'other.jpg' );
	app.button( 'prev' );
	assert.equal( app.image(), 'good.jpg' );
	app.imageError(); // Only other.jpg is still healthy.
	assert.equal( app.image(), 'other.jpg' );
	assert.equal( app.galleryControlsHidden(), true );
} );


test( 'editor-supplied German photo counter appears in gallery status and visual badge', () => {
	const app = fixture( model, 'https://example.test/config/', {
		countText: 'Bild %1$d von %2$d',
		rules: [ { match: [ 'carrera', 'silver' ], images: [ { src: 'vorne.jpg', alt: 'Vorne' }, { src: 'hinten.jpg', alt: 'Hinten' } ] } ],
	} );
	assert.equal( app.galleryCount(), 'Bild 1 von 2' );
	app.button( 'next' );
	assert.equal( app.imageStatus(), 'Bild 2 von 2: Hinten' );
	assert.equal( app.galleryCount(), 'Bild 2 von 2' );
} );


test( 'failed photo thumbnail is disabled and ignored by queued click or keyboard event', () => {
	const app = fixture( model, 'https://example.test/config/', {
		rules: [ { match: [ 'carrera', 'silver' ], images: [
			{ src: 'failed-front.jpg' }, { src: 'valid-side.jpg' }, { src: 'valid-rear.jpg' },
		] } ],
	} );
	app.imageError();
	assert.equal( app.image(), 'valid-side.jpg' );
	assert.equal( app.photoButtons()[ 0 ].disabled, true );
	assert.equal( app.photoButtons()[ 1 ].disabled, false );
	app.clickThumb( 0 );
	assert.equal( app.image(), 'valid-side.jpg' );
	assert.equal( app.keyThumb( 0, 'ArrowRight' ), false );
	assert.equal( app.image(), 'valid-side.jpg' );
	app.button( 'prev' );
	assert.equal( app.image(), 'valid-rear.jpg' );
	assert.equal( app.photoButtons()[ 0 ].disabled, true );
	app.change( 'gts', true );
	app.button( 'undo' );
	assert.equal( app.image(), 'failed-front.jpg' ); // Gallery change resets failures.
	assert.equal( app.photoButtons()[ 0 ].disabled, false );
} );

test( 'Home and End navigate first and last healthy photos with focused thumbnails', () => {
	const app = fixture( model, 'https://example.test/config/', {
		rules: [ { match: [ 'carrera', 'silver' ], images: [
			{ src: 'front.jpg' }, { src: 'side.jpg' }, { src: 'rear.jpg' }, { src: 'cabin.jpg' },
		] } ],
	} );
	assert.equal( app.keyThumb( 0, 'End' ), true );
	assert.equal( app.image(), 'cabin.jpg' );
	assert.equal( app.photoButtons()[ 3 ].focused, true );
	assert.equal( app.keyThumb( 3, 'Home' ), true );
	assert.equal( app.image(), 'front.jpg' );
	app.imageError(); // First image failed, second is shown.
	assert.equal( app.image(), 'side.jpg' );
	assert.equal( app.keyThumb( 1, 'Home' ), true );
	assert.equal( app.image(), 'side.jpg' ); // Skip failed front.
	assert.equal( app.keyThumb( 1, 'End' ), true );
	assert.equal( app.image(), 'cabin.jpg' );
} );


test( 'all failed photo requests offer a recoverable same-variant retry action', () => {
	const app = fixture( model, 'https://example.test/config/', {
		rules: [ { match: [ 'carrera', 'silver' ], images: [
			{ src: 'front.jpg', alt: 'Front' }, { src: 'rear.jpg', alt: 'Rear' },
		] } ],
	} );
	assert.equal( app.retryVisible(), false );
	app.imageError();
	assert.equal( app.image(), 'rear.jpg' );
	assert.equal( app.retryVisible(), false );
	app.imageError();
	assert.equal( app.image(), '' );
	assert.equal( app.retryVisible(), true );
	assert.equal( app.photoHidden(), true );
	assert.equal( app.photoButtons()[ 0 ].disabled, true );
	assert.equal( app.photoButtons()[ 1 ].disabled, true );
	app.button( 'retry' );
	assert.equal( app.image(), 'front.jpg' );
	assert.equal( app.retryVisible(), false );
	assert.equal( app.photoButtons()[ 0 ].disabled, false );
	assert.equal( app.galleryCount(), 'Image 1 of 2' );
} );

test( 'no-photo configurations do not show the network-error retry action', () => {
	const app = fixture( model, 'https://example.test/config/', {
		rules: [ { match: [ 'gts', 'red' ], images: [ { src: 'gts-red.jpg' } ] } ],
	} );
	assert.equal( app.image(), '' );
	assert.equal( app.retryVisible(), false );
	app.button( 'retry' );
	assert.equal( app.image(), '' );
	assert.equal( app.retryVisible(), false );
	app.change( 'gts', true );
	app.change( 'red', true );
	assert.equal( app.image(), 'gts-red.jpg' );
	assert.equal( app.retryVisible(), false );
} );


test( 'thumb CDN failure retries full-size photo only once then shows a number', () => {
	const app = fixture( model, 'https://example.test/config/', {
		rules: [ { match: [ 'carrera', 'silver' ], images: [
			{ src: 'full-front.jpg', thumb: 'bad-thumb.jpg', alt: 'Front' },
			{ src: 'full-rear.jpg', alt: 'Rear' },
		] } ],
	} );
	const thumb = app.photoButtons()[ 0 ];
	const image = thumb.children[ 0 ];
	assert.equal( image.src, 'bad-thumb.jpg' );
	image.events.error();
	assert.equal( image.src, 'full-front.jpg' );
	assert.equal( thumb.className, 'tfv-cfg__thumb' );
	image.events.error();
	assert.equal( image.src, '' );
	assert.ok( thumb.className.includes( 'tfv-cfg__thumb--placeholder' ) );
	assert.equal( thumb.textContent, '1' );
	assert.equal( app.image(), 'full-front.jpg' );
	app.clickThumb( 1 );
	assert.equal( app.image(), 'full-rear.jpg' );
} );

test( 'when no separate thumbnail exists one network failure shows a numbered view', () => {
	const app = fixture( model, 'https://example.test/config/', {
		rules: [ { match: [ 'carrera', 'silver' ], images: [
			{ src: 'image-one.jpg' }, { src: 'image-two.jpg' },
		] } ],
	} );
	const thumb = app.photoButtons()[ 0 ];
	const pic = thumb.children[ 0 ];
	pic.events.error();
	assert.equal( pic.src, '' );
	assert.ok( thumb.className.includes( 'tfv-cfg__thumb--placeholder' ) );
	assert.equal( thumb.textContent, '1' );
	assert.equal( app.image(), 'image-one.jpg' ); // Thumb errors don't alter main-stage state.
} );


test( 'untrusted share parameters cannot accidentally resolve built-in object keys', () => {
	const app = fixture( model, 'https://example.test/config/?cfg=constructor,toString,__proto__' );
	assert.deepEqual( app.codes(), [ 'carrera', 'silver', 'wheels' ] );
	app.change( 'gts', true );
	assert.ok( app.codes().includes( 'gts' ) );
} );

test( 'editor-defined option codes matching object property names are safe', () => {
	const custom = [
		{ title: 'Model', options: [
			{ code: 'constructor', default: true }, { code: 'toString' },
		] },
		{ title: 'Paint', options: [
			{ code: '__proto__', default: true }, { code: 'weiss' },
		] },
	];
	const app = fixture( custom, 'https://example.test/config/?cfg=toString,weiss', {
		rules: [ { match: [ 'toString', 'weiss' ], images: [ { src: 'verified-combo.jpg' } ] } ],
	} );
	assert.deepEqual( app.codes(), [ 'toString', 'weiss' ] );
	assert.equal( app.image(), 'verified-combo.jpg' );
	app.change( '__proto__', true );
	assert.deepEqual( app.codes(), [ 'toString', '__proto__' ] );
	assert.equal( app.image(), '' );
} );
