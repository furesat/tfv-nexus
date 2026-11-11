/**
 * Editor side of the `tfv/field` block bindings source: shows collection
 * field values inside bound core blocks (paragraph, heading, button, image)
 * while editing. The server-side source lives in includes/class-bindings.php.
 */
import { __ } from '@wordpress/i18n';
import * as blocks from '@wordpress/blocks';
import { store as coreStore } from '@wordpress/core-data';

if ( typeof blocks.registerBlockBindingsSource === 'function' ) {
	blocks.registerBlockBindingsSource( {
		name: 'tfv/field',
		label: __( 'TFV collection field', 'tfv-dynamic-studio' ),
		usesContext: [ 'postId', 'postType' ],
		getValues( { select, context, bindings } ) {
			const values = {};
			Object.entries( bindings ).forEach( ( [ attribute, binding ] ) => {
				const args = binding.args || {};
				const postId = args.id || context?.postId;
				const postType = context?.postType;
				const key = String( args.key || '' );
				let value = `{ ${ key } }`;
				if ( postId && postType && ! args.id ) {
					const record = select( coreStore ).getEditedEntityRecord(
						'postType',
						postType,
						postId
					);
					const meta = record?.meta || {};
					if ( key === 'title' ) {
						value = record?.title || value;
					} else if ( meta[ `tfv_${ key }` ] ) {
						value = String( meta[ `tfv_${ key }` ] );
					}
				}
				values[ attribute ] = value;
			} );
			return values;
		},
		canUserEditValue: () => false,
	} );
}
