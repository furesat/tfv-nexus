import { __ } from '@wordpress/i18n';
import {
    useBlockProps, useInnerBlocksProps, InspectorControls, MediaUpload, MediaUploadCheck,
} from '@wordpress/block-editor';
import { PanelBody, RangeControl, SelectControl, TextControl, Button } from '@wordpress/components';

const TEMPLATE = [
    [ 'core/group', { layout: { type: 'constrained' } }, [
        [ 'core/paragraph', { placeholder: '01 / Ein Ort zum Ankommen' } ],
        [ 'core/heading', { level: 2, placeholder: 'Ein anderer Rhythmus.' } ],
        [ 'core/paragraph', { placeholder: 'Eine kurze, ruhige Geschichte.' } ],
    ] ],
    [ 'core/group', { layout: { type: 'constrained' } }, [
        [ 'core/heading', { level: 3, placeholder: 'Ihre Zeit beginnt hier.' } ],
        [ 'core/paragraph', { placeholder: 'Eine Vorschau, ein Kontaktformular oder ein anderer frei editierbarer Gutenberg-Inhalt.' } ],
    ] ],
];

const FOCUS = {
    center: 'center', top: 'center top', bottom: 'center bottom',
    left: 'left center', right: 'right center',
};

export default function Edit( { attributes: a, setAttributes } ) {
    const classes = [
        'tfv-threshold-stage',
        'tfv-threshold-stage--overlay-' + a.overlayStyle,
        'tfv-threshold-stage--mobile-' + a.mobileOrder,
    ].join( ' ' );
    const height = Math.max( 480, Math.min( 1100, a.minHeight ) );
    const opacity = Math.max( 0, Math.min( 1, a.overlayOpacity / 100 ) );
    const props = useBlockProps( {
        className: classes,
        style: {
            '--tfv-threshold-height': height + 'px',
            '--tfv-threshold-opacity': opacity,
        },
    } );
    const regionProps = useInnerBlocksProps(
        { className: 'tfv-threshold-stage__regions' },
        {
            template: TEMPLATE,
            templateLock: false,
            orientation: 'horizontal',
            allowedBlocks: [ 'core/group' ],
        }
    );
    return (
        <>
            <InspectorControls>
                <PanelBody title={ __( 'Background photo', 'tfv-dynamic-studio' ) }>
                    <MediaUploadCheck>
                        <MediaUpload
                            allowedTypes={ [ 'image' ] }
                            value={ a.imageId }
                            onSelect={ ( media ) => setAttributes( {
                                imageId: Number( media.id || 0 ),
                                imageUrl: media.url || '',
                                imageAlt: media.alt || a.imageAlt || '',
                            } ) }
                            render={ ( { open } ) => (
                                <Button variant="secondary" onClick={ open }>
                                    { a.imageId ? __( 'Replace photo', 'tfv-dynamic-studio' ) : __( 'Choose photo', 'tfv-dynamic-studio' ) }
                                </Button>
                            ) }
                        />
                    </MediaUploadCheck>
                    { !!( a.imageId || a.imageUrl ) && (
                        <Button variant="tertiary" onClick={ () => setAttributes( { imageId: 0, imageUrl: '', imageAlt: '' } ) }>
                            { __( 'Remove photo', 'tfv-dynamic-studio' ) }
                        </Button>
                    ) }
                    <TextControl label={ __( 'Image alt text', 'tfv-dynamic-studio' ) }
                        value={ a.imageAlt } onChange={ ( imageAlt ) => setAttributes( { imageAlt } ) } />
                    <SelectControl label={ __( 'Image focal point', 'tfv-dynamic-studio' ) }
                        value={ a.imageFocus }
                        options={ [
                            { value: 'center', label: __( 'Center', 'tfv-dynamic-studio' ) },
                            { value: 'top', label: __( 'Top', 'tfv-dynamic-studio' ) },
                            { value: 'bottom', label: __( 'Bottom', 'tfv-dynamic-studio' ) },
                            { value: 'left', label: __( 'Left', 'tfv-dynamic-studio' ) },
                            { value: 'right', label: __( 'Right', 'tfv-dynamic-studio' ) },
                        ] }
                        onChange={ ( imageFocus ) => setAttributes( { imageFocus } ) } />
                </PanelBody>
                <PanelBody title={ __( 'Composition', 'tfv-dynamic-studio' ) }>
                    <RangeControl label={ __( 'Minimum height (px)', 'tfv-dynamic-studio' ) }
                        value={ height } min={ 480 } max={ 1100 } step={ 20 }
                        onChange={ ( minHeight ) => setAttributes( { minHeight } ) } />
                    <SelectControl label={ __( 'Overlay type', 'tfv-dynamic-studio' ) }
                        value={ a.overlayStyle }
                        options={ [
                            { value: 'balanced', label: __( 'Balanced / two corners', 'tfv-dynamic-studio' ) },
                            { value: 'bottom', label: __( 'Dark from bottom', 'tfv-dynamic-studio' ) },
                            { value: 'left', label: __( 'Dark from left', 'tfv-dynamic-studio' ) },
                            { value: 'none', label: __( 'No overlay', 'tfv-dynamic-studio' ) },
                        ] }
                        onChange={ ( overlayStyle ) => setAttributes( { overlayStyle } ) } />
                    <RangeControl label={ __( 'Overlay strength (%)', 'tfv-dynamic-studio' ) }
                        value={ a.overlayOpacity } min={ 0 } max={ 100 }
                        onChange={ ( overlayOpacity ) => setAttributes( { overlayOpacity } ) } />
                    <SelectControl label={ __( 'Mobile reading order', 'tfv-dynamic-studio' ) }
                        value={ a.mobileOrder }
                        options={ [
                            { value: 'story-first', label: __( 'Story first', 'tfv-dynamic-studio' ) },
                            { value: 'dock-first', label: __( 'Dock first', 'tfv-dynamic-studio' ) },
                        ] }
                        onChange={ ( mobileOrder ) => setAttributes( { mobileOrder } ) } />
                </PanelBody>
            </InspectorControls>
            <section { ...props }>
                <div className="tfv-threshold-stage__media" aria-hidden="true">
                    { !!a.imageUrl && <img src={ a.imageUrl } alt=""
                        style={ { objectPosition: FOCUS[ a.imageFocus ] || 'center' } } /> }
                </div>
                <div className="tfv-threshold-stage__veil" aria-hidden="true" />
                <div { ...regionProps } />
            </section>
        </>
    );
}
