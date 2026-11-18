import { __ } from '@wordpress/i18n';
import {
	useBlockProps,
	RichText,
	InspectorControls,
	BlockControls,
	MediaReplaceFlow,
	MediaUpload,
	MediaUploadCheck,
} from '@wordpress/block-editor';
import { PanelBody, TextControl, TextareaControl } from '@wordpress/components';
import { ImageControl, LinkField, mediaUrl } from '../../shared/components';

export default function Edit( {
	attributes,
	setAttributes,
	context,
	isSelected,
} ) {
	const a = attributes;
	const show = ( key ) => context[ `tfv/cards/${ key }` ] !== false;
	const ratio = context[ 'tfv/cards/ratio' ] || '4/3';
	const TitleTag = context[ 'tfv/cards/titleTag' ] || 'h3';
	const blockProps = useBlockProps( { className: 'tfv-card' } );
	const features = Array.isArray( a.features ) ? a.features : [];

	const setImage = ( media ) =>
		setAttributes( {
			imageId: media?.id || 0,
			imageUrl: mediaUrl( media, 'large' ),
			imageAlt: media?.alt || '',
		} );
	const removeImage = () =>
		setAttributes( { imageId: 0, imageUrl: '', imageAlt: '' } );

	const hasPrice = !! ( a.price || a.pricePrefix || a.priceSuffix );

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
					title={ __( 'Card content', 'tfv-dynamic-studio' ) }
					initialOpen
				>
					<ImageControl
						label={ __( 'Image', 'tfv-dynamic-studio' ) }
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
					<TextControl
						label={ __( 'Category label', 'tfv-dynamic-studio' ) }
						value={ a.badge }
						onChange={ ( badge ) => setAttributes( { badge } ) }
						__nextHasNoMarginBottom
						__next40pxDefaultSize
					/>
					<TextareaControl
						label={ __( 'Features', 'tfv-dynamic-studio' ) }
						help={ __(
							'One feature per line, e.g. “7 days”.',
							'tfv-dynamic-studio'
						) }
						value={ features.join( '\n' ) }
						onChange={ ( value ) =>
							setAttributes( {
								features: value.split( '\n' ),
							} )
						}
						onBlur={ () =>
							setAttributes( {
								features: features
									.map( ( line ) => line.trim() )
									.filter( Boolean ),
							} )
						}
						rows={ 4 }
						__nextHasNoMarginBottom
					/>
				</PanelBody>
				<PanelBody
					title={ __( 'Price', 'tfv-dynamic-studio' ) }
					initialOpen={ false }
				>
					<TextControl
						label={ __( 'Prefix', 'tfv-dynamic-studio' ) }
						placeholder={ __( 'from', 'tfv-dynamic-studio' ) }
						value={ a.pricePrefix }
						onChange={ ( pricePrefix ) =>
							setAttributes( { pricePrefix } )
						}
						__nextHasNoMarginBottom
						__next40pxDefaultSize
					/>
					<TextControl
						label={ __( 'Price', 'tfv-dynamic-studio' ) }
						help={ __(
							'Including currency. Leave empty to hide the price.',
							'tfv-dynamic-studio'
						) }
						value={ a.price }
						onChange={ ( price ) => setAttributes( { price } ) }
						__nextHasNoMarginBottom
						__next40pxDefaultSize
					/>
					<TextControl
						label={ __( 'Suffix', 'tfv-dynamic-studio' ) }
						placeholder={ __( 'per person', 'tfv-dynamic-studio' ) }
						value={ a.priceSuffix }
						onChange={ ( priceSuffix ) =>
							setAttributes( { priceSuffix } )
						}
						__nextHasNoMarginBottom
						__next40pxDefaultSize
					/>
				</PanelBody>
				<PanelBody
					title={ __( 'Link', 'tfv-dynamic-studio' ) }
					initialOpen={ false }
				>
					<TextControl
						label={ __( 'Link label', 'tfv-dynamic-studio' ) }
						value={ a.buttonText }
						onChange={ ( buttonText ) =>
							setAttributes( { buttonText } )
						}
						__nextHasNoMarginBottom
						__next40pxDefaultSize
					/>
					<TextControl
						label={ __( 'Price estimator room', 'tfv-dynamic-studio' ) }
						help={ __( 'Optional: exact room name in the linked Demo Stay Price Estimator. Only same-page #anchor links trigger selection. Without JavaScript, the link still works.', 'tfv-dynamic-studio' ) }
						value={ a.estimatorRoomName || '' }
						onChange={ ( estimatorRoomName ) => setAttributes( { estimatorRoomName } ) }
						__nextHasNoMarginBottom
						__next40pxDefaultSize
					/>
					<LinkField
						label={ __( 'Link target', 'tfv-dynamic-studio' ) }
						url={ a.buttonUrl }
						newTab={ a.newTab }
						onChange={ ( { url, newTab } ) =>
							setAttributes( { buttonUrl: url, newTab } )
						}
					/>
				</PanelBody>
			</InspectorControls>

			<article { ...blockProps }>
				{ show( 'showImage' ) && (
					<div
						className={ `tfv-card__media${
							a.imageUrl ? '' : ' tfv-card__media--empty'
						}` }
						style={ { aspectRatio: ratio } }
					>
						{ a.imageUrl ? (
							<img src={ a.imageUrl } alt="" />
						) : (
							<MediaUploadCheck>
								<MediaUpload
									onSelect={ setImage }
									allowedTypes={ [ 'image' ] }
									value={ a.imageId }
									render={ ( { open } ) => (
										<button
											type="button"
											className="tfv-card__media-button"
											onClick={ open }
										>
											{ __(
												'Select image',
												'tfv-dynamic-studio'
											) }
										</button>
									) }
								/>
							</MediaUploadCheck>
						) }
						{ show( 'showBadge' ) && ( a.badge || isSelected ) && (
							<RichText
								tagName="span"
								className="tfv-card__badge"
								value={ a.badge }
								onChange={ ( badge ) =>
									setAttributes( { badge } )
								}
								placeholder={ __(
									'Label',
									'tfv-dynamic-studio'
								) }
								allowedFormats={ [] }
							/>
						) }
					</div>
				) }
				<div className="tfv-card__body">
					<RichText
						tagName={ TitleTag }
						className="tfv-card__title"
						value={ a.title }
						onChange={ ( title ) => setAttributes( { title } ) }
						placeholder={ __( 'Card title', 'tfv-dynamic-studio' ) }
						allowedFormats={ [ 'core/italic' ] }
					/>
					{ show( 'showText' ) && (
						<RichText
							tagName="p"
							className="tfv-card__text"
							value={ a.text }
							onChange={ ( text ) => setAttributes( { text } ) }
							placeholder={ __(
								'Short description…',
								'tfv-dynamic-studio'
							) }
							allowedFormats={ [ 'core/bold', 'core/italic' ] }
						/>
					) }
					{ show( 'showMeta' ) && features.length > 0 && (
						<ul className="tfv-card__facts">
							{ features
								.filter( ( line ) => line.trim() )
								.map( ( line, index ) => (
									<li
										className="tfv-card__fact"
										key={ index }
									>
										<svg
											className="tfv-icon"
											viewBox="0 0 24 24"
											fill="none"
											stroke="currentColor"
											strokeWidth="1.5"
											aria-hidden="true"
										>
											<path d="m5 12.5 4.5 4.5L19 7.5" />
										</svg>
										<span>{ line }</span>
									</li>
								) ) }
						</ul>
					) }
					{ ( ( show( 'showPrice' ) && ( hasPrice || isSelected ) ) ||
						( show( 'showButton' ) &&
							( a.buttonText || isSelected ) ) ) && (
						<div className="tfv-card__footer">
							{ show( 'showPrice' ) &&
								( hasPrice || isSelected ) && (
									<p className="tfv-card__price">
										{ a.pricePrefix && (
											<span className="tfv-card__price-note">
												{ a.pricePrefix }{ ' ' }
											</span>
										) }
										<RichText
											tagName="span"
											className="tfv-card__price-value"
											value={ a.price }
											onChange={ ( price ) =>
												setAttributes( { price } )
											}
											placeholder={ __(
												'Price',
												'tfv-dynamic-studio'
											) }
											allowedFormats={ [] }
										/>
										{ a.priceSuffix && (
											<span className="tfv-card__price-note">
												{ ' ' }
												{ a.priceSuffix }
											</span>
										) }
									</p>
								) }
							{ show( 'showButton' ) &&
								( a.buttonText || isSelected ) && (
									<RichText
										tagName="span"
										className="tfv-card__link"
										value={ a.buttonText }
										onChange={ ( buttonText ) =>
											setAttributes( { buttonText } )
										}
										placeholder={ __(
											'Link label',
											'tfv-dynamic-studio'
										) }
										allowedFormats={ [] }
									/>
								) }
						</div>
					) }
				</div>
			</article>
		</>
	);
}
