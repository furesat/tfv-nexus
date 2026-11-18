import { __ } from '@wordpress/i18n';
import { RichText, useBlockProps, InspectorControls, MediaUpload, MediaUploadCheck } from '@wordpress/block-editor';
import { PanelBody, TextControl, RangeControl, ToggleControl, SelectControl, Button } from '@wordpress/components';

const FOCAL = {
	center: 'center', top: 'center top', bottom: 'center bottom',
	left: 'left center', right: 'right center',
};

export default function Edit( { attributes: a, setAttributes } ) {
	const facts = Array.isArray( a.facts ) ? a.facts : [];
	const blockProps = useBlockProps( {
		className: 'tfv-room-story' + ( a.reverse ? ' tfv-room-story--reverse' : '' ),
		style: { '--tfv-room-height': a.minHeight + 'px' },
	} );
	const updateFact = ( index, patch ) => {
		const next = [ ...facts ];
		next[ index ] = { ...next[ index ], ...patch };
		setAttributes( { facts: next } );
	};
	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'Room photograph', 'tfv-dynamic-studio' ) }>
					<MediaUploadCheck>
						<MediaUpload
							allowedTypes={ [ 'image' ] }
							value={ a.imageId }
							onSelect={ ( media ) => setAttributes( {
								imageId: media.id || 0,
								imageUrl: media.url || '',
								imageAlt: media.alt || a.imageAlt || '',
							} ) }
							render={ ( { open } ) => <Button variant="secondary" onClick={ open }>
								{ a.imageId ? __( 'Replace photo', 'tfv-dynamic-studio' ) : __( 'Select photo', 'tfv-dynamic-studio' ) }
							</Button> }
						/>
					</MediaUploadCheck>
					{ !!a.imageId && <Button variant="tertiary" onClick={ () => setAttributes( { imageId: 0, imageUrl: '', imageAlt: '' } ) }>
						{ __( 'Remove photo', 'tfv-dynamic-studio' ) }
					</Button> }
					<TextControl label={ __( 'Alternative text', 'tfv-dynamic-studio' ) } value={ a.imageAlt }
						onChange={ ( imageAlt ) => setAttributes( { imageAlt } ) } />
					<TextControl label={ __( 'Photo index label', 'tfv-dynamic-studio' ) } value={ a.imageIndex }
						onChange={ ( imageIndex ) => setAttributes( { imageIndex } ) } />
					<SelectControl label={ __( 'Photograph focal point', 'tfv-dynamic-studio' ) } value={ a.imageFocus }
						options={ [ 'center', 'top', 'bottom', 'left', 'right' ].map( ( key ) => ( { value: key, label: key } ) ) }
						onChange={ ( imageFocus ) => setAttributes( { imageFocus } ) } />
				</PanelBody>
				<PanelBody title={ __( 'Room facts', 'tfv-dynamic-studio' ) }>
					{ facts.map( ( fact, index ) => <div key={ index } style={ { borderBottom: '1px solid #ddd', paddingBottom: 10, marginBottom: 10 } }>
						<TextControl label={ __( 'Fact name', 'tfv-dynamic-studio' ) } value={ fact.label || '' }
							onChange={ ( label ) => updateFact( index, { label } ) } />
						<TextControl label={ __( 'Fact value', 'tfv-dynamic-studio' ) } value={ fact.value || '' }
							onChange={ ( value ) => updateFact( index, { value } ) } />
						<Button isDestructive variant="tertiary" onClick={ () => setAttributes( { facts: facts.filter( ( _, i ) => i !== index ) } ) }>
							{ __( 'Remove fact', 'tfv-dynamic-studio' ) }
						</Button>
					</div> ) }
					<Button variant="secondary" disabled={ facts.length >= 10 } onClick={ () => setAttributes( {
						facts: [ ...facts, { label: 'Ausstattung', value: '' } ],
					} ) }>{ __( 'Add fact', 'tfv-dynamic-studio' ) }</Button>
				</PanelBody>
				<PanelBody title={ __( 'Price preview and CTA', 'tfv-dynamic-studio' ) }>
					<TextControl label={ __( 'Price caption', 'tfv-dynamic-studio' ) } value={ a.priceLabel }
						onChange={ ( priceLabel ) => setAttributes( { priceLabel } ) } />
					<TextControl label={ __( 'Display price (example only)', 'tfv-dynamic-studio' ) } value={ a.priceValue }
						onChange={ ( priceValue ) => setAttributes( { priceValue } ) } />
					<TextControl label={ __( 'Choose room text', 'tfv-dynamic-studio' ) } value={ a.ctaLabel }
						onChange={ ( ctaLabel ) => setAttributes( { ctaLabel } ) } />
					<TextControl label={ __( 'Matching estimator anchor, no # (optional)', 'tfv-dynamic-studio' ) }
						help={ __( 'Room name must exactly match an option in that native Stay Estimator. No real bookings.', 'tfv-dynamic-studio' ) }
						value={ a.estimatorAnchor } onChange={ ( estimatorAnchor ) => setAttributes( { estimatorAnchor } ) } />
					<TextControl label={ __( 'Truth/disclaimer line', 'tfv-dynamic-studio' ) } value={ a.disclaimer }
						onChange={ ( disclaimer ) => setAttributes( { disclaimer } ) } />
				</PanelBody>
				<PanelBody title={ __( 'Room composition', 'tfv-dynamic-studio' ) }>
					<ToggleControl label={ __( 'Photo on right', 'tfv-dynamic-studio' ) } checked={ a.reverse }
						onChange={ ( reverse ) => setAttributes( { reverse } ) } />
					<RangeControl label={ __( 'Photo minimum height', 'tfv-dynamic-studio' ) }
						value={ a.minHeight } min={ 280 } max={ 850 } step={ 20 }
						onChange={ ( minHeight ) => setAttributes( { minHeight } ) } />
				</PanelBody>
			</InspectorControls>
			<article { ...blockProps }>
				<div className="tfv-room-story__media">
					{ a.imageUrl ? <img src={ a.imageUrl } alt="" style={ { objectPosition: FOCAL[ a.imageFocus ] || 'center' } } /> :
						<div className="tfv-room-story__placeholder">{ __( 'Choose a licensed room photograph in block settings', 'tfv-dynamic-studio' ) }</div> }
					<span className="tfv-room-story__index">{ a.imageIndex }</span>
				</div>
				<div className="tfv-room-story__copy">
					<div>
						<RichText tagName="span" className="tfv-room-story__eyebrow" value={ a.eyebrow }
							onChange={ ( eyebrow ) => setAttributes( { eyebrow } ) } allowedFormats={ [] }
							placeholder={ __( 'Room kicker', 'tfv-dynamic-studio' ) } />
						<RichText tagName="h3" value={ a.name } onChange={ ( name ) => setAttributes( { name } ) }
							allowedFormats={ [] } placeholder={ __( 'Room name', 'tfv-dynamic-studio' ) } />
						<RichText tagName="p" className="tfv-room-story__description" value={ a.description }
							onChange={ ( description ) => setAttributes( { description } ) }
							allowedFormats={ [ 'core/bold', 'core/italic', 'core/link' ] }
							placeholder={ __( 'A quiet room story', 'tfv-dynamic-studio' ) } />
					</div>
					<dl>{ facts.map( ( fact, i ) => <div key={ i }><dt>{ fact.label }</dt><dd>{ fact.value }</dd></div> ) }</dl>
					<div className="tfv-room-story__bottom">
						<div className="tfv-room-story__price"><small>{ a.priceLabel }</small><strong>{ a.priceValue }</strong></div>
						{ a.estimatorAnchor && <span className="tfv-room-story__cta">{ a.ctaLabel }</span> }
					</div>
					<small className="tfv-room-story__notice">{ a.disclaimer }</small>
				</div>
			</article>
		</>
	);
}
