/**
 * Accessible progressive enhancement: without JS the navigation is anchors
 * and every story stays visible. With JS, one story is selected at a time.
 */
/**
 * Enhance one server-rendered explorer while keeping the fallback.
 *
 * @param {HTMLElement} root Explorer root element.
 */
const initializeFeelingExplorer = ( root ) => {
	if ( root.dataset.tfvFeelingReady ) {
		return;
	}
	const links = Array.from(
		root.querySelectorAll( '[data-tfv-feeling-tab]' )
	);
	const panels = Array.from(
		root.querySelectorAll( '[data-tfv-feeling-panel]' )
	);
	if ( ! links.length || links.length !== panels.length ) {
		return;
	}
	root.dataset.tfvFeelingReady = 'true';
	const nav = root.querySelector( '[data-tfv-feeling-navigation]' );
	nav?.setAttribute( 'role', 'tablist' );
	const select = ( index, focus ) => {
		links.forEach( ( link, i ) => {
			link.setAttribute( 'role', 'tab' );
			link.setAttribute( 'aria-selected', String( i === index ) );
			link.tabIndex = i === index ? 0 : -1;
			link.classList.toggle( 'is-active', i === index );
		} );
		panels.forEach( ( panel, i ) => {
			panel.hidden = i !== index;
			panel.setAttribute( 'role', 'tabpanel' );
		} );
		if ( focus ) {
			links[ index ].focus();
		}
	};
	links.forEach( ( link, i ) => {
		link.addEventListener( 'click', ( event ) => {
			event.preventDefault();
			select( i, false );
		} );
		link.addEventListener( 'keydown', ( event ) => {
			let next = i;
			if ( event.key === 'ArrowRight' || event.key === 'ArrowDown' ) {
				next = ( i + 1 ) % links.length;
			} else if ( event.key === 'ArrowLeft' || event.key === 'ArrowUp' ) {
				next = ( i - 1 + links.length ) % links.length;
			} else if ( event.key === 'Home' ) {
				next = 0;
			} else if ( event.key === 'End' ) {
				next = links.length - 1;
			} else {
				return;
			}
			event.preventDefault();
			select( next, true );
		} );
	} );
	select( 0, false );
};
const initializeFeelingExplorers = () => {
	document
		.querySelectorAll( '[data-tfv-feeling-explorer]' )
		.forEach( initializeFeelingExplorer );
};
if ( document.readyState === 'loading' ) {
	document.addEventListener( 'DOMContentLoaded', initializeFeelingExplorers );
} else {
	initializeFeelingExplorers();
}
