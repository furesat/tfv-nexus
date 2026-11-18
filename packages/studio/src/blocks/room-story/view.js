/**
 * Optional room choice enhancement for an existing TFV demo stay estimator.
 * Only adjusts existing local form controls; never books or sends data.
 */
function init( story ) {
	if ( story.dataset.tfvRoomStoryReady ) return;
	story.dataset.tfvRoomStoryReady = '1';
	const link = story.querySelector( '[data-tfv-room-select]' );
	if ( !link ) return;
	link.addEventListener( 'click', () => {
		const anchor = story.dataset.tfvEstimatorAnchor || '';
		const target = anchor ? document.getElementById( anchor ) : null;
		if ( !target || !target.matches( '[data-tfv-stay-estimator]' ) ) return;
		let config;
		try { config = JSON.parse( target.dataset.tfvConfig || '{}' ); }
		catch ( error ) { return; }
		const desired = story.dataset.tfvRoomName || '';
		const index = ( config.rooms || [] ).findIndex( ( room ) => room.name === desired );
		if ( index < 0 ) return;
		const radio = [ ...target.querySelectorAll( '[data-tfv-room]' ) ].find( ( node ) => Number( node.value ) === index );
		if ( !radio ) return;
		const room = config.rooms[ index ];
		const guests = target.querySelector( '[data-tfv-guests]' );
		if ( guests && Number( guests.value ) > Number( room.maxGuests ) ) {
			guests.value = String( room.maxGuests );
			guests.dispatchEvent( new Event( 'change', { bubbles: true } ) );
		}
		if ( !radio.disabled ) {
			radio.checked = true;
			radio.dispatchEvent( new Event( 'change', { bubbles: true } ) );
		}
	} );
}
function boot() { document.querySelectorAll( '[data-tfv-room-story]' ).forEach( init ); }
if ( document.readyState === 'loading' ) document.addEventListener( 'DOMContentLoaded', boot, { once: true } );
else boot();
