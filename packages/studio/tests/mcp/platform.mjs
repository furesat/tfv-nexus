/**
 * Live MCP test through Easy MCP AI: what ChatGPT or Claude sees on a site
 * with the platform modules.
 *
 *   MCP_URL=http://localhost:8881/wp-json/easy-mcp-ai/v1/mcp MCP_TOKEN=… MCP_PAGE=<draft page id> node tests/mcp/platform.mjs
 *
 * Prerequisites on a DEVELOPMENT site: Easy MCP AI, TFV Dynamic Studio and
 * the platform modules active, ability profile "build", an API token of an administrator
 * and a draft page whose first two blocks are a heading and a paragraph.
 * Never run it against a live site.
 */
import {readFileSync} from 'node:fs';
const fixture = process.env.MCP_FIXTURE ? JSON.parse(readFileSync(process.env.MCP_FIXTURE,'utf8')) : {};
const URL_ = process.env.MCP_URL || (fixture.base ? fixture.base + '/wp-json/tfv-nexus-mcp/v1/mcp' : '');
const TOKEN = process.env.MCP_TOKEN || fixture.token;
const PAGE = Number( process.env.MCP_PAGE || fixture.page_id );
const SITE = Number( process.env.MCP_SITE || fixture.site_id || 0 );
if ( ! URL_ || ! TOKEN || ! PAGE ) {
	console.error( 'Set MCP_URL, MCP_TOKEN and MCP_PAGE.' );
	process.exit( 2 );
}

let session = '';
let rpcId = 0;
let passed = 0;
let failed = 0;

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

async function call( name, args = {} ) {
	if ( SITE ) args = { ...args, site_id: SITE };
	const message = await rpc( 'tools/call', { name, arguments: args } );
	if ( message.error ) {
		return { ok: false, text: message.error.message, data: {} };
	}
	const result = message.result || {};
	const text = Array.isArray( result.content ) ? result.content.map( ( c ) => c.text || '' ).join( '' ) : '';
	let data = result.structuredContent;
	if ( ! data ) {
		try {
			data = JSON.parse( text );
		} catch ( e ) {
			data = {};
		}
	}
	return { ok: ! result.isError, text, data };
}

function check( name, ok, detail = '' ) {
	ok ? passed++ : failed++;
	console.log( `${ ok ? '✓' : '✗' } ${ name }${ ok || ! detail ? '' : ' – ' + String( detail ).slice( 0, 400 ) }` );
}

