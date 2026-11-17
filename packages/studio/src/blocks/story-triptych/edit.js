import { __ } from '@wordpress/i18n';
import { InspectorControls, useBlockProps, useInnerBlocksProps } from '@wordpress/block-editor';
import { PanelBody, SelectControl, RangeControl } from '@wordpress/components';

const TEMPLATE = [
    [ 'core/group', { layout: { type: 'constrained' } }, [
        [ 'core/paragraph', { placeholder: 'KAPITEL / 01' } ],
        [ 'core/heading', { level: 2, placeholder: 'Die Architektur der Stille.' } ],
        [ 'core/paragraph', { placeholder: 'Kurze Einleitung über das Gefühl dieses Ortes.' } ],
    ] ],
    [ 'core/group', { layout: { type: 'constrained' } }, [
        [ 'core/image', {} ],
    ] ],
    [ 'core/group', { layout: { type: 'constrained' } }, [
        [ 'core/paragraph', { placeholder: 'Ein kleiner, persönlicher Gedanke neben dem Bild.' } ],
    ] ],
];

export default function Edit( { attributes: a, setAttributes } ) {
    const className = [
        'tfv-story-triptych',
        'tfv-story-triptych--' + a.columnBias,
        'tfv-story-triptych--gap-' + a.gap,
        'tfv-story-triptych--mobile-' + a.mobileOrder,
    ].join( ' ' );
    const props = useBlockProps( {
        className,
        style: { '--tfv-triptych-photo-ratio': Math.max( 1, Math.min( 2.4, a.photoRatio ) ) },
    } );
    const inner = useInnerBlocksProps( { className: 'tfv-story-triptych__planes' }, {
        template: TEMPLATE,
        templateLock: false,
        allowedBlocks: [ 'core/group' ],
    } );
    return (
        <>
            <InspectorControls>
                <PanelBody title={ __( 'Three-plane composition', 'tfv-dynamic-studio' ) }>
                    <SelectControl label={ __( 'Layout proportions', 'tfv-dynamic-studio' ) } value={ a.columnBias }
                        options={ [
                            { value: 'courtyard', label: __( 'Courtyard · 24/42/34', 'tfv-dynamic-studio' ) },
                            { value: 'photo-wide', label: __( 'Wide photograph', 'tfv-dynamic-studio' ) },
                            { value: 'balanced', label: __( 'Balanced', 'tfv-dynamic-studio' ) },
                        ] } onChange={ ( columnBias ) => setAttributes( { columnBias } ) } />
                    <RangeControl label={ __( 'Photograph aspect ratio', 'tfv-dynamic-studio' ) }
                        value={ a.photoRatio } min={ 1 } max={ 2.4 } step={ 0.1 }
                        onChange={ ( photoRatio ) => setAttributes( { photoRatio } ) } />
                    <SelectControl label={ __( 'Spacing', 'tfv-dynamic-studio' ) } value={ a.gap }
                        options={ [
                            { value: 'small', label: __( 'Small', 'tfv-dynamic-studio' ) },
                            { value: 'medium', label: __( 'Medium', 'tfv-dynamic-studio' ) },
                            { value: 'large', label: __( 'Large', 'tfv-dynamic-studio' ) },
                        ] } onChange={ ( gap ) => setAttributes( { gap } ) } />
                    <SelectControl label={ __( 'Mobile order', 'tfv-dynamic-studio' ) } value={ a.mobileOrder }
                        options={ [
                            { value: 'story-first', label: __( 'Story before photo', 'tfv-dynamic-studio' ) },
                            { value: 'photo-first', label: __( 'Photo before story', 'tfv-dynamic-studio' ) },
                        ] } onChange={ ( mobileOrder ) => setAttributes( { mobileOrder } ) } />
                </PanelBody>
            </InspectorControls>
            <section { ...props }>
                <div { ...inner } />
            </section>
        </>
    );
}
