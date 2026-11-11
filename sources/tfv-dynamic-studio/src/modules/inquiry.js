/**
 * TFV inquiry form store (Interactivity API).
 *
 * Submits the form to the plugin's REST endpoint without a page reload and
 * announces the result. Without JavaScript the form posts to admin-post.php.
 */
import * as interactivity from '@wordpress/interactivity';

const { store, getContext, getElement } = interactivity;
const withSyncEvent = interactivity.withSyncEvent || ( ( fn ) => fn );
const started = Date.now();

store( 'tfv/inquiry', {
	state: {
		get isSuccess() {
			return getContext().status === 'success';
		},
		get isError() {
			return getContext().status === 'error';
		},
	},
	actions: {
		submit: withSyncEvent( function* ( event ) {
			event.preventDefault();
			const context = getContext();
			const form = event.target;
			if ( context.sending ) {
				return;
			}
			if (
				typeof form.reportValidity === 'function' &&
				! form.reportValidity()
			) {
				return;
			}
			const data = new window.FormData( form );
			data.set( 'tfv_elapsed', String( Date.now() - started ) );
			context.sending = true;
			context.status = '';
			context.message = '';
			try {
				const response = yield window.fetch( context.endpoint, {
					method: 'POST',
					body: data,
					headers: { Accept: 'application/json' },
				} );
				const json = yield response.json();
				if ( response.ok && json && json.success ) {
					context.status = 'success';
					context.message = json.message || context.successMessage;
					form.reset();
				} else {
					context.status = 'error';
					context.message =
						( json && json.message ) || context.errorMessage;
				}
			} catch ( error ) {
				context.status = 'error';
				context.message = context.errorMessage;
			}
			context.sending = false;
			const { ref } = getElement();
			const live = ref.querySelector( '.tfv-inquiry__status' );
			if ( live ) {
				live.focus();
			}
		} ),
	},
} );
