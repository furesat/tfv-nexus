/**
 * "Design fine-tuning" panel: per-block accent color, corner radius and
 * heading scale. Stored in the `tfvStyle` attribute and applied as CSS
 * custom properties (server: includes/class-style-overrides.php).
 */
import { __ } from '@wordpress/i18n';
import { addFilter } from '@wordpress/hooks';
import { createHigherOrderComponent } from '@wordpress/compose';
import { InspectorControls, useSettings } from '@wordpress/block-editor';
import {
	PanelBody,
	RangeControl,
	ColorPalette,
	BaseControl,
	Button,
} from '@wordpress/components';

const BLOCKS = [
	'tfv/hero',
	'tfv/cards',
	'tfv/gallery',
	'tfv/timeline',
	'tfv/testimonials',
	'tfv/inquiry-form',
	'tfv/item-details',
];

addFilter(
	'blocks.registerBlockType',
	'tfv-studio/style-attribute',
	( settings, name ) =>
		BLOCKS.includes( name )
			? {
					...settings,
					attributes: {
						...settings.attributes,
						tfvStyle: { type: 'object' },
					},
			  }
			: settings
);

function toVars( style ) {
	const vars = {};
	if ( style?.accent ) {
		vars[ '--tfv-color-accent' ] = style.accent;
	}
	if ( Number.isFinite( style?.radius ) ) {
		vars[ '--tfv-radius' ] = `${ style.radius }px`;
	}
	if ( Number.isFinite( style?.titleScale ) && style.titleScale !== 100 ) {
		vars[ '--tfv-title-scale' ] = style.titleScale / 100;
	}
	return vars;
}

function Panel( { attributes, setAttributes } ) {
	const [ palette ] = useSettings( 'color.palette' );
	const style = attributes.tfvStyle || {};
	const update = ( patch ) => {
		const next = { ...style, ...patch };
		Object.keys( next ).forEach( ( key ) => {
			if ( next[ key ] === undefined || next[ key ] === '' ) {
				delete next[ key ];
			}
		} );
		setAttributes( {
			tfvStyle: Object.keys( next ).length ? next : undefined,
		} );
	};
	return (
		<InspectorControls group="styles">
			<PanelBody
				title={ __( 'Design fine-tuning', 'tfv-dynamic-studio' ) }
				initialOpen={ false }
				className="tfv-style-panel"
			>
				<p className="tfv-animation-panel__note">
					{ __(
						'Adjust this section only. Leave empty to follow the site design (TFV Studio → Design).',
						'tfv-dynamic-studio'
					) }
				</p>
				<BaseControl __nextHasNoMarginBottom>
					<BaseControl.VisualLabel>
						{ __( 'Accent color', 'tfv-dynamic-studio' ) }
					</BaseControl.VisualLabel>
					<ColorPalette
						colors={ palette || [] }
						value={ style.accent }
						onChange={ ( accent ) => update( { accent } ) }
					/>
				</BaseControl>
				<RangeControl
					label={ __( 'Corner radius (px)', 'tfv-dynamic-studio' ) }
					value={ style.radius }
					onChange={ ( radius ) => update( { radius } ) }
					min={ 0 }
					max={ 40 }
					allowReset
					__nextHasNoMarginBottom
					__next40pxDefaultSize
				/>
				<RangeControl
					label={ __( 'Heading size (%)', 'tfv-dynamic-studio' ) }
					value={ style.titleScale ?? 100 }
					onChange={ ( titleScale ) =>
						update( {
							titleScale:
								titleScale === 100 ? undefined : titleScale,
						} )
					}
					min={ 70 }
					max={ 150 }
					step={ 5 }
					__nextHasNoMarginBottom
					__next40pxDefaultSize
				/>
				{ attributes.tfvStyle && (
					<Button
						variant="tertiary"
						isDestructive
						onClick={ () =>
							setAttributes( { tfvStyle: undefined } )
						}
						__next40pxDefaultSize
					>
						{ __( 'Reset to site design', 'tfv-dynamic-studio' ) }
					</Button>
				) }
			</PanelBody>
		</InspectorControls>
	);
}

addFilter(
	'editor.BlockEdit',
	'tfv-studio/style-panel',
	createHigherOrderComponent(
		( BlockEdit ) => ( props ) =>
			BLOCKS.includes( props.name ) ? (
				<>
					<BlockEdit { ...props } />
					<Panel { ...props } />
				</>
			) : (
				<BlockEdit { ...props } />
			),
		'withTfvStylePanel'
	)
);

// Show the overrides on the canvas while editing.
addFilter(
	'editor.BlockListBlock',
	'tfv-studio/style-preview',
	createHigherOrderComponent(
		( BlockListBlock ) => ( props ) => {
			if (
				! BLOCKS.includes( props.name ) ||
				! props.attributes.tfvStyle
			) {
				return <BlockListBlock { ...props } />;
			}
			return (
				<BlockListBlock
					{ ...props }
					wrapperProps={ {
						...props.wrapperProps,
						style: {
							...( props.wrapperProps?.style || {} ),
							...toVars( props.attributes.tfvStyle ),
						},
					} }
				/>
			);
		},
		'withTfvStylePreview'
	)
);
