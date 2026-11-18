/**
 * Real disposable WordPress Gutenberg save/reopen QA for FuresArt ACHT.
 * Uses actual editor stores and REST persistence, not parse-only simulation.
 * The CI WordPress installation is throwaway. No production site is touched.
 */
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { chromium } from 'playwright';

const base = process.env.WP_BASE_URL || 'http://localhost:8881';
const patterns = JSON.parse( readFileSync( process.env.TREE_JSON, 'utf8' ) );
const roomPattern = patterns[ 'FuresArt pattern: furesart-acht-room-categories' ];
const menuPattern = patterns[ 'FuresArt pattern: furesart-acht-wildkueche-menu' ];
assert.ok( roomPattern?.startsWith( '<!-- wp:' ), 'Room pattern fixture required' );
assert.ok( menuPattern?.startsWith( '<!-- wp:' ), 'Menu pattern fixture required' );

const browser = await chromium.launch( { executablePath: process.env.PW_CHROMIUM || undefined } );
try {
    const page = await ( await browser.newContext() ).newPage();
    await page.goto( base + '/wp-login.php' );
    await page.fill( '#user_login', process.env.WP_USER || 'admin' );
    await page.fill( '#user_pass', process.env.WP_PASS || '' );
    await Promise.all( [
        page.waitForNavigation( { waitUntil: 'domcontentloaded', timeout: 90000 } ),
        page.click( '#wp-submit' ),
    ] );
    await page.goto( base + '/wp-admin/post-new.php?post_type=page' );
    await page.waitForFunction(
        () => window.wp?.data?.dispatch?.( 'core/editor' )?.savePost && window.wp?.blocks?.parse,
        null, { timeout: 60000 },
    );
    const expected = { room: 'Lärchenkammer Individual QA', food: 'Hirschragout nach Hausart QA' };
    const saved = await page.evaluate( async ( { roomPattern, menuPattern, expected } ) => {
        const blocks = window.wp.blocks.parse( roomPattern + '\n\n' + menuPattern );
        const editor = window.wp.data.dispatch( 'core/block-editor' );
        const post = window.wp.data.dispatch( 'core/editor' );
        function findBlock( children, predicate ) {
            for ( const child of children ) {
                if ( predicate( child ) ) return child;
                const nested = findBlock( child.innerBlocks || [], predicate );
                if ( nested ) return nested;
            }
            return null;
        }
        // WordPress block parse supplies the actual client IDs. The block-editor store
        // can briefly expose stale content immediately after resetBlocks(), so resolve
        // the test targets from the verified parsed tree before dispatching the update.
        const room = findBlock( blocks,
            ( b ) => b.name === 'tfv/card' && b.attributes.title === 'Lärchenkammer' );
        const food = findBlock( blocks,
            ( b ) => b.name === 'core/heading' && ( b.attributes.content || '' ).includes( 'Hirschragout aus dem Kupfertopf' ) );
        if ( !room || !food ) {
            const names = [];
            const walk = ( items ) => items.forEach( ( b ) => {
                if ( b.name === 'tfv/card' || b.name === 'core/heading' ) {
                    names.push( b.name + ':' + String( b.attributes.title || b.attributes.content || '' ).slice( 0, 80 ) );
                }
                walk( b.innerBlocks || [] );
            } );
            walk( blocks );
            throw new Error( 'ACHT fixture missing target native blocks: ' + names.join( ' | ' ) );
        }
        editor.resetBlocks( blocks );
        editor.updateBlockAttributes( room.clientId, { title: expected.room } );
        editor.updateBlockAttributes( food.clientId, { content: expected.food } );
        const updated = window.wp.data.select( 'core/block-editor' );
        if ( updated.getBlockAttributes( room.clientId )?.title !== expected.room ||
             updated.getBlockAttributes( food.clientId )?.content !== expected.food ) {
            throw new Error( 'Block-editor store did not accept ACHT editable content changes' );
        }
        post.editPost( { title: 'TFV ACHT Gutenberg browser persistence QA', status: 'draft' } );
        await post.savePost();
        const selector = window.wp.data.select( 'core/editor' );
        const id = selector.getCurrentPostId();
        if ( ! Number.isInteger( id ) || id < 1 ) throw new Error( 'Draft save did not return post ID' );
        return { id, status: selector.getEditedPostAttribute( 'status' ) };
    }, { roomPattern, menuPattern, expected } );
    assert.equal( saved.status, 'draft', 'Only a disposable draft is created' );

    await page.goto( base + '/wp-admin/post.php?post=' + saved.id + '&action=edit' );
    await page.waitForFunction(
        () => window.wp?.data?.select?.( 'core/editor' )?.getCurrentPostId?.() > 0
            && window.wp?.data?.select?.( 'core/block-editor' )?.getBlocks?.()?.length > 0,
        null, { timeout: 60000 },
    );
    const reopened = await page.evaluate( () => {
        const blocks = window.wp.data.select( 'core/block-editor' ).getBlocks();
        const result = [];
        function walk( list ) {
            list.forEach( ( b ) => {
                result.push( { name: b.name, attributes: b.attributes, isValid: b.isValid } );
                walk( b.innerBlocks || [] );
            } );
        }
        walk( blocks );
        return result;
    } );
    assert.ok( reopened.some( ( b ) => b.name === 'tfv/card' && b.attributes.title === expected.room ),
        'Edited room card title must survive actual WP draft save/reopen' );
    assert.ok( reopened.some( ( b ) => b.name === 'core/heading' && b.attributes.content === expected.food ),
        'Edited menu heading must survive actual WP draft save/reopen' );
    assert.ok( reopened.some( ( b ) => b.name === 'tfv/card' && b.attributes.estimatorRoomName === 'Lärchenkammer' ),
        'Room-to-estimator mapping must survive Gutenberg serialization' );
    const diningSplit = reopened.find( ( b ) => b.name === 'tfv/editorial-split' );
    assert.ok( diningSplit, 'Native editable dining split must remain a Gutenberg block' );
    assert.equal( diningSplit.attributes.ratio, '49-51', 'Original 49/51 source ratio must remain editable' );
    assert.equal( diningSplit.attributes.collapseAt, '860', 'Original 860px stacking breakpoint must remain editable' );
    assert.equal( reopened.filter( ( b ) => b.isValid === false ).length, 0, 'No invalid Gutenberg blocks' );
    // Capture real isolated WordPress frontend renderings for subsequent source-side visual QA.
    // These screenshots are review evidence, NOT a claim of pixel parity.
    for ( const [ label, width, height ] of [
        [ 'desktop', 1440, 900 ],
        [ 'tablet', 820, 1000 ],
        [ 'mobile', 390, 844 ],
    ] ) {
        await page.setViewportSize( { width, height } );
        await page.goto( base + '/?page_id=' + saved.id + '&preview=true' );
        await page.waitForLoadState( 'domcontentloaded' );
        assert.ok( await page.getByText( expected.room, { exact: false } ).count() > 0,
            'Frontend ' + label + ' must show edited Gutenberg room title' );
        assert.ok( await page.getByText( expected.food, { exact: false } ).count() > 0,
            'Frontend ' + label + ' must show edited kitchen dish' );
        const dimensions = await page.evaluate( () => ( {
            doc: document.documentElement.scrollWidth,
            viewport: document.documentElement.clientWidth,
        } ) );
        assert.ok( dimensions.doc <= dimensions.viewport + 2,
            'No horizontal overflow at ' + label + ': ' + JSON.stringify( dimensions ) );
        // A document-level overflow check alone misses children clipped by an
        // overflow:hidden card. Assert the actual CTA, title and price rectangles.
        const layout = await page.evaluate( () => {
            const split = document.querySelector( '.tfv-editorial-split' );
            const panels = split ? [ ...split.children ].filter( ( el ) => el.classList.contains( 'wp-block-group' ) ) : [];
            const rects = panels.map( ( el ) => {
                const r = el.getBoundingClientRect();
                return { top: Math.round( r.top ), bottom: Math.round( r.bottom ), left: Math.round( r.left ) };
            } );
            const stacked = rects.length === 2 && rects[ 1 ].top >= rects[ 0 ].bottom - 2;
            const clipped = [];
            document.querySelectorAll( '.tfv-card' ).forEach( ( card, cardIndex ) => {
                const outer = card.getBoundingClientRect();
                [ '.tfv-card__title', '.tfv-card__price-value', '.tfv-card__link' ].forEach( ( selector ) => {
                    const item = card.querySelector( selector );
                    if ( !item ) return;
                    const rect = item.getBoundingClientRect();
                    if ( rect.left < outer.left - 2 || rect.right > outer.right + 2 ) {
                        clipped.push( cardIndex + ':' + selector + ':' + Math.round( rect.right - outer.right ) );
                    }
                } );
            } );
            return { panelCount: rects.length, rects, stacked, clipped };
        } );
        // Keep screenshot evidence even when an assertion fails.
        await page.screenshot( { path: '/tmp/native-acht-' + label + '.png', fullPage: true } );
        assert.equal( layout.panelCount, 2, label + ' must render two editable editorial group panels: ' + JSON.stringify( layout ) );
        // The ACHT source collapses at 860px, so 820px tablet must stack too.
        const shouldStack = width <= Number( diningSplit.attributes.collapseAt );
        assert.equal( layout.stacked, shouldStack,
            label + ' editorial panels should be ' + ( shouldStack ? 'stacked' : 'side-by-side' ) + ' at ' + diningSplit.attributes.collapseAt + 'px: ' + JSON.stringify( layout ) );
        assert.deepEqual( layout.clipped, [], label + ' room card content must not clip: ' + JSON.stringify( layout.clipped ) );
    }
    console.log( 'ACHT Gutenberg roundtrip passed: page draft ' + saved.id + ', ' + reopened.length + ' blocks' );
} finally {
    await browser.close();
}
