// Progressive search/filter only. All content stays visible without JavaScript.
function normalize( text ) {
    return String( text || '' ).normalize( 'NFKD' ).replace( /[\u0300-\u036f]/g, '' ).toLocaleLowerCase();
}
function init( root ) {
    if ( root.dataset.tfvCollectionReady ) return;
    root.dataset.tfvCollectionReady = '1';
    const search = root.querySelector( '[data-tfv-search]' );
    const category = root.querySelector( '[data-tfv-category]' );
    const count = root.querySelector( '[data-tfv-results]' );
    const empty = root.querySelector( '[data-tfv-empty]' );
    const cards = [ ...root.querySelectorAll( '[data-tfv-entry]' ) ];
    if ( !search || !category || !count ) return;
    function update() {
        const query = normalize( search.value.trim() );
        const selection = category.value;
        let visible = 0;
        cards.forEach( ( card ) => {
            const matchesSearch = !query || normalize( card.dataset.tfvSearch ).includes( query );
            const matchesCategory = !selection || card.dataset.tfvCategory === selection;
            const show = matchesSearch && matchesCategory;
            card.hidden = !show;
            if ( show ) visible++;
        } );
        const label = count.dataset.tfvLabel || 'Treffer';
        count.textContent = visible + ' ' + label;
        if ( empty ) empty.hidden = visible !== 0;
    }
    search.addEventListener( 'input', update );
    category.addEventListener( 'change', update );
    update();
}
function boot() { document.querySelectorAll( '[data-tfv-collection-explorer]' ).forEach( init ); }
if ( document.readyState === 'loading' ) {
    document.addEventListener( 'DOMContentLoaded', boot, { once: true } );
} else { boot(); }
