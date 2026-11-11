/**
 * Shared "content source" controls for blocks that can be connected to a
 * content collection (cards, testimonials).
 */
import { __ } from '@wordpress/i18n';
import {
	SelectControl,
	RangeControl,
	Notice,
	__experimentalToggleGroupControl as ToggleGroupControl, // eslint-disable-line @wordpress/no-unsafe-wp-apis
	__experimentalToggleGroupControlOption as ToggleGroupControlOption, // eslint-disable-line @wordpress/no-unsafe-wp-apis
} from '@wordpress/components';

export function getCollections() {
	return window.tfvStudio?.collections || {};
}

/**
 * @param {Object}   props
 * @param {Object}   props.attributes
 * @param {Function} props.setAttributes
 * @param {string}   props.manualHelp      Help text for manual mode.
 * @param {string}   props.fixedCollection Lock the collection to one post type.
 */
export function CollectionSourceControls( {
	attributes,
	setAttributes,
	manualHelp,
	fixedCollection,
} ) {
	const collections = getCollections();
	const categories = window.tfvStudio?.categories || [];
	const isCollection = attributes.source === 'collection';
	const options = Object.entries( collections ).map( ( [ value, def ] ) => ( {
		value,
		label: def.label,
	} ) );
	const available = fixedCollection
		? !! collections[ fixedCollection ]
		: options.length > 0;

	return (
		<>
			<ToggleGroupControl
				label={ __( 'Source', 'tfv-dynamic-studio' ) }
				value={ attributes.source }
				onChange={ ( source ) => {
					const next = { source };
					if ( source === 'collection' ) {
						next.collection =
							fixedCollection ||
							attributes.collection ||
							options[ 0 ]?.value ||
							'';
					}
					setAttributes( next );
				} }
				help={ ! isCollection ? manualHelp : undefined }
				isBlock
				__nextHasNoMarginBottom
				__next40pxDefaultSize
			>
				<ToggleGroupControlOption
					value="manual"
					label={ __( 'Manual', 'tfv-dynamic-studio' ) }
				/>
				<ToggleGroupControlOption
					value="collection"
					label={ __( 'Collection', 'tfv-dynamic-studio' ) }
				/>
			</ToggleGroupControl>
			{ isCollection && ! available && (
				<Notice status="warning" isDismissible={ false }>
					{ __(
						'This collection is not enabled. Enable it under TFV Studio → Settings.',
						'tfv-dynamic-studio'
					) }
				</Notice>
			) }
			{ isCollection && available && (
				<>
					{ ! fixedCollection && (
						<SelectControl
							label={ __( 'Collection', 'tfv-dynamic-studio' ) }
							value={ attributes.collection }
							options={ options }
							onChange={ ( collection ) =>
								setAttributes( { collection } )
							}
							__nextHasNoMarginBottom
							__next40pxDefaultSize
						/>
					) }
					{ categories.length > 0 && (
						<SelectControl
							label={ __( 'Category', 'tfv-dynamic-studio' ) }
							value={ String( attributes.category || 0 ) }
							options={ [
								{
									label: __( 'All', 'tfv-dynamic-studio' ),
									value: '0',
								},
								...categories.map( ( term ) => ( {
									label: term.name,
									value: String( term.id ),
								} ) ),
							] }
							onChange={ ( value ) =>
								setAttributes( {
									category: parseInt( value, 10 ) || 0,
								} )
							}
							__nextHasNoMarginBottom
							__next40pxDefaultSize
						/>
					) }
					<RangeControl
						label={ __(
							'Number of entries',
							'tfv-dynamic-studio'
						) }
						value={ attributes.count }
						onChange={ ( count ) => setAttributes( { count } ) }
						min={ 1 }
						max={ 24 }
						__nextHasNoMarginBottom
						__next40pxDefaultSize
					/>
					<SelectControl
						label={ __( 'Order by', 'tfv-dynamic-studio' ) }
						value={ `${ attributes.orderBy }:${ attributes.order }` }
						options={ [
							{
								label: __(
									'Manual order (page attributes)',
									'tfv-dynamic-studio'
								),
								value: 'menu_order:asc',
							},
							{
								label: __(
									'Newest first',
									'tfv-dynamic-studio'
								),
								value: 'date:desc',
							},
							{
								label: __(
									'Oldest first',
									'tfv-dynamic-studio'
								),
								value: 'date:asc',
							},
							{
								label: __( 'Title A–Z', 'tfv-dynamic-studio' ),
								value: 'title:asc',
							},
						] }
						onChange={ ( value ) => {
							const [ orderBy, order ] = value.split( ':' );
							setAttributes( { orderBy, order } );
						} }
						__nextHasNoMarginBottom
						__next40pxDefaultSize
					/>
				</>
			) }
		</>
	);
}