const init = await rpc( 'initialize', {
	protocolVersion: '2025-03-26',
	capabilities: {},
	clientInfo: { name: 'tfv-platform-test', version: '1' },
} );
const instructions = init.result?.instructions || '';
check( 'initialize answers', !! init.result, JSON.stringify( init ) );
check( 'server instructions name the tfv-studio start skill', /tfv-studio[ (]/.test( instructions ), instructions );
check( 'server instructions name a Studio skill', instructions.includes( 'tfv-creative-art-director' ), instructions );

const tools = [];
let cursor;
do {
	const page = await rpc( 'tools/list', cursor ? { cursor } : {} );
	tools.push( ...( page.result?.tools || [] ) );
	cursor = page.result?.nextCursor;
} while ( cursor );
const names = tools.map( ( t ) => t.name );
for ( const tool of [ 'wp_ability_tfv_studio_insert_pattern', 'wp_ability_tfv_studio_name_sections', 'wp_ability_tfv_studio_customize_template', 'wp_ability_tfv_studio_get_status', 'wp_ability_tfv_studio_lint_content', 'wp_ability_tfv_studio_get_guard_report', 'wp_ability_tfv_studio_edit_block_tree', 'wp_ability_tfv_studio_select_skills', 'wp_get_skill' ] ) {
	check( `tool ${ tool } is listed`, names.includes( tool ), `${ names.length } tools` );
}

const skill = await call( 'wp_get_skill', { name: 'tfv-studio' } );
check( 'wp_get_skill returns the router skill', skill.ok && skill.text.includes( 'Order of work' ), skill.text );

const status = await call( 'wp_ability_tfv_studio_get_status' );
check( 'get-status runs over MCP', status.ok && /"studio"/.test( status.text ), status.text );
check( 'status shows profile build', /"profile":\s*"build"/.test( status.text ), status.text );

const lint = await call( 'wp_ability_tfv_studio_lint_content', { content: '<!-- wp:html --><div>raw</div><!-- /wp:html -->' } );
check( 'lint-content finds Custom HTML', lint.ok && lint.text.includes( 'custom_html' ), lint.text );

const dry = await call( 'wp_ability_tfv_studio_edit_block_tree', { post_id: PAGE, op: 'wrap-in-group', path: '0', dry_run: true } );
check( 'edit-block-tree dry run', dry.ok && /"dry_run":\s*true/.test( dry.text ), dry.text );
const revision = Number( ( dry.text.match( /"current_revision_id":\s*(\d+)/ ) || [] )[ 1 ] || 0 );

const wrap = await call( 'wp_ability_tfv_studio_edit_block_tree', { post_id: PAGE, op: 'wrap-in-group', path: '0', if_match: revision } );
check( 'edit-block-tree wraps the heading', wrap.ok && /"revision_id":\s*\d+/.test( wrap.text ), wrap.text );
check( 'the write returns an editability score', /"score":\s*\d+/.test( wrap.text ), wrap.text );

const stale = await call( 'wp_ability_tfv_studio_edit_block_tree', { post_id: PAGE, op: 'remove-block', path: '1', if_match: revision } );
check( 'a stale if_match is refused', ! stale.ok || stale.text.includes( 'stale_revision' ) || stale.text.includes( 'changed since' ), stale.text );

const html = await call( 'wp_ability_tfv_studio_edit_block_tree', { post_id: PAGE, op: 'insert-child', path: '0', block: { name: 'core/html', innerHTML: '<div>raw</div>' } } );
check( 'Custom HTML is refused over MCP', ! html.ok || html.text.includes( 'legacy_block' ) || html.text.includes( 'not allowed' ), html.text );

const batch = await call( 'wp_ability_tfv_studio_edit_block_tree', {
	post_id: PAGE,
	ops: [
		{ op: 'duplicate', path: '1' },
		{ op: 'update-html', path: '2', innerHTML: '<p>Second copy</p>' },
	],
} );
check( 'a batch of two operations is saved as one revision', batch.ok && /"changed":\s*true/.test( batch.text ) && /"results"/.test( batch.text ), batch.text );
const badBatch = await call( 'wp_ability_tfv_studio_edit_block_tree', {
	post_id: PAGE,
	ops: [ { op: 'remove-block', path: '2' }, { op: 'duplicate', path: '9' } ],
} );
check( 'a batch with a bad operation is refused as a whole', ! badBatch.ok || /Operation 1/.test( badBatch.text ), badBatch.text );

const sections = await call( 'wp_ability_tfv_studio_name_sections', { post_id: PAGE } );
check( 'name-sections names the wrapped heading section', sections.ok && /"name":\s*"A"/.test( sections.text ), sections.text );
const noPattern = await call( 'wp_ability_tfv_studio_insert_pattern', { post_id: PAGE, pattern: 'platform/does-not-exist' } );
check( 'insert-pattern refuses an unknown pattern', ! noPattern.ok || /not registered/.test( noPattern.text ), noPattern.text );

const blocks = await call( 'wp_get_page', { page_id: PAGE } );
check( 'Easy MCP AI reads the changed tree', blocks.ok && blocks.text.includes( 'wp:group' ) && blocks.text.includes( 'Second copy' ), blocks.text );

// A general Easy MCP AI tool with markup the customer could not edit: refused (approvals off) or paused for a person (approvals on).
const raw = await call( 'wp_update_page', { page_id: PAGE, content: '<!-- wp:html --><div style="color:red">hand-written section</div><!-- /wp:html -->' } );
check( 'a general write with Custom HTML is refused or paused', /Nothing was changed|approval/i.test( raw.text ), raw.text );
const after = await call( 'wp_get_page', { page_id: PAGE } );
check( 'the paused write changed nothing', after.ok && ! after.text.includes( 'hand-written section' ), after.text );

const fine = await call( 'wp_update_page', { page_id: PAGE, title: 'MCP e2e renamed' } );
check( 'an editable general write still goes through', fine.ok && ! /approval/i.test( fine.text.slice( 0, 200 ) ), fine.text );

const report = await call( 'wp_ability_tfv_studio_get_guard_report' );
check( 'the guard report lists the audited write', report.ok && report.text.includes( 'wp_update_page' ) && new RegExp( `"post_id":\\s*${ PAGE }` ).test( report.text ), report.text );

console.log( `\n${ passed } passed, ${ failed } failed` );
process.exit( failed ? 1 : 0 );
