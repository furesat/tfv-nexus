/**
 * Live MCP integration test through Easy MCP AI.
 *
 * Talks real MCP (JSON-RPC over Streamable HTTP) to the Easy MCP AI endpoint
 * and drives the TFV abilities exactly like ChatGPT or Claude would:
 *
 *   MCP_URL=http://localhost:8881/wp-json/easy-mcp-ai/v1/mcp MCP_TOKEN=... node tests/mcp/run.mjs
 *
 * Prerequisites on a DEVELOPMENT site: Easy MCP AI active, the tfv-studio/*
 * abilities enabled under Easy MCP AI → Tools → Abilities, an API token of an
 * administrator, the Tours collection enabled and at least one image in the
 * Media Library. The test creates draft pages titled "MCP-Test …" (IDs are
 * printed) and restores the design it changes. Never run it against a live site.
 */
const URL_ = process.env.MCP_URL;
const TOKEN = process.env.MCP_TOKEN;
if ( ! URL_ || ! TOKEN ) {
	console.error( 'Set MCP_URL and MCP_TOKEN.' );
	process.exit( 2 );
}

let session = '';
let rpcId = 0;
let failed = 0;
const created = [];

async function rpc( method, params = {} ) {
	const response = await fetch( URL_, {
		method: 'POST',
		headers: {
			'Content-Type': 'application/json',
			Accept: 'application/json, text/event-stream',
			Authorization: `Bearer ${ TOKEN }`,
			...( session ? { 'Mcp-Session-Id': session } : {} ),
		},
		body: JSON.stringify( { jsonrpc: '2.0', id: ++rpcId, method, params } ),
	} );
	session = response.headers.get( 'mcp-session-id' ) || session;
	const text = await response.text();
	const payload = text.startsWith( '{' ) ? text : ( text.split( '\n' ).find( ( l ) => l.startsWith( 'data:' ) ) || '' ).slice( 5 );
	return JSON.parse( payload );
}

/** Calls a tool and returns { ok, data, error }. */
async function call( ability, args = {} ) {
	const name = 'wp_ability_tfv_studio_' + ability.replace( /-/g, '_' );
	const message = await rpc( 'tools/call', { name, arguments: args } );
	if ( message.error ) {
		return { ok: false, error: message.error.message };
	}
	const result = message.result || {};
	let data = result.structuredContent;
	if ( ! data && Array.isArray( result.content ) ) {
		const text = result.content.map( ( c ) => c.text || '' ).join( '' );
		try {
			data = JSON.parse( text );
		} catch ( e ) {
			data = { text };
		}
	}
	if ( result.isError ) {
		return { ok: false, error: JSON.stringify( data ).slice( 0, 300 ) };
	}
	return { ok: true, data };
}

function check( name, ok, detail = '' ) {
	if ( ! ok ) {
		failed++;
	}
	console.log( `${ ok ? '✓' : '✗' } ${ name }${ ! ok && detail ? ' — ' + detail : '' }` );
}

const init = await rpc( 'initialize', { protocolVersion: '2025-06-18', capabilities: {}, clientInfo: { name: 'tfv-mcp-test', version: '1.0' } } );
check( `MCP session with ${ init.result?.serverInfo?.name } ${ init.result?.serverInfo?.version }`, !! init.result );

const list = await rpc( 'tools/list' );
let tools = list.result?.tools || [];
let cursor = list.result?.nextCursor;
while ( cursor ) {
	const more = await rpc( 'tools/list', { cursor } );
	tools = tools.concat( more.result?.tools || [] );
	cursor = more.result?.nextCursor;
}
const tfv = tools.filter( ( t ) => t.name.startsWith( 'wp_ability_tfv_studio_' ) );
check( `Easy MCP AI exposes the TFV abilities as MCP tools (${ tfv.length } found)`, tfv.length >= 17, tools.length + ' tools in total' );
const sample = tfv.find( ( t ) => t.name.endsWith( 'update_block' ) );
check( 'tools carry input schemas and descriptions', !! sample && sample.inputSchema?.properties?.post_id && sample.description.length > 40 );
const readonly = tfv.find( ( t ) => t.name.endsWith( 'get_site_context' ) );
check( 'read-only abilities are annotated as such', readonly?.annotations?.readOnlyHint === true );

const context = await call( 'get-site-context' );
check( 'get-site-context returns design, collections, blocks and patterns', context.ok && !! context.data?.design?.active_preset && context.data.blocks.includes( 'tfv/hero' ), context.error );
const originalPreset = context.data?.design?.active_preset;

// 1. "Create a premium hotel homepage."
const page = await call( 'create-page', { title: 'MCP-Test Hotel', template: 'hotel-home', hero: { heading: 'Willkommen im <em>Alpenhof</em>', text: 'Per MCP erzeugt.' } } );
check( '“Create a premium hotel homepage” → create-page (draft)', page.ok && page.data.status === 'draft' && page.data.outline.length > 10, page.error );
const postId = page.data?.post_id;
created.push( postId );

