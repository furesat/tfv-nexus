/* eslint-disable prettier/prettier -- Temporary native block UI formatting before global source cleanup. */
import { __ } from '@wordpress/i18n';
import { useBlockProps, RichText, InspectorControls, BlockControls, MediaReplaceFlow } from '@wordpress/block-editor';
import { PanelBody, SelectControl, RangeControl, ToggleControl, TextControl } from '@wordpress/components';
import { ImageControl, mediaUrl } from '../../shared/components';

export default function Edit( { attributes: a, setAttributes } ) {
	const setImage = ( media ) => setAttributes( { imageId: media?.id || 0, imageUrl: mediaUrl( media, 'full' ), imageAlt: media?.alt || '' } );
	const removeImage = () => setAttributes( { imageId: 0, imageUrl: '', imageAlt: '' } );
	const props = useBlockProps( {
		className: [ 'tfv-cinema-scene', 'tfv-cinema-scene--editor', 'tfv-cinema-scene--' + a.contentPosition ].join( ' ' ),
		style: { '--tfv-cinema-height': a.minHeight + 'px', '--tfv-cinema-opacity': a.overlayOpacity / 100, '--tfv-cinema-overlay': a.overlayColor },
	} );
	return (
		<>
			<BlockControls group="other">
				<MediaReplaceFlow mediaId={ a.imageId } mediaURL={ a.imageUrl } allowedTypes={ [ 'image' ] } accept="image/*" name={ __( 'Replace cinematic photo', 'tfv-dynamic-studio' ) } onSelect={ setImage } onReset={ removeImage } />
			</BlockControls>
			<InspectorControls>
				<PanelBody title={ __( 'Background scene', 'tfv-dynamic-studio' ) } initialOpen>
					<ImageControl label={ __( 'Scene photo', 'tfv-dynamic-studio' ) } id={ a.imageId } url={ a.imageUrl } onSelect={ setImage } onRemove={ removeImage } />
					<TextControl label={ __( 'Image alternative text', 'tfv-dynamic-studio' ) } value={ a.imageAlt } onChange={ ( imageAlt ) => setAttributes( { imageAlt } ) } />
					<TextControl label={ __( 'Overlay color (hex)', 'tfv-dynamic-studio' ) } value={ a.overlayColor } onChange={ ( overlayColor ) => setAttributes( { overlayColor } ) } />
					<RangeControl label={ __( 'Overlay strength', 'tfv-dynamic-studio' ) } value={ a.overlayOpacity } min={ 0 } max={ 100 } onChange={ ( overlayOpacity ) => setAttributes( { overlayOpacity } ) } />
					<RangeControl label={ __( 'Scene minimum height', 'tfv-dynamic-studio' ) } value={ a.minHeight } min={ 450 } max={ 1000 } onChange={ ( minHeight ) => setAttributes( { minHeight } ) } />
					<SelectControl label={ __( 'Story position', 'tfv-dynamic-studio' ) } value={ a.contentPosition } options={ [
						{ label: __( 'Left', 'tfv-dynamic-studio' ), value: 'left' },
						{ label: __( 'Center', 'tfv-dynamic-studio' ), value: 'center' },
						{ label: __( 'Right', 'tfv-dynamic-studio' ), value: 'right' },
					] } onChange={ ( contentPosition ) => setAttributes( { contentPosition } ) } />
					<ToggleControl label={ __( 'Gentle image drift', 'tfv-dynamic-studio' ) } checked={ a.imageDrift } onChange={ ( imageDrift ) => setAttributes( { imageDrift } ) } />
				</PanelBody>
				<PanelBody title={ __( 'Story action and typography', 'tfv-dynamic-studio' ) }>
					<TextControl label={ __( 'Large background word (decorative)', 'tfv-dynamic-studio' ) } value={ a.watermark } onChange={ ( watermark ) => setAttributes( { watermark } ) } />
					<TextControl label={ __( 'Button label', 'tfv-dynamic-studio' ) } value={ a.buttonText } onChange={ ( buttonText ) => setAttributes( { buttonText } ) } />
					<TextControl label={ __( 'Button URL', 'tfv-dynamic-studio' ) } value={ a.buttonUrl } onChange={ ( buttonUrl ) => setAttributes( { buttonUrl } ) } />
				</PanelBody>
			</InspectorControls>
			<section { ...props }>
				{ a.imageUrl && <img className="tfv-cinema-scene__image" src={ a.imageUrl } alt="" /> }
				<div className="tfv-cinema-scene__shade" />
				{ !! a.watermark && <div className="tfv-cinema-scene__watermark" aria-hidden="true">{ a.watermark }</div> }
				<div className="tfv-cinema-scene__copy">
					<RichText tagName="span" className="tfv-cinema-scene__eyebrow" value={ a.eyebrow } onChange={ ( eyebrow ) => setAttributes( { eyebrow } ) } allowedFormats={ [] } placeholder={ __( 'Scene chapter label', 'tfv-dynamic-studio' ) } />
					<h2>
						<RichText tagName="span" className="tfv-cinema-scene__heading" value={ a.heading } onChange={ ( heading ) => setAttributes( { heading } ) } allowedFormats={ [] } placeholder={ __( 'Bold first line', 'tfv-dynamic-studio' ) } />
						<RichText tagName="em" value={ a.highlight } onChange={ ( highlight ) => setAttributes( { highlight } ) } allowedFormats={ [] } placeholder={ __( 'Emotional second line', 'tfv-dynamic-studio' ) } />
					</h2>
					<RichText tagName="p" value={ a.body } onChange={ ( body ) => setAttributes( { body } ) } allowedFormats={ [ 'core/bold', 'core/italic', 'core/link' ] } placeholder={ __( 'Describe the atmosphere', 'tfv-dynamic-studio' ) } />
					{ !! a.buttonText && <span className="tfv-cinema-scene__action">{ a.buttonText } ↗</span> }
				</div>
			</section>
		</>
	);
}
