/**
 * TFV slider store (Interactivity API).
 *
 * Progressive enhancement over a CSS scroll-snap track: without this module
 * the track still scrolls and swipes natively. The store adds previous/next
 * buttons, position dots, keyboard control, optional autoplay (with a pause
 * button, paused on hover/focus, off for reduced motion) and a cross-fade
 * mode for single-slide galleries.
 */
import * as interactivity from '@wordpress/interactivity';

const { store, getContext, getElement } = interactivity;
// withSyncEvent exists since WordPress 6.8; older versions run handlers synchronously anyway.
const withSyncEvent = interactivity.withSyncEvent || ( ( fn ) => fn );

const reduceMotion =
	typeof window !== 'undefined' &&
	window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;

function getParts( ref ) {
	const root = ref.closest( '.tfv-slider' );
	return {
		root,
		track: root ? root.querySelector( '.tfv-slider__track' ) : null,
	};
}

function nearestIndex( track ) {
	let best = 0;
	let distance = Infinity;
	Array.from( track.children ).forEach( ( item, index ) => {
		const delta = Math.abs( item.offsetLeft - track.scrollLeft );
		if ( delta < distance ) {
			distance = delta;
			best = index;
		}
	} );
	return best;
}

function sync( context, track ) {
	if ( context.fade ) {
		context.atStart = false;
		context.atEnd = false;
		return;
	}
	context.index = nearestIndex( track );
	context.atStart = track.scrollLeft <= 2;
	context.atEnd =
		track.scrollLeft + track.clientWidth >= track.scrollWidth - 2;
}

function goTo( context, track, index ) {
	const items = track.children;
	if ( ! items.length ) {
		return;
	}
	const next = Math.max( 0, Math.min( items.length - 1, index ) );
	context.index = next;
	if ( context.fade ) {
		return;
	}
	track.scrollTo( {
		left: items[ next ].offsetLeft,
		behavior: reduceMotion ? 'auto' : 'smooth',
	} );
}

function step( context, track, direction, loop ) {
	const count = track.children.length;
	if ( context.fade || loop ) {
		const atEnd = context.fade ? context.index >= count - 1 : context.atEnd;
		const atStart = context.fade ? context.index <= 0 : context.atStart;
		if ( direction > 0 && atEnd ) {
			goTo( context, track, 0 );
			return;
		}
		if ( direction < 0 && atStart ) {
			goTo( context, track, count - 1 );
			return;
		}
	}
	goTo( context, track, context.index + direction );
}

let touchX = null;

store( 'tfv/slider', {
	state: {
		get isActiveDot() {
			const context = getContext();
			return context.dot === context.index;
		},
		get isActiveSlide() {
			const context = getContext();
			return context.slide === context.index;
		},
	},
	actions: {
		next() {
			const context = getContext();
			const { track } = getParts( getElement().ref );
			if ( track ) {
				step( context, track, 1, false );
			}
		},
		prev() {
			const context = getContext();
			const { track } = getParts( getElement().ref );
			if ( track ) {
				step( context, track, -1, false );
			}
		},
		goToDot() {
			const context = getContext();
			const { track } = getParts( getElement().ref );
			if ( track ) {
				goTo( context, track, context.dot );
			}
		},
		toggle() {
			const context = getContext();
			context.playing = ! context.playing;
		},
		onScroll() {
			// eslint-disable-next-line @wordpress/no-unused-vars-before-return -- getContext() must be called synchronously.
			const context = getContext();
			const { track } = getParts( getElement().ref );
			if ( ! track || track.dataset.tfvTicking ) {
				return;
			}
			track.dataset.tfvTicking = '1';
			window.requestAnimationFrame( () => {
				delete track.dataset.tfvTicking;
				sync( context, track );
			} );
		},
		onKey: withSyncEvent( ( event ) => {
			if ( event.key !== 'ArrowRight' && event.key !== 'ArrowLeft' ) {
				return;
			}
			// eslint-disable-next-line @wordpress/no-unused-vars-before-return -- getContext() must be called synchronously.
			const context = getContext();
			const { track } = getParts( getElement().ref );
			if ( ! track ) {
				return;
			}
			event.preventDefault();
			step( context, track, event.key === 'ArrowRight' ? 1 : -1, false );
		} ),
		touchStart( event ) {
			touchX = event.changedTouches
				? event.changedTouches[ 0 ].clientX
				: null;
		},
		touchEnd( event ) {
			const context = getContext();
			// Scroll-snap tracks swipe natively; only the fade mode needs help.
			if ( ! context.fade || touchX === null || ! event.changedTouches ) {
				return;
			}
			const delta = event.changedTouches[ 0 ].clientX - touchX;
			touchX = null;
			const { track } = getParts( getElement().ref );
			if ( track && Math.abs( delta ) > 40 ) {
				step( context, track, delta < 0 ? 1 : -1, true );
			}
		},
	},
	callbacks: {
		init() {
			// eslint-disable-next-line @wordpress/no-unused-vars-before-return -- getContext() must be called synchronously.
			const context = getContext();
			const { root, track } = getParts( getElement().ref );
			if ( ! root || ! track ) {
				return;
			}
			sync( context, track );

			if ( ! context.autoplay || reduceMotion ) {
				context.playing = false;
				return;
			}
			const timer = window.setInterval( () => {
				if (
					! context.playing ||
					document.hidden ||
					root.matches( ':hover' ) ||
					root.contains( root.ownerDocument.activeElement )
				) {
					return;
				}
				step( context, track, 1, true );
			}, context.delay || 5000 );
			return () => window.clearInterval( timer );
		},
	},
} );
