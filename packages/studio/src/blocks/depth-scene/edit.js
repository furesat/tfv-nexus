import { __ } from '@wordpress/i18n';
import { useSelect } from '@wordpress/data';
import {
	useBlockProps,
	RichText,
	InspectorControls,
} from '@wordpress/block-editor';
import {
	PanelBody,
	TextControl,
	RangeControl,
	ToggleControl,
} from '@wordpress/components';
import { ImageControl } from '../../shared/components';

const clampTilt = ( value ) =>
	Math.max( 0, Math.min( 100, Number( value ) || 0 ) );

export default function Edit( { attributes, setAttributes } ) {
	const { headline, poster, poster_alt, tilt, motion_enabled } = attributes;
	const media = useSelect(
		( select ) =>
			poster ? select( 'core' ).getMedia( poster ) : null,
		[ poster ]
	);
	const posterUrl = media?.source_url || '';
	const blockProps = useBlockProps( {
		className: [
			'tfv-depth-scene',
			'is-editor',
			motion_enabled ? 'is-motion-enabled' : '',
		]
			.filter( Boolean )
			.join( ' ' ),
		style: {
			'--tfv-depth-tilt': `${ clampTilt( tilt ) / 10 }deg`,
		},
	} );

	return (
		<>
			<InspectorControls>
				<PanelBody
					title={ __( 'Scene content', 'tfv-dynamic-studio' ) }
					initialOpen
				>
					<TextControl
						label={ __( 'Headline', 'tfv-dynamic-studio' ) }
						value={ headline }
						onChange={ ( value ) =>
							setAttributes( { headline: value } )
						}
						__nextHasNoMarginBottom
						__next40pxDefaultSize
					/>
					<ImageControl
						label={ __( 'Poster image', 'tfv-dynamic-studio' ) }
						id={ poster }
						url={ posterUrl }
						onSelect={ ( image ) => {
							if ( ! image?.id ) {
								return;
							}
							setAttributes( {
								poster: image.id,
								poster_alt: image.alt || image.alt_text || '',
							} );
						} }
						onRemove={ () =>
							setAttributes( { poster: 0, poster_alt: '' } )
						}
					/>
					{ !! poster && (
						<TextControl
							label={ __( 'Image alternative text', 'tfv-dynamic-studio' ) }
							value={ poster_alt }
							onChange={ ( value ) =>
								setAttributes( { poster_alt: value } )
							}
							help={ __( 'Describe the image. Leave empty only when decorative.', 'tfv-dynamic-studio' ) }
							__nextHasNoMarginBottom
							__next40pxDefaultSize
						/>
					) }
				</PanelBody>
				<PanelBody
					title={ __( 'Depth effect', 'tfv-dynamic-studio' ) }
					initialOpen={ false }
				>
					<ToggleControl
						label={ __( 'Enable hover depth motion', 'tfv-dynamic-studio' ) }
						checked={ !! motion_enabled }
						onChange={ ( value ) =>
							setAttributes( { motion_enabled: value } )
						}
						help={ __( 'Disabled for reduced-motion visitors and small touch screens. This is a 2.5D illustration, not a 3D scene renderer.', 'tfv-dynamic-studio' ) }
						__nextHasNoMarginBottom
					/>
					<RangeControl
						label={ __( 'Tilt intensity', 'tfv-dynamic-studio' ) }
						value={ clampTilt( tilt ) }
						onChange={ ( value ) =>
							setAttributes( { tilt: clampTilt( value ) } )
						}
						min={ 0 }
						max={ 100 }
						disabled={ ! motion_enabled }
						__nextHasNoMarginBottom
						__next40pxDefaultSize
					/>
				</PanelBody>
			</InspectorControls>
			<section { ...blockProps }>
				<div className="tfv-depth-scene__surface">
					{ posterUrl && (
						<img
							className="tfv-depth-scene__image"
							src={ posterUrl }
							alt={ poster_alt || '' }
						/>
					) }
					<div className="tfv-depth-scene__shade" aria-hidden="true" />
					<div className="tfv-depth-scene__content">
						<RichText
							tagName="h2"
							className="tfv-depth-scene__headline"
							value={ headline }
							onChange={ ( value ) =>
								setAttributes( { headline: value } )
							}
							allowedFormats={ [] }
							placeholder={ __( 'Add a headline…', 'tfv-dynamic-studio' ) }
						/>
					</div>
				</div>
			</section>
		</>
	);
}
