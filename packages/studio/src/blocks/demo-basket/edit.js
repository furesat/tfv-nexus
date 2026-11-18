import { __ } from '@wordpress/i18n';
import { InspectorControls, MediaUpload, MediaUploadCheck, useBlockProps } from '@wordpress/block-editor';
import { PanelBody, Button, TextControl, SelectControl } from '@wordpress/components';

const COPY = [
    [ 'heading', 'Heading' ], [ 'intro', 'Introduction' ],
    [ 'cartLabel', 'Basket open label' ], [ 'addLabel', 'Add label' ],
    [ 'removeLabel', 'Remove label' ], [ 'emptyLabel', 'Empty message' ],
    [ 'totalLabel', 'Total label' ], [ 'closeLabel', 'Close label' ],
    [ 'disclaimer', 'Required demo disclaimer' ],
];

export default function Edit( { attributes: a, setAttributes } ) {
    const items = Array.isArray( a.items ) ? a.items : [];
    const props = useBlockProps( { className: 'tfv-demo-basket' } );
    const setItem = ( index, patch ) => {
        const next = [ ...items ];
        next[ index ] = { ...next[ index ], ...patch };
        setAttributes( { items: next } );
    };
    const move = ( index, direction ) => {
        const to = index + direction;
        if ( to < 0 || to >= items.length ) return;
        const next = [ ...items ];
        const [ item ] = next.splice( index, 1 );
        next.splice( to, 0, item );
        setAttributes( { items: next } );
    };
    return (
        <>
            <InspectorControls>
                <PanelBody title={ __( 'Editable menu/products', 'tfv-dynamic-studio' ) } initialOpen={ true }>
                    { items.map( ( item, index ) => (
                        <div key={ index } style={ { borderBottom: '1px solid #999', paddingBottom: '16px', marginBottom: '16px' } }>
                            <strong>{ index + 1 }. { item.name }</strong>
                            <TextControl label={ __( 'Name', 'tfv-dynamic-studio' ) } value={ item.name || '' }
                                onChange={ ( name ) => setItem( index, { name } ) } />
                            <TextControl label={ __( 'Category', 'tfv-dynamic-studio' ) } value={ item.category || '' }
                                onChange={ ( category ) => setItem( index, { category } ) } />
                            <TextControl label={ __( 'Description', 'tfv-dynamic-studio' ) } value={ item.description || '' }
                                onChange={ ( description ) => setItem( index, { description } ) } />
                            <TextControl label={ __( 'Illustrative unit price', 'tfv-dynamic-studio' ) } type="number" min="0"
                                value={ item.price ?? 0 } onChange={ ( price ) => setItem( index, { price: Number( price ) || 0 } ) } />
                            <MediaUploadCheck>
                                <MediaUpload allowedTypes={ [ 'image' ] } value={ Number( item.imageId ) || 0 }
                                    onSelect={ ( media ) => setItem( index, { imageId: media.id || 0, imageUrl: media.url || '', imageAlt: media.alt || item.imageAlt || '' } ) }
                                    render={ ( { open } ) => <Button variant="secondary" onClick={ open }>
                                        { item.imageId ? __( 'Replace image', 'tfv-dynamic-studio' ) : __( 'Choose image', 'tfv-dynamic-studio' ) }
                                    </Button> }
                                />
                            </MediaUploadCheck>
                            <TextControl label={ __( 'Image alternative text', 'tfv-dynamic-studio' ) }
                                value={ item.imageAlt || '' } onChange={ ( imageAlt ) => setItem( index, { imageAlt } ) } />
                            <div style={ { display: 'flex', gap: '5px', marginTop: '6px' } }>
                                <Button variant="secondary" disabled={ index === 0 } onClick={ () => move( index, -1 ) }>{ __( 'Up', 'tfv-dynamic-studio' ) }</Button>
                                <Button variant="secondary" disabled={ index >= items.length - 1 } onClick={ () => move( index, 1 ) }>{ __( 'Down', 'tfv-dynamic-studio' ) }</Button>
                                <Button variant="tertiary" isDestructive onClick={ () => setAttributes( { items: items.filter( ( _, i ) => i !== index ) } ) }>{ __( 'Remove', 'tfv-dynamic-studio' ) }</Button>
                            </div>
                        </div>
                    ) ) }
                    <Button variant="secondary" disabled={ items.length >= 40 }
                        onClick={ () => setAttributes( { items: [ ...items, { name: 'Neuer Artikel', category: '', description: '', price: 0, imageId: 0, imageUrl: '', imageAlt: '' } ] } ) }>
                        { __( 'Add item', 'tfv-dynamic-studio' ) }
                    </Button>
                </PanelBody>
                <PanelBody title={ __( 'Prices and language', 'tfv-dynamic-studio' ) } initialOpen={ false }>
                    <TextControl label={ __( 'ISO currency', 'tfv-dynamic-studio' ) } value={ a.currency }
                        onChange={ ( currency ) => setAttributes( { currency: currency.toUpperCase().slice( 0, 3 ) } ) } />
                    <SelectControl label={ __( 'Locale', 'tfv-dynamic-studio' ) } value={ a.locale }
                        options={ [
                            { value: 'de-AT', label: 'Deutsch (AT)' },
                            { value: 'de-DE', label: 'Deutsch (DE)' },
                            { value: 'tr-TR', label: 'Türkçe (TR)' },
                            { value: 'en-GB', label: 'English' },
                            { value: 'fr-FR', label: 'Français' },
                        ] } onChange={ ( locale ) => setAttributes( { locale } ) } />
                </PanelBody>
                <PanelBody title={ __( 'Visitor labels', 'tfv-dynamic-studio' ) } initialOpen={ false }>
                    { COPY.map( ( [ key, label ] ) => (
                        <TextControl key={ key } label={ __( label, 'tfv-dynamic-studio' ) } value={ a[ key ] || '' }
                            onChange={ ( value ) => setAttributes( { [ key ]: value } ) } />
                    ) ) }
                </PanelBody>
            </InspectorControls>
            <section { ...props }>
                <div className="tfv-demo-basket__header"><h2>{ a.heading }</h2><p>{ a.intro }</p></div>
                <p>{ a.cartLabel }</p>
                <div className="tfv-demo-basket__grid">
                    { items.map( ( item, i ) => (
                        <article key={ i } className="tfv-demo-basket__item">
                            { item.imageUrl && <img src={ item.imageUrl } alt={ item.imageAlt || '' } /> }
                            <small>{ item.category }</small>
                            <h3>{ item.name }</h3>
                            <p>{ item.description }</p>
                            <strong>{ item.price } { a.currency }</strong>
                            <p>{ a.addLabel }</p>
                        </article>
                    ) ) }
                </div>
                <p className="tfv-demo-basket__notice">{ a.disclaimer }</p>
            </section>
        </>
    );
}
