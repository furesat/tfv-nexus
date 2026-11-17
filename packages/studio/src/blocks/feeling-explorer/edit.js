/* eslint-disable prettier/prettier -- Temporary source formatting while Gutenberg block controls are validated. */
import { __ } from '@wordpress/i18n';
import { useBlockProps, useInnerBlocksProps, InspectorControls, InnerBlocks } from '@wordpress/block-editor';
import { PanelBody, RangeControl, SelectControl, TextControl } from '@wordpress/components';

const TEMPLATE = [
	[ 'tfv/feeling-item', { label: 'Der Puls', eyebrow: 'FAHRFREUDE', title: 'Dieses Kribbeln vor der nächsten Kurve.', text: 'Die Straße beginnt. Der Moment gehört Ihnen.' } ],
	[ 'tfv/feeling-item', { label: 'Die Freiheit', eyebrow: 'WEITE', title: 'Der Horizont ist wieder offen.', text: 'Freie Gedanken. Eine Straße, die Sie weiterführt.' } ],
	[ 'tfv/feeling-item', { label: 'Die Ruhe', eyebrow: 'ANKOMMEN', title: 'Ein Halt, für den es keinen Grund braucht.', text: 'Ein Kaffee und ein gutes Gespräch.' } ],
	[ 'tfv/feeling-item', { label: 'Das Wir', eyebrow: 'BEGEGNUNG', title: 'Aus Mitfahrenden werden Weggefährten.', text: 'Geschichten, die bleiben.' } ],
];

export default function Edit( { attributes: a, setAttributes } ) {
	const blockProps = useBlockProps( { className: 'tfv-feeling-explorer tfv-feeling-explorer--editor' } );
	const itemsProps = useInnerBlocksProps(
		{ className: 'tfv-feeling-explorer__editor-list' },
		{ allowedBlocks: [ 'tfv/feeling-item' ], template: TEMPLATE, templateLock: false, renderAppender: InnerBlocks.ButtonBlockAppender }
	);
	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'Feeling Explorer layout', 'tfv-dynamic-studio' ) } initialOpen>
					<TextControl label={ __( 'Navigation label (accessibility)', 'tfv-dynamic-studio' ) } value={ a.navLabel } onChange={ ( navLabel ) => setAttributes( { navLabel } ) } />
					<RangeControl label={ __( 'Minimum height in pixels', 'tfv-dynamic-studio' ) } min={ 400 } max={ 820 } value={ a.minHeight } onChange={ ( minHeight ) => setAttributes( { minHeight } ) } />
					<SelectControl label={ __( 'Photo column width', 'tfv-dynamic-studio' ) } value={ a.photoRatio } options={ [
						{ label: __( 'Balanced', 'tfv-dynamic-studio' ), value: 'balanced' },
						{ label: __( 'Wide photo', 'tfv-dynamic-studio' ), value: 'wide' },
						{ label: __( 'Narrow photo', 'tfv-dynamic-studio' ), value: 'narrow' },
					] } onChange={ ( photoRatio ) => setAttributes( { photoRatio } ) } />
					<TextControl label={ __( 'Accent color (hex, optional)', 'tfv-dynamic-studio' ) } value={ a.accentColor } placeholder="#ffd35a" onChange={ ( accentColor ) => setAttributes( { accentColor } ) } help={ __( 'Leave blank to use the brand color token.', 'tfv-dynamic-studio' ) } />
				</PanelBody>
			</InspectorControls>
			<div { ...blockProps }>
				<p className="tfv-feeling-explorer__editor-hint">{ __( 'Each feeling is a separately editable Gutenberg item. Select an item to change its copy or image; drag to reorder.', 'tfv-dynamic-studio' ) }</p>
				<div { ...itemsProps } />
			</div>
		</>
	);
}
