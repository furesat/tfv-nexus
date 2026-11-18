/* eslint-disable prettier/prettier -- WordPress JSX formatter compatibility; normalize in next design-system cleanup. */
import { __ } from '@wordpress/i18n';
import { useBlockProps, useInnerBlocksProps, InspectorControls } from '@wordpress/block-editor';
import { PanelBody, SelectControl, RangeControl, ToggleControl } from '@wordpress/components';

const TEMPLATE = [
	[ 'core/group', { layout: { type: 'constrained' } }, [
		[ 'core/paragraph', { placeholder: 'Eyebrow / Kleine Überschrift' } ],
		[ 'core/heading', { level: 2, placeholder: 'Eine Aussage, die bleibt.' } ],
		[ 'core/paragraph', { placeholder: 'Eine kurze Geschichte oder Einleitung.' } ],
	] ],
	[ 'core/group', { layout: { type: 'constrained' } }, [
		[ 'core/paragraph', { placeholder: 'Hier ein Bild, eine Galerie oder eine zweite Geschichte einsetzen.' } ],
	] ],
];

export default function Edit( { attributes: a, setAttributes } ) {
	const classes = [
		'tfv-editorial-split', 'tfv-editorial-split--ratio-' + a.ratio,
		'tfv-editorial-split--gap-' + a.gap,
		a.reverse ? 'tfv-editorial-split--reverse' : '',
		a.mobileOrder === 'reverse' ? 'tfv-editorial-split--mobile-reverse' : '',
	].filter( Boolean ).join( ' ' );
	const props = useBlockProps( { className: classes, style: { '--tfv-split-height': a.minHeight + 'px' } } );
	const innerProps = useInnerBlocksProps( props, {
		template: TEMPLATE, templateLock: false, orientation: 'horizontal',
		allowedBlocks: [ 'core/group', 'core/cover', 'core/image', 'core/heading', 'core/paragraph', 'core/columns', 'tfv/gallery', 'tfv/cards' ],
	} );
	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'Editorial stage layout', 'tfv-dynamic-studio' ) }>
					<SelectControl label={ __( 'Column ratio', 'tfv-dynamic-studio' ) } value={ a.ratio }
						options={ [
							{ value: '50-50', label: '50 / 50' },
							{ value: '49-51', label: '49 / 51' },
							{ value: '55-45', label: '55 / 45' },
							{ value: '65-35', label: '65 / 35' },
							{ value: '40-60', label: '40 / 60' },
						] } onChange={ ( ratio ) => setAttributes( { ratio } ) } />
					<SelectControl label={ __( 'Mobile stacking breakpoint', 'tfv-dynamic-studio' ) } value={ a.collapseAt || '781' }
						options={ [
							{ value: '781', label: '781px' },
							{ value: '860', label: '860px' },
						] } onChange={ ( collapseAt ) => setAttributes( { collapseAt } ) } />
					<SelectControl label={ __( 'Gap', 'tfv-dynamic-studio' ) } value={ a.gap }
						options={ [
							{ value: 'none', label: __( 'None', 'tfv-dynamic-studio' ) },
							{ value: 'small', label: __( 'Small', 'tfv-dynamic-studio' ) },
							{ value: 'large', label: __( 'Large', 'tfv-dynamic-studio' ) },
						] } onChange={ ( gap ) => setAttributes( { gap } ) } />
					<RangeControl label={ __( 'Minimum height (px)', 'tfv-dynamic-studio' ) }
						value={ a.minHeight } min={ 280 } max={ 900 }
						onChange={ ( minHeight ) => setAttributes( { minHeight } ) } />
					<ToggleControl label={ __( 'Swap desktop columns', 'tfv-dynamic-studio' ) }
						checked={ a.reverse } onChange={ ( reverse ) => setAttributes( { reverse } ) } />
					<SelectControl label={ __( 'Mobile order', 'tfv-dynamic-studio' ) } value={ a.mobileOrder }
						options={ [
							{ value: 'normal', label: __( 'Normal', 'tfv-dynamic-studio' ) },
							{ value: 'reverse', label: __( 'Reverse', 'tfv-dynamic-studio' ) },
						] } onChange={ ( mobileOrder ) => setAttributes( { mobileOrder } ) } />
				</PanelBody>
			</InspectorControls>
			<div { ...innerProps } />
		</>
	);
}
