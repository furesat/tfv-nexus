import { __ } from '@wordpress/i18n';
import { InspectorControls, useBlockProps } from '@wordpress/block-editor';
import { PanelBody, TextControl, Button, RangeControl, SelectControl } from '@wordpress/components';

const TEXT_KEYS = [
    [ 'heading', 'Section title' ], [ 'intro', 'Intro text' ],
    [ 'arrivalLabel', 'Arrival label' ], [ 'departureLabel', 'Departure label' ],
    [ 'guestsLabel', 'Guests label' ], [ 'roomLabel', 'Room label' ],
    [ 'extrasLabel', 'Extras label' ], [ 'totalLabel', 'Total label' ],
    [ 'nightsLabel', 'Nights label' ], [ 'calculateLabel', 'Calculate label' ],
    [ 'invalidLabel', 'Invalid date message' ], [ 'capacityLabel', 'Capacity error message' ],
    [ 'disclaimer', 'Demo disclaimer' ],
];

export default function Edit( { attributes: a, setAttributes } ) {
    const props = useBlockProps( { className: 'tfv-stay-estimator' } );
    const rooms = Array.isArray( a.roomOptions ) ? a.roomOptions : [];
    const extras = Array.isArray( a.extraOptions ) ? a.extraOptions : [];
    const setItem = ( key, index, patch ) => {
        const next = [ ...( Array.isArray( a[ key ] ) ? a[ key ] : [] ) ];
        next[ index ] = { ...next[ index ], ...patch };
        setAttributes( { [ key ]: next } );
    };
    const dropItem = ( key, index ) => setAttributes( {
        [ key ]: a[ key ].filter( ( _, i ) => i !== index ),
    } );
    return (
        <>
            <InspectorControls>
                <PanelBody title={ __( 'Room categories', 'tfv-dynamic-studio' ) } initialOpen={ true }>
                    { rooms.map( ( room, index ) => (
                        <div key={ index } style={ { borderBottom: '1px solid #aaa', marginBottom: '16px', paddingBottom: '16px' } }>
                            <TextControl label={ __( 'Name', 'tfv-dynamic-studio' ) }
                                value={ room.name || '' } onChange={ ( name ) => setItem( 'roomOptions', index, { name } ) } />
                            <TextControl label={ __( 'Nightly room price', 'tfv-dynamic-studio' ) }
                                type="number" min="0" value={ room.price ?? 0 }
                                onChange={ ( price ) => setItem( 'roomOptions', index, { price: Number( price ) || 0 } ) } />
                            <RangeControl label={ __( 'Maximum guests', 'tfv-dynamic-studio' ) }
                                value={ Number( room.maxGuests ) || 1 } min={ 1 } max={ 12 }
                                onChange={ ( maxGuests ) => setItem( 'roomOptions', index, { maxGuests } ) } />
                            <TextControl label={ __( 'Small specification note', 'tfv-dynamic-studio' ) }
                                value={ room.note || '' } onChange={ ( note ) => setItem( 'roomOptions', index, { note } ) } />
                            <Button variant="tertiary" isDestructive onClick={ () => dropItem( 'roomOptions', index ) }>
                                { __( 'Remove room', 'tfv-dynamic-studio' ) }
                            </Button>
                        </div>
                    ) ) }
                    <Button variant="secondary" disabled={ rooms.length >= 15 }
                        onClick={ () => setAttributes( { roomOptions: [ ...rooms, { name: 'Zimmer', price: 100, maxGuests: 2, note: '' } ] } ) }>
                        { __( 'Add room category', 'tfv-dynamic-studio' ) }
                    </Button>
                </PanelBody>
                <PanelBody title={ __( 'Optional extras', 'tfv-dynamic-studio' ) } initialOpen={ false }>
                    { extras.map( ( extra, index ) => (
                        <div key={ index } style={ { borderBottom: '1px solid #aaa', marginBottom: '12px', paddingBottom: '12px' } }>
                            <TextControl label={ __( 'Extra name', 'tfv-dynamic-studio' ) } value={ extra.name || '' }
                                onChange={ ( name ) => setItem( 'extraOptions', index, { name } ) } />
                            <TextControl label={ __( 'Price per guest per night', 'tfv-dynamic-studio' ) } type="number" min="0"
                                value={ extra.price ?? 0 }
                                onChange={ ( price ) => setItem( 'extraOptions', index, { price: Number( price ) || 0 } ) } />
                            <Button variant="tertiary" isDestructive onClick={ () => dropItem( 'extraOptions', index ) }>
                                { __( 'Remove extra', 'tfv-dynamic-studio' ) }
                            </Button>
                        </div>
                    ) ) }
                    <Button variant="secondary" disabled={ extras.length >= 10 }
                        onClick={ () => setAttributes( { extraOptions: [ ...extras, { name: 'Zusatzleistung', price: 10 } ] } ) }>
                        { __( 'Add extra', 'tfv-dynamic-studio' ) }
                    </Button>
                </PanelBody>
                <PanelBody title={ __( 'Pricing constraints', 'tfv-dynamic-studio' ) } initialOpen={ false }>
                    <TextControl label={ __( 'ISO currency (e.g. EUR)', 'tfv-dynamic-studio' ) } value={ a.currency }
                        onChange={ ( currency ) => setAttributes( { currency: currency.toUpperCase().slice( 0, 3 ) } ) } />
                    <SelectControl label={ __( 'Number formatting locale', 'tfv-dynamic-studio' ) } value={ a.locale }
                        options={ [
                            { label: 'Deutsch (AT)', value: 'de-AT' },
                            { label: 'Deutsch (DE)', value: 'de-DE' },
                            { label: 'Türkçe (TR)', value: 'tr-TR' },
                            { label: 'English', value: 'en-GB' },
                            { label: 'Français', value: 'fr-FR' },
                            { label: 'Hrvatski', value: 'hr-HR' },
                        ] }
                        onChange={ ( locale ) => setAttributes( { locale } ) } />
                    <RangeControl label={ __( 'Maximum stay (nights)', 'tfv-dynamic-studio' ) }
                        value={ a.maxNights } min={ 1 } max={ 60 } onChange={ ( maxNights ) => setAttributes( { maxNights } ) } />
                </PanelBody>
                <PanelBody title={ __( 'Visitor-facing copy', 'tfv-dynamic-studio' ) } initialOpen={ false }>
                    { TEXT_KEYS.map( ( [ key, label ] ) => (
                        <TextControl key={ key } label={ __( label, 'tfv-dynamic-studio' ) }
                            value={ a[ key ] || '' } onChange={ ( value ) => setAttributes( { [ key ]: value } ) } />
                    ) ) }
                </PanelBody>
            </InspectorControls>
            <div { ...props }>
                <div className="tfv-stay-estimator__intro">
                    <strong>{ a.heading }</strong>
                    <p>{ a.intro }</p>
                </div>
                <div className="tfv-stay-estimator__preview">
                    <p>{ a.arrivalLabel } / { a.departureLabel } / { a.guestsLabel }</p>
                    <strong>{ a.roomLabel }</strong>
                    { rooms.map( ( room, index ) => (
                        <p key={ index }>{ room.name } · { room.note } · { room.price } { a.currency } / { a.nightsLabel }</p>
                    ) ) }
                    <strong>{ a.extrasLabel }</strong>
                    { extras.map( ( extra, index ) => (
                        <p key={ index }>{ extra.name } · { extra.price } { a.currency }</p>
                    ) ) }
                </div>
                <p className="tfv-stay-estimator__notice">{ a.disclaimer }</p>
            </div>
        </>
    );
}
