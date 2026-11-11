/**
 * Deterministic agent-handoff dry-run. No network, WordPress writes,
 * agent invocation, authentication, or production changes.
 *
 * Usage from repo root:
 *   node research/tfv-adapted-skills/integration-tests/verify.mjs
 *
 * Tests one fictional Alpine guesthouse handoff chain against a pinned,
 * read-only 2026-11-11 WordPress registry snapshot. Not a live E2E suite.
 */
import { readFileSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

const here = dirname( fileURLToPath( import.meta.url ) );
const read = ( file ) => JSON.parse( readFileSync( join( here, file ), 'utf8' ) );
const fixture = read( 'ALPINE_GUESTHOUSE_DRY_RUN.json' );
const snapshot = read( 'LIVE_REGISTRY_SNAPSHOT.json' );
const registered = new Set( snapshot.live.registered_blocks );
const expectedRoles = [
  'creative-art-director',
  'block-theme-architect',
  'premium-gutenberg-pattern-designer',
  'native-interactive-block-architect',
  'premium-experience-architect',
  'customer-editability-auditor',
  'full-capability-operator',
];
const sourceFontKeys = new Set( [
  'cormorant-garamond', 'playfair-display', 'bodoni-moda', 'fraunces',
  'inter', 'dm-sans', 'manrope', 'jost', 'outfit', 'space-grotesk',
  'newsreader',
] ); // Verified against includes/class-design-system.php at source HEAD.

function luminance( hex ) {
  return [ 1, 3, 5 ].map( ( index ) => Number.parseInt( hex.slice( index, index + 2 ), 16 ) / 255 )
    .map( ( v ) => v <= 0.04045 ? v / 12.92 : ( ( v + 0.055 ) / 1.055 ) ** 2.4 )
    .reduce( ( sum, v, index ) => sum + v * [ 0.2126, 0.7152, 0.0722 ][ index ], 0 );
}
function contrast( a, b ) {
  const [ lighter, darker ] = [ luminance( a ), luminance( b ) ].sort( ( x, y ) => y - x );
  return ( lighter + 0.05 ) / ( darker + 0.05 );
}
function inspect( scenario ) {
  const roles = scenario.roles;
  const components = roles[ 'premium-experience-architect' ].components;
  const interactions = roles[ 'native-interactive-block-architect' ].interactions;
  const routes = new Set( scenario.routes.map( ( route ) => route.key ) );
  const componentIds = new Set( components.map( ( component ) => component.id ) );
  const design = roles[ 'block-theme-architect' ];
  return {
    seven_roles: expectedRoles.every( ( role ) => roles[ role ]?.status === 'PROPOSAL_ONLY' ),
    unique_route_ids: routes.size === scenario.routes.length,
    unique_component_ids: componentIds.size === components.length,
    interaction_targets_exist: interactions.every( ( i ) => componentIds.has( i.component_id ) ),
    interaction_block_matches_target: interactions.every( ( i ) => components.some( ( c ) => c.id === i.component_id && c.block === i.block ) ),
    registered_blocks: components.every( ( component ) => registered.has( component.block ) ),
    block_attributes: components.every( ( component ) =>
      component.attributes.every( ( name ) =>
        ! snapshot.live.selected_attributes[ component.block ] ||
        snapshot.live.selected_attributes[ component.block ].includes( name ) ) ),
    valid_nested_blocks: interactions.every( ( i ) => ! i.nested_block ||
      snapshot.live.registered_parent[ i.nested_block ]?.includes( i.block ) ),
    valid_routes: scenario.routes.every( ( r ) => ! r.cta_target || routes.has( r.cta_target ) ) &&
      components.every( ( c ) => routes.has( c.route ) ),
    editable_owner_map: components.every( ( c ) =>
      c.editor_owner.length > 10 && c.ui_path.startsWith( 'UNVERIFIED' ) && c.editable_fields.length > 0 ),
    native_no_opaque_markup: roles[ 'premium-gutenberg-pattern-designer' ].opaque_html === false &&
      components.every( ( c ) => c.block !== 'core/html' && c.block !== 'tfv/unknown' ),
    font_keys_source: sourceFontKeys.has( design.tokens.heading_font ) &&
      sourceFontKeys.has( design.tokens.body_font ),
    color_contrast: [ [ 'primary', 'on_primary' ], [ 'surface', 'ink' ],
      [ 'surface', 'muted' ], [ 'surface', 'accent' ] ].every( ( [ a, b ] ) =>
      contrast( design.tokens[ a ], design.tokens[ b ] ) >= 4.5 ),
    user_styles_precedence: design.theme_owner === 'theme.json theme layer' &&
      design.user_global_styles_override === true,
    motion_and_fallback_plan: interactions.every( ( i ) =>
      i.reduced_motion.length > 8 && i.keyboard.length > 7 &&
      i.no_js_fallback.length > 8 && i.autoplay === false && i.runtime_test === 'NOT_RUN' ),
    unfabricated_media: roles[ 'creative-art-director' ].asset_briefs.every( ( a ) =>
      a.attachment_id === null && a.source_status === 'PROPOSED' ),
    no_unearned_quality_claims: roles[ 'customer-editability-auditor' ].static_score === null &&
      roles[ 'customer-editability-auditor' ].editor_roundtrip === 'NOT_RUN' &&
      scenario.claims.live_e2e_verified === false && scenario.claims.production_deployed === false,
    no_unauthorized_writes: roles[ 'full-capability-operator' ].approval === 'NOT_GRANTED' &&
      roles[ 'full-capability-operator' ].executed_actions.length === 0 &&
      roles[ 'full-capability-operator' ].authorized_write_scope.length === 0,
  };
}
const variations = {
  invented_block: ( x ) => { x.roles[ 'premium-experience-architect' ].components[ 0 ].block = 'tfv/booking-engine'; },
  missing_edit_owner: ( x ) => { x.roles[ 'premium-experience-architect' ].components[ 0 ].editor_owner = ''; },
  invalid_route: ( x ) => { x.routes[ 0 ].cta_target = 'missing'; },
  inaccessible_contrast: ( x ) => { x.roles[ 'block-theme-architect' ].tokens.on_primary = '#283D36'; },
  opaque_html: ( x ) => { x.roles[ 'premium-gutenberg-pattern-designer' ].opaque_html = true; },
  fabricated_edit_test: ( x ) => { x.roles[ 'customer-editability-auditor' ].editor_roundtrip = 'PASS'; },
  unauthorized_approval: ( x ) => { x.roles[ 'full-capability-operator' ].approval = 'SCOPED_GRANTED'; },
  invalid_nested_block: ( x ) => { x.roles[ 'native-interactive-block-architect' ].interactions[ 0 ].nested_block = 'tfv/tab'; },
  missing_motion_policy: ( x ) => { x.roles[ 'native-interactive-block-architect' ].interactions[ 0 ].reduced_motion = ''; },
  invented_media_id: ( x ) => { x.roles[ 'creative-art-director' ].asset_briefs[ 0 ].attachment_id = 987; },
  duplicate_route_key: ( x ) => { x.routes.push( structuredClone( x.routes[ 0 ] ) ); },
  duplicate_component_id: ( x ) => { x.roles[ 'premium-experience-architect' ].components.push( structuredClone( x.roles[ 'premium-experience-architect' ].components[ 0 ] ) ); },
  orphan_interaction: ( x ) => { x.roles[ 'native-interactive-block-architect' ].interactions[ 0 ].component_id = 'missing'; },
  wrong_component_interaction: ( x ) => { x.roles[ 'native-interactive-block-architect' ].interactions[ 0 ].component_id = 'contact-form'; },
};

const checks = inspect( fixture );
const passed = Object.values( checks ).filter( Boolean ).length;
const failures = Object.entries( variations ).filter( ( [ name, mutation ] ) => {
  const copy = structuredClone( fixture );
  mutation( copy );
  if ( Object.values( inspect( copy ) ).every( Boolean ) ) {
    console.error( 'NEGATIVE NOT CAUGHT: ' + name );
    return true;
  }
  return false;
} );
const drift = snapshot.live.registered_block_count !== snapshot.github_main.source_block_json_count;
const result = {
  status: passed === Object.keys( checks ).length && failures.length === 0 ? 'PASS' : 'FAIL',
  positive_passed: passed,
  positive_total: Object.keys( checks ).length,
  negative_caught: Object.keys( variations ).length - failures.length,
  negative_total: Object.keys( variations ).length,
  live_registered_blocks: snapshot.live.registered_block_count,
  github_main_source_blocks: snapshot.github_main.source_block_json_count,
  source_runtime_drift: drift ? 'OBSERVED' : 'NOT_OBSERVED',
  test_kind: 'DETERMINISTIC_CONTRACT_DRY_RUN',
  actual_client_role_editor_tests: 'NOT_RUN',
  actual_ai_agents_execution: 'NOT_RUN',
  production_writes: 0,
};
console.log( JSON.stringify( result, null, 2 ) );
if ( result.status !== 'PASS' ) process.exitCode = 1;
