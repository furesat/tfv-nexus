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
	ComboboxControl,
	__experimentalToggleGroupControl as ToggleGroupControl, // eslint-disable-line @wordpress/no-unsafe-wp-apis
	__experimentalToggleGroupControlOption as ToggleGroupControlOption, // eslint-disable-line @wordpress/no-unsafe-wp-apis
} from '@wordpress/components';
import { useSelect } from '@wordpress/data';
import { store as coreStore } from '@wordpress/core-data';
import ServerSideRender from '@wordpress/server-side-render';

const TEMPLATE = [
	[ 'tfv/timeline-item' ],
	[ 'tfv/timeline-item' ],
	[ 'tfv/timeline-item' ],
];

export default function Edit( { attributes, setAttributes, name, context } ) {
	const a = attributes;
	const hasTours = !! window.tfvStudio?.collections?.tfv_tour;
	const isItinerary = a.source === 'itinerary';

	const tours = useSelect(
		( select ) =>
			isItinerary && hasTours
				? select( coreStore ).getEntityRecords(
						'postType',
						'tfv_tour',
						{
							per_page: 100,
							_fields: 'id,title',
							status: 'publish',
						}
				  )
				: null,
		[ isItinerary, hasTours ]
	);

	const blockProps = useBlockProps( {
		className: [
			'tfv-timeline',
			'is-editor',
			`tfv-timeline--${ a.layout }`,
			`tfv-timeline--marker-${ a.marker }`,
			a.expandable ? 'tfv-timeline--expandable' : '',
		].join( ' ' ),
	} );
	const innerBlocksProps = useInnerBlocksProps(
		{ className: 'tfv-timeline__list' },
		{
			allowedBlocks: [ 'tfv/timeline-item' ],
			template: TEMPLATE,
			orientation: a.layout === 'horizontal' ? 'horizontal' : 'vertical',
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
					<ToggleGroupControl
						label={ __( 'Source', 'tfv-dynamic-studio' ) }
						value={ a.source }
						onChange={ ( source ) => setAttributes( { source } ) }
						help={
							isItinerary
								? __(
										'Steps come from the “Itinerary” field of a tour and update automatically.',
										'tfv-dynamic-studio'
								  )
								: __(
										'Steps are edited directly on the page.',
										'tfv-dynamic-studio'
								  )
						}
						isBlock
						__nextHasNoMarginBottom
						__next40pxDefaultSize
					>
						<ToggleGroupControlOption
							value="manual"
							label={ __( 'Manual', 'tfv-dynamic-studio' ) }
						/>
						<ToggleGroupControlOption
							value="itinerary"
							label={ __(
								'Tour itinerary',
								'tfv-dynamic-studio'
							) }
						/>
					</ToggleGroupControl>
					{ isItinerary && (
						<ComboboxControl
							label={ __( 'Tour', 'tfv-dynamic-studio' ) }
							value={ String( a.postId || 0 ) }
							options={ [
								{
									label: __(
										'Current tour (when placed on a tour page)',
										'tfv-dynamic-studio'
									),
									value: '0',
								},
								...( tours || [] ).map( ( tour ) => ( {
									label:
										tour.title?.rendered || `#${ tour.id }`,
									value: String( tour.id ),
								} ) ),
							] }
							onChange={ ( value ) =>
								setAttributes( {
									postId: parseInt( value, 10 ) || 0,
								} )
							}
							__nextHasNoMarginBottom
							__next40pxDefaultSize
						/>
					) }
				</PanelBody>
				<PanelBody
					title={ __( 'Layout', 'tfv-dynamic-studio' ) }
					initialOpen
				>
					<ToggleGroupControl
						label={ __( 'Direction', 'tfv-dynamic-studio' ) }
						help={ __(
							'Horizontal timelines switch to vertical on phones.',
							'tfv-dynamic-studio'
						) }
						value={ a.layout }
						onChange={ ( layout ) => setAttributes( { layout } ) }
						isBlock
						__nextHasNoMarginBottom
						__next40pxDefaultSize
					>
						<ToggleGroupControlOption
							value="vertical"
							label={ __( 'Vertical', 'tfv-dynamic-studio' ) }
						/>
						<ToggleGroupControlOption
							value="horizontal"
							label={ __( 'Horizontal', 'tfv-dynamic-studio' ) }
						/>
					</ToggleGroupControl>
					<SelectControl
						label={ __( 'Step marker', 'tfv-dynamic-studio' ) }
						value={ a.marker }
						options={ [
							{
								label: __( 'Number', 'tfv-dynamic-studio' ),
								value: 'number',
							},
							{
								label: __( 'Icon', 'tfv-dynamic-studio' ),
								value: 'icon',
							},
							{
								label: __( 'Dot', 'tfv-dynamic-studio' ),
								value: 'dot',
							},
						] }
						onChange={ ( marker ) => setAttributes( { marker } ) }
						__nextHasNoMarginBottom
						__next40pxDefaultSize
					/>
					<ToggleControl
						label={ __( 'Expandable steps', 'tfv-dynamic-studio' ) }
						help={ __(
							'Visitors open a step to read its details.',
							'tfv-dynamic-studio'
						) }
						checked={ a.expandable }
						onChange={ ( expandable ) =>
							setAttributes( { expandable } )
						}
						__nextHasNoMarginBottom
					/>
					{ a.expandable && (
						<ToggleControl
							label={ __(
								'Only one step open at a time',
								'tfv-dynamic-studio'
							) }
							checked={ a.exclusive }
							onChange={ ( exclusive ) =>
								setAttributes( { exclusive } )
							}
							__nextHasNoMarginBottom
						/>
					) }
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
						] }
						onChange={ ( titleTag ) =>
							setAttributes( { titleTag } )
						}
						__nextHasNoMarginBottom
						__next40pxDefaultSize
					/>
				</PanelBody>
			</InspectorControls>
			<div { ...blockProps }>
				{ isItinerary ? (
					<>
						<p className="tfv-collection-notice">
							{ __(
								'Live itinerary of a tour. Edit the steps in the tour itself.',
								'tfv-dynamic-studio'
							) }
						</p>
						<ServerSideRender
							block={ name }
							attributes={ {
								...a,
								postId: a.postId || context.postId || 0,
							} }
							skipBlockSupportAttributes
						/>
					</>
				) : (
					<ol { ...innerBlocksProps } />
				) }
			</div>
		</>
	);
}
