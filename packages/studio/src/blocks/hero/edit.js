import { __ } from '@wordpress/i18n';
import {
	useBlockProps,
	RichText,
	InspectorControls,
	BlockControls,
	MediaReplaceFlow,
	BlockAlignmentToolbar,
} from '@wordpress/block-editor';
import {
	PanelBody,
	SelectControl,
	RangeControl,
	ToggleControl,
	TextControl,
	FocalPointPicker,
	ColorPalette,
	GradientPicker,
	BaseControl,
	Button,
	ToolbarGroup,
	ToolbarButton,
	__experimentalUnitControl as UnitControl, // eslint-disable-line @wordpress/no-unsafe-wp-apis
	__experimentalToggleGroupControl as ToggleGroupControl, // eslint-disable-line @wordpress/no-unsafe-wp-apis
	__experimentalToggleGroupControlOption as ToggleGroupControlOption, // eslint-disable-line @wordpress/no-unsafe-wp-apis
} from '@wordpress/components';
import {
	ImageControl,
	LinkField,
	ItemTools,
	moveItem,
	mediaUrl,
} from '../../shared/components';

const OVERLAY_COLORS = [
	{ name: 'Black', color: '#0d0d0d' },
	{ name: 'Forest', color: '#12241b' },
	{ name: 'Navy', color: '#0c2233' },
	{ name: 'Bordeaux', color: '#2b0d13' },
	{ name: 'Cream', color: '#f5f0e4' },
	{ name: 'White', color: '#ffffff' },
];

