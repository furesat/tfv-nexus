/**
 * Native card→stay-estimator progressive selection regression.
 * Node-only DOM fixtures exercise the real frontend script without network or WordPress.
 * Run: node --test tests/js/estimator-room-preselect.test.mjs
 */
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { test } from 'node:test';
import { runInNewContext } from 'node:vm';

const source = readFileSync( new URL( '../../src/blocks/stay-estimator/view.js', import.meta.url ), 'utf8' );

function fixture( { names = [ 'Lärchenkammer', 'Schneefenster', 'Gipfelstube' ], capacities = [ 2, 2, 4 ], guests = 1 } = {} ) {
    const documentHandlers = {};
    const fields = {};
    const formField = ( value = '' ) => ( {
        value,
        min: '',
        textContent: '',
        addEventListener() {},
    } );
    fields[ '[data-tfv-arrival]' ] = formField();
    fields[ '[data-tfv-departure]' ] = formField();
    fields[ '[data-tfv-guests]' ] = formField( String( guests ) );
    fields[ '[data-tfv-total]' ] = formField();
    fields[ '[data-tfv-message]' ] = formField();
    fields[ '[data-tfv-detail]' ] = formField();
    const rooms = names.map( ( name, index ) => ( {
        value: String( index ),
        checked: index === 0,
        disabled: false,
        dataset: { tfvRoomName: name },
        listeners: {},
        closest() { return { setAttribute() {} }; },
        addEventListener( type, callback ) { this.listeners[ type ] = callback; },
        dispatchEvent( event ) { this.lastEvent = event; this.listeners[ event.type ]?.(); },
        focus() { this.focused = true; },
    } ) );
    const root = {
        id: 'acht-stay-preview',
        dataset: { tfvConfig: JSON.stringify( {
            rooms: names.map( ( name, index ) => ( { name, price: 100 + index * 50, maxGuests: capacities[ index ] } ) ),
            extras: [],
            maxNights: 21,
            invalidLabel: 'Bitte Reisedaten wählen',
            capacityLabel: 'Keine passende Kategorie',
        } ) },
        querySelector( selector ) { return fields[ selector ] || null; },
        querySelectorAll( selector ) { return selector === '[data-tfv-room]' ? rooms : []; },
    };
    const document = {
        readyState: 'complete',
        addEventListener( type, callback ) { documentHandlers[ type ] = callback; },
        querySelectorAll( selector ) { return selector === '[data-tfv-stay-estimator]' ? [ root ] : []; },
    };
    class MockEvent {
        constructor( type, options ) { this.type = type; this.bubbles = options?.bubbles; }
    }
    runInNewContext( source, { document, Event: MockEvent } );
    function click( name, { href = '#acht-stay-preview', modifier = false } = {} ) {
        const card = { dataset: { tfvEstimatorRoom: name } };
        const link = {
            getAttribute( key ) { return key === 'href' ? href : null; },
            closest( selector ) { return selector === '[data-tfv-estimator-room]' ? card : null; },
        };
        documentHandlers.click( {
            target: { closest( selector ) { return selector === 'a[href^="#"]' ? link : null; } },
            button: 0,
            ctrlKey: modifier,
            defaultPrevented: false,
        } );
    }
    return { rooms, click, root, fields };
}

test( 'same-page named card selects the exact room with a native change and focus', () => {
    const f = fixture();
    f.click( 'Schneefenster' );
    assert.equal( f.rooms[ 1 ].checked, true );
    assert.equal( f.rooms[ 1 ].lastEvent.type, 'change' );
    assert.equal( f.rooms[ 1 ].lastEvent.bubbles, true );
    assert.equal( f.rooms[ 1 ].focused, true );
} );

test( 'a wrong anchor or missing room name preserves the existing selection', () => {
    const f = fixture();
    f.click( 'Gipfelstube', { href: '#other-estimator' } );
    f.click( 'Not a room' );
    assert.equal( f.rooms[ 0 ].checked, true );
    assert.equal( f.rooms[ 2 ].lastEvent, undefined );
} );

test( 'duplicate names fail closed rather than selecting an arbitrary card', () => {
    const f = fixture( { names: [ 'Standard', 'Standard', 'Suite' ] } );
    f.rooms[ 0 ].checked = false;
    f.rooms[ 2 ].checked = true;
    f.click( 'Standard' );
    assert.equal( f.rooms[ 2 ].checked, true );
    assert.equal( f.rooms[ 0 ].lastEvent, undefined );
} );

test( 'duplicate room labels still fail closed when only one is eligible', () => {
    const f = fixture( { names: [ 'Standard', 'Standard', 'Suite' ], capacities: [ 2, 4, 4 ], guests: 4 } );
    assert.equal( f.rooms[ 0 ].disabled, true );
    f.rooms[ 1 ].checked = false;
    f.rooms[ 2 ].checked = true;
    f.click( 'Standard' );
    assert.equal( f.rooms[ 2 ].checked, true );
    assert.equal( f.rooms[ 1 ].lastEvent, undefined );
} );

test( 'room above guest capacity is not selected', () => {
    const f = fixture( { guests: 4 } );
    assert.equal( f.rooms[ 0 ].disabled, true );
    f.click( 'Lärchenkammer' );
    assert.equal( f.rooms[ 2 ].checked, true );
    assert.equal( f.rooms[ 0 ].lastEvent, undefined );
} );

test( 'modified click stays untouched for normal browser tab navigation', () => {
    const f = fixture();
    f.click( 'Gipfelstube', { modifier: true } );
    assert.equal( f.rooms[ 0 ].checked, true );
} );