// 2. "Change the hero background image."
const mediaUrl = new URL( URL_ );
const media = await ( await fetch( `${ mediaUrl.origin }/wp-json/wp/v2/media?per_page=3&media_type=image&_fields=id` ) ).json();
const imageIds = Array.isArray( media ) ? media.map( ( m ) => m.id ) : [];
const hero = await call( 'update-block', { post_id: postId, block: 'tfv/hero', attributes: { imageId: imageIds[ 0 ] } } );
const heroBlock = hero.data?.outline?.find( ( b ) => b.block === 'tfv/hero' );
check( '“Change the hero background image” → update-block', hero.ok && heroBlock?.attributes?.imageId === imageIds[ 0 ] && /^https?:/.test( heroBlock.attributes.imageUrl ), hero.error || 'needs an image in the Media Library' );

// 3. "Add three tour cards."
const cards = await call( 'add-cards', { post_id: postId, cards: [ { title: 'Küstentour', text: 'Entlang der Adria.' }, { title: 'Inseltour', text: 'Von Bucht zu Bucht.' }, { title: 'Bergtour', text: 'Über die Pässe.' } ] } );
const cardCount = cards.data?.outline?.filter( ( b ) => b.block === 'tfv/card' && [ 'Küstentour', 'Inseltour', 'Bergtour' ].includes( b.attributes.title ) ).length;
check( '“Add three tour cards” → add-cards', cards.ok && cardCount === 3, cards.error );

// 4. "Apply the Alpine Luxury design preset."
const preset = await call( 'apply-design-preset', { preset: 'alpine-luxury' } );
check( '“Apply the Alpine Luxury design preset” → apply-design-preset', preset.ok && preset.data.design.preset === 'alpine-luxury', preset.error );

// 5. "Update the global brand color."
const color = await call( 'update-design-tokens', { tokens: { primary: '#0a3d62' } } );
check( '“Update the global brand color” → update-design-tokens', color.ok && color.data.tokens.primary === '#0a3d62', color.error );

// 6. "Create a responsive image gallery."
const gallery = await call( 'create-gallery', { post_id: postId, image_ids: imageIds, layout: 'masonry' } );
check( '“Create a responsive image gallery” → create-gallery', gallery.ok && gallery.data.outline.some( ( b ) => b.block === 'tfv/gallery' && b.attributes.layout === 'masonry' && b.attributes.images.length === imageIds.length ), gallery.error );

// 7. "Add an animated testimonials section."
const testimonials = await call( 'insert-section', {
	post_id: postId,
	block: 'tfv/testimonials',
	attributes: { tfvAnimation: { entrance: 'slide-up', stagger: 120 } },
	inner_blocks: [ { attributes: { quote: 'MCP-Testzitat (kein echtes Gästezitat).', name: 'Testeintrag' } } ],
} );
check( '“Add an animated testimonials section” → insert-section', testimonials.ok && testimonials.data.outline.some( ( b ) => b.block === 'tfv/testimonials' && b.attributes.tfvAnimation?.entrance === 'slide-up' ), testimonials.error );

// 8. "Connect this listing to the Tours collection."
const outline = await call( 'get-page-outline', { post_id: postId } );
const manual = outline.data?.outline?.filter( ( b ) => b.block === 'tfv/cards' && b.attributes.source !== 'collection' ).pop();
const connect = await call( 'connect-collection', { post_id: postId, block: manual?.path, collection: 'tfv_tour', layout: 'carousel' } );
check( '“Connect this listing to the Tours collection” → connect-collection', connect.ok && connect.data.outline.some( ( b ) => b.path === manual?.path && b.attributes.source === 'collection' && b.attributes.collection === 'tfv_tour' ), connect.error );

// 9. "Generate a destination landing page."
const landing = await call( 'create-page', { title: 'MCP-Test Dubrovnik', template: 'destination-landing', hero: { heading: 'Dubrovnik', eyebrow: 'Reiseziel' } } );
check( '“Generate a destination landing page” → create-page', landing.ok && landing.data.outline.some( ( b ) => b.block === 'tfv/hero' && b.attributes.heading === 'Dubrovnik' ), landing.error );
created.push( landing.data?.post_id );

// Validation and safety.
const bad = await call( 'update-block', { post_id: postId, block: 'tfv/hero', attributes: { hack: '<script>' } } );
check( 'invalid attributes are rejected with a helpful message', ! bad.ok && /Unknown attribute|Valid attributes/.test( bad.error ), bad.error );
const badPreset = await call( 'apply-design-preset', { preset: 'does-not-exist' } );
check( 'unknown presets are rejected', ! badPreset.ok, JSON.stringify( badPreset.data ) );

// Restore the design.
await call( 'rollback-design' );
await call( 'rollback-design' );
const restored = await call( 'list-design-presets' );
check( 'rollback-design restores the original design', restored.ok && restored.data.presets.find( ( p ) => p.active )?.slug === originalPreset && Object.keys( restored.data.overrides || {} ).length === Object.keys( context.data.design.overrides || {} ).length, restored.error );

console.log( `\nDraft pages created (delete after review): ${ created.filter( Boolean ).join( ', ' ) }` );
console.log( failed ? `${ failed } check(s) failed` : 'All MCP checks passed' );
process.exit( failed ? 1 : 0 );