export default function Edit( { attributes, setAttributes, isSelected } ) {
	const a = attributes;
	const focal = a.focalPoint || { x: 0.5, y: 0.5 };
	const position = `${ Math.round( focal.x * 100 ) }% ${ Math.round(
		focal.y * 100
	) }%`;
	const HeadingTag = `h${ a.headingLevel || 1 }`;

	const classes = [
		'tfv-hero',
		'is-editor',
		`tfv-hero--h-${ a.height }`,
		`tfv-hero--size-${ a.headingSize }`,
		`tfv-hero--overlay-${ a.overlayStyle }`,
		`is-align-${ a.contentAlign }`,
		`is-valign-${ a.verticalAlign }`,
		a.textTone === 'dark' ? 'is-text-dark' : 'is-text-light',
	].join( ' ' );

	const blockProps = useBlockProps( {
		className: classes,
		style: {
			'--tfv-hero-overlay': a.overlayColor || '#0d0d0d',
			'--tfv-hero-overlay-o': ( a.overlayOpacity ?? 45 ) / 100,
			'--tfv-hero-content': `${ a.contentWidth }px`,
			...( a.height === 'custom' && a.customHeight
				? { '--tfv-hero-h': a.customHeight }
				: {} ),
		},
	} );

	const setImage = ( media ) =>
		setAttributes( {
			imageId: media?.id || 0,
			imageUrl: mediaUrl( media, 'full' ),
			imageAlt: media?.alt || '',
			mediaType: a.mediaType === 'video' ? 'video' : 'image',
		} );

	const setVideo = ( media ) =>
		setAttributes( {
			videoId: media?.id || 0,
			videoUrl: media?.url || '',
			mediaType: 'video',
		} );

	const buttons = Array.isArray( a.buttons ) ? a.buttons : [];
	const updateButton = ( index, patch ) =>
		setAttributes( {
			buttons: buttons.map( ( button, i ) =>
				i === index ? { ...button, ...patch } : button
			),
		} );
	const addButton = () =>
		setAttributes( {
			buttons: [
				...buttons,
				{
					text: __( 'Button', 'tfv-dynamic-studio' ),
					url: '',
					variant: buttons.length ? 'secondary' : 'primary',
					newTab: false,
				},
			],
		} );

	const hasImage = !! a.imageUrl;
	const showMedia = a.mediaType !== 'none';

	return (
		<>
			<BlockControls group="block">
				<BlockAlignmentToolbar
					value={ a.contentAlign }
					onChange={ ( value ) =>
						setAttributes( { contentAlign: value || 'left' } )
					}
					controls={ [ 'left', 'center', 'right' ] }
				/>
			</BlockControls>
			<BlockControls group="other">
				{ ( a.mediaType === 'image' || a.mediaType === 'video' ) && (
					<MediaReplaceFlow
						mediaId={ a.imageId }
						mediaURL={ a.imageUrl }
						allowedTypes={ [ 'image' ] }
						accept="image/*"
						name={
							hasImage
								? __( 'Replace image', 'tfv-dynamic-studio' )
								: __( 'Add image', 'tfv-dynamic-studio' )
						}
						onSelect={ setImage }
						onReset={ () =>
							setAttributes( {
								imageId: 0,
								imageUrl: '',
								imageAlt: '',
							} )
						}
					/>
				) }
				<ToolbarGroup>
					<ToolbarButton
						icon="plus-alt2"
						label={ __( 'Add button', 'tfv-dynamic-studio' ) }
						onClick={ addButton }
						disabled={ buttons.length >= 4 }
					/>
				</ToolbarGroup>
			</BlockControls>

			<InspectorControls>
				<PanelBody
					title={ __( 'Background', 'tfv-dynamic-studio' ) }
					initialOpen
				>
					<SelectControl
						label={ __( 'Background type', 'tfv-dynamic-studio' ) }
						value={ a.mediaType }
						options={ [
							{
								label: __( 'Image', 'tfv-dynamic-studio' ),
								value: 'image',
							},
							{
								label: __( 'Video', 'tfv-dynamic-studio' ),
								value: 'video',
							},
							{
								label: __( 'Gradient', 'tfv-dynamic-studio' ),
								value: 'gradient',
							},
							{
								label: __(
									'None (block background color)',
									'tfv-dynamic-studio'
								),
								value: 'none',
							},
						] }
						onChange={ ( mediaType ) =>
							setAttributes( { mediaType } )
						}
						__nextHasNoMarginBottom
						__next40pxDefaultSize
					/>
					{ ( a.mediaType === 'image' ||
						a.mediaType === 'video' ) && (
						<>
							<ImageControl
								label={
									a.mediaType === 'video'
										? __(
												'Poster / fallback image',
												'tfv-dynamic-studio'
										  )
										: __(
												'Desktop image',
												'tfv-dynamic-studio'
										  )
								}
								id={ a.imageId }
								url={ a.imageUrl }
								onSelect={ setImage }
								onRemove={ () =>
									setAttributes( {
										imageId: 0,
										imageUrl: '',
										imageAlt: '',
									} )
								}
							/>
							{ hasImage && (
								<FocalPointPicker
									label={ __(
										'Focal point',
										'tfv-dynamic-studio'
									) }
									url={ a.imageUrl }
									value={ focal }
									onChange={ ( focalPoint ) =>
										setAttributes( { focalPoint } )
									}
									__nextHasNoMarginBottom
								/>
							) }
							{ hasImage && (
								<TextControl
									label={ __(
										'Alternative text',
										'tfv-dynamic-studio'
									) }
									help={ __(
										'Leave empty if the image is purely decorative.',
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
						</>
					) }
					{ a.mediaType === 'video' && (
						<ImageControl
							label={ __(
								'Background video',
								'tfv-dynamic-studio'
							) }
							help={ __(
								'Use a short, compressed, silent loop (mp4 or webm). Visitors can pause it.',
								'tfv-dynamic-studio'
							) }
							id={ a.videoId }
							url={ a.videoUrl }
							allowedTypes={ [ 'video' ] }
							onSelect={ setVideo }
							onRemove={ () =>
								setAttributes( { videoId: 0, videoUrl: '' } )
							}
						/>
					) }
					{ a.mediaType === 'gradient' && (
						<BaseControl __nextHasNoMarginBottom>
							<BaseControl.VisualLabel>
								{ __( 'Gradient', 'tfv-dynamic-studio' ) }
							</BaseControl.VisualLabel>
							<GradientPicker
								value={ a.gradient }
								onChange={ ( gradient ) =>
									setAttributes( {
										gradient:
											gradient ||
											'linear-gradient(135deg,#1e3a2b 0%,#0f1f17 100%)',
									} )
								}
								gradients={ [] }
							/>
						</BaseControl>
					) }
				</PanelBody>

				{ showMedia && (
					<PanelBody
						title={ __( 'Overlay', 'tfv-dynamic-studio' ) }
						initialOpen={ false }
					>
						<SelectControl
							label={ __(
								'Overlay style',
								'tfv-dynamic-studio'
							) }
							value={ a.overlayStyle }
							options={ [
								{
									label: __(
										'Gradient from bottom',
										'tfv-dynamic-studio'
									),
									value: 'gradient-bottom',
								},
								{
									label: __(
										'Gradient from left',
										'tfv-dynamic-studio'
									),
									value: 'gradient-left',
								},
								{
									label: __(
										'Vignette',
										'tfv-dynamic-studio'
									),
									value: 'vignette',
								},
								{
									label: __( 'Solid', 'tfv-dynamic-studio' ),
									value: 'solid',
								},
							] }
							onChange={ ( overlayStyle ) =>
								setAttributes( { overlayStyle } )
							}
							__nextHasNoMarginBottom
							__next40pxDefaultSize
						/>
						<BaseControl __nextHasNoMarginBottom>
							<BaseControl.VisualLabel>
								{ __( 'Overlay color', 'tfv-dynamic-studio' ) }
							</BaseControl.VisualLabel>
							<ColorPalette
								colors={ OVERLAY_COLORS }
								value={ a.overlayColor }
								onChange={ ( overlayColor ) =>
									setAttributes( {
										overlayColor: overlayColor || '#0d0d0d',
									} )
								}
								clearable={ false }
							/>
						</BaseControl>
						<RangeControl
							label={ __(
								'Overlay strength',
								'tfv-dynamic-studio'
							) }
							value={ a.overlayOpacity }
							onChange={ ( overlayOpacity ) =>
								setAttributes( { overlayOpacity } )
							}
							min={ 0 }
							max={ 100 }
							__nextHasNoMarginBottom
							__next40pxDefaultSize
						/>
					</PanelBody>
				) }

				<PanelBody
					title={ __( 'Layout', 'tfv-dynamic-studio' ) }
					initialOpen={ false }
				>
					<SelectControl
						label={ __( 'Height', 'tfv-dynamic-studio' ) }
						value={ a.height }
						options={ [
							{
								label: __( 'Fullscreen', 'tfv-dynamic-studio' ),
								value: 'full',
							},
							{
								label: __( 'Large', 'tfv-dynamic-studio' ),
								value: 'large',
							},
							{
								label: __( 'Medium', 'tfv-dynamic-studio' ),
								value: 'medium',
							},
							{
								label: __( 'Custom', 'tfv-dynamic-studio' ),
								value: 'custom',
							},
						] }
						onChange={ ( height ) => setAttributes( { height } ) }
						__nextHasNoMarginBottom
						__next40pxDefaultSize
					/>
					{ a.height === 'custom' && (
						<UnitControl
							label={ __(
								'Custom height',
								'tfv-dynamic-studio'
							) }
							value={ a.customHeight }
							onChange={ ( customHeight ) =>
								setAttributes( {
									customHeight: customHeight || '720px',
								} )
							}
							units={ [
								{ value: 'px', label: 'px' },
								{ value: 'vh', label: 'vh' },
								{ value: 'rem', label: 'rem' },
							] }
							__next40pxDefaultSize
						/>
					) }
					<ToggleGroupControl
						label={ __(
							'Vertical position',
							'tfv-dynamic-studio'
						) }
						value={ a.verticalAlign }
						onChange={ ( verticalAlign ) =>
							setAttributes( { verticalAlign } )
						}
						isBlock
						__nextHasNoMarginBottom
						__next40pxDefaultSize
					>
						<ToggleGroupControlOption
							value="top"
							label={ __( 'Top', 'tfv-dynamic-studio' ) }
						/>
						<ToggleGroupControlOption
							value="center"
							label={ __( 'Center', 'tfv-dynamic-studio' ) }
						/>
						<ToggleGroupControlOption
							value="bottom"
							label={ __( 'Bottom', 'tfv-dynamic-studio' ) }
						/>
					</ToggleGroupControl>
					<ToggleGroupControl
						label={ __(
							'Horizontal position',
							'tfv-dynamic-studio'
						) }
						value={ a.contentAlign }
						onChange={ ( contentAlign ) =>
							setAttributes( { contentAlign } )
						}
						isBlock
						__nextHasNoMarginBottom
						__next40pxDefaultSize
					>
						<ToggleGroupControlOption
							value="left"
							label={ __( 'Left', 'tfv-dynamic-studio' ) }
						/>
						<ToggleGroupControlOption
							value="center"
							label={ __( 'Center', 'tfv-dynamic-studio' ) }
						/>
						<ToggleGroupControlOption
							value="right"
							label={ __( 'Right', 'tfv-dynamic-studio' ) }
						/>
					</ToggleGroupControl>
					<RangeControl
						label={ __(
							'Content width (px)',
							'tfv-dynamic-studio'
						) }
						value={ a.contentWidth }
						onChange={ ( contentWidth ) =>
							setAttributes( { contentWidth } )
						}
						min={ 320 }
						max={ 1400 }
						step={ 10 }
						__nextHasNoMarginBottom
						__next40pxDefaultSize
					/>
					<ToggleGroupControl
						label={ __( 'Text color', 'tfv-dynamic-studio' ) }
						help={ __(
							'Choose “Dark” for bright images or light backgrounds.',
							'tfv-dynamic-studio'
						) }
						value={ a.textTone }
						onChange={ ( textTone ) =>
							setAttributes( { textTone } )
						}
						isBlock
						__nextHasNoMarginBottom
						__next40pxDefaultSize
					>
						<ToggleGroupControlOption
							value="light"
							label={ __( 'Light', 'tfv-dynamic-studio' ) }
						/>
						<ToggleGroupControlOption
							value="dark"
							label={ __( 'Dark', 'tfv-dynamic-studio' ) }
						/>
					</ToggleGroupControl>
				</PanelBody>

				<PanelBody
					title={ __( 'Typography', 'tfv-dynamic-studio' ) }
					initialOpen={ false }
				>
					<ToggleGroupControl
						label={ __( 'Heading size', 'tfv-dynamic-studio' ) }
						help={ __(
							'Sizes scale fluidly between phone and desktop.',
							'tfv-dynamic-studio'
						) }
						value={ a.headingSize }
						onChange={ ( headingSize ) =>
							setAttributes( { headingSize } )
						}
						isBlock
						__nextHasNoMarginBottom
						__next40pxDefaultSize
					>
						<ToggleGroupControlOption value="s" label="S" />
						<ToggleGroupControlOption value="m" label="M" />
						<ToggleGroupControlOption value="l" label="L" />
						<ToggleGroupControlOption value="xl" label="XL" />
					</ToggleGroupControl>
					<SelectControl
						label={ __( 'Heading level', 'tfv-dynamic-studio' ) }
						help={ __(
							'Use H1 only once per page.',
							'tfv-dynamic-studio'
						) }
						value={ String( a.headingLevel ) }
						options={ [
							{ label: 'H1', value: '1' },
							{ label: 'H2', value: '2' },
							{ label: 'H3', value: '3' },
						] }
						onChange={ ( value ) =>
							setAttributes( {
								headingLevel: parseInt( value, 10 ),
							} )
						}
						__nextHasNoMarginBottom
						__next40pxDefaultSize
					/>
				</PanelBody>

				<PanelBody
					title={ __( 'Buttons', 'tfv-dynamic-studio' ) }
					initialOpen={ false }
				>
					{ buttons.map( ( button, index ) => (
						<div className="tfv-repeater__item" key={ index }>
							<TextControl
								label={ __(
									'Button text',
									'tfv-dynamic-studio'
								) }
								value={ button.text || '' }
								onChange={ ( text ) =>
									updateButton( index, { text } )
								}
								__nextHasNoMarginBottom
								__next40pxDefaultSize
							/>
							<LinkField
								label={ __(
									'Button link',
									'tfv-dynamic-studio'
								) }
								url={ button.url }
								newTab={ button.newTab }
								onChange={ ( link ) =>
									updateButton( index, link )
								}
							/>
							<SelectControl
								label={ __( 'Style', 'tfv-dynamic-studio' ) }
								value={ button.variant || 'primary' }
								options={ [
									{
										label: __(
											'Primary',
											'tfv-dynamic-studio'
										),
										value: 'primary',
									},
									{
										label: __(
											'Outline',
											'tfv-dynamic-studio'
										),
										value: 'secondary',
									},
									{
										label: __(
											'Glass',
											'tfv-dynamic-studio'
										),
										value: 'ghost',
									},
									{
										label: __(
											'Text link',
											'tfv-dynamic-studio'
										),
										value: 'link',
									},
								] }
								onChange={ ( variant ) =>
									updateButton( index, { variant } )
								}
								__nextHasNoMarginBottom
								__next40pxDefaultSize
							/>
							<ItemTools
								index={ index }
								count={ buttons.length }
								onMove={ ( from, to ) =>
									setAttributes( {
										buttons: moveItem( buttons, from, to ),
									} )
								}
								onRemove={ ( i ) =>
									setAttributes( {
										buttons: buttons.filter(
											( _, n ) => n !== i
										),
									} )
								}
							/>
						</div>
					) ) }
					<Button
						variant="secondary"
						onClick={ addButton }
						disabled={ buttons.length >= 4 }
						__next40pxDefaultSize
					>
						{ __( 'Add button', 'tfv-dynamic-studio' ) }
					</Button>
				</PanelBody>

				<PanelBody
					title={ __( 'Motion', 'tfv-dynamic-studio' ) }
					initialOpen={ false }
				>
					<SelectControl
						label={ __(
							'Entrance animation',
							'tfv-dynamic-studio'
						) }
						value={ a.entrance }
						options={ [
							{
								label: __( 'None', 'tfv-dynamic-studio' ),
								value: 'none',
							},
							{
								label: __( 'Fade in', 'tfv-dynamic-studio' ),
								value: 'fade',
							},
							{
								label: __( 'Rise', 'tfv-dynamic-studio' ),
								value: 'rise',
							},
							{
								label: __(
									'Heading reveal',
									'tfv-dynamic-studio'
								),
								value: 'reveal',
							},
						] }
						onChange={ ( entrance ) =>
							setAttributes( { entrance } )
						}
						__nextHasNoMarginBottom
						__next40pxDefaultSize
					/>
					<ToggleControl
						label={ __(
							'Slow zoom (Ken Burns)',
							'tfv-dynamic-studio'
						) }
						checked={ a.kenBurns }
						onChange={ ( kenBurns ) =>
							setAttributes( { kenBurns } )
						}
						__nextHasNoMarginBottom
					/>
					<ToggleControl
						label={ __(
							'Subtle parallax on scroll',
							'tfv-dynamic-studio'
						) }
						help={ __(
							'Desktop only. Disabled for visitors who prefer reduced motion.',
							'tfv-dynamic-studio'
						) }
						checked={ a.parallax }
						onChange={ ( parallax ) =>
							setAttributes( { parallax } )
						}
						__nextHasNoMarginBottom
					/>
					<ToggleControl
						label={ __( 'Show scroll hint', 'tfv-dynamic-studio' ) }
						checked={ a.scrollHint }
						onChange={ ( scrollHint ) =>
							setAttributes( { scrollHint } )
						}
						__nextHasNoMarginBottom
					/>
				</PanelBody>

				<PanelBody
					title={ __( 'Mobile', 'tfv-dynamic-studio' ) }
					initialOpen={ false }
				>
					{ a.mediaType === 'image' && (
						<ImageControl
							label={ __(
								'Mobile image (optional)',
								'tfv-dynamic-studio'
							) }
							help={ __(
								'A portrait crop shown on phones instead of the desktop image.',
								'tfv-dynamic-studio'
							) }
							id={ a.mobileImageId }
							url={ a.mobileImageUrl }
							onSelect={ ( media ) =>
								setAttributes( {
									mobileImageId: media?.id || 0,
									mobileImageUrl: mediaUrl( media, 'large' ),
								} )
							}
							onRemove={ () =>
								setAttributes( {
									mobileImageId: 0,
									mobileImageUrl: '',
								} )
							}
						/>
					) }
					<UnitControl
						label={ __(
							'Mobile height (optional)',
							'tfv-dynamic-studio'
						) }
						value={ a.mobileHeight }
						onChange={ ( mobileHeight ) =>
							setAttributes( {
								mobileHeight: mobileHeight || '',
							} )
						}
						units={ [
							{ value: 'svh', label: 'svh' },
							{ value: 'px', label: 'px' },
						] }
						__next40pxDefaultSize
					/>
					<SelectControl
						label={ __(
							'Mobile text alignment',
							'tfv-dynamic-studio'
						) }
						value={ a.mobileAlign }
						options={ [
							{
								label: __(
									'Same as desktop',
									'tfv-dynamic-studio'
								),
								value: 'inherit',
							},
							{
								label: __( 'Left', 'tfv-dynamic-studio' ),
								value: 'left',
							},
							{
								label: __( 'Center', 'tfv-dynamic-studio' ),
								value: 'center',
							},
						] }
						onChange={ ( mobileAlign ) =>
							setAttributes( { mobileAlign } )
						}
						__nextHasNoMarginBottom
						__next40pxDefaultSize
					/>
					<ToggleControl
						label={ __(
							'Hide intro text on phones',
							'tfv-dynamic-studio'
						) }
						checked={ a.hideTextOnMobile }
						onChange={ ( hideTextOnMobile ) =>
							setAttributes( { hideTextOnMobile } )
						}
						__nextHasNoMarginBottom
					/>
				</PanelBody>
			</InspectorControls>

			<section { ...blockProps }>
				{ showMedia && (
					<>
						<div
							className="tfv-hero__media"
							style={
								a.mediaType === 'gradient'
									? { background: a.gradient }
									: undefined
							}
						>
							{ a.mediaType === 'video' && a.videoUrl && (
								<video
									className="tfv-hero__video"
									src={ a.videoUrl }
									poster={ a.imageUrl || undefined }
									muted
									loop
									playsInline
									autoPlay
									style={ { objectPosition: position } }
								/>
							) }
							{ ( a.mediaType === 'image' ||
								( a.mediaType === 'video' && ! a.videoUrl ) ) &&
								hasImage && (
									<img
										src={ a.imageUrl }
										alt=""
										style={ { objectPosition: position } }
									/>
								) }
						</div>
						{ a.mediaType === 'image' && ! hasImage && (
							<div className="tfv-hero__placeholder" />
						) }
						<div className="tfv-hero__overlay" />
					</>
				) }
				<div className="tfv-hero__inner">
					<div className="tfv-hero__content">
						{ ( isSelected || a.eyebrow ) && (
							<RichText
								tagName="p"
								className="tfv-eyebrow"
								value={ a.eyebrow }
								onChange={ ( eyebrow ) =>
									setAttributes( { eyebrow } )
								}
								placeholder={ __(
									'Eyebrow (optional)',
									'tfv-dynamic-studio'
								) }
								allowedFormats={ [] }
							/>
						) }
						<RichText
							tagName={ HeadingTag }
							className="tfv-hero__heading"
							value={ a.heading }
							onChange={ ( heading ) =>
								setAttributes( { heading } )
							}
							placeholder={ __(
								'Write a heading…',
								'tfv-dynamic-studio'
							) }
							allowedFormats={ [ 'core/italic', 'core/bold' ] }
						/>
						{ ( isSelected || a.text ) && (
							<RichText
								tagName="p"
								className="tfv-hero__text"
								value={ a.text }
								onChange={ ( text ) =>
									setAttributes( { text } )
								}
								placeholder={ __(
									'Add a short introduction…',
									'tfv-dynamic-studio'
								) }
								allowedFormats={ [
									'core/bold',
									'core/italic',
									'core/link',
								] }
							/>
						) }
						{ buttons.length > 0 && (
							<div className="tfv-buttons">
								{ buttons.map( ( button, index ) => (
									<RichText
										key={ index }
										tagName="span"
										className={ `tfv-button tfv-button--${
											button.variant || 'primary'
										}` }
										value={ button.text }
										onChange={ ( text ) =>
											updateButton( index, { text } )
										}
										placeholder={ __(
											'Button text',
											'tfv-dynamic-studio'
										) }
										allowedFormats={ [] }
										withoutInteractiveFormatting
									/>
								) ) }
							</div>
						) }
					</div>
				</div>
			</section>
		</>
	);
}
