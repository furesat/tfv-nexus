/**
 * TFV gallery lightbox store (Interactivity API).
 *
 * Uses a native <dialog>: focus trapping, Escape and the backdrop come from
 * the browser. Adds arrow-key navigation, swipe, a counter and fullscreen.
 */
import * as interactivity from '@wordpress/interactivity';

const { store, getContext, getElement } = interactivity;
const withSyncEvent = interactivity.withSyncEvent || ( ( fn ) => fn );

function getDialog( ref ) {
	const root = ref.closest( '.tfv-gallery' );
	return root ? root.querySelector( '.tfv-lightbox' ) : null;
}

function preload( context, index ) {
	const item = context.items[ index ];
	if ( item && item.src ) {
		const image = new window.Image();
		image.src = item.src;
	}
}

function move( context, direction ) {
	const count = context.items.length;
	context.current = ( context.current + direction + count ) % count;
	preload( context, ( context.current + direction + count ) % count );
}

let touchX = null;
let opener = null;

const { state } = store( 'tfv/gallery', {
	state: {
		get item() {
			const context = getContext();
			return context.open ? context.items[ context.current ] : null;
		},
		get currentSrc() {
			return state.item ? state.item.src : null;
		},
		get currentAlt() {
			return state.item ? state.item.alt : '';
		},
		get currentCaption() {
			return state.item ? state.item.caption : '';
		},
		get noCaption() {
			return ! state.item || ! state.item.caption;
		},
		get counter() {
			const context = getContext();
			return `${ context.current + 1 } / ${ context.items.length }`;
		},
	},
	actions: {
		open() {
			// eslint-disable-next-line @wordpress/no-unused-vars-before-return -- getContext() must be called synchronously.
			const context = getContext();
			const { ref } = getElement();
			const dialog = getDialog( ref );
			if ( ! dialog || typeof dialog.showModal !== 'function' ) {
				return;
			}
			opener = ref;
			context.current = context.i || 0;
			context.open = true;
			dialog.showModal();
			preload( context, ( context.current + 1 ) % context.items.length );
		},
		close() {
			const dialog = getDialog( getElement().ref );
			if ( dialog ) {
				dialog.close();
			}
		},
		onClose() {
			const context = getContext();
			context.open = false;
			if ( document.fullscreenElement ) {
				document.exitFullscreen();
			}
			if ( opener && typeof opener.focus === 'function' ) {
				opener.focus();
			}
			opener = null;
		},
		next() {
			move( getContext(), 1 );
		},
		prev() {
			move( getContext(), -1 );
		},
		onKey: withSyncEvent( ( event ) => {
			const context = getContext();
			if ( event.key === 'ArrowRight' ) {
				event.preventDefault();
				move( context, 1 );
			} else if ( event.key === 'ArrowLeft' ) {
				event.preventDefault();
				move( context, -1 );
			}
		} ),
		backdrop( event ) {
			// A click on the dialog element itself is a click on the backdrop.
			if ( event.target === event.currentTarget ) {
				event.currentTarget.close();
			}
		},
		fullscreen() {
			const dialog = getDialog( getElement().ref );
			if ( ! dialog ) {
				return;
			}
			if ( document.fullscreenElement ) {
				document.exitFullscreen();
			} else if ( dialog.requestFullscreen ) {
				dialog.requestFullscreen().catch( () => {} );
			}
		},
		touchStart( event ) {
			touchX = event.changedTouches
				? event.changedTouches[ 0 ].clientX
				: null;
		},
		touchEnd( event ) {
			if ( touchX === null || ! event.changedTouches ) {
				return;
			}
			const delta = event.changedTouches[ 0 ].clientX - touchX;
			touchX = null;
			if ( Math.abs( delta ) > 40 ) {
				move( getContext(), delta < 0 ? 1 : -1 );
			}
		},
	},
} );
