import { __ } from '@wordpress/i18n';
import {
	useBlockProps,
	InspectorControls,
	RichText,
} from '@wordpress/block-editor';
import {
	PanelBody,
	TextControl,
	TextareaControl,
	ToggleControl,
	SelectControl,
	Disabled,
} from '@wordpress/components';

const DEFAULTS = {
	name: __( 'Name', 'tfv-dynamic-studio' ),
	email: __( 'E-mail', 'tfv-dynamic-studio' ),
	phone: __( 'Phone', 'tfv-dynamic-studio' ),
	guests: __( 'Number of guests', 'tfv-dynamic-studio' ),
	dateFrom: __( 'From', 'tfv-dynamic-studio' ),
	dateTo: __( 'To', 'tfv-dynamic-studio' ),
	message: __( 'Your message', 'tfv-dynamic-studio' ),
	submit: __( 'Send inquiry', 'tfv-dynamic-studio' ),
};

export default function Edit( { attributes, setAttributes } ) {
	const a = attributes;
	const labels = { ...DEFAULTS, ...( a.labels || {} ) };
	const setLabel = ( key, value ) =>
		setAttributes( { labels: { ...( a.labels || {} ), [ key ]: value } } );
	const options = Array.isArray( a.interestOptions ) ? a.interestOptions : [];
	const blockProps = useBlockProps( {
		className: `tfv-inquiry tfv-inquiry--${ a.variant }`,
	} );

	// A plain render function (not a component), so inputs keep focus while typing.
	const field = ( id, type = 'text', wide = false ) => (
		<div
			key={ id }
			className={ `tfv-inquiry__field${
				wide ? ' tfv-inquiry__field--wide' : ''
			}` }
		>
			<RichText
				tagName="label"
				value={ labels[ id ] }
				onChange={ ( value ) => setLabel( id, value ) }
				allowedFormats={ [] }
				placeholder={ DEFAULTS[ id ] }
			/>
			<Disabled>
				{ type === 'textarea' ? (
					<textarea rows={ 5 } readOnly />
				) : (
					<input type={ type } readOnly />
				) }
			</Disabled>
		</div>
	);

	return (
		<>
			<InspectorControls>
				<PanelBody
					title={ __( 'Form', 'tfv-dynamic-studio' ) }
					initialOpen
				>
					<TextControl
						label={ __( 'Form name', 'tfv-dynamic-studio' ) }
						help={ __(
							'Appears in the subject of the e-mail you receive.',
							'tfv-dynamic-studio'
						) }
						value={ a.formName }
						onChange={ ( formName ) =>
							setAttributes( { formName } )
						}
						__nextHasNoMarginBottom
						__next40pxDefaultSize
					/>
					<SelectControl
						label={ __( 'Style', 'tfv-dynamic-studio' ) }
						value={ a.variant }
						options={ [
							{
								label: __( 'Plain', 'tfv-dynamic-studio' ),
								value: 'plain',
							},
							{
								label: __( 'Card', 'tfv-dynamic-studio' ),
								value: 'card',
							},
						] }
						onChange={ ( variant ) => setAttributes( { variant } ) }
						__nextHasNoMarginBottom
						__next40pxDefaultSize
					/>
					<TextControl
						label={ __( 'Success message', 'tfv-dynamic-studio' ) }
						value={ a.successMessage }
						onChange={ ( successMessage ) =>
							setAttributes( { successMessage } )
						}
						__nextHasNoMarginBottom
						__next40pxDefaultSize
					/>
				</PanelBody>
				<PanelBody
					title={ __( 'Fields', 'tfv-dynamic-studio' ) }
					initialOpen
				>
					<ToggleControl
						label={ __( 'Phone', 'tfv-dynamic-studio' ) }
						checked={ a.showPhone }
						onChange={ ( showPhone ) =>
							setAttributes( { showPhone } )
						}
						__nextHasNoMarginBottom
					/>
					<ToggleControl
						label={ __( 'Travel dates', 'tfv-dynamic-studio' ) }
						checked={ a.showDates }
						onChange={ ( showDates ) =>
							setAttributes( { showDates } )
						}
						__nextHasNoMarginBottom
					/>
					<ToggleControl
						label={ __( 'Number of guests', 'tfv-dynamic-studio' ) }
						checked={ a.showGuests }
						onChange={ ( showGuests ) =>
							setAttributes( { showGuests } )
						}
						__nextHasNoMarginBottom
					/>
					<ToggleControl
						label={ __(
							'Selection field (e.g. tour or room)',
							'tfv-dynamic-studio'
						) }
						checked={ a.showInterest }
						onChange={ ( showInterest ) =>
							setAttributes( { showInterest } )
						}
						__nextHasNoMarginBottom
					/>
					{ a.showInterest && (
						<>
							<TextControl
								label={ __(
									'Selection label',
									'tfv-dynamic-studio'
								) }
								value={ a.interestLabel }
								onChange={ ( interestLabel ) =>
									setAttributes( { interestLabel } )
								}
								__nextHasNoMarginBottom
								__next40pxDefaultSize
							/>
							<TextareaControl
								label={ __( 'Options', 'tfv-dynamic-studio' ) }
								help={ __(
									'One option per line.',
									'tfv-dynamic-studio'
								) }
								value={ options.join( '\n' ) }
								onChange={ ( value ) =>
									setAttributes( {
										interestOptions: value.split( '\n' ),
									} )
								}
								__nextHasNoMarginBottom
							/>
						</>
					) }
				</PanelBody>
			</InspectorControls>
			<div { ...blockProps }>
				<div className="tfv-inquiry__form">
					{ field( 'name' ) }
					{ field( 'email', 'email' ) }
					{ a.showPhone && field( 'phone', 'tel' ) }
					{ a.showGuests && field( 'guests', 'number' ) }
					{ a.showDates && field( 'dateFrom', 'date' ) }
					{ a.showDates && field( 'dateTo', 'date' ) }
					{ a.showInterest && (
						<div className="tfv-inquiry__field tfv-inquiry__field--wide">
							<label htmlFor="tfv-inquiry-interest-preview">
								{ a.interestLabel ||
									__(
										'I am interested in',
										'tfv-dynamic-studio'
									) }
							</label>
							<Disabled>
								<select id="tfv-inquiry-interest-preview">
									{ options
										.filter( ( option ) => option.trim() )
										.map( ( option, index ) => (
											<option key={ index }>
												{ option }
											</option>
										) ) }
								</select>
							</Disabled>
						</div>
					) }
					{ field( 'message', 'textarea', true ) }
					<div className="tfv-inquiry__consent">
						<input type="checkbox" readOnly disabled />
						<RichText
							tagName="span"
							value={ a.consentText }
							onChange={ ( consentText ) =>
								setAttributes( { consentText } )
							}
							placeholder={ __(
								'I agree that my details are processed to answer my inquiry. (Click to edit and link your privacy policy.)',
								'tfv-dynamic-studio'
							) }
							allowedFormats={ [ 'core/link', 'core/bold' ] }
						/>
					</div>
					<div className="tfv-inquiry__actions">
						<RichText
							tagName="span"
							className="tfv-button tfv-button--primary"
							value={ labels.submit }
							onChange={ ( value ) =>
								setLabel( 'submit', value )
							}
							allowedFormats={ [] }
							placeholder={ DEFAULTS.submit }
						/>
					</div>
				</div>
			</div>
		</>
	);
}
