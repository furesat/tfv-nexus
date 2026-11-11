/**
 * "Details" panel for collection entries (rooms, tours, …).
 *
 * Renders one control per registered meta field, driven by the field schema
 * that PHP passes in window.tfvStudio.collections.
 */
import { __ } from '@wordpress/i18n';
import { registerPlugin } from '@wordpress/plugins';
import * as editor from '@wordpress/editor';
import { useSelect } from '@wordpress/data';
import { useEntityProp } from '@wordpress/core-data';
import {
	TextControl,
	TextareaControl,
	Button,
	BaseControl,
} from '@wordpress/components';
import { ItemTools, moveItem } from '../shared/components';

const { PluginDocumentSettingPanel } = editor;

function ItineraryControl( { field, value, onChange } ) {
	const steps = Array.isArray( value ) ? value : [];
	const update = ( index, patch ) =>
		onChange(
			steps.map( ( step, i ) =>
				i === index ? { ...step, ...patch } : step
			)
		);
	return (
		<BaseControl help={ field.help } __nextHasNoMarginBottom>
			<BaseControl.VisualLabel>{ field.label }</BaseControl.VisualLabel>
			{ steps.map( ( step, index ) => (
				<div className="tfv-repeater__item" key={ index }>
					<TextControl
						label={ __( 'Label', 'tfv-dynamic-studio' ) }
						placeholder={ __( 'Day 1', 'tfv-dynamic-studio' ) }
						value={ step.label || '' }
						onChange={ ( label ) => update( index, { label } ) }
						__nextHasNoMarginBottom
						__next40pxDefaultSize
					/>
					<TextControl
						label={ __( 'Title', 'tfv-dynamic-studio' ) }
						value={ step.title || '' }
						onChange={ ( title ) => update( index, { title } ) }
						__nextHasNoMarginBottom
						__next40pxDefaultSize
					/>
					<TextareaControl
						label={ __( 'Description', 'tfv-dynamic-studio' ) }
						value={ step.text || '' }
						onChange={ ( text ) => update( index, { text } ) }
						rows={ 3 }
						__nextHasNoMarginBottom
					/>
					<ItemTools
						index={ index }
						count={ steps.length }
						onMove={ ( from, to ) =>
							onChange( moveItem( steps, from, to ) )
						}
						onRemove={ ( i ) =>
							onChange( steps.filter( ( _, n ) => n !== i ) )
						}
					/>
				</div>
			) ) }
			<Button
				variant="secondary"
				onClick={ () =>
					onChange( [ ...steps, { label: '', title: '', text: '' } ] )
				}
				__next40pxDefaultSize
			>
				{ __( 'Add step', 'tfv-dynamic-studio' ) }
			</Button>
		</BaseControl>
	);
}

function CollectionFields() {
	const postType = useSelect(
		( select ) => select( editor.store ).getCurrentPostType(),
		[]
	);
	const definition = window.tfvStudio?.collections?.[ postType ];
	const [ meta, setMeta ] = useEntityProp( 'postType', postType, 'meta' );

	if ( ! definition || ! PluginDocumentSettingPanel ) {
		return null;
	}
	const values = meta || {};
	const set = ( key, value ) => setMeta( { ...values, [ key ]: value } );

	return (
		<PluginDocumentSettingPanel
			name="tfv-collection-fields"
			title={ `${ definition.singular } – ${ __(
				'Details',
				'tfv-dynamic-studio'
			) }` }
			className="tfv-collection-fields"
		>
			{ definition.fields.map( ( field ) => {
				const value = values[ field.key ];
				if ( field.type === 'itinerary' ) {
					return (
						<ItineraryControl
							key={ field.key }
							field={ field }
							value={ value }
							onChange={ ( next ) => set( field.key, next ) }
						/>
					);
				}
				if ( field.type === 'list' ) {
					return (
						<TextareaControl
							key={ field.key }
							label={ field.label }
							help={ field.help }
							value={ ( Array.isArray( value )
								? value
								: []
							).join( '\n' ) }
							onChange={ ( next ) =>
								set( field.key, next.split( '\n' ) )
							}
							rows={ 4 }
							__nextHasNoMarginBottom
						/>
					);
				}
				return (
					<TextControl
						key={ field.key }
						label={ field.label }
						help={ field.help }
						type={
							{ number: 'number', url: 'url' }[ field.type ] ||
							'text'
						}
						min={ field.min ?? undefined }
						max={ field.max ?? undefined }
						value={ value ?? '' }
						onChange={ ( next ) => set( field.key, next ) }
						__nextHasNoMarginBottom
						__next40pxDefaultSize
					/>
				);
			} ) }
		</PluginDocumentSettingPanel>
	);
}

registerPlugin( 'tfv-collection-fields', { render: CollectionFields } );
