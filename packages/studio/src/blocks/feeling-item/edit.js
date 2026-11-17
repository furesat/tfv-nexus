/* eslint-disable prettier/prettier -- Temporary source formatting while Gutenberg block controls are validated. */
import { __ } from '@wordpress/i18n';
import { useBlockProps, RichText, InspectorControls, BlockControls, MediaReplaceFlow } from '@wordpress/block-editor';
import { PanelBody, TextControl } from '@wordpress/components';
import { ImageControl, mediaUrl } from '../../shared/components';

export default function Edit( { attributes: a, setAttributes } ) {
	const props = useBlockProps( { className: 'tfv-feeling-explorer__editor-item' } );
	const setImage = ( media ) => setAttributes( { imageId: media?.id || 0, imageUrl: mediaUrl( media, 'large' ), imageAlt: media?.alt || '' } );
	const removeImage = () => setAttributes( { imageId: 0, imageUrl: '', imageAlt: '' } );
	return (
		<>
			<BlockControls group="other">
				<MediaReplaceFlow mediaId={ a.imageId } mediaURL={ a.imageUrl } allowedTypes={ [ 'image' ] } accept="image/*" name={ __( 'Replace photo', 'tfv-dynamic-studio' ) } onSelect={ setImage } onReset={ removeImage } />
			</BlockControls>
			<InspectorControls>
				<PanelBody title={ __( 'Feeling photograph', 'tfv-dynamic-studio' ) }>
					<ImageControl label={ __( 'Media Library image', 'tfv-dynamic-studio' ) } id={ a.imageId } url={ a.imageUrl } onSelect={ setImage } onRemove={ removeImage } />
					<TextControl label={ __( 'Image alternative text', 'tfv-dynamic-studio' ) } value={ a.imageAlt } onChange={ ( imageAlt ) => setAttributes( { imageAlt } ) } />
				</PanelBody>
			</InspectorControls>
			<div { ...props }>
				<RichText tagName="span" className="tfv-feeling-explorer__editor-label" value={ a.label } onChange={ ( label ) => setAttributes( { label } ) } allowedFormats={ [] } placeholder={ __( 'Navigation label', 'tfv-dynamic-studio' ) } />
				{ a.imageUrl && <img className="tfv-feeling-explorer__editor-image" src={ a.imageUrl } alt="" /> }
				<RichText tagName="span" className="tfv-feeling-explorer__editor-eyebrow" value={ a.eyebrow } onChange={ ( eyebrow ) => setAttributes( { eyebrow } ) } allowedFormats={ [] } placeholder={ __( 'Chapter kicker', 'tfv-dynamic-studio' ) } />
				<RichText tagName="h3" value={ a.title } onChange={ ( title ) => setAttributes( { title } ) } allowedFormats={ [ 'core/italic' ] } placeholder={ __( 'Feeling headline', 'tfv-dynamic-studio' ) } />
				<RichText tagName="p" value={ a.text } onChange={ ( text ) => setAttributes( { text } ) } allowedFormats={ [ 'core/bold', 'core/italic', 'core/link' ] } placeholder={ __( 'Describe the moment', 'tfv-dynamic-studio' ) } />
			</div>
		</>
	);
}
