import { __ } from '@wordpress/i18n';
import { InspectorControls, MediaUpload, MediaUploadCheck, useBlockProps } from '@wordpress/block-editor';
import { PanelBody, Button, TextControl } from '@wordpress/components';

const COPY = [
    [ 'heading', 'Heading' ],
    [ 'intro', 'Introduction' ],
    [ 'searchLabel', 'Search label' ],
    [ 'searchPlaceholder', 'Search placeholder' ],
    [ 'categoryLabel', 'Category label' ],
    [ 'allLabel', 'All categories label' ],
    [ 'detailLabel', 'Details label' ],
    [ 'emptyLabel', 'No-results message' ],
    [ 'resultsLabel', 'Results label' ],
    [ 'disclaimer', 'Source/illustration disclaimer' ],
];

export default function Edit( { attributes: a, setAttributes } ) {
    const items = Array.isArray( a.items ) ? a.items : [];
    const props = useBlockProps( { className: 'tfv-collection-explorer' } );
    const changeItem = ( index, patch ) => {
        const next = [ ...items ];
        next[ index ] = { ...next[ index ], ...patch };
        setAttributes( { items: next } );
    };
    const moveItem = ( index, to ) => {
        if ( to < 0 || to >= items.length ) return;
        const next = [ ...items ];
        const [ chosen ] = next.splice( index, 1 );
        next.splice( to, 0, chosen );
        setAttributes( { items: next } );
    };
    return (
        <>
            <InspectorControls>
                <PanelBody title={ __( 'Collection entries', 'tfv-dynamic-studio' ) } initialOpen={ true }>
                    { items.map( ( item, index ) => (
                        <div key={ index } style={ { borderBottom: '1px solid #999', paddingBottom: '16px', marginBottom: '16px' } }>
                            <strong>{ ( index + 1 ) + '. ' + ( item.name || 'Objekt' ) }</strong>
                            <TextControl label={ __( 'Name', 'tfv-dynamic-studio' ) } value={ item.name || '' } onChange={ ( name ) => changeItem( index, { name } ) } />
                            <TextControl label={ __( 'Category', 'tfv-dynamic-studio' ) } value={ item.category || '' } onChange={ ( category ) => changeItem( index, { category } ) } />
                            <TextControl label={ __( 'Description', 'tfv-dynamic-studio' ) } value={ item.description || '' } onChange={ ( description ) => changeItem( index, { description } ) } />
                            <TextControl label={ __( 'Optional price / classification label', 'tfv-dynamic-studio' ) } value={ item.priceLabel || '' } onChange={ ( priceLabel ) => changeItem( index, { priceLabel } ) } />
                            <TextControl label={ __( 'Photo copyright / source credit', 'tfv-dynamic-studio' ) } value={ item.credit || '' } onChange={ ( credit ) => changeItem( index, { credit } ) } />
                            <MediaUploadCheck>
                                <MediaUpload allowedTypes={ [ 'image' ] } value={ Number( item.imageId ) || 0 }
                                    onSelect={ ( media ) => changeItem( index, { imageId: media.id || 0, imageUrl: media.url || '', imageAlt: media.alt || item.imageAlt || '' } ) }
                                    render={ ( { open } ) => (
                                        <Button variant="secondary" onClick={ open }>
                                            { item.imageId ? __( 'Replace photo', 'tfv-dynamic-studio' ) : __( 'Select photo', 'tfv-dynamic-studio' ) }
                                        </Button>
                                    ) } />
                            </MediaUploadCheck>
                            <TextControl label={ __( 'Photo alt text', 'tfv-dynamic-studio' ) } value={ item.imageAlt || '' } onChange={ ( imageAlt ) => changeItem( index, { imageAlt } ) } />
                            <div style={ { display: 'flex', gap: '6px', flexWrap: 'wrap', marginTop: '8px' } }>
                                <Button variant="secondary" disabled={ index === 0 } onClick={ () => moveItem( index, index - 1 ) }>{ __( 'Up', 'tfv-dynamic-studio' ) }</Button>
                                <Button variant="secondary" disabled={ index >= items.length - 1 } onClick={ () => moveItem( index, index + 1 ) }>{ __( 'Down', 'tfv-dynamic-studio' ) }</Button>
                                <Button variant="tertiary" isDestructive onClick={ () => setAttributes( { items: items.filter( ( _, i ) => i !== index ) } ) }>{ __( 'Remove', 'tfv-dynamic-studio' ) }</Button>
                            </div>
                        </div>
                    ) ) }
                    <Button variant="primary" disabled={ items.length >= 100 } onClick={ () => setAttributes( {
                        items: [ ...items, { name: 'Neues Objekt', category: '', description: '', priceLabel: '', credit: '', imageId: 0, imageUrl: '', imageAlt: '' } ],
                    } ) }>{ __( 'Add entry', 'tfv-dynamic-studio' ) }</Button>
                </PanelBody>
                <PanelBody title={ __( 'Accessible labels and copy', 'tfv-dynamic-studio' ) } initialOpen={ false }>
                    { COPY.map( ( [ key, label ] ) => (
                        <TextControl key={ key } label={ __( label, 'tfv-dynamic-studio' ) }
                            value={ a[ key ] || '' } onChange={ ( value ) => setAttributes( { [ key ]: value } ) } />
                    ) ) }
                </PanelBody>
            </InspectorControls>
            <section { ...props }>
                <header className="tfv-collection-explorer__header">
                    <h2>{ a.heading }</h2><p>{ a.intro }</p>
                </header>
                <p>{ a.searchLabel } · { a.categoryLabel } ({ a.allLabel })</p>
                <div className="tfv-collection-explorer__grid">
                    { items.map( ( item, i ) => (
                        <article key={ i } className="tfv-collection-explorer__card">
                            { item.imageUrl && <img src={ item.imageUrl } alt={ item.imageAlt || '' } /> }
                            <small>{ item.category }</small><h3>{ item.name }</h3><p>{ item.description }</p>
                            { item.priceLabel && <strong>{ item.priceLabel }</strong> }
                        </article>
                    ) ) }
                </div>
                <p className="tfv-collection-explorer__notice">{ a.disclaimer }</p>
            </section>
        </>
    );
}
