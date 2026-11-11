import { __ } from '@wordpress/i18n';
import {
	useBlockProps,
	useInnerBlocksProps,
	InspectorControls,
	InnerBlocks,
} from '@wordpress/block-editor';
import {
	PanelBody,
	SelectControl,
	ToggleControl,
	TextControl,
	Notice,
	__experimentalToggleGroupControl as ToggleGroupControl, // eslint-disable-line @wordpress/no-unsafe-wp-apis
	__experimentalToggleGroupControlOption as ToggleGroupControlOption, // eslint-disable-line @wordpress/no-unsafe-wp-apis
} from '@wordpress/components';
import ServerSideRender from '@wordpress/server-side-render';
import {
	ColumnsControl,
	SliderControl,
	RatioControl,
} from '../../shared/components';
import { CollectionSourceControls } from '../../shared/collection-controls';

const TEMPLATE = [ [ 'tfv/card' ], [ 'tfv/card' ], [ 'tfv/card' ] ];

export default function Edit( { attributes, setAttributes, name } ) {
	const a = attributes;
	const isCollection = a.source === 'collection';

	const blockProps = useBlockProps( {
		className: [
			'tfv-cards',
			'is-editor',
			`tfv-cards--${ a.layout }`,
			`tfv-cards--style-${ a.cardStyle }`,
			`tfv-cards--hover-${ a.hover }`,
		].join( ' ' ),
		style: {
			'--tfv-cols': a.columns,
			'--tfv-cols-t': a.columnsTablet,
			'--tfv-cols-m': a.columnsMobile,
			'--tfv-gap': `${ a.gap }px`,
		},
	} );

	const innerBlocksProps = useInnerBlocksProps(
		{
			className:
				a.layout === 'carousel'
					? 'tfv-cards__track tfv-slider__track'
					: 'tfv-cards__track',
		},
		{
			allowedBlocks: [ 'tfv/card' ],
			template: TEMPLATE,
			orientation: 'horizontal',
			renderAppender: InnerBlocks.ButtonBlockAppender,
		}
	);

	return (
		<>
			<InspectorControls>
				<PanelBody
					title={ __( 'Content source', 'tfv-dynamic-studio' ) }
					initialOpen
				>
					<CollectionSourceControls
						attributes={ a }
						setAttributes={ setAttributes }
						manualHelp={ __(
							'Cards are edited directly on the page. Use the + button to add cards, drag or use the arrows to reorder.',
							'tfv-dynamic-studio'
						) }
					/>
					{ isCollection && (
						<>
							<TextControl
								label={ __(
									'Default link label',
									'tfv-dynamic-studio'
								) }
								value={ a.buttonLabel }
								onChange={ ( buttonLabel ) =>
									setAttributes( { buttonLabel } )
								}
								placeholder={ __(
									'Discover',
									'tfv-dynamic-studio'
								) }
								__nextHasNoMarginBottom
								__next40pxDefaultSize
							/>
							<TextControl
								label={ __(
									'Text when the collection is empty',
									'tfv-dynamic-studio'
								) }
								help={ __(
									'Leave empty to show nothing to visitors.',
									'tfv-dynamic-studio'
								) }
								value={ a.emptyText }
								onChange={ ( emptyText ) =>
									setAttributes( { emptyText } )
								}
								__nextHasNoMarginBottom
								__next40pxDefaultSize
							/>
						</>
					) }
				</PanelBody>

				<PanelBody
					title={ __( 'Layout', 'tfv-dynamic-studio' ) }
					initialOpen={ false }
				>
					<ToggleGroupControl
						label={ __( 'Presentation', 'tfv-dynamic-studio' ) }
						value={ a.layout }
						onChange={ ( layout ) => setAttributes( { layout } ) }
						isBlock
						__nextHasNoMarginBottom
						__next40pxDefaultSize
					>
						<ToggleGroupControlOption
							value="grid"
							label={ __( 'Grid', 'tfv-dynamic-studio' ) }
						/>
						<ToggleGroupControlOption
							value="carousel"
							label={ __( 'Carousel', 'tfv-dynamic-studio' ) }
						/>
					</ToggleGroupControl>
					<ColumnsControl
						attributes={ a }
						setAttributes={ setAttributes }
					/>
					{ a.layout === 'carousel' && (
						<SliderControl
							attributes={ a }
							setAttributes={ setAttributes }
						/>
					) }
				</PanelBody>

				<PanelBody
					title={ __( 'Card design', 'tfv-dynamic-studio' ) }
					initialOpen={ false }
				>
					<SelectControl
						label={ __( 'Card style', 'tfv-dynamic-studio' ) }
						value={ a.cardStyle }
						options={ [
							{
								label: __( 'Elevated', 'tfv-dynamic-studio' ),
								value: 'elevated',
							},
							{
								label: __( 'Outline', 'tfv-dynamic-studio' ),
								value: 'outline',
							},
							{
								label: __(
									'Minimal (editorial)',
									'tfv-dynamic-studio'
								),
								value: 'minimal',
							},
							{
								label: __(
									'Text on image',
									'tfv-dynamic-studio'
								),
								value: 'overlay',
							},
						] }
						onChange={ ( cardStyle ) =>
							setAttributes( { cardStyle } )
						}
						__nextHasNoMarginBottom
						__next40pxDefaultSize
					/>
					<RatioControl
						value={ a.imageRatio }
						onChange={ ( imageRatio ) =>
							setAttributes( { imageRatio } )
						}
					/>
					<SelectControl
						label={ __( 'Hover effect', 'tfv-dynamic-studio' ) }
						value={ a.hover }
						options={ [
							{
								label: __( 'None', 'tfv-dynamic-studio' ),
								value: 'none',
							},
							{
								label: __( 'Lift', 'tfv-dynamic-studio' ),
								value: 'lift',
							},
							{
								label: __( 'Image zoom', 'tfv-dynamic-studio' ),
								value: 'zoom',
							},
							{
								label: __(
									'Reveal details',
									'tfv-dynamic-studio'
								),
								value: 'reveal',
							},
						] }
						onChange={ ( hover ) => setAttributes( { hover } ) }
						__nextHasNoMarginBottom
						__next40pxDefaultSize
					/>
					<SelectControl
						label={ __(
							'Title heading level',
							'tfv-dynamic-studio'
						) }
						value={ a.titleTag }
						options={ [
							{ label: 'H2', value: 'h2' },
							{ label: 'H3', value: 'h3' },
							{ label: 'H4', value: 'h4' },
							{
								label: __( 'Paragraph', 'tfv-dynamic-studio' ),
								value: 'p',
							},
						] }
						onChange={ ( titleTag ) =>
							setAttributes( { titleTag } )
						}
						__nextHasNoMarginBottom
						__next40pxDefaultSize
					/>
				</PanelBody>

				<PanelBody
					title={ __( 'Visible elements', 'tfv-dynamic-studio' ) }
					initialOpen={ false }
				>
					{ [
						[ 'showImage', __( 'Image', 'tfv-dynamic-studio' ) ],
						[
							'showBadge',
							__( 'Category label', 'tfv-dynamic-studio' ),
						],
						[
							'showText',
							__( 'Description', 'tfv-dynamic-studio' ),
						],
						[ 'showMeta', __( 'Features', 'tfv-dynamic-studio' ) ],
						[ 'showPrice', __( 'Price', 'tfv-dynamic-studio' ) ],
						[
							'showButton',
							__( 'Link / button', 'tfv-dynamic-studio' ),
						],
					].map( ( [ key, label ] ) => (
						<ToggleControl
							key={ key }
							label={ label }
							checked={ a[ key ] }
							onChange={ ( value ) =>
								setAttributes( { [ key ]: value } )
							}
							__nextHasNoMarginBottom
						/>
					) ) }
				</PanelBody>
			</InspectorControls>

			{ isCollection ? (
				<div { ...blockProps }>
					{ a.collection ? (
						<>
							<p className="tfv-collection-notice">
								{ __(
									'Live content from a collection. Edit the entries under TFV Studio in the dashboard – this block updates automatically.',
									'tfv-dynamic-studio'
								) }
							</p>
							<ServerSideRender
								block={ name }
								attributes={ a }
								skipBlockSupportAttributes
							/>
						</>
					) : (
						<Notice status="info" isDismissible={ false }>
							{ __(
								'Choose a content collection in the block settings.',
								'tfv-dynamic-studio'
							) }
						</Notice>
					) }
				</div>
			) : (
				<div { ...blockProps }>
					<div { ...innerBlocksProps } />
				</div>
			) }
		</>
	);
}
