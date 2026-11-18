import { __ } from '@wordpress/i18n';
import { useBlockProps, InspectorControls, MediaUpload, MediaUploadCheck } from '@wordpress/block-editor';
import { PanelBody, TextControl, SelectControl, Button } from '@wordpress/components';

export default function Edit( { attributes: a, setAttributes } ) {
	const blockProps = useBlockProps( { className: 'tfv-seasonal-explorer tfv-seasonal-explorer--' + a.tone } );
	const replaceItem = ( key, index, patch ) => {
		const next = [ ...a[ key ] ];
		next[ index ] = { ...next[ index ], ...patch };
		setAttributes( { [ key ]: next } );
	};
	const panels = [
		{ key: 'winterItems', label: a.winterLabel || 'Winter' },
		{ key: 'summerItems', label: a.summerLabel || 'Sommer' },
	];
	return (
		<>
			<InspectorControls>
				<PanelBody title={ __( 'Intro and seasonal labels', 'tfv-dynamic-studio' ) }>
					{ [
						[ 'eyebrow', 'Kicker' ], [ 'heading', 'Title' ],
						[ 'intro', 'Introduction' ], [ 'winterLabel', 'Winter label' ],
						[ 'summerLabel', 'Summer label' ], [ 'imageCaption', 'Image caption' ],
						[ 'disclaimer', 'Safety/fiction disclaimer' ],
					].map( ( [ key, label ] ) => (
						<TextControl key={ key } label={ __( label, 'tfv-dynamic-studio' ) }
							value={ a[ key ] || '' } onChange={ ( value ) => setAttributes( { [ key ]: value } ) } />
					) ) }
					<SelectControl label={ __( 'Visual atmosphere', 'tfv-dynamic-studio' ) } value={ a.tone }
						options={ [
							{ value: 'paper', label: __( 'Mineral paper', 'tfv-dynamic-studio' ) },
							{ value: 'wine', label: __( 'Warm oxblood editorial', 'tfv-dynamic-studio' ) },
							{ value: 'night', label: __( 'Deep slate night', 'tfv-dynamic-studio' ) },
						] } onChange={ ( tone ) => setAttributes( { tone } ) } />
					<SelectControl label={ __( 'Default season', 'tfv-dynamic-studio' ) }
						value={ a.defaultSeason }
						options={ [ { value: 'winter', label: a.winterLabel }, { value: 'summer', label: a.summerLabel } ] }
						onChange={ ( defaultSeason ) => setAttributes( { defaultSeason } ) } />
				</PanelBody>
				{ panels.map( ( panel ) => (
					<PanelBody key={ panel.key } title={ panel.label + ' · ' + __( 'Activities', 'tfv-dynamic-studio' ) } initialOpen={ panel.key === 'winterItems' }>
						{ ( a[ panel.key ] || [] ).map( ( item, index ) => (
							<div key={ index } style={ { borderBottom: '1px solid #aaa', paddingBottom: 12, marginBottom: 12 } }>
								<TextControl label={ __( 'Activity heading', 'tfv-dynamic-studio' ) }
									value={ item.title || '' } onChange={ ( title ) => replaceItem( panel.key, index, { title } ) } />
								<TextControl label={ __( 'Short description', 'tfv-dynamic-studio' ) }
									value={ item.description || '' } onChange={ ( description ) => replaceItem( panel.key, index, { description } ) } />
								<Button variant="tertiary" isDestructive onClick={ () => setAttributes( {
									[ panel.key ]: a[ panel.key ].filter( ( _, i ) => i !== index ),
								} ) }>{ __( 'Remove activity', 'tfv-dynamic-studio' ) }</Button>
							</div>
						) ) }
						<Button variant="secondary" disabled={ a[ panel.key ].length >= 12 }
							onClick={ () => setAttributes( { [ panel.key ]: [ ...a[ panel.key ], { title: 'Neue Aktivität', description: '' } ] } ) }>
							{ __( 'Add activity', 'tfv-dynamic-studio' ) }
						</Button>
					</PanelBody>
				) ) }
				<PanelBody title={ __( 'Editorial landscape photograph', 'tfv-dynamic-studio' ) } initialOpen={ false }>
					<MediaUploadCheck>
						<MediaUpload allowedTypes={ [ 'image' ] } value={ a.imageId }
							onSelect={ ( media ) => setAttributes( {
								imageId: media.id || 0, imageUrl: media.url || '', imageAlt: media.alt || a.imageAlt || '',
							} ) }
							render={ ( { open } ) => <Button variant="secondary" onClick={ open }>
								{ a.imageId ? __( 'Replace photo', 'tfv-dynamic-studio' ) : __( 'Choose photo', 'tfv-dynamic-studio' ) }
							</Button> } />
					</MediaUploadCheck>
					{ a.imageId > 0 && <Button variant="tertiary"
						onClick={ () => setAttributes( { imageId: 0, imageUrl: '', imageAlt: '' } ) }>
						{ __( 'Remove photo', 'tfv-dynamic-studio' ) }
					</Button> }
					<TextControl label={ __( 'Image alt text', 'tfv-dynamic-studio' ) }
						value={ a.imageAlt || '' } onChange={ ( imageAlt ) => setAttributes( { imageAlt } ) } />
				</PanelBody>
			</InspectorControls>
			<section { ...blockProps }>
				<div className="tfv-seasonal-explorer__intro">
					<small>{ a.eyebrow }</small><h2>{ a.heading }</h2><p>{ a.intro }</p>
				</div>
				<div className="tfv-seasonal-explorer__switch">
					<span>{ a.winterLabel }</span><span>{ a.summerLabel }</span>
				</div>
				{ panels.map( ( panel ) => (
					<div key={ panel.key } className="tfv-seasonal-explorer__section">
						<h3>{ panel.label } · { __( 'Edit these entries in the sidebar', 'tfv-dynamic-studio' ) }</h3>
						<div className="tfv-seasonal-explorer__grid">
							{ ( a[ panel.key ] || [] ).map( ( item, index ) => <article key={ index }>
								<small>{ String( index + 1 ).padStart( 2, '0' ) } /</small>
								<h4>{ item.title }</h4><p>{ item.description }</p>
							</article> ) }
						</div>
					</div>
				) ) }
				{ a.imageUrl && <figure className="tfv-seasonal-explorer__photo">
					<img src={ a.imageUrl } alt={ a.imageAlt || '' } /><figcaption>{ a.imageCaption }</figcaption>
				</figure> }
				<p className="tfv-seasonal-explorer__note">{ a.disclaimer }</p>
			</section>
		</>
	);
}
