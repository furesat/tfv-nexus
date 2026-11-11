/**
 * Editor components shared by all TFV blocks.
 */
import { __ } from '@wordpress/i18n';
import * as blockEditor from '@wordpress/block-editor';
import {
	BaseControl,
	Button,
	RangeControl,
	SelectControl,
	TextControl,
	ToggleControl,
	Popover,
	Flex,
	FlexItem,
} from '@wordpress/components';
import { useState } from '@wordpress/element';

const { MediaUpload, MediaUploadCheck } = blockEditor;
const LinkControl =
	blockEditor.LinkControl || blockEditor.__experimentalLinkControl; // eslint-disable-line @wordpress/no-unsafe-wp-apis

/**
 * Picks the best URL of a media object for a given size.
 *
 * @param {Object} media Media object from the media modal.
 * @param {string} size  Preferred size.
 * @return {string} URL.
 */
export function mediaUrl( media, size = 'large' ) {
	const sizes = media?.sizes || media?.media_details?.sizes || {};
	return (
		sizes[ size ]?.url ||
		sizes[ size ]?.source_url ||
		media?.url ||
		media?.source_url ||
		''
	);
}

/**
 * Sidebar image picker with preview, replace and remove.
 *
 * @param {Object}   props
 * @param {string}   props.label
 * @param {number}   props.id
 * @param {string}   props.url
 * @param {Function} props.onSelect
 * @param {Function} props.onRemove
 * @param {string}   props.help
 * @param {string[]} props.allowedTypes
 */
export function ImageControl( {
	label,
	id,
	url,
	onSelect,
	onRemove,
	help,
	allowedTypes = [ 'image' ],
} ) {
	const isVideo = allowedTypes.includes( 'video' );
	return (
		<BaseControl
			help={ help }
			className="tfv-image-control"
			__nextHasNoMarginBottom
		>
			<BaseControl.VisualLabel>{ label }</BaseControl.VisualLabel>
			<MediaUploadCheck>
				<MediaUpload
					onSelect={ onSelect }
					allowedTypes={ allowedTypes }
					value={ id }
					render={ ( { open } ) => (
						<div className="tfv-image-control__body">
							{ url && ! isVideo && (
								<button
									type="button"
									className="tfv-image-control__preview"
									onClick={ open }
									aria-label={ __(
										'Replace image',
										'tfv-dynamic-studio'
									) }
								>
									<img src={ url } alt="" />
								</button>
							) }
							{ url && isVideo && (
								<p className="tfv-image-control__file">
									{ url.split( '/' ).pop() }
								</p>
							) }
							<Flex justify="flex-start" gap={ 2 }>
								<FlexItem>
									<Button
										variant="secondary"
										onClick={ open }
										__next40pxDefaultSize
									>
										{ url
											? __(
													'Replace',
													'tfv-dynamic-studio'
											  )
											: __(
													'Select from Media Library',
													'tfv-dynamic-studio'
											  ) }
									</Button>
								</FlexItem>
								{ url && (
									<FlexItem>
										<Button
											variant="tertiary"
											isDestructive
											onClick={ onRemove }
											__next40pxDefaultSize
										>
											{ __(
												'Remove',
												'tfv-dynamic-studio'
											) }
										</Button>
									</FlexItem>
								) }
							</Flex>
						</div>
					) }
				/>
			</MediaUploadCheck>
		</BaseControl>
	);
}

/**
 * Responsive column controls (desktop / tablet / mobile).
 *
 * @param {Object}   props
 * @param {Object}   props.attributes
 * @param {Function} props.setAttributes
 * @param {number}   props.max
 */
