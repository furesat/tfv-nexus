import { __ } from '@wordpress/i18n';
import {
	useBlockProps,
	RichText,
	InspectorControls,
	BlockControls,
	MediaReplaceFlow,
} from '@wordpress/block-editor';
import {
	PanelBody,
	SelectControl,
	TextControl,
	ToggleControl,
} from '@wordpress/components';
import { ImageControl, ICON_LABELS, mediaUrl } from '../../shared/components';

export default function Edit( { attributes, setAttributes, context } ) {
	const a = attributes;
	const marker = context[ 'tfv/timeline/marker' ] || 'number';
	const expandable = !! context[ 'tfv/timeline/expandable' ];
	const TitleTag = context[ 'tfv/timeline/titleTag' ] || 'h3';
	const blockProps = useBlockProps( { className: 'tfv-timeline__item' } );

	const setImage = ( media ) =>
		setAttributes( {
			imageId: media?.id || 0,
			imageUrl: mediaUrl( media, 'large' ),
			imageAlt: media?.alt || '',
		} );
	const removeImage = () =>
		setAttributes( { imageId: 0, imageUrl: '', imageAlt: '' } );

	return (
		<>
			<BlockControls group="other">
				<MediaReplaceFlow
					mediaId={ a.imageId }
					mediaURL={ a.imageUrl }
					allowedTypes={ [ 'image' ] }
					accept="image/*"
					name={
						a.imageUrl
							? __( 'Replace image', 'tfv-dynamic-studio' )
							: __( 'Add image', 'tfv-dynamic-studio' )
					}
					onSelect={ setImage }
					onReset={ removeImage }
				/>
			</BlockControls>
			<InspectorControls>
				<PanelBody
					title={ __( 'Step', 'tfv-dynamic-studio' ) }
					initialOpen
				>
					<ImageControl
						label={ __( 'Image (optional)', 'tfv-dynamic-studio' ) }
						id={ a.imageId }
						url={ a.imageUrl }
						onSelect={ setImage }
						onRemove={ removeImage }
					/>
					{ a.imageUrl && (
						<TextControl
							label={ __(
								'Alternative text',
								'tfv-dynamic-studio'
							) }
							value={ a.imageAlt }
							onChange={ ( imageAlt ) =>
								setAttributes( { imageAlt } )
							}
							__nextHasNoMarginBottom
							__next40pxDefaultSize
						/>
					) }
					{ marker === 'icon' && (
						<SelectControl
							label={ __( 'Icon', 'tfv-dynamic-studio' ) }
							value={ a.icon }
							options={ Object.entries( ICON_LABELS ).map(
								( [ value, label ] ) => ( { value, label } )
							) }
							onChange={ ( icon ) => setAttributes( { icon } ) }
							__nextHasNoMarginBottom
							__next40pxDefaultSize
						/>
					) }
					{ expandable && (
						<ToggleControl
							label={ __(
								'Open by default',
								'tfv-dynamic-studio'
							) }
							checked={ a.open }
							onChange={ ( open ) => setAttributes( { open } ) }
							__nextHasNoMarginBottom
						/>
					) }
				</PanelBody>
			</InspectorControls>
			<li { ...blockProps }>
				<span className="tfv-timeline__marker" aria-hidden="true">
					{ marker === 'icon' && (
						<span className="dashicons dashicons-location" />
					) }
				</span>
				<div className="tfv-timeline__content">
					<div className="tfv-timeline__head">
						<RichText
							tagName="span"
							className="tfv-timeline__label"
							value={ a.label }
							onChange={ ( label ) => setAttributes( { label } ) }
							placeholder={ __(
								'Label, e.g. Day 1',
								'tfv-dynamic-studio'
							) }
							allowedFormats={ [] }
						/>
						<RichText
							tagName={ TitleTag }
							className="tfv-timeline__title"
							value={ a.title }
							onChange={ ( title ) => setAttributes( { title } ) }
							placeholder={ __(
								'Step title',
								'tfv-dynamic-studio'
							) }
							allowedFormats={ [ 'core/italic' ] }
						/>
					</div>
					<div className="tfv-timeline__body">
						{ a.imageUrl && (
							<div className="tfv-timeline__image">
								<img src={ a.imageUrl } alt="" />
							</div>
						) }
						<RichText
							tagName="p"
							className="tfv-timeline__text"
							value={ a.text }
							onChange={ ( text ) => setAttributes( { text } ) }
							placeholder={ __(
								'Describe this step…',
								'tfv-dynamic-studio'
							) }
							allowedFormats={ [
								'core/bold',
								'core/italic',
								'core/link',
							] }
						/>
					</div>
				</div>
			</li>
		</>
	);
}
