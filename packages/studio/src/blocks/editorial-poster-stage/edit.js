import { __ } from '@wordpress/i18n';
import { InspectorControls, RichText, MediaUpload, MediaUploadCheck, useBlockProps } from '@wordpress/block-editor';
import { PanelBody, Button, TextControl, SelectControl, RangeControl } from '@wordpress/components';

const FOCAL = {
	center: 'center', top: 'center top', bottom: 'center bottom',
	left: 'left center', right: 'right center',
};
const OPTIONS = ( values ) => values.map( ( value ) => ( { value, label: value } ) );
const FIELDS = [
	[ 'kickerLeft', 'Location kicker' ], [ 'kickerRight', 'Coordinates / elevation' ],
	[ 'eyebrow', 'Eyebrow label' ], [ 'ctaText', 'Call to action label' ],
	[ 'ctaHref', 'Call to action URL or fragment' ],
	[ 'footnote', 'Footline microcopy' ], [ 'stampTop', 'Stamp upper text' ],
	[ 'stampNumber', 'Stamp main number' ], [ 'stampBottom', 'Stamp lower text' ],
	[ 'photoKicker', 'Photograph kicker' ], [ 'photoCaption', 'Photograph headline' ],
	[ 'photoRegion', 'Photograph region note' ], [ 'disclaimer', 'Source/fiction disclaimer' ],
];
export default function Edit( { attributes: a, setAttributes } ) {
	const facts = Array.isArray( a.facts ) ? a.facts : [];
	const classes = [
		'tfv-editorial-poster-stage', 'tfv-editorial-poster-stage--' + a.tone,
		'tfv-editorial-poster-stage--type-' + a.typography,
		'tfv-editorial-poster-stage--ratio-' + a.ratio,
		a.photoSide === 'left' ? 'tfv-editorial-poster-stage--photo-left' : '',
		a.mobileOrder === 'photo-first' ? 'tfv-editorial-poster-stage--photo-first' : '',
	].filter( Boolean ).join( ' ' );
	const blockProps = useBlockProps( {
		className: classes,
		style: { '--tfv-poster-min-height': a.minHeight + 'px' },
	} );
	const changeFact = ( index, patch ) => {
		const next = [ ...facts ];
		next[ index ] = { ...next[ index ], ...patch };
		setAttributes( { facts: next } );
	};
	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'Photo, focus and rights', 'tfv-dynamic-studio' ) } initialOpen={ true }>
					<MediaUploadCheck>
						<MediaUpload allowedTypes={ [ 'image' ] } value={ a.imageId }
							onSelect={ ( media ) => setAttributes( {
								imageId: media.id || 0, imageUrl: media.url || '',
								imageAlt: media.alt || a.imageAlt || '',
							} ) }
							render={ ( { open } ) => <Button variant="secondary" onClick={ open }>
								{ a.imageId ? __( 'Replace image', 'tfv-dynamic-studio' ) : __( 'Choose image', 'tfv-dynamic-studio' ) }
							</Button> }
						/>
					</MediaUploadCheck>
					{ a.imageId > 0 && <Button variant="tertiary" onClick={ () => setAttributes( { imageId: 0, imageUrl: '', imageAlt: '' } ) }>
						{ __( 'Remove photo', 'tfv-dynamic-studio' ) }
					</Button> }
					<TextControl label={ __( 'Photo alternative text', 'tfv-dynamic-studio' ) }
						value={ a.imageAlt || '' } onChange={ ( imageAlt ) => setAttributes( { imageAlt } ) } />
					<SelectControl label={ __( 'Photo focus', 'tfv-dynamic-studio' ) } value={ a.imageFocus }
						options={ OPTIONS( [ 'center', 'top', 'bottom', 'left', 'right' ] ) }
						onChange={ ( imageFocus ) => setAttributes( { imageFocus } ) } />
				</PanelBody>
				<PanelBody title={ __( 'Layout and art direction', 'tfv-dynamic-studio' ) }>
					<SelectControl label={ __( 'Desktop split ratio', 'tfv-dynamic-studio' ) }
						value={ a.ratio } options={ OPTIONS( [ '47-53', '50-50', '42-58', '55-45' ] ) }
						onChange={ ( ratio ) => setAttributes( { ratio } ) } />
					<SelectControl label={ __( 'Photo on desktop', 'tfv-dynamic-studio' ) }
						value={ a.photoSide } options={ [ { label: 'Right', value: 'right' }, { label: 'Left', value: 'left' } ] }
						onChange={ ( photoSide ) => setAttributes( { photoSide } ) } />
					<SelectControl label={ __( 'Mobile section order', 'tfv-dynamic-studio' ) }
						value={ a.mobileOrder } options={ [
							{ label: 'Story first', value: 'story-first' }, { label: 'Photograph first', value: 'photo-first' },
						] } onChange={ ( mobileOrder ) => setAttributes( { mobileOrder } ) } />
					<RangeControl label={ __( 'Desktop minimum height', 'tfv-dynamic-studio' ) }
						value={ a.minHeight } min={ 440 } max={ 1000 } step={ 20 }
						onChange={ ( minHeight ) => setAttributes( { minHeight } ) } />
					<SelectControl label={ __( 'Color atmosphere', 'tfv-dynamic-studio' ) } value={ a.tone }
						options={ [ { label: 'Mineral paper and oxblood', value: 'almanac' },
							{ label: 'Deep night', value: 'night' }, { label: 'Neutral editorial', value: 'neutral' } ] }
						onChange={ ( tone ) => setAttributes( { tone } ) } />
					<SelectControl label={ __( 'Type direction', 'tfv-dynamic-studio' ) } value={ a.typography }
						options={ [ { label: 'Heritage display serif', value: 'heritage' },
							{ label: 'Modern editorial sans', value: 'modern' },
							{ label: 'Technical indexed', value: 'technical' } ] }
						onChange={ ( typography ) => setAttributes( { typography } ) } />
				</PanelBody>
				<PanelBody title={ __( 'Editorial labels and linked action', 'tfv-dynamic-studio' ) } initialOpen={ false }>
					{ FIELDS.map( ( [ key, label ] ) => <TextControl key={ key }
						label={ __( label, 'tfv-dynamic-studio' ) } value={ a[ key ] || '' }
						onChange={ ( value ) => setAttributes( { [ key ]: value } ) } /> ) }
				</PanelBody>
				<PanelBody title={ __( 'Poster fact strip', 'tfv-dynamic-studio' ) } initialOpen={ false }>
					{ facts.map( ( fact, index ) => <div key={ index } style={ { borderBottom: '1px solid #aaa', paddingBottom: 12, marginBottom: 12 } }>
						<TextControl label={ __( 'Fact value', 'tfv-dynamic-studio' ) } value={ fact.number || '' }
							onChange={ ( number ) => changeFact( index, { number } ) } />
						<TextControl label={ __( 'Fact label', 'tfv-dynamic-studio' ) } value={ fact.label || '' }
							onChange={ ( label ) => changeFact( index, { label } ) } />
						<Button variant="tertiary" isDestructive onClick={ () => setAttributes( {
							facts: facts.filter( ( _, i ) => i !== index ),
						} ) }>{ __( 'Remove fact', 'tfv-dynamic-studio' ) }</Button>
					</div> ) }
					<Button variant="secondary" disabled={ facts.length >= 6 }
						onClick={ () => setAttributes( { facts: [ ...facts, { number: '01', label: 'FAKT' } ] } ) }>
						{ __( 'Add fact', 'tfv-dynamic-studio' ) }
					</Button>
				</PanelBody>
			</InspectorControls>
			<section { ...blockProps }>
				<div className="tfv-editorial-poster-stage__story">
					<header className="tfv-editorial-poster-stage__top">
						<span>{ a.kickerLeft }</span><span>{ a.kickerRight }</span>
					</header>
					<div className="tfv-editorial-poster-stage__center">
						<RichText tagName="div" className="tfv-editorial-poster-stage__eyebrow" value={ a.eyebrow }
							allowedFormats={ [] } onChange={ ( eyebrow ) => setAttributes( { eyebrow } ) } />
						<h1 className="tfv-editorial-poster-stage__heading">
							<RichText tagName="span" value={ a.lineOne } allowedFormats={ [] }
								onChange={ ( lineOne ) => setAttributes( { lineOne } ) }
								placeholder={ __( 'First line', 'tfv-dynamic-studio' ) } />
							<RichText tagName="span" value={ a.lineTwo } allowedFormats={ [] }
								onChange={ ( lineTwo ) => setAttributes( { lineTwo } ) }
								placeholder={ __( 'Second line', 'tfv-dynamic-studio' ) } />
							<RichText tagName="em" value={ a.accentLine } allowedFormats={ [] }
								onChange={ ( accentLine ) => setAttributes( { accentLine } ) }
								placeholder={ __( 'Accent line', 'tfv-dynamic-studio' ) } />
						</h1>
						<RichText tagName="p" className="tfv-editorial-poster-stage__description" value={ a.description }
							allowedFormats={ [ 'core/bold', 'core/italic', 'core/link' ] }
							onChange={ ( description ) => setAttributes( { description } ) } />
						{ a.ctaText && <span className="tfv-editorial-poster-stage__cta">{ a.ctaText }</span> }
					</div>
					<footer className="tfv-editorial-poster-stage__foot">
						<div className="tfv-editorial-poster-stage__facts">{ facts.map( ( fact, i ) =>
							<div key={ i }><strong>{ fact.number }</strong><small>{ fact.label }</small></div> ) }</div>
						<span>{ a.footnote }</span>
					</footer>
				</div>
				<div className="tfv-editorial-poster-stage__art">
					{ a.imageUrl ? <img src={ a.imageUrl } alt="" style={ { objectPosition: FOCAL[ a.imageFocus ] } } /> :
						<div className="tfv-editorial-poster-stage__placeholder">{ __( 'Add a licensed photograph using the block settings', 'tfv-dynamic-studio' ) }</div> }
					<div className="tfv-editorial-poster-stage__stamp">
						<span>{ a.stampTop }</span><strong>{ a.stampNumber }</strong><span>{ a.stampBottom }</span>
					</div>
					<div className="tfv-editorial-poster-stage__caption">
						<div><small>{ a.photoKicker }</small><strong>{ a.photoCaption }</strong></div>
						<span>{ a.photoRegion }</span>
					</div>
				</div>
				{ a.disclaimer && <small className="tfv-editorial-poster-stage__disclaimer">{ a.disclaimer }</small> }
			</section>
		</>
	);
}
