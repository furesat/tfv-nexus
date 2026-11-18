/**
 * Progressive enhancement. With no JavaScript, both seasons remain readable.
 * No persistence, tracking, network, or rate modification.
 */
function init( root ) {
	if ( root.dataset.tfvSeasonReady ) return;
	root.dataset.tfvSeasonReady = '1';
	const buttons = [ ...root.querySelectorAll( '[data-tfv-season-btn]' ) ];
	const panels = [ ...root.querySelectorAll( '[data-tfv-season-panel]' ) ];
	function show( season ) {
		buttons.forEach( ( button ) => {
			button.setAttribute( 'aria-pressed', button.dataset.tfvSeasonBtn === season ? 'true' : 'false' );
		} );
		panels.forEach( ( panel ) => {
			panel.hidden = panel.dataset.tfvSeasonPanel !== season;
		} );
	}
	buttons.forEach( ( button ) => button.addEventListener( 'click', () => show( button.dataset.tfvSeasonBtn ) ) );
	show( root.dataset.tfvDefaultSeason === 'summer' ? 'summer' : 'winter' );
}
function boot() { document.querySelectorAll( '[data-tfv-seasonal-explorer]' ).forEach( init ); }
if ( document.readyState === 'loading' ) document.addEventListener( 'DOMContentLoaded', boot, { once: true } );
else boot();