export function ColumnsControl( { attributes, setAttributes, max = 6 } ) {
	return (
		<>
			<RangeControl
				label={ __( 'Columns (desktop)', 'tfv-dynamic-studio' ) }
				value={ attributes.columns }
				onChange={ ( columns ) => setAttributes( { columns } ) }
				min={ 1 }
				max={ max }
				__nextHasNoMarginBottom
				__next40pxDefaultSize
			/>
			<RangeControl
				label={ __( 'Columns (tablet)', 'tfv-dynamic-studio' ) }
				value={ attributes.columnsTablet }
				onChange={ ( columnsTablet ) =>
					setAttributes( { columnsTablet } )
				}
				min={ 1 }
				max={ 4 }
				__nextHasNoMarginBottom
				__next40pxDefaultSize
			/>
			<RangeControl
				label={ __( 'Columns (mobile)', 'tfv-dynamic-studio' ) }
				value={ attributes.columnsMobile }
				onChange={ ( columnsMobile ) =>
					setAttributes( { columnsMobile } )
				}
				min={ 1 }
				max={ 3 }
				__nextHasNoMarginBottom
				__next40pxDefaultSize
			/>
			<RangeControl
				label={ __( 'Gap (px)', 'tfv-dynamic-studio' ) }
				value={ attributes.gap }
				onChange={ ( gap ) => setAttributes( { gap } ) }
				min={ 0 }
				max={ 80 }
				__nextHasNoMarginBottom
				__next40pxDefaultSize
			/>
		</>
	);
}

/**
 * Autoplay / arrows / dots controls for sliders.
 *
 * @param {Object}   props
 * @param {Object}   props.attributes
 * @param {Function} props.setAttributes
 */
export function SliderControl( { attributes, setAttributes } ) {
	return (
		<>
			<ToggleControl
				label={ __( 'Show arrows', 'tfv-dynamic-studio' ) }
				checked={ attributes.showArrows }
				onChange={ ( showArrows ) => setAttributes( { showArrows } ) }
				__nextHasNoMarginBottom
			/>
			<ToggleControl
				label={ __( 'Show position indicator', 'tfv-dynamic-studio' ) }
				checked={ attributes.showDots }
				onChange={ ( showDots ) => setAttributes( { showDots } ) }
				__nextHasNoMarginBottom
			/>
			<ToggleControl
				label={ __( 'Autoplay', 'tfv-dynamic-studio' ) }
				help={ __(
					'Pauses on hover and focus, offers a pause button and is disabled for visitors who prefer reduced motion.',
					'tfv-dynamic-studio'
				) }
				checked={ attributes.autoplay }
				onChange={ ( autoplay ) => setAttributes( { autoplay } ) }
				__nextHasNoMarginBottom
			/>
			{ attributes.autoplay && (
				<RangeControl
					label={ __(
						'Autoplay interval (seconds)',
						'tfv-dynamic-studio'
					) }
					value={ Math.round( attributes.autoplayDelay / 1000 ) }
					onChange={ ( value ) =>
						setAttributes( { autoplayDelay: value * 1000 } )
					}
					min={ 2 }
					max={ 20 }
					__nextHasNoMarginBottom
					__next40pxDefaultSize
				/>
			) }
		</>
	);
}

/**
 * Link field: text input with page search in a popover.
 *
 * @param {Object}   props
 * @param {string}   props.label
 * @param {string}   props.url
 * @param {boolean}  props.newTab
 * @param {Function} props.onChange Receives { url, newTab }.
 */
export function LinkField( { label, url, newTab, onChange } ) {
	const [ open, setOpen ] = useState( false );
	const [ anchor, setAnchor ] = useState( null );
	return (
		<div className="tfv-link-field" ref={ setAnchor }>
			<TextControl
				label={ label || __( 'Link', 'tfv-dynamic-studio' ) }
				value={ url || '' }
				onChange={ ( value ) => onChange( { url: value, newTab } ) }
				placeholder="https://"
				type="url"
				__nextHasNoMarginBottom
				__next40pxDefaultSize
			/>
			<Flex justify="space-between" className="tfv-link-field__tools">
				{ LinkControl && (
					<Button variant="link" onClick={ () => setOpen( true ) }>
						{ __( 'Search pages…', 'tfv-dynamic-studio' ) }
					</Button>
				) }
				<ToggleControl
					label={ __( 'New tab', 'tfv-dynamic-studio' ) }
					checked={ !! newTab }
					onChange={ ( value ) => onChange( { url, newTab: value } ) }
					__nextHasNoMarginBottom
				/>
			</Flex>
			{ open && LinkControl && (
				<Popover
					anchor={ anchor }
					onClose={ () => setOpen( false ) }
					placement="left-start"
					focusOnMount="firstElement"
				>
					<LinkControl
						value={ { url: url || '', opensInNewTab: !! newTab } }
						onChange={ ( next ) => {
							onChange( {
								url: next?.url || '',
								newTab: !! next?.opensInNewTab,
							} );
							setOpen( false );
						} }
						onRemove={ () => {
							onChange( { url: '', newTab: false } );
							setOpen( false );
						} }
					/>
				</Popover>
			) }
		</div>
	);
}

