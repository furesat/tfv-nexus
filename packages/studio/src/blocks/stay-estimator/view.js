/**
 * Demo-only, local calculation. Does not call fetch, submit to a server, store
 * personal data, imply room availability, or conduct a reservation.
 */
function localISO( date ) {
    return date.getFullYear() + '-' +
        String( date.getMonth() + 1 ).padStart( 2, '0' ) + '-' +
        String( date.getDate() ).padStart( 2, '0' );
}
function dayNumber( iso ) {
    if ( !/^\d{4}-\d{2}-\d{2}$/.test( iso ) ) return null;
    const [ y, m, d ] = iso.split( '-' ).map( Number );
    const value = Date.UTC( y, m - 1, d );
    const date = new Date( value );
    if ( date.getUTCFullYear() !== y || date.getUTCMonth() !== m - 1 || date.getUTCDate() !== d ) return null;
    return Math.floor( value / 86400000 );
}
function init( root ) {
    if ( root.dataset.tfvEstimatorReady === 'yes' ) return;
    root.dataset.tfvEstimatorReady = 'yes';
    let data;
    try { data = JSON.parse( root.dataset.tfvConfig || '{}' ); }
    catch ( e ) { return; }
    const arrival = root.querySelector( '[data-tfv-arrival]' );
    const departure = root.querySelector( '[data-tfv-departure]' );
    const guests = root.querySelector( '[data-tfv-guests]' );
    const rooms = [ ...root.querySelectorAll( '[data-tfv-room]' ) ];
    const extras = [ ...root.querySelectorAll( '[data-tfv-extra]' ) ];
    const total = root.querySelector( '[data-tfv-total]' );
    const message = root.querySelector( '[data-tfv-message]' );
    const detail = root.querySelector( '[data-tfv-detail]' );
    if ( !arrival || !departure || !guests || !total || !message || !detail ) return;

    const now = new Date();
    arrival.min = localISO( now );
    departure.min = localISO( now );
    function format( value ) {
        try {
            return new Intl.NumberFormat( data.locale || 'de-AT', {
                style: 'currency', currency: data.currency || 'EUR',
                maximumFractionDigits: 2,
            } ).format( value );
        } catch ( e ) {
            return value.toFixed( 2 ) + ' ' + ( data.currency || 'EUR' );
        }
    }
    function update() {
        const guestCount = Number( guests.value ) || 1;
        rooms.forEach( ( input ) => {
            const option = data.rooms[ Number( input.value ) ] || {};
            input.disabled = Number( option.maxGuests ) < guestCount;
            const row = input.closest( 'label' );
            if ( row ) row.setAttribute( 'aria-disabled', input.disabled ? 'true' : 'false' );
        } );
        let selected = rooms.find( ( input ) => input.checked && !input.disabled );
        if ( !selected ) {
            selected = rooms.find( ( input ) => !input.disabled );
            if ( selected ) selected.checked = true;
        }
        const min = dayNumber( localISO( new Date() ) );
        const start = dayNumber( arrival.value );
        const end = dayNumber( departure.value );
        const nights = start === null || end === null ? 0 : end - start;
        const max = Number( data.maxNights ) || 30;
        departure.min = arrival.value || localISO( new Date() );
        if ( !selected ) {
            total.textContent = '—';
            detail.textContent = '';
            message.textContent = data.capacityLabel || '';
            return false;
        }
        if ( start === null || end === null || start < min || nights < 1 || nights > max ) {
            total.textContent = '—';
            detail.textContent = '';
            message.textContent = data.invalidLabel || '';
            return false;
        }
        const room = data.rooms[ Number( selected.value ) ];
        const roomRate = Math.max( 0, Number( room.price ) || 0 );
        const chosenExtras = extras.filter( ( input ) => input.checked ).reduce( ( sum, input ) => {
            const e = data.extras[ Number( input.value ) ] || {};
            return sum + Math.max( 0, Number( e.price ) || 0 );
        }, 0 );
        const price = ( roomRate + guestCount * chosenExtras ) * nights;
        total.textContent = format( price );
        detail.textContent = nights + ' ' + ( data.nightsLabel || 'Nächte' ) +
            ' · ' + room.name + ' · ' + guestCount + ' ' + ( data.guestsLabel || 'Gäste' );
        message.textContent = '';
        return true;
    }
    arrival.addEventListener( 'change', update );
    departure.addEventListener( 'change', update );
    guests.addEventListener( 'change', update );
    rooms.forEach( ( input ) => input.addEventListener( 'change', update ) );
    extras.forEach( ( input ) => input.addEventListener( 'change', update ) );
    const calculate = root.querySelector( '[data-tfv-calculate]' );
    if ( calculate ) calculate.addEventListener( 'click', update );
    // Optional native card→estimator selection. Keep the ordinary anchor as a no-JS fallback.
    document.addEventListener( 'click', ( event ) => {
        if ( event.defaultPrevented || event.metaKey || event.ctrlKey || event.altKey || event.shiftKey ) return;
        if ( typeof event.button === 'number' && event.button !== 0 ) return;
        const link = event.target?.closest?.( 'a[href^="#"]' );
        if ( !link || !root.id || link.getAttribute( 'href' ) !== '#' + root.id ) return;
        const card = link.closest( '[data-tfv-estimator-room]' );
        const wanted = card?.dataset?.tfvEstimatorRoom?.trim();
        if ( !wanted ) return;
        const matches = rooms.filter( ( radio ) => radio.dataset.tfvRoomName === wanted );
        // Duplicate names or a disabled option must never silently select the wrong category.
        if ( matches.length !== 1 || matches[ 0 ].disabled ) return;
        matches[ 0 ].checked = true;
        matches[ 0 ].dispatchEvent( new Event( 'change', { bubbles: true } ) );
        matches[ 0 ].focus( { preventScroll: true } );
    } );
    update();
}
function boot() {
    document.querySelectorAll( '[data-tfv-stay-estimator]' ).forEach( init );
}
if ( document.readyState === 'loading' ) {
    document.addEventListener( 'DOMContentLoaded', boot, { once: true } );
} else { boot(); }
