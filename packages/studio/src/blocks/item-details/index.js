import { registerBlockType } from '@wordpress/blocks';
import { __ } from '@wordpress/i18n';
import { useBlockProps, InspectorControls } from '@wordpress/block-editor';
import { PanelBody, ToggleControl, TextControl } from '@wordpress/components';
import ServerSideRender from '@wordpress/server-side-render';
import metadata from './block.json';
import './style.scss';

function Edit( { attributes, setAttributes, context, name } ) {
	const a = attributes;
	const postId = a.postId || context.postId || 0;
	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'Details', 'tfv-dynamic-studio' ) }>
					{ [
						[ 'showPrice', __( 'Price', 'tfv-dynamic-studio' ) ],
						[
							'showFacts',
							__( 'Key facts', 'tfv-dynamic-studio' ),
						],
						[
							'showFeatures',
							__( 'Features', 'tfv-dynamic-studio' ),
						],
						[ 'showButton', __( 'Button', 'tfv-dynamic-studio' ) ],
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
					{ a.showButton && (
						<>
							<TextControl
								label={ __(
									'Button label',
									'tfv-dynamic-studio'
								) }
								value={ a.buttonLabel }
								onChange={ ( buttonLabel ) =>
									setAttributes( { buttonLabel } )
								}
								__nextHasNoMarginBottom
								__next40pxDefaultSize
							/>
							<TextControl
								label={ __(
									'Button link (optional)',
									'tfv-dynamic-studio'
								) }
								help={ __(
									'E.g. #anfrage to jump to an inquiry form.',
									'tfv-dynamic-studio'
								) }
								value={ a.buttonUrl }
								onChange={ ( buttonUrl ) =>
									setAttributes( { buttonUrl } )
								}
								__nextHasNoMarginBottom
								__next40pxDefaultSize
							/>
						</>
					) }
				</PanelBody>
			</InspectorControls>
			<div { ...useBlockProps() }>
				<ServerSideRender
					block={ name }
					attributes={ { ...a, postId } }
					skipBlockSupportAttributes
					EmptyResponsePlaceholder={ () => (
						<p className="tfv-editor-notice">
							{ __(
								'Item details appear here once the entry has a price, facts or features.',
								'tfv-dynamic-studio'
							) }
						</p>
					) }
				/>
			</div>
		</>
	);
}

registerBlockType( metadata.name, {
	edit: Edit,
	save: () => null,
} );
