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
	__experimentalToggleGroupControl as ToggleGroupControl, // eslint-disable-line @wordpress/no-unsafe-wp-apis
	__experimentalToggleGroupControlOption as ToggleGroupControlOption, // eslint-disable-line @wordpress/no-unsafe-wp-apis
} from '@wordpress/components';
import ServerSideRender from '@wordpress/server-side-render';
import { ColumnsControl, SliderControl } from '../../shared/components';
import { CollectionSourceControls } from '../../shared/collection-controls';

const TEMPLATE = [
	[ 'tfv/testimonial' ],
	[ 'tfv/testimonial' ],
	[ 'tfv/testimonial' ],
];

export default function Edit( { attributes, setAttributes, name } ) {
	const a = attributes;
	const isCollection = a.source === 'collection';
	const blockProps = useBlockProps( {
		className: [
			'tfv-testimonials',
			'is-editor',
			`tfv-testimonials--${ a.layout }`,
			`tfv-testimonials--variant-${ a.variant }`,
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
				a.layout === 'slider'
					? 'tfv-testimonials__track tfv-slider__track'
					: 'tfv-testimonials__track',
		},
		{
			allowedBlocks: [ 'tfv/testimonial' ],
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
						fixedCollection="tfv_testimonial"
						manualHelp={ __(
							'Only add genuine guest feedback. Testimonials without a quote are not shown on the website.',
							'tfv-dynamic-studio'
						) }
					/>
					<TextControl
						label={ __(
							'Text while there are no testimonials',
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
							value="slider"
							label={ __( 'Slider', 'tfv-dynamic-studio' ) }
						/>
					</ToggleGroupControl>
					<SelectControl
						label={ __( 'Style', 'tfv-dynamic-studio' ) }
						value={ a.variant }
						options={ [
							{
								label: __( 'Cards', 'tfv-dynamic-studio' ),
								value: 'card',
							},
							{
								label: __( 'Plain', 'tfv-dynamic-studio' ),
								value: 'plain',
							},
							{
								label: __(
									'Featured (one large quote)',
									'tfv-dynamic-studio'
								),
								value: 'featured',
							},
						] }
						onChange={ ( variant ) => setAttributes( { variant } ) }
						__nextHasNoMarginBottom
						__next40pxDefaultSize
					/>
					{ a.variant !== 'featured' && (
						<ColumnsControl
							attributes={ a }
							setAttributes={ setAttributes }
							max={ 4 }
						/>
					) }
					{ a.layout === 'slider' && (
						<SliderControl
							attributes={ a }
							setAttributes={ setAttributes }
						/>
					) }
					<ToggleControl
						label={ __( 'Show rating', 'tfv-dynamic-studio' ) }
						checked={ a.showRating }
						onChange={ ( showRating ) =>
							setAttributes( { showRating } )
						}
						__nextHasNoMarginBottom
					/>
					<ToggleControl
						label={ __( 'Show photo', 'tfv-dynamic-studio' ) }
						checked={ a.showImage }
						onChange={ ( showImage ) =>
							setAttributes( { showImage } )
						}
						__nextHasNoMarginBottom
					/>
				</PanelBody>
			</InspectorControls>
			<div { ...blockProps }>
				{ isCollection ? (
					<>
						<p className="tfv-collection-notice">
							{ __(
								'Live content from the Testimonials collection.',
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
					<div { ...innerBlocksProps } />
				) }
			</div>
		</>
	);
}
