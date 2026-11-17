/* eslint-disable prettier/prettier -- WordPress JSX formatter compatibility; normalize in next design-system cleanup. */
import { __ } from '@wordpress/i18n';
import { useBlockProps, RichText, InspectorControls } from '@wordpress/block-editor';
import { PanelBody, SelectControl, RangeControl, ToggleControl } from '@wordpress/components';

export default function Edit( { attributes: a, setAttributes } ) {
	const blockProps = useBlockProps( {
		className: 'tfv-kinetic-marquee tfv-kinetic-marquee--editor tfv-kinetic-marquee--' + a.size,
	} );
	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'Motion & composition', 'tfv-dynamic-studio' ) }>
					<SelectControl
						label={ __( 'Direction', 'tfv-dynamic-studio' ) }
						value={ a.direction }
						options={ [
							{ label: __( 'To the left', 'tfv-dynamic-studio' ), value: 'left' },
							{ label: __( 'To the right', 'tfv-dynamic-studio' ), value: 'right' },
						] }
						onChange={ ( direction ) => setAttributes( { direction } ) }
					/>
					<RangeControl
						label={ __( 'Full cycle duration in seconds', 'tfv-dynamic-studio' ) }
						value={ a.duration }
						min={ 10 }
						max={ 90 }
						onChange={ ( duration ) => setAttributes( { duration } ) }
					/>
					<SelectControl
						label={ __( 'Text scale', 'tfv-dynamic-studio' ) }
						value={ a.size }
						options={ [
							{ label: __( 'Small', 'tfv-dynamic-studio' ), value: 'small' },
							{ label: __( 'Medium', 'tfv-dynamic-studio' ), value: 'medium' },
							{ label: __( 'Large', 'tfv-dynamic-studio' ), value: 'large' },
						] }
						onChange={ ( size ) => setAttributes( { size } ) }
					/>
					<SelectControl
						label={ __( 'Separator shape', 'tfv-dynamic-studio' ) }
						value={ a.separator }
						options={ [
							{ label: __( 'Dot', 'tfv-dynamic-studio' ), value: 'dot' },
							{ label: __( 'Line', 'tfv-dynamic-studio' ), value: 'line' },
							{ label: __( 'None', 'tfv-dynamic-studio' ), value: 'none' },
						] }
						onChange={ ( separator ) => setAttributes( { separator } ) }
					/>
					<ToggleControl
						label={ __( 'Pause on hover or keyboard focus', 'tfv-dynamic-studio' ) }
						checked={ a.pauseOnHover }
						onChange={ ( pauseOnHover ) => setAttributes( { pauseOnHover } ) }
					/>
				</PanelBody>
			</InspectorControls>
			<div { ...blockProps }>
				<RichText
					tagName="span"
					className="tfv-kinetic-marquee__editor-text"
					value={ a.text }
					allowedFormats={ [] }
					placeholder={ __( 'Write a bold short statement', 'tfv-dynamic-studio' ) }
					onChange={ ( text ) => setAttributes( { text } ) }
				/>
				<span className={ 'tfv-kinetic-marquee__separator tfv-kinetic-marquee__separator--' + a.separator } aria-hidden="true" />
				<small>{ __( 'The motion is shown on the frontend. All settings are editable.', 'tfv-dynamic-studio' ) }</small>
			</div>
		</>
	);
}
