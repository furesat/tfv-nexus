import { registerBlockType } from '@wordpress/blocks';
import { __ } from '@wordpress/i18n';
import { useBlockProps, InspectorControls } from '@wordpress/block-editor';
import {
	PanelBody,
	RangeControl,
	ColorPalette,
	BaseControl,
} from '@wordpress/components';
import metadata from './block.json';
import './style.scss';

function Edit( { attributes, setAttributes } ) {
	return (
		<>
			<InspectorControls>
				<PanelBody
					title={ __( 'Scroll progress', 'tfv-dynamic-studio' ) }
				>
					<RangeControl
						label={ __( 'Height (px)', 'tfv-dynamic-studio' ) }
						value={ attributes.height }
						onChange={ ( height ) => setAttributes( { height } ) }
						min={ 1 }
						max={ 10 }
						__nextHasNoMarginBottom
						__next40pxDefaultSize
					/>
					<BaseControl
						help={ __(
							'Leave empty to use the accent color of the design preset.',
							'tfv-dynamic-studio'
						) }
						__nextHasNoMarginBottom
					>
						<BaseControl.VisualLabel>
							{ __( 'Color', 'tfv-dynamic-studio' ) }
						</BaseControl.VisualLabel>
						<ColorPalette
							value={ attributes.color }
							onChange={ ( color ) =>
								setAttributes( { color: color || '' } )
							}
						/>
					</BaseControl>
				</PanelBody>
			</InspectorControls>
			<div { ...useBlockProps() }>
				<p className="tfv-editor-notice">
					{ __(
						'Scroll progress bar – shown at the top of the window on the website.',
						'tfv-dynamic-studio'
					) }
				</p>
			</div>
		</>
	);
}

registerBlockType( metadata.name, {
	edit: Edit,
	save: () => null,
} );