/**
 * Up / down / remove buttons for list items edited in the sidebar.
 *
 * @param {Object}   props
 * @param {number}   props.index
 * @param {number}   props.count
 * @param {Function} props.onMove   Receives (from, to).
 * @param {Function} props.onRemove Receives index.
 */
export function ItemTools( { index, count, onMove, onRemove } ) {
	return (
		<Flex justify="flex-end" gap={ 1 } className="tfv-item-tools">
			<Button
				size="small"
				icon="arrow-up-alt2"
				label={ __( 'Move up', 'tfv-dynamic-studio' ) }
				disabled={ index === 0 }
				onClick={ () => onMove( index, index - 1 ) }
			/>
			<Button
				size="small"
				icon="arrow-down-alt2"
				label={ __( 'Move down', 'tfv-dynamic-studio' ) }
				disabled={ index === count - 1 }
				onClick={ () => onMove( index, index + 1 ) }
			/>
			<Button
				size="small"
				icon="trash"
				isDestructive
				label={ __( 'Remove', 'tfv-dynamic-studio' ) }
				onClick={ () => onRemove( index ) }
			/>
		</Flex>
	);
}

/**
 * Moves an array item immutably.
 *
 * @param {Array}  list
 * @param {number} from
 * @param {number} to
 * @return {Array} New list.
 */
export function moveItem( list, from, to ) {
	const next = [ ...list ];
	const [ item ] = next.splice( from, 1 );
	next.splice( to, 0, item );
	return next;
}

export const RATIO_OPTIONS = [
	{ label: '1:1', value: '1/1' },
	{ label: '4:3', value: '4/3' },
	{ label: '3:2', value: '3/2' },
	{ label: '16:9', value: '16/9' },
	{ label: '21:9', value: '21/9' },
	{ label: '3:4', value: '3/4' },
	{ label: '4:5', value: '4/5' },
	{ label: '2:3', value: '2/3' },
];

/**
 * Aspect ratio select.
 *
 * @param {Object}   props
 * @param {string}   props.value
 * @param {Function} props.onChange
 * @param {Array}    props.extra    Extra options prepended to the list.
 */
export function RatioControl( { value, onChange, extra = [] } ) {
	return (
		<SelectControl
			label={ __( 'Image ratio', 'tfv-dynamic-studio' ) }
			value={ value }
			options={ [ ...extra, ...RATIO_OPTIONS ] }
			onChange={ onChange }
			__nextHasNoMarginBottom
			__next40pxDefaultSize
		/>
	);
}

/**
 * Inline SVG icon preview matching Render::icons() on the server.
 */
export const ICON_LABELS = {
	pin: __( 'Pin', 'tfv-dynamic-studio' ),
	clock: __( 'Clock', 'tfv-dynamic-studio' ),
	calendar: __( 'Calendar', 'tfv-dynamic-studio' ),
	people: __( 'People', 'tfv-dynamic-studio' ),
	bed: __( 'Bed', 'tfv-dynamic-studio' ),
	car: __( 'Car', 'tfv-dynamic-studio' ),
	route: __( 'Route', 'tfv-dynamic-studio' ),
	food: __( 'Food', 'tfv-dynamic-studio' ),
	sun: __( 'Sun', 'tfv-dynamic-studio' ),
	star: __( 'Star', 'tfv-dynamic-studio' ),
	flag: __( 'Flag', 'tfv-dynamic-studio' ),
	camera: __( 'Camera', 'tfv-dynamic-studio' ),
	boat: __( 'Boat', 'tfv-dynamic-studio' ),
	mountain: __( 'Mountain', 'tfv-dynamic-studio' ),
	wine: __( 'Wine', 'tfv-dynamic-studio' ),
	heart: __( 'Heart', 'tfv-dynamic-studio' ),
};
