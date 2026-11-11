import { __ } from '@wordpress/i18n';
import {
	useBlockProps,
	InspectorControls,
	BlockControls,
	MediaPlaceholder,
	MediaUpload,
	MediaUploadCheck,
	RichText,
	store as blockEditorStore,
} from '@wordpress/block-editor';
import {
	PanelBody,
	SelectControl,
	ToggleControl,
	ToolbarGroup,
	ToolbarButton,
	Button,
	FormFileUpload,
	Spinner,
} from '@wordpress/components';
import { useSelect } from '@wordpress/data';
import { useState, useRef } from '@wordpress/element';
import {
	ColumnsControl,
	SliderControl,
	RatioControl,
	moveItem,
	mediaUrl,
} from '../../shared/components';

const toImage = ( media ) => ( {
	id: media.id || 0,
	url: mediaUrl( media, 'large' ),
	alt: media.alt || media.alt_text || '',
	caption:
		typeof media.caption === 'string'
			? media.caption
			: media.caption?.raw || '',
} );

export default function Edit( { attributes, setAttributes, isSelected } ) {
	const a = attributes;
	const images = Array.isArray( a.images ) ? a.images : [];
	const [ uploading, setUploading ] = useState( false );
	const mediaUpload = useSelect(
		( select ) => select( blockEditorStore ).getSettings().mediaUpload,
		[]
	);

	const isSlide = a.layout === 'slider' || a.layout === 'carousel';
	const ratio =
		a.layout === 'masonry' || a.ratio === 'auto' ? undefined : a.ratio;

	const blockProps = useBlockProps( {
		className: [
			'tfv-gallery',
			'is-editor',
			`tfv-gallery--${ a.layout === 'carousel' ? 'grid' : a.layout }`,
			`tfv-gallery--captions-${ a.captions }`,
		].join( ' ' ),
		style: {
			'--tfv-cols': a.columns,
			'--tfv-cols-t': a.columnsTablet,
			'--tfv-cols-m': a.columnsMobile,
			'--tfv-gap': `${ a.gap }px`,
		},
	} );

	const onSelect = ( selection ) => {
		const list = (
			Array.isArray( selection ) ? selection : [ selection ]
		).filter( Boolean );
		// Uploads report temporary blob: previews first. Wait until every
		// file has become a real Media Library attachment.
		if ( ! list.length || list.some( ( media ) => ! media.id ) ) {
			return;
		}
		setAttributes( {
			images: list.map( ( media ) => {
				// Keep captions/alt texts that were edited inside the block.
				const existing = images.find(
					( image ) => image.id && image.id === media.id
				);
				return existing
					? { ...toImage( media ), ...existing }
					: toImage( media );
			} ),
		} );
	};

	// Uploads may be reported file by file or as a growing list, depending on
	// the WordPress version. Merge by attachment ID so nothing is lost.
	const imagesRef = useRef( images );
	imagesRef.current = images;
	const addImages = ( selection ) => {
		const list = (
			Array.isArray( selection ) ? selection : [ selection ]
		).filter( ( media ) => media && media.id );
		const known = imagesRef.current.map( ( image ) => image.id );
		const fresh = list.filter( ( media ) => ! known.includes( media.id ) );
		if ( fresh.length ) {
			const next = [ ...imagesRef.current, ...fresh.map( toImage ) ];
			imagesRef.current = next;
			setAttributes( { images: next } );
		}
		return list.length;
	};

	const uploadFiles = ( event ) => {
		const files = Array.from( event.currentTarget.files || [] );
		if ( ! files.length || ! mediaUpload ) {
			return;
		}
		setUploading( true );
		const done = new Set();
		mediaUpload( {
			allowedTypes: [ 'image' ],
			filesList: files,
			onFileChange: ( uploaded ) => {
				uploaded
					.filter( ( media ) => media && media.id )
					.forEach( ( media ) => done.add( media.id ) );
				addImages( uploaded );
				if ( done.size >= files.length ) {
					setUploading( false );
				}
			},
			onError: () => setUploading( false ),
		} );
	};

	const updateImage = ( index, patch ) =>
		setAttributes( {
			images: images.map( ( image, i ) =>
				i === index ? { ...image, ...patch } : image
			),
		} );

	if ( ! images.length ) {
		return (
			<div { ...blockProps }>
				<MediaPlaceholder
					icon="format-gallery"
					labels={ {
						title: __(
							'Interactive Gallery',
							'tfv-dynamic-studio'
						),
						instructions: __(
							'Upload images or pick them from the Media Library.',
							'tfv-dynamic-studio'
						),
					} }
					onSelect={ addImages }
					accept="image/*"
					allowedTypes={ [ 'image' ] }
					multiple
				/>
			</div>
		);
	}

	return (
		<>
			<BlockControls group="other">
				<MediaUploadCheck>
					<MediaUpload
						onSelect={ onSelect }
						allowedTypes={ [ 'image' ] }
						multiple
						gallery
						addToGallery
						value={ images
							.map( ( image ) => image.id )
							.filter( Boolean ) }
						render={ ( { open } ) => (
							<ToolbarGroup>
								<ToolbarButton onClick={ open }>
									{ __(
										'Edit gallery',
										'tfv-dynamic-studio'
									) }
								</ToolbarButton>
							</ToolbarGroup>
						) }
					/>
				</MediaUploadCheck>
			</BlockControls>

			<InspectorControls>
				<PanelBody
					title={ __( 'Images', 'tfv-dynamic-studio' ) }
					initialOpen
				>
					<FormFileUpload
						accept="image/*"
						multiple
						onChange={ uploadFiles }
						render={ ( { openFileDialog } ) => (
							<Button
								variant="secondary"
								onClick={ openFileDialog }
								disabled={ uploading }
								__next40pxDefaultSize
							>
								{ uploading && <Spinner /> }
								{ __(
									'Upload more images',
									'tfv-dynamic-studio'
								) }
							</Button>
						) }
					/>
					<p className="tfv-gallery__editor-note">
						{ __(
							'Hover an image in the gallery to reorder or remove it. Captions are edited directly below each image.',
							'tfv-dynamic-studio'
						) }
					</p>
				</PanelBody>
				<PanelBody
					title={ __( 'Layout', 'tfv-dynamic-studio' ) }
					initialOpen
				>
					<SelectControl
						label={ __( 'Gallery layout', 'tfv-dynamic-studio' ) }
						value={ a.layout }
						options={ [
							{
								label: __( 'Grid', 'tfv-dynamic-studio' ),
								value: 'grid',
							},
							{
								label: __( 'Masonry', 'tfv-dynamic-studio' ),
								value: 'masonry',
							},
							{
								label: __(
									'Slider (one image)',
									'tfv-dynamic-studio'
								),
								value: 'slider',
							},
							{
								label: __(
									'Carousel (several images)',
									'tfv-dynamic-studio'
								),
								value: 'carousel',
							},
						] }
						onChange={ ( layout ) => setAttributes( { layout } ) }
						__nextHasNoMarginBottom
						__next40pxDefaultSize
					/>
					{ a.layout !== 'slider' && (
						<ColumnsControl
							attributes={ a }
							setAttributes={ setAttributes }
						/>
					) }
					{ a.layout !== 'masonry' && (
						<RatioControl
							value={ a.ratio }
							onChange={ ( value ) =>
								setAttributes( { ratio: value } )
							}
							extra={
								isSlide
									? []
									: [
											{
												label: __(
													'Original',
													'tfv-dynamic-studio'
												),
												value: 'auto',
											},
									  ]
							}
						/>
					) }
				</PanelBody>
				{ isSlide && (
					<PanelBody
						title={ __( 'Slider', 'tfv-dynamic-studio' ) }
						initialOpen={ false }
					>
						{ a.layout === 'slider' && (
							<SelectControl
								label={ __(
									'Transition',
									'tfv-dynamic-studio'
								) }
								value={ a.transition }
								options={ [
									{
										label: __(
											'Slide',
											'tfv-dynamic-studio'
										),
										value: 'slide',
									},
									{
										label: __(
											'Cross-fade',
											'tfv-dynamic-studio'
										),
										value: 'fade',
									},
								] }
								onChange={ ( transition ) =>
									setAttributes( { transition } )
								}
								__nextHasNoMarginBottom
								__next40pxDefaultSize
							/>
						) }
						<SliderControl
							attributes={ a }
							setAttributes={ setAttributes }
						/>
					</PanelBody>
				) }
				<PanelBody
					title={ __( 'Interaction', 'tfv-dynamic-studio' ) }
					initialOpen={ false }
				>
					<ToggleControl
						label={ __(
							'Open images in a lightbox',
							'tfv-dynamic-studio'
						) }
						help={ __(
							'Fullscreen viewer with swipe, arrow keys and Escape.',
							'tfv-dynamic-studio'
						) }
						checked={ a.lightbox }
						onChange={ ( lightbox ) =>
							setAttributes( { lightbox } )
						}
						__nextHasNoMarginBottom
					/>
					<SelectControl
						label={ __( 'Captions', 'tfv-dynamic-studio' ) }
						value={ a.captions }
						options={ [
							{
								label: __(
									'Lightbox only',
									'tfv-dynamic-studio'
								),
								value: 'none',
							},
							{
								label: __(
									'Below the image',
									'tfv-dynamic-studio'
								),
								value: 'below',
							},
							{
								label: __(
									'On the image',
									'tfv-dynamic-studio'
								),
								value: 'overlay',
							},
						] }
						onChange={ ( captions ) =>
							setAttributes( { captions } )
						}
						__nextHasNoMarginBottom
						__next40pxDefaultSize
					/>
					<ToggleControl
						label={ __(
							'Zoom image on hover',
							'tfv-dynamic-studio'
						) }
						checked={ a.hover === 'zoom' }
						onChange={ ( value ) =>
							setAttributes( { hover: value ? 'zoom' : 'none' } )
						}
						__nextHasNoMarginBottom
					/>
				</PanelBody>
			</InspectorControls>

			<div { ...blockProps }>
				<div className="tfv-gallery__list">
					{ images.map( ( image, index ) => (
						<figure
							className="tfv-gallery__item"
							key={ `${ image.id }-${ index }` }
						>
							<div
								className="tfv-gallery__frame"
								style={
									ratio ? { aspectRatio: ratio } : undefined
								}
							>
								<img src={ image.url } alt={ image.alt } />
							</div>
							<div className="tfv-gallery__tools">
								<Button
									size="small"
									icon="arrow-left-alt2"
									label={ __(
										'Move image backward',
										'tfv-dynamic-studio'
									) }
									disabled={ index === 0 }
									onClick={ () =>
										setAttributes( {
											images: moveItem(
												images,
												index,
												index - 1
											),
										} )
									}
								/>
								<Button
									size="small"
									icon="arrow-right-alt2"
									label={ __(
										'Move image forward',
										'tfv-dynamic-studio'
									) }
									disabled={ index === images.length - 1 }
									onClick={ () =>
										setAttributes( {
											images: moveItem(
												images,
												index,
												index + 1
											),
										} )
									}
								/>
								<Button
									size="small"
									icon="trash"
									isDestructive
									label={ __(
										'Remove image',
										'tfv-dynamic-studio'
									) }
									onClick={ () =>
										setAttributes( {
											images: images.filter(
												( _, i ) => i !== index
											),
										} )
									}
								/>
							</div>
							{ ( isSelected || image.caption ) && (
								<RichText
									tagName="figcaption"
									className="tfv-gallery__caption"
									value={ image.caption }
									onChange={ ( caption ) =>
										updateImage( index, { caption } )
									}
									placeholder={ __(
										'Add caption…',
										'tfv-dynamic-studio'
									) }
									allowedFormats={ [] }
								/>
							) }
						</figure>
					) ) }
				</div>
				{ isSlide && (
					<p className="tfv-gallery__editor-note">
						{ a.layout === 'slider'
							? __(
									'Displayed as a slider on the website. All slides are shown here for editing.',
									'tfv-dynamic-studio'
							  )
							: __(
									'Displayed as a carousel on the website. All images are shown here for editing.',
									'tfv-dynamic-studio'
							  ) }
					</p>
				) }
			</div>
		</>
	);
}
