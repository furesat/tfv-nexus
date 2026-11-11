import { __, sprintf } from '@wordpress/i18n';
import {
	useBlockProps,
	RichText,
	InspectorControls,
	MediaUpload,
	MediaUploadCheck,
} from '@wordpress/block-editor';
import { PanelBody, RangeControl } from '@wordpress/components';
import { ImageControl, mediaUrl } from '../../shared/components';

export default function Edit( { attributes, setAttributes, context } ) {
	const a = attributes;
	const showRating = context[ 'tfv/testimonials/showRating' ] !== false;
	const showImage = context[ 'tfv/testimonials/showImage' ] !== false;
	const blockProps = useBlockProps( { className: 'tfv-testimonial' } );

	const setImage = ( media ) =>
		setAttributes( {
			imageId: media?.id || 0,
			imageUrl: mediaUrl( media, 'thumbnail' ),
		} );

	return (
		<>
			<InspectorControls>
				<PanelBody
					title={ __( 'Testimonial', 'tfv-dynamic-studio' ) }
					initialOpen
				>
					<ImageControl
						label={ __( 'Photo (optional)', 'tfv-dynamic-studio' ) }
						id={ a.imageId }
						url={ a.imageUrl }
						onSelect={ setImage }
						onRemove={ () =>
							setAttributes( { imageId: 0, imageUrl: '' } )
						}
					/>
					<RangeControl
						label={ __( 'Rating', 'tfv-dynamic-studio' ) }
						help={ __(
							'0 hides the stars. Only show ratings your guests really gave.',
							'tfv-dynamic-studio'
						) }
						value={ a.rating }
						onChange={ ( rating ) =>
							setAttributes( { rating: rating || 0 } )
						}
						min={ 0 }
						max={ 5 }
						__nextHasNoMarginBottom
						__next40pxDefaultSize
					/>
				</PanelBody>
			</InspectorControls>
			<figure { ...blockProps }>
				{ showRating && a.rating > 0 && (
					<div
						className="tfv-testimonial__rating"
						role="img"
						aria-label={ sprintf(
							/* translators: %d: rating from 1 to 5. */
							__( 'Rated %d out of 5', 'tfv-dynamic-studio' ),
							a.rating
						) }
					>
						{ [ 1, 2, 3, 4, 5 ].map( ( n ) => (
							<svg
								key={ n }
								className={ `tfv-icon ${
									n <= a.rating ? 'is-filled' : 'is-empty'
								}` }
								viewBox="0 0 24 24"
								fill="none"
								stroke="currentColor"
								strokeWidth="1.5"
							>
								<path d="m12 3.8 2.5 5.2 5.7.8-4.1 4 1 5.7L12 16.8l-5.1 2.7 1-5.7-4.1-4 5.7-.8Z" />
							</svg>
						) ) }
					</div>
				) }
				<blockquote className="tfv-testimonial__quote">
					<RichText
						tagName="p"
						value={ a.quote }
						onChange={ ( quote ) => setAttributes( { quote } ) }
						placeholder={ __(
							'Insert a genuine guest quote here…',
							'tfv-dynamic-studio'
						) }
						allowedFormats={ [ 'core/bold', 'core/italic' ] }
					/>
				</blockquote>
				<figcaption className="tfv-testimonial__author">
					{ showImage && (
						<MediaUploadCheck>
							<MediaUpload
								onSelect={ setImage }
								allowedTypes={ [ 'image' ] }
								value={ a.imageId }
								render={ ( { open } ) => (
									<button
										type="button"
										className="tfv-testimonial__photo-button"
										onClick={ open }
										aria-label={ __(
											'Select photo',
											'tfv-dynamic-studio'
										) }
									>
										{ a.imageUrl ? (
											<img src={ a.imageUrl } alt="" />
										) : (
											__( 'Photo', 'tfv-dynamic-studio' )
										) }
									</button>
								) }
							/>
						</MediaUploadCheck>
					) }
					<span className="tfv-testimonial__meta">
						<RichText
							tagName="span"
							className="tfv-testimonial__name"
							value={ a.name }
							onChange={ ( name ) => setAttributes( { name } ) }
							placeholder={ __(
								'Guest name',
								'tfv-dynamic-studio'
							) }
							allowedFormats={ [] }
						/>
						<RichText
							tagName="span"
							className="tfv-testimonial__role"
							value={ a.role }
							onChange={ ( role ) => setAttributes( { role } ) }
							placeholder={ __(
								'Origin / trip',
								'tfv-dynamic-studio'
							) }
							allowedFormats={ [] }
						/>
					</span>
				</figcaption>
			</figure>
		</>
	);
}
