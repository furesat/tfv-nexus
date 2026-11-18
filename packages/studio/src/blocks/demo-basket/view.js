/**
 * No storage, network, payment, checkout, dispatch or inventory. All state
 * belongs only to this browser document and disappears on refresh.
 */
function init( root ) {
	if ( root.dataset.tfvBasketReady === '1' ) return;
	root.dataset.tfvBasketReady = '1';

	let config;
	try { config = JSON.parse( root.dataset.tfvConfig || '{}' ); }
	catch ( error ) { return; }
	const items = Array.isArray( config.items ) ? config.items : [];
	const selected = new Map();
	const dialog = root.querySelector( '[data-tfv-dialog]' );
	const openButton = root.querySelector( '[data-tfv-open]' );
	const closeButton = root.querySelector( '[data-tfv-close]' );
	const lines = root.querySelector( '[data-tfv-lines]' );
	const count = root.querySelector( '[data-tfv-count]' );
	const total = root.querySelector( '[data-tfv-total]' );
	if ( !dialog || !openButton || !closeButton || !lines || !count || !total ) return;

	const locale = config.locale || 'de-AT';
	const currency = config.currency || 'EUR';
	const format = ( number ) => {
		try {
			return new Intl.NumberFormat( locale, { style: 'currency', currency } ).format( number );
		} catch ( error ) { return number.toFixed( 2 ) + ' ' + currency; }
	};
	const make = ( tag, text, className ) => {
		const el = document.createElement( tag );
		if ( text !== undefined ) el.textContent = String( text );
		if ( className ) el.className = className;
		return el;
	};
	function render() {
		lines.replaceChildren();
		let sum = 0;
		let quantity = 0;
		selected.forEach( ( amount, index ) => {
			const item = items[ index ];
			if ( !item || amount <= 0 ) return;
			const price = Math.max( 0, Number( item.price ) || 0 );
			sum += amount * price;
			quantity += amount;
			const row = make( 'div', undefined, 'tfv-demo-basket__line' );
			const name = make( 'div' );
			name.append( make( 'strong', item.name || '' ), make( 'small', ' · ' + format( price ) ) );
			const actions = make( 'div', undefined, 'tfv-demo-basket__quantity' );
			const minus = make( 'button', '−' );
			minus.type = 'button';
			minus.setAttribute( 'aria-label', ( config.removeLabel || 'Remove' ) + ' ' + ( item.name || '' ) );
			minus.addEventListener( 'click', () => {
				const next = ( selected.get( index ) || 0 ) - 1;
				if ( next > 0 ) selected.set( index, next );
				else selected.delete( index );
				render();
			} );
			const qty = make( 'span', amount );
			qty.setAttribute( 'aria-label', 'Quantity: ' + amount );
			const plus = make( 'button', '+' );
			plus.type = 'button';
			plus.disabled = amount >= 99;
			plus.setAttribute( 'aria-label', ( config.addLabel || 'Add' ) + ' ' + ( item.name || '' ) );
			plus.addEventListener( 'click', () => {
				selected.set( index, Math.min( 99, ( selected.get( index ) || 0 ) + 1 ) );
				render();
			} );
			actions.append( minus, qty, plus );
			row.append( name, actions );
			lines.append( row );
		} );
		if ( !quantity ) lines.append( make( 'p', config.emptyLabel || 'Nothing selected.' ) );
		count.textContent = String( quantity );
		total.textContent = format( sum );
	}
	root.querySelectorAll( '[data-tfv-add]' ).forEach( ( button ) => {
		button.addEventListener( 'click', () => {
			const index = Number( button.dataset.tfvAdd );
			if ( !Number.isInteger( index ) || index < 0 || index >= items.length ) return;
			selected.set( index, Math.min( 99, ( selected.get( index ) || 0 ) + 1 ) );
			render();
			openButton.focus();
		} );
	} );
	openButton.addEventListener( 'click', () => {
		render();
		if ( typeof dialog.showModal === 'function' ) dialog.showModal();
		else dialog.setAttribute( 'open', '' );
		closeButton.focus();
	} );
	closeButton.addEventListener( 'click', () => {
		if ( typeof dialog.close === 'function' ) dialog.close();
		else dialog.removeAttribute( 'open' );
		openButton.focus();
	} );
	dialog.addEventListener( 'close', () => openButton.focus() );
	dialog.addEventListener( 'click', ( event ) => {
		if ( event.target !== dialog ) return;
		const rect = dialog.getBoundingClientRect();
		if ( event.clientX < rect.left || event.clientX > rect.right ||
			event.clientY < rect.top || event.clientY > rect.bottom ) {
			if ( typeof dialog.close === 'function' ) dialog.close();
		}
	} );
	dialog.addEventListener( 'keydown', ( event ) => {
		if ( event.key === 'Escape' && typeof dialog.close !== 'function' ) {
			dialog.removeAttribute( 'open' );
			openButton.focus();
		}
	} );
	render();
}
function boot() { document.querySelectorAll( '[data-tfv-demo-basket]' ).forEach( init ); }
if ( document.readyState === 'loading' ) {
	document.addEventListener( 'DOMContentLoaded', boot, { once: true } );
} else { boot(); }
