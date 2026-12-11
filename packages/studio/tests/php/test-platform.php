<?php
// phpcs:disable -- Platform: modules, MCP bridge, skills bridge, editability guard, block tree tools.
use TFV\Studio\Abilities;
use TFV\Studio\Guard\Content_Lint;
use TFV\Studio\Guard\Editability_Guard;
use TFV\Studio\MCP\Bridge;
use TFV\Studio\MCP\Skills_Bridge;
use TFV\Studio\Modules;
use TFV\Studio\Platform;

// One scope for the whole file: the runner includes every test file into the same global scope.
( static function () {
$has_mcp    = defined( 'EASY_MCP_AI_VERSION' ) || defined( 'TFV_NATIVE_MCP_VERSION' );
$has_studio = true;

$admin = T::admin();
$saved = array(
	Bridge::ENABLED_OPTION => get_option( Bridge::ENABLED_OPTION ),
	Bridge::MANAGED_OPTION => get_option( Bridge::MANAGED_OPTION ),
	Bridge::PROFILE_OPTION => get_option( Bridge::PROFILE_OPTION ),
	Modules::OPTION        => get_option( Modules::OPTION ),
	Editability_Guard::LOG_OPTION => get_option( Editability_Guard::LOG_OPTION ),
);
$pages = array();

// ---------------------------------------------------------------- modules
echo "modules\n";
Modules::save( array_keys( Modules::all() ) );
T::ok( Modules::active( 'block-tree' ) && Modules::active( 'editability-guard' ), 'modules without dependencies run' );
T::same( $has_mcp, Modules::active( 'mcp-bridge' ), 'mcp-bridge follows Easy MCP AI' );
Modules::save( array( 'editability-guard' ) );
T::ok( ! Modules::active( 'block-tree' ), 'a module can be switched off' );
T::ok( ! isset( Abilities::definitions()['edit-block-tree'] ), 'a switched-off module registers no ability' );
T::ok( isset( Abilities::definitions()['lint-content'] ), 'other modules keep their abilities' );
// Back to the defaults (Guarded Files stays off).
delete_option( Modules::OPTION );

// ---------------------------------------------------------------- abilities
echo "abilities\n";
if ( function_exists( 'wp_get_ability' ) ) {
	foreach ( array( 'get-status', 'lint-content', 'get-guard-report', 'edit-block-tree', 'customize-template', 'insert-pattern', 'name-sections', 'set-customer-mode', 'save-pattern' ) as $name ) {
		T::ok( null !== wp_get_ability( 'tfv-studio/' . $name ), "tfv-studio/$name is registered" );
	}
	$status = wp_get_ability( 'tfv-studio/get-status' )->execute();
	T::ok( is_array( $status ) && TFV_STUDIO_VERSION === $status['studio'], 'get-status runs through the Abilities API' );
	T::user( 'subscriber' );
	T::ok( is_wp_error( wp_get_ability( 'tfv-studio/get-status' )->execute() ), 'a subscriber cannot read the status' );
	T::admin();
} else {
	echo "  (Abilities API missing: skipped)\n";
}

// ---------------------------------------------------------------- lint
echo "content lint\n";
$codes = static function ( $content ) {
	return wp_list_pluck( Content_Lint::scan( $content ), 'code' );
};
T::same( array(), $codes( '<!-- wp:paragraph --><p>Hello</p><!-- /wp:paragraph -->' ), 'clean block markup has no findings' );
T::same( array(), $codes( '<!-- wp:tfv/hero {"heading":"Sea & sun"} /-->' ), 'a TFV block has no findings' );
T::ok( in_array( 'custom_html', $codes( '<!-- wp:html --><div>x</div><!-- /wp:html -->' ), true ), 'Custom HTML is found' );
T::ok( in_array( 'classic_content', $codes( '<div class="hero"><h1>Title</h1></div>' ), true ), 'HTML without blocks is found' );
T::ok( in_array( 'classic_content', $codes( "<!-- wp:paragraph --><p>a</p><!-- /wp:paragraph -->\n<p>loose text</p>" ), true ), 'loose text between blocks is found' );
T::ok( in_array( 'style_tag', $codes( '<!-- wp:paragraph --><p>a</p><!-- /wp:paragraph --><style>p{color:red}</style>' ), true ), '<style> is found' );
T::ok( in_array( 'important', $codes( '<!-- wp:group {"style":{"css":"color:red !important"}} --><div class="wp-block-group"></div><!-- /wp:group -->' ), true ), '!important is found' );
T::ok( in_array( 'block_custom_css', $codes( '<!-- wp:group {"style":{"css":"margin:0"}} --><div class="wp-block-group"></div><!-- /wp:group -->' ), true ), 'per-block CSS is found' );
$low = Content_Lint::scan( '<!-- wp:group {"style":{"color":{"background":"#ff0000"}}} --><div class="wp-block-group has-background" style="background-color:#ff0000"></div><!-- /wp:group -->' );
T::same( array( 'hardcoded_color' ), wp_list_pluck( $low, 'code' ), 'a hard-coded color is reported' );
T::ok( ! Content_Lint::blocking( $low ), 'a hard-coded color alone does not block' );
T::same( array(), $codes( 'Plain sentence with 3 < 4.' ), 'plain text is not flagged' );

// One rule set: what the lint finds before a write, the audit finds after it.
$pages[] = $ruled = T::page( '<!-- wp:group {"style":{"css":"margin:0","color":{"background":"#ff0000"}}} --><div class="wp-block-group has-background" style="background-color:#ff0000"></div><!-- /wp:group --><style>p{margin:0}</style>' );
$audit_issues = implode( ' | ', wp_list_pluck( \TFV\Studio\Editability::audit( array( 'post_id' => $ruled ) )['findings'], 'issue' ) );
T::ok( false !== strpos( $audit_issues, '<style> in content' ), 'the audit reports <style> in content' );
T::ok( false !== strpos( $audit_issues, 'per-block custom CSS' ), 'the audit reports per-block CSS' );
T::ok( false !== strpos( $audit_issues, 'hard-coded color' ), 'the audit reports a hard-coded color' );
$lint_codes = $codes( get_post( $ruled )->post_content );
sort( $lint_codes );
T::same( array( 'block_custom_css', 'classic_content', 'hardcoded_color', 'style_tag' ), $lint_codes, 'the lint reports the same findings (the loose <style> is also text outside blocks)' );
$url_only = Content_Lint::scan( '<!-- wp:image --><figure class="wp-block-image"><img src="https://example.com/a.jpg" alt="A"/></figure><!-- /wp:image -->' );
T::same( array( 'url_only_image' ), wp_list_pluck( $url_only, 'code' ), 'the lint also knows the audit\'s image rule' );
T::ok( ! Content_Lint::blocking( $url_only ), 'an image by URL is reported, it does not stop a write' );

// ---------------------------------------------------------------- guard
echo "editability guard\n";
T::same( true, Editability_Guard::requires_approval( false, 'wp_update_custom_css', array( 'css' => 'a{}' ) ), 'hand-written site CSS needs approval' );
T::same( true, Editability_Guard::requires_approval( false, 'wp_update_post', array( 'id' => 1, 'content' => '<!-- wp:html --><div style="x">raw</div><!-- /wp:html -->' ) ), 'Custom HTML in a general write needs approval' );
T::same( true, Editability_Guard::requires_approval( false, 'wp_update_post_blocks', array( 'blocks' => array( array( 'innerHTML' => '<p>fine and long enough text</p><style>p{margin:0}</style>' ) ) ) ), 'nested arguments are checked' );
T::same( false, Editability_Guard::requires_approval( false, 'wp_update_post', array( 'id' => 1, 'content' => '<!-- wp:paragraph --><p>Editable text here.</p><!-- /wp:paragraph -->' ) ), 'editable markup passes' );
T::same( false, Editability_Guard::requires_approval( false, 'wp_update_post', array( 'id' => 1, 'title' => 'New <b>title</b>' ) ), 'short values pass' );
T::same( true, Editability_Guard::requires_approval( true, 'wp_get_post', array() ), 'an existing approval requirement is kept' );
T::same( false, Editability_Guard::requires_approval( false, 'wp_update_block', array( 'post_id' => 1, 'innerHTML' => '<p>One block fragment, long enough to be checked.</p>' ) ), 'the markup of one block is not classic content' );
T::same( true, Editability_Guard::requires_approval( false, 'wp_update_page', array( 'page_id' => 1, 'content' => '<div class="hero"><h1>Whole page as raw HTML</h1></div>' ) ), 'a whole document without blocks needs approval' );
T::same( false, Editability_Guard::flagged( 'wp_ability_tfv_studio_lint_content', array( 'content' => '<!-- wp:html --><div>checked, not written</div><!-- /wp:html -->' ) ), 'TFV abilities validate themselves' );
$thrown = static function ( $tool, $arguments, $context ) {
	try {
		Editability_Guard::before_tool_call( $tool, $arguments, $context );
	} catch ( \RuntimeException $e ) {
		return $e->getMessage();
	}
	return null;
};
$raw = array( 'page_id' => 1, 'content' => '<!-- wp:html --><div>raw section markup</div><!-- /wp:html -->' );
T::ok( false !== strpos( (string) $thrown( 'wp_update_page', $raw, array( 'read_only' => false, 'approval_id' => null ) ), 'Nothing was changed' ), 'an unapproved flagged call is refused before it runs' );
T::same( null, $thrown( 'wp_update_page', $raw, array( 'read_only' => false, 'approval_id' => 'apr_1' ) ), 'a call a person approved runs' );
T::same( null, $thrown( 'wp_update_page', array( 'page_id' => 1, 'title' => 'Fine' ), array( 'read_only' => false, 'approval_id' => null ) ), 'an editable call runs' );
T::same( null, $thrown( 'wp_get_page', $raw, array( 'read_only' => true ) ), 'read-only calls are never refused' );
T::same( true, (bool) has_filter( 'easy_mcp_ai_requires_approval', array( Editability_Guard::class, 'requires_approval' ) ), 'the guard is hooked into Easy MCP AI approvals' );
T::same( true, apply_filters( 'easy_mcp_ai_requires_approval', false, 'wp_update_custom_css', array(), 'annotation' ), 'the filter raises the requirement' );

delete_option( Editability_Guard::LOG_OPTION );
$pages[] = $guard_page = T::page( '<!-- wp:html --><div>raw</div><!-- /wp:html -->' );
do_action( 'easy_mcp_ai_after_tool_call', 'wp_update_page', array( 'page_id' => $guard_page ), array( 'status' => 'success', 'read_only' => false, 'user_id' => $admin, 'result' => array() ) );
do_action( 'easy_mcp_ai_after_tool_call', 'wp_get_page', array( 'page_id' => $guard_page ), array( 'status' => 'success', 'read_only' => true ) );
do_action( 'easy_mcp_ai_after_tool_call', 'wp_update_page', array( 'page_id' => $guard_page ), array( 'status' => 'error', 'read_only' => false ) );
do_action( 'easy_mcp_ai_after_tool_call', 'wp_update_post', array( 'post_id' => $guard_page ), array( 'status' => 'success', 'read_only' => false ) );
do_action( 'easy_mcp_ai_after_tool_call', 'wp_create_category', array(), array( 'status' => 'success', 'read_only' => false, 'result' => array( 'id' => $guard_page ) ) );
$report = Editability_Guard::report();
if ( $has_studio ) {
	T::same( 1, count( $report['entries'] ), 'only the successful write is audited' );
	T::ok( isset( $report['entries'][0]['score'] ) && $report['entries'][0]['score'] < 100, 'a page with Custom HTML scores below 100' );
	T::same( array( $guard_page ), $report['posts_below_100'], 'the report names the page below 100' );
} else {
	T::same( 0, count( $report['entries'] ), 'without Studio nothing is audited' );
}

// ---------------------------------------------------------------- block tree
echo "block tree\n";
$run = static function ( $input ) {
	return Abilities::run( 'edit-block-tree', $input );
};
$content = '<!-- wp:group {"layout":{"type":"constrained"}} -->' . "\n" . '<div class="wp-block-group"><!-- wp:heading -->' . "\n" . '<h2 class="wp-block-heading">One</h2>' . "\n" . '<!-- /wp:heading -->' . "\n\n" . '<!-- wp:paragraph -->' . "\n" . '<p>Two</p>' . "\n" . '<!-- /wp:paragraph --></div>' . "\n" . '<!-- /wp:group -->' . "\n\n" . '<!-- wp:paragraph -->' . "\n" . '<p>Three</p>' . "\n" . '<!-- /wp:paragraph -->';
$pages[] = $page = T::page( $content );
$names = static function ( $post_id ) {
	$walk = static function ( $blocks ) use ( &$walk ) {
		$out = array();
		foreach ( $blocks as $block ) {
			if ( null === $block['blockName'] ) {
				continue;
			}
			$out[] = $block['innerBlocks'] ? array( $block['blockName'] => $walk( $block['innerBlocks'] ) ) : $block['blockName'];
		}
		return $out;
	};
	return $walk( parse_blocks( get_post( $post_id )->post_content ) );
};
$roundtrip = static function ( $post_id ) {
	$content = get_post( $post_id )->post_content;
	return serialize_blocks( parse_blocks( $content ) ) === $content;
};

T::same( array( 2, 1 ), Platform::parse_path( '2.1' ), 'a dotted path is parsed' );
T::same( array( 0 ), Platform::parse_path( 0 ), 'an integer path is parsed' );
T::same( null, Platform::parse_path( '2.x' ), 'a bad path is refused' );
T::code( 'invalid_path', $run( array( 'post_id' => $page, 'op' => 'duplicate', 'path' => 'a' ) ), 'bad path error' );
T::code( 'tfv_invalid_input', $run( array( 'post_id' => $page, 'op' => 'explode', 'path' => '0' ) ), 'unknown op error' );
T::code( 'invalid_path', $run( array( 'post_id' => $page, 'op' => 'duplicate', 'path' => '7' ) ), 'out-of-range path error' );

$dry = $run( array( 'post_id' => $page, 'op' => 'duplicate', 'path' => '0.0', 'dry_run' => true ) );
T::ok( is_array( $dry ) && ! empty( $dry['dry_run'] ), 'dry run succeeds' );
T::same( $content, get_post( $page )->post_content, 'dry run writes nothing' );

$dup = $run( array( 'post_id' => $page, 'op' => 'duplicate', 'path' => '0.0' ) );
T::ok( is_array( $dup ) && $dup['revision_id'] > 0, 'duplicate saves a revision' );
T::same( array( array( 'core/group' => array( 'core/heading', 'core/heading', 'core/paragraph' ) ), 'core/paragraph' ), $names( $page ), 'duplicate adds a sibling inside the group' );
T::ok( $roundtrip( $page ), 'markup after duplicate round-trips' );
T::ok( false !== strpos( get_post( $page )->post_content, '</h2>' . "\n" . '<!-- /wp:heading --></div>' ) || substr_count( get_post( $page )->post_content, '<h2 class="wp-block-heading">One</h2>' ) === 2, 'the copy is inside the group wrapper' );

T::code( 'stale_revision', $run( array( 'post_id' => $page, 'op' => 'remove-block', 'path' => '1', 'if_match' => 1 ) ), 'a wrong if_match is refused' );
$move = $run( array( 'post_id' => $page, 'op' => 'move', 'path' => '1', 'destination' => '0.0', 'if_match' => $dup['revision_id'] ) );
T::ok( is_array( $move ), 'move with the right if_match succeeds' );
T::same( array( array( 'core/group' => array( 'core/paragraph', 'core/heading', 'core/heading', 'core/paragraph' ) ) ), $names( $page ), 'move puts the block into the group' );
T::ok( $roundtrip( $page ), 'markup after move round-trips' );

$rm = $run( array( 'post_id' => $page, 'op' => 'remove-block', 'path' => array( 0, 2 ) ) );
T::ok( is_array( $rm ), 'remove-block succeeds' );
T::same( array( array( 'core/group' => array( 'core/paragraph', 'core/heading', 'core/paragraph' ) ) ), $names( $page ), 'remove-block removes one child' );

$wrap = $run( array( 'post_id' => $page, 'op' => 'wrap-in-group', 'path' => '0.1' ) );
T::ok( is_array( $wrap ), 'wrap-in-group succeeds' );
T::same( array( array( 'core/group' => array( 'core/paragraph', array( 'core/group' => array( 'core/heading' ) ), 'core/paragraph' ) ) ), $names( $page ), 'wrap-in-group nests the block' );
$unwrap = $run( array( 'post_id' => $page, 'op' => 'unwrap-group', 'path' => '0.1' ) );
T::ok( is_array( $unwrap ), 'unwrap-group succeeds' );
T::same( array( array( 'core/group' => array( 'core/paragraph', 'core/heading', 'core/paragraph' ) ) ), $names( $page ), 'unwrap-group restores the tree' );
T::ok( $roundtrip( $page ), 'markup after wrap and unwrap round-trips' );

$ins = $run( array( 'post_id' => $page, 'op' => 'insert-child', 'path' => '0', 'position' => 'start', 'block' => array( 'name' => 'core/paragraph', 'innerHTML' => '<p>New first</p>' ) ) );
T::ok( is_array( $ins ), 'insert-child succeeds' );
$tree = parse_blocks( get_post( $page )->post_content );
T::same( '<p>New first</p>', trim( $tree[0]['innerBlocks'][0]['innerHTML'] ), 'insert-child puts the block first' );
T::code( 'inner_html_required', $run( array( 'post_id' => $page, 'op' => 'insert-child', 'path' => '0', 'block' => array( 'name' => 'core/paragraph', 'attributes' => array( 'content' => 'No markup' ) ) ) ), 'a static block without markup is refused' );
T::code( 'legacy_block', $run( array( 'post_id' => $page, 'op' => 'insert-child', 'path' => '0', 'block' => array( 'name' => 'core/html', 'innerHTML' => '<div>raw</div>' ) ) ), 'Custom HTML is refused' );
T::code( 'legacy_block', $run( array( 'post_id' => $page, 'op' => 'replace-block', 'path' => '0.0', 'block' => array( 'name' => 'core/group', 'innerBlocks' => array( array( 'name' => 'core/html', 'innerHTML' => '<b>x</b>' ) ) ) ) ), 'nested Custom HTML is refused' );
T::code( 'invalid_block', $run( array( 'post_id' => $page, 'op' => 'replace-block', 'path' => '0.0', 'block' => array( 'name' => 'nope/missing' ) ) ), 'an unregistered block is refused' );
$before = get_post( $page )->post_content;
T::code( 'tfv_studio_not_editable', $run( array( 'post_id' => $page, 'op' => 'update-attrs', 'path' => '0', 'attributes' => array( 'style' => array( 'css' => 'color:red !important' ) ) ) ), 'attributes that hide the look from the editor are refused' );
T::same( $before, get_post( $page )->post_content, 'a refused change writes nothing' );
$dry_bad = $run( array( 'post_id' => $page, 'op' => 'update-attrs', 'path' => '0', 'dry_run' => true, 'attributes' => array( 'style' => array( 'css' => 'margin:0' ) ) ) );
T::ok( is_array( $dry_bad ) && false === $dry_bad['editability']['ok'], 'a dry run reports the finding instead of failing' );

$attrs = $run( array( 'post_id' => $page, 'op' => 'update-attrs', 'path' => '0', 'attributes' => array( 'metadata' => array( 'name' => 'Intro' ) ) ) );
T::ok( is_array( $attrs ) && array() === $attrs['warnings'], 'editor-only attributes update without a warning' );
$tree = parse_blocks( get_post( $page )->post_content );
T::same( 'Intro', $tree[0]['attrs']['metadata']['name'], 'the attribute is stored' );
T::same( 'constrained', $tree[0]['attrs']['layout']['type'], 'other attributes are kept' );
$html = $run( array( 'post_id' => $page, 'op' => 'update-html', 'path' => '0.0', 'innerHTML' => '<p>Changed <script>alert(1)</script>text</p>' ) );
T::code( 'tfv_studio_not_editable', $html, 'markup with <script> is refused' );
$html = $run( array( 'post_id' => $page, 'op' => 'update-html', 'path' => '0.0', 'innerHTML' => '<p>Changed text</p>' ) );
T::ok( is_array( $html ), 'update-html succeeds' );
T::ok( false !== strpos( get_post( $page )->post_content, '<p>Changed text</p>' ), 'the new markup is stored' );
if ( $has_studio ) {
	T::ok( isset( $html['editability']['score'] ), 'a real write returns the editability score' );
}
if ( $has_studio && null !== \WP_Block_Type_Registry::get_instance()->get_registered( 'tfv/hero' ) ) {
	$hero = $run( array( 'post_id' => $page, 'op' => 'insert-child', 'path' => '0', 'position' => 'end', 'block' => array( 'name' => 'tfv/hero', 'attributes' => array( 'heading' => 'From the platform' ) ) ) );
	T::ok( is_array( $hero ), 'a TFV block is inserted with attributes only' );
	T::ok( (bool) preg_match( '~<!-- wp:tfv/hero \{"heading":"From the platform","metadata":\{"tfvRef":"r[0-9a-f]{8}"\}\} /-->~', get_post( $page )->post_content ), 'the TFV block is stored self-closing, with its ref' );
	T::ok( $roundtrip( $page ), 'markup with the TFV block round-trips' );
}
$bound = T::page( '<!-- wp:paragraph {"metadata":{"bindings":{"content":{"source":"core/post-meta","args":{"key":"x"}}}}} --><p>v</p><!-- /wp:paragraph -->' );
$pages[] = $bound;
T::code( 'bound_attribute', $run( array( 'post_id' => $bound, 'op' => 'update-attrs', 'path' => '0', 'attributes' => array( 'content' => 'overwrite' ) ) ), 'a bound attribute is protected' );

// Patterns.
register_block_pattern( 'platform-test/good', array( 'title' => 'Platform good', 'content' => "<!-- wp:group -->\n<div class=\"wp-block-group\"><!-- wp:heading -->\n<h2 class=\"wp-block-heading\">Pattern title</h2>\n<!-- /wp:heading --></div>\n<!-- /wp:group -->\n\n<!-- wp:paragraph -->\n<p>Pattern text</p>\n<!-- /wp:paragraph -->" ) );
register_block_pattern( 'platform-test/raw', array( 'title' => 'Platform raw', 'content' => "<!-- wp:group -->\n<div class=\"wp-block-group\"><!-- wp:html -->\n<div>raw</div>\n<!-- /wp:html --></div>\n<!-- /wp:group -->" ) );
$pat = static function ( $input ) {
	return Abilities::run( 'insert-pattern', $input );
};
$pages[] = $pat_page = T::page( $content );
$dry_pat = $pat( array( 'post_id' => $pat_page, 'pattern' => 'platform-test/good', 'dry_run' => true ) );
T::ok( is_array( $dry_pat ) && $dry_pat['dry_run'] && $content === get_post( $pat_page )->post_content, 'insert-pattern dry run writes nothing' );
$ins_pat = $pat( array( 'post_id' => $pat_page, 'pattern' => 'platform-test/good', 'position' => 1 ) );
T::ok( is_array( $ins_pat ) && 2 === $ins_pat['inserted']['blocks'] && '1' === $ins_pat['inserted']['path'], 'a registered pattern is inserted at the position' );
T::same( array( array( 'core/group' => array( 'core/heading', 'core/paragraph' ) ), array( 'core/group' => array( 'core/heading' ) ), 'core/paragraph', 'core/paragraph' ), $names( $pat_page ), 'the pattern blocks sit between the existing blocks' );
T::ok( $roundtrip( $pat_page ), 'markup after insert-pattern round-trips' );
T::code( 'legacy_block', $pat( array( 'post_id' => $pat_page, 'pattern' => 'platform-test/raw' ) ), 'a pattern with Custom HTML is refused' );
T::code( 'pattern_not_found', $pat( array( 'post_id' => $pat_page, 'pattern' => 'platform-test/none' ) ), 'an unknown pattern is refused' );
T::code( 'invalid_position', $pat( array( 'post_id' => $pat_page, 'pattern' => 'platform-test/good', 'position' => 'middle' ) ), 'a bad position is refused' );
T::code( 'stale_revision', $pat( array( 'post_id' => $pat_page, 'pattern' => 'platform-test/good', 'if_match' => 1 ) ), 'insert-pattern honours if_match' );
$synced_id = wp_insert_post( array( 'post_type' => 'wp_block', 'post_status' => 'publish', 'post_title' => 'Platform synced', 'post_content' => "<!-- wp:paragraph -->\n<p>Synced text</p>\n<!-- /wp:paragraph -->" ) );
$pages[]   = $synced_id;
$ref       = $pat( array( 'post_id' => $pat_page, 'pattern' => (string) $synced_id, 'position' => 'start' ) );
T::ok( is_array( $ref ) && $ref['inserted']['synced'], 'a synced pattern is inserted as a reference' );
T::ok( 0 === strpos( get_post( $pat_page )->post_content, '<!-- wp:block {"ref":' . $synced_id . '} /-->' ), 'the reference block is first' );
$copy = $pat( array( 'post_id' => $pat_page, 'pattern' => (string) $synced_id, 'synced' => false ) );
T::ok( is_array( $copy ) && ! $copy['inserted']['synced'] && false !== strpos( get_post( $pat_page )->post_content, '<p>Synced text</p>' ), 'synced:false inserts an editable copy' );
T::code( 'pattern_not_found', $pat( array( 'post_id' => $pat_page, 'pattern' => (string) $pat_page ) ), 'a page ID is not a synced pattern' );
unregister_block_pattern( 'platform-test/good' );
unregister_block_pattern( 'platform-test/raw' );

// Section names for the List View.
$sections = "<!-- wp:group {\"metadata\":{\"name\":\"Kept name\"}} -->\n<div class=\"wp-block-group\"><!-- wp:heading -->\n<h2 class=\"wp-block-heading\">First</h2>\n<!-- /wp:heading --></div>\n<!-- /wp:group -->\n\n<!-- wp:group -->\n<div class=\"wp-block-group\"><!-- wp:columns -->\n<div class=\"wp-block-columns\"><!-- wp:column -->\n<div class=\"wp-block-column\"><!-- wp:heading {\"level\":3} -->\n<h3 class=\"wp-block-heading\">Our <em>rooms</em> &amp; suites</h3>\n<!-- /wp:heading --></div>\n<!-- /wp:column --></div>\n<!-- /wp:columns --></div>\n<!-- /wp:group -->\n\n<!-- wp:group -->\n<div class=\"wp-block-group\"><!-- wp:heading -->\n<h2 class=\"wp-block-heading\">Our rooms &amp; suites</h2>\n<!-- /wp:heading --></div>\n<!-- /wp:group -->\n\n<!-- wp:group -->\n<div class=\"wp-block-group\"><!-- wp:paragraph -->\n<p>No heading here</p>\n<!-- /wp:paragraph --></div>\n<!-- /wp:group -->\n\n<!-- wp:paragraph -->\n<p>Lone paragraph</p>\n<!-- /wp:paragraph -->";
$pages[]  = $sec_page = T::page( $sections );
$dry_sec  = Abilities::run( 'name-sections', array( 'post_id' => $sec_page, 'dry_run' => true ) );
T::ok( is_array( $dry_sec ) && 2 === count( $dry_sec['named'] ) && $sections === get_post( $sec_page )->post_content, 'name-sections dry run reports and writes nothing' );
$sec = Abilities::run( 'name-sections', array( 'post_id' => $sec_page ) );
T::same( array( 'Our rooms + suites', 'Our rooms + suites 2' ), wp_list_pluck( $sec['named'], 'name' ), 'names come from the first heading inside, as plain text, and are unique' );
T::same( array( 'Kept name' ), wp_list_pluck( $sec['already_named'], 'name' ), 'an existing name is kept' );
T::same( array( '3' ), wp_list_pluck( $sec['skipped'], 'path' ), 'a section without a heading is reported, a lone paragraph is not' );
$sec_tree = parse_blocks( get_post( $sec_page )->post_content );
T::same( 'Our rooms + suites', $sec_tree[2]['attrs']['metadata']['name'], 'the name is stored on the block' );
T::same( wp_strip_all_tags( do_blocks( $sections ) ), wp_strip_all_tags( do_blocks( get_post( $sec_page )->post_content ) ), 'what a visitor sees is unchanged' );
T::ok( $roundtrip( $sec_page ), 'markup after name-sections round-trips' );
$again_sec = Abilities::run( 'name-sections', array( 'post_id' => $sec_page ) );
T::ok( is_array( $again_sec ) && false === $again_sec['changed'] && array() === $again_sec['named'], 'a second run changes nothing' );
// The heading changes: the tool's own name follows it. Sections are counted like the tools count them (no blank-line blocks).
$sections_of = static function ( $post_id ) {
	return array_values( array_filter( parse_blocks( get_post( $post_id )->post_content ), static function ( $b ) { return null !== $b['blockName']; } ) );
};
$tree_now = $sections_of( $sec_page );
T::same( 'Our rooms + suites 2', $tree_now[2]['attrs']['metadata']['tfvAutoName'], 'the tool remembers the name it gave' );
Abilities::run( 'edit-block-tree', array( 'post_id' => $sec_page, 'op' => 'update-html', 'path' => '2.0', 'innerHTML' => '<h2 class="wp-block-heading">Breakfast on the terrace</h2>' ) );
$follow = Abilities::run( 'name-sections', array( 'post_id' => $sec_page ) );
T::same( array( 'Breakfast on the terrace' ), wp_list_pluck( $follow['named'], 'name' ), 'a name the tool gave follows a changed heading' );
// The customer renames that section in the List View (metadata.name only): the name is theirs now.
$tree_now = $sections_of( $sec_page );
$tree_now[2]['attrs']['metadata']['name'] = 'Frühstück';
wp_update_post( wp_slash( array( 'ID' => $sec_page, 'post_content' => implode( "\n\n", array_map( 'serialize_block', $tree_now ) ) ) ) );
Abilities::run( 'edit-block-tree', array( 'post_id' => $sec_page, 'op' => 'update-html', 'path' => '2.0', 'innerHTML' => '<h2 class="wp-block-heading">Dinner by the sea</h2>' ) );
$kept_customer = Abilities::run( 'name-sections', array( 'post_id' => $sec_page ) );
T::same( array(), wp_list_pluck( $kept_customer['named'], 'name' ), 'a name the customer chose is not replaced' );
T::ok( in_array( 'Frühstück', wp_list_pluck( $kept_customer['already_named'], 'name' ), true ), 'the customer name is reported as kept' );
T::same( 'Frühstück', $sections_of( $sec_page )[2]['attrs']['metadata']['name'], 'the customer name is still stored' );
$over = Abilities::run( 'name-sections', array( 'post_id' => $sec_page, 'overwrite' => true ) );
T::same( 'First', $over['named'][0]['name'], 'overwrite replaces an existing name' );
if ( $has_studio && null !== \WP_Block_Type_Registry::get_instance()->get_registered( 'tfv/hero' ) ) {
	$pages[] = $hero_page = T::page( '<!-- wp:tfv/hero {"heading":"Welcome to the coast"} /-->' );
	$hero_named = Abilities::run( 'name-sections', array( 'post_id' => $hero_page ) );
	T::same( array( 'Welcome to the coast' ), wp_list_pluck( $hero_named['named'], 'name' ), 'a TFV block is named from its heading attribute' );
	T::ok( false !== strpos( do_blocks( get_post( $hero_page )->post_content ), 'Welcome to the coast' ), 'the named TFV block still renders' );
}
// Customer mode: layout locked to content editing, content stays editable, only our locks are removed.
$locked_src = "<!-- wp:group {\"metadata\":{\"name\":\"Intro\"}} -->\n<div class=\"wp-block-group\"><!-- wp:heading -->\n<h2 class=\"wp-block-heading\">Welcome</h2>\n<!-- /wp:heading --></div>\n<!-- /wp:group -->\n\n<!-- wp:group {\"templateLock\":\"all\"} -->\n<div class=\"wp-block-group\"><!-- wp:paragraph -->\n<p>Locked by the theme</p>\n<!-- /wp:paragraph --></div>\n<!-- /wp:group -->\n\n<!-- wp:paragraph -->\n<p>Lone paragraph</p>\n<!-- /wp:paragraph -->";
$pages[]  = $cm_page = T::page( $locked_src );
$cm_dry   = Abilities::run( 'set-customer-mode', array( 'post_id' => $cm_page, 'mode' => 'content', 'dry_run' => true ) );
T::ok( is_array( $cm_dry ) && 1 === count( $cm_dry['sections'] ) && $locked_src === get_post( $cm_page )->post_content, 'customer mode dry run reports and writes nothing' );
$cm = Abilities::run( 'set-customer-mode', array( 'post_id' => $cm_page, 'mode' => 'content' ) );
T::same( array( 'Intro' ), wp_list_pluck( $cm['sections'], 'name' ), 'the section with inner blocks is locked' );
T::same( array( '1' ), wp_list_pluck( $cm['skipped'], 'path' ), 'a lock somebody else set is left alone' );
$cm_tree = $sections_of( $cm_page );
T::same( 'contentOnly', $cm_tree[0]['attrs']['templateLock'], 'the lock is WordPress\'s content-only lock' );
T::same( 'Intro', $cm_tree[0]['attrs']['metadata']['name'], 'the section name is kept' );
T::same( 'all', $cm_tree[1]['attrs']['templateLock'], 'the foreign lock is unchanged' );
T::ok( ! isset( $cm_tree[2]['attrs']['templateLock'] ), 'a block without inner blocks gets no lock' );
T::same( wp_strip_all_tags( do_blocks( $locked_src ) ), wp_strip_all_tags( do_blocks( get_post( $cm_page )->post_content ) ), 'what a visitor sees is unchanged' );
T::ok( $roundtrip( $cm_page ), 'markup in customer mode round-trips' );
$cm_again = Abilities::run( 'set-customer-mode', array( 'post_id' => $cm_page, 'mode' => 'content' ) );
T::ok( is_array( $cm_again ) && false === $cm_again['changed'], 'locking twice changes nothing' );
$cm_audit = \TFV\Studio\Editability::audit( array( 'post_id' => $cm_page ) );
T::same( array( 'locked_layout' ), wp_list_pluck( $cm_audit['findings'], 'code' ), 'customer mode costs nothing; only the theme\'s own "all" lock is reported' );
$cm_open = Abilities::run( 'set-customer-mode', array( 'post_id' => $cm_page, 'mode' => 'open' ) );
T::same( 1, count( $cm_open['sections'] ), 'open removes the lock this tool set' );
$cm_tree = $sections_of( $cm_page );
T::ok( ! isset( $cm_tree[0]['attrs']['templateLock'] ) && ! isset( $cm_tree[0]['attrs']['metadata']['tfvCustomerMode'] ), 'the lock and its marker are gone' );
T::same( 'Intro', $cm_tree[0]['attrs']['metadata']['name'], 'the section name survives opening' );
T::same( 'all', $cm_tree[1]['attrs']['templateLock'], 'open never removes a foreign lock' );
T::code( 'tfv_invalid_input', Abilities::run( 'set-customer-mode', array( 'post_id' => $cm_page, 'mode' => 'frozen' ) ), 'an unknown mode is refused by the schema' );
T::code( 'invalid_mode', \TFV\Studio\Tree\Page_Tools::set_customer_mode( array( 'post_id' => $cm_page, 'mode' => 'frozen' ) ), 'and by the tool itself' );

// Design scope switch.
$scope_before = \TFV\Studio\Design_System::state()['apply_to_theme'];
$scope_off    = Abilities::run( 'set-design-scope', array( 'apply_to_theme' => false ) );
T::same( false, $scope_off['apply_to_theme'], 'set-design-scope turns theme styling off' );
T::same( false, \TFV\Studio\Design_System::state()['apply_to_theme'], 'the design state follows' );
Abilities::run( 'rollback-design', array() );
T::same( $scope_before, \TFV\Studio\Design_System::state()['apply_to_theme'], 'rollback-design restores the scope' );
T::user( 'editor' );
T::ok( ! Abilities::can( 'set-design-scope', array( 'apply_to_theme' => true ) ), 'an editor cannot change the design scope' );
T::admin();

T::user( 'subscriber' );
T::ok( ! Abilities::can( 'insert-pattern', array( 'post_id' => $pat_page ) ) && ! Abilities::can( 'name-sections', array( 'post_id' => $sec_page ) ) && ! Abilities::can( 'set-customer-mode', array( 'post_id' => $sec_page, 'mode' => 'content' ) ), 'a subscriber can use none of the page tools' );
T::admin();

// Templates that still live in theme files.
if ( wp_is_block_theme() && get_block_template( get_stylesheet() . '//header', 'wp_template_part' ) ) {
	$tid      = get_stylesheet() . '//header';
	$existing = get_block_template( $tid, 'wp_template_part' );
	if ( ! $existing->wp_id ) {
		$file_content = $existing->content;
		$made         = Abilities::run( 'customize-template', array( 'template' => 'header' ) );
		T::ok( is_array( $made ) && $made['created'] && $made['post_id'] > 0, 'customize-template saves the editable copy of the header' );
		$now = get_block_template( $tid, 'wp_template_part' );
		T::same( 'custom', $now->source, 'WordPress now serves the saved copy' );
		T::same( $file_content, $now->content, 'the copy has the content of the theme file' );
		T::same( 'header', $now->area, 'the template part keeps its area' );
		$again = Abilities::run( 'customize-template', array( 'template' => $tid ) );
		T::ok( is_array( $again ) && ! $again['created'] && $again['post_id'] === $made['post_id'], 'a second call returns the same copy' );
		$top         = static function ( $markup ) {
			return count( ( new \TFV\Studio\Tree\Block_Store( new \TFV\Studio\Tree\Block_Policy(), new \TFV\Studio\Tree\Block_Safety() ) )->parse_blocks( $markup ) );
		};
		$tree_before = $top( $now->content );
		$named       = $run( array( 'post_id' => $made['post_id'], 'op' => 'update-attrs', 'path' => '0', 'attributes' => array( 'metadata' => array( 'name' => 'Site header' ) ) ) );
		T::ok( is_array( $named ) && $named['changed'], 'edit-block-tree works on the template part' );
		T::ok( false !== strpos( get_block_template( $tid, 'wp_template_part' )->content, '"name":"Site header"' ), 'the change is served as the header' );
		T::same( $tree_before, $top( get_post( $made['post_id'] )->post_content ), 'the header keeps its top-level blocks' );
		T::user( 'editor' );
		T::ok( ! Abilities::can( 'customize-template', array( 'template' => 'header' ) ), 'an editor cannot customize templates' );
		T::ok( ! Abilities::can( 'edit-block-tree', array( 'post_id' => $made['post_id'] ) ), 'an editor cannot edit a template part' );
		T::admin();
		wp_delete_post( $made['post_id'], true );
		T::same( 'theme', get_block_template( $tid, 'wp_template_part' )->source, 'deleting the copy restores the theme file' );
	} else {
		echo "  (header already customized on this site: template test skipped)\n";
	}
	T::code( 'template_not_found', Abilities::run( 'customize-template', array( 'template' => 'no-such-part' ) ), 'an unknown template is refused' );
	T::code( 'invalid_template', Abilities::run( 'customize-template', array( 'template' => '../etc/passwd' ) ), 'a malformed template ID is refused' );
}

// Several operations, one revision.
$pages[] = $batch_page = T::page( $content );
$revisions = static function ( $post_id ) {
	return count( wp_get_post_revisions( $post_id ) );
};
$rev_before = $revisions( $batch_page );
$batch      = $run(
	array(
		'post_id' => $batch_page,
		'ops'     => array(
			array( 'op' => 'duplicate', 'path' => '1' ),
			array( 'op' => 'move', 'path' => '2', 'destination' => '0.0' ),
			array( 'op' => 'update-html', 'path' => '0.0', 'innerHTML' => '<p>Moved copy</p>' ),
			array( 'op' => 'wrap-in-group', 'path' => '1' ),
		),
	)
);
T::ok( is_array( $batch ) && 4 === count( $batch['results'] ) && true === $batch['changed'], 'a batch of four operations succeeds' );
T::same( $rev_before + 1, $revisions( $batch_page ), 'the batch is saved as one revision' );
T::same( array( array( 'core/group' => array( 'core/paragraph', 'core/heading', 'core/paragraph' ) ), array( 'core/group' => array( 'core/paragraph' ) ) ), $names( $batch_page ), 'later operations see the result of earlier ones' );
T::ok( false !== strpos( get_post( $batch_page )->post_content, '<p>Moved copy</p>' ) && $roundtrip( $batch_page ), 'batch markup is stored and round-trips' );
$kept   = get_post( $batch_page )->post_content;
$failed = $run(
	array(
		'post_id' => $batch_page,
		'ops'     => array(
			array( 'op' => 'remove-block', 'path' => '1' ),
			array( 'op' => 'insert-child', 'path' => '0', 'block' => array( 'name' => 'core/html', 'innerHTML' => '<i>x</i>' ) ),
		),
	)
);
T::code( 'legacy_block', $failed, 'a batch with one bad operation fails' );
T::same( 1, is_wp_error( $failed ) ? $failed->get_error_data()['failed_op'] : null, 'the error names the failing operation' );
T::same( $kept, get_post( $batch_page )->post_content, 'a failed batch saves nothing, not even the operations before the bad one' );
$dry_batch = $run( array( 'post_id' => $batch_page, 'dry_run' => true, 'ops' => array( array( 'op' => 'remove-block', 'path' => '1' ), array( 'op' => 'duplicate', 'path' => '0' ) ) ) );
T::ok( is_array( $dry_batch ) && $dry_batch['dry_run'] && false === $dry_batch['changed'], 'a batch dry run validates' );
T::same( $kept, get_post( $batch_page )->post_content, 'a batch dry run writes nothing' );
T::code( 'empty_batch', $run( array( 'post_id' => $batch_page, 'ops' => array() ) ), 'an empty batch is refused' );
T::code( 'batch_too_large', $run( array( 'post_id' => $batch_page, 'ops' => array_fill( 0, 51, array( 'op' => 'duplicate', 'path' => '0' ) ) ) ), 'more than 50 operations are refused' );
$noop = $run( array( 'post_id' => $batch_page, 'ops' => array( array( 'op' => 'wrap-in-group', 'path' => '0' ), array( 'op' => 'unwrap-group', 'path' => '0' ) ) ) );
T::ok( is_array( $noop ), 'wrap then unwrap succeeds' );
$classic = $run( array( 'post_id' => $batch_page, 'op' => 'replace-block', 'path' => '0', 'block' => array( 'name' => 'core/freeform', 'innerHTML' => '<p>classic text</p>' ) ) );
T::code( 'legacy_block', $classic, 'a Classic block is refused' );

T::user( 'subscriber' );
T::ok( ! Abilities::can( 'edit-block-tree', array( 'post_id' => $page ) ), 'a subscriber cannot edit the tree' );
T::user( 'author' );
T::ok( ! Abilities::can( 'edit-block-tree', array( 'post_id' => $page ) ), "an author cannot edit someone else's page" );
T::admin();

// ---------------------------------------------------------------- MCP bridge
echo "mcp bridge\n";
$catalogue = array(
	'tfv-studio/get-site-context' => array( 'readonly' => true, 'destructive' => false ),
	'tfv-studio/create-page'      => array( 'readonly' => false, 'destructive' => false ),
	'tfv-studio/remove-block'     => array( 'readonly' => false, 'destructive' => true ),
	'tfv-network/list-sites'      => array( 'readonly' => true, 'destructive' => false ),
	'tfv-network/sync-design'     => array( 'readonly' => false, 'destructive' => false ),
);
T::same( array(), Bridge::desired( 'off', $catalogue ), 'profile off opens nothing' );
T::same( array( 'tfv-studio/get-site-context', 'tfv-network/list-sites' ), Bridge::desired( 'read', $catalogue ), 'profile read opens read-only abilities' );
T::same( array( 'tfv-studio/get-site-context', 'tfv-studio/create-page', 'tfv-network/list-sites' ), Bridge::desired( 'build', $catalogue ), 'profile build adds non-destructive site changes, no network writes' );
T::same( 5, count( Bridge::desired( 'full', $catalogue ) ), 'profile full opens everything' );
T::ok( ! Bridge::is_managed_name( 'tfv-guarded-files/apply-file-change' ), 'Guarded Files is never managed' );
if ( $has_mcp && function_exists( 'wp_get_abilities' ) ) {
	update_option( Bridge::ENABLED_OPTION, array( 'other/ability', 'tfv-studio/get-status' ) );
	delete_option( Bridge::MANAGED_OPTION );
	$status = Bridge::apply_profile( 'read' );
	T::ok( is_array( $status ) && $status['tfv_enabled'] >= 3, 'profile read opens the read-only TFV abilities' );
	$enabled = Bridge::enabled();
	T::ok( in_array( 'other/ability', $enabled, true ), 'abilities of other plugins are kept' );
	T::ok( in_array( 'tfv-studio/lint-content', $enabled, true ) && ! in_array( 'tfv-studio/edit-block-tree', $enabled, true ), 'read does not open a write ability' );
	Bridge::apply_profile( 'build' );
	T::ok( in_array( 'tfv-studio/edit-block-tree', Bridge::enabled(), true ), 'build opens edit-block-tree' );
	Bridge::apply_profile( 'off' );
	T::same( array( 'other/ability', 'tfv-studio/get-status' ), Bridge::enabled(), 'off removes only what Nexus added' );
	T::code( 'tfv_studio_unknown_profile', Bridge::apply_profile( 'root' ), 'an unknown profile is refused' );

	// Through Easy MCP AI itself: the enabled ability becomes an MCP tool.
	Bridge::apply_profile( 'build' );
	if ( class_exists( '\\Easy_MCP_AI\\Tools\\Dynamic_Tool_Registrar' ) ) {
		$slugs = (array) get_option( Bridge::ENABLED_OPTION );
		T::ok( in_array( 'tfv-studio/edit-block-tree', $slugs, true ), 'Easy MCP AI reads the list Nexus wrote' );
	}
	Bridge::apply_profile( 'off' );
} else {
	echo "  (Easy MCP AI or Abilities API missing: live profile test skipped)\n";
}

// ---------------------------------------------------------------- skills bridge
echo "skills bridge\n";
$sources = Skills_Bridge::sources();
T::ok( isset( $sources['tfv-studio'] ), 'the router skill is served' );
T::same( '/tmp/elsewhere', Skills_Bridge::directory( '/tmp/elsewhere' ), "another plugin's skills folder is left alone" );
if ( $has_studio ) {
	T::ok( isset( $sources['tfv-creative-art-director'] ), 'Studio skills are served under their frontmatter name' );
	$disabled = \TFV\Studio\Skills::settings();
	\TFV\Studio\Skills::save_settings( array( 'always_on' => $disabled['always_on'], 'disabled' => array( 'creative-art-director' ) ) );
	T::ok( ! isset( Skills_Bridge::sources()['tfv-creative-art-director'] ), 'a skill the owner switched off is not served' );
	\TFV\Studio\Skills::save_settings( $disabled );
}
if ( $has_mcp && Modules::active( 'skills-bridge' ) ) {
	$tfv_mcp_ns = defined( 'EASY_MCP_AI_VERSION' ) ? 'Easy_MCP_AI' : 'TFV_Native_MCP';
	$tfv_local_class = $tfv_mcp_ns . '\\Skills\\Local_Skills';
	$tfv_skills_class = $tfv_mcp_ns . '\\Skills\\Skills';
	$tfv_skill_filter = defined( 'EASY_MCP_AI_VERSION' ) ? 'easy_mcp_ai_skills_directory' : 'tfv_native_mcp_skills_directory';
	$dir = apply_filters( $tfv_skill_filter, null );
	T::ok( is_string( $dir ) && is_readable( $dir . '/tfv-studio/SKILL.md' ), 'the mirror folder is built' );
	$loaded = $tfv_local_class::load( $dir, array( 'wp_get_skill' ) );
	T::same( array(), $loaded['problems'], 'Easy MCP AI accepts every mirrored skill' );
	$served = wp_list_pluck( wp_list_pluck( $loaded['skills'], 'frontmatter' ), 'name' );
	T::ok( in_array( 'tfv-studio', $served, true ), 'Easy MCP AI loads the router skill' );
	T::same( count( $sources ), count( $served ), 'Easy MCP AI loads all ' . count( $sources ) . ' skills' );
	$tfv_skills_class::reset();
	$catalog = $tfv_skills_class::catalog();
	T::same( 'local', $catalog['active']->source(), 'Easy MCP AI serves the Nexus folder' );
	T::ok( null !== $catalog['served']->find( 'tfv-studio' ), 'the router skill is in the served catalogue' );
	T::same( $dir, apply_filters( $tfv_skill_filter, null ), 'the mirror is reused, not rebuilt' );
}

// ---------------------------------------------------------------- status
echo "status\n";
$status = Platform::status();
T::same( $has_mcp, $status['mcp']['engine_available'], 'status reports Easy MCP AI' );
T::ok( count( $status['rules'] ) >= 3, 'status carries the working rules' );

// ---------------------------------------------------------------- cleanup
foreach ( $pages as $id ) {
	wp_delete_post( $id, true );
}
foreach ( $saved as $option => $value ) {
	if ( false === $value ) {
		delete_option( $option );
	} else {
		update_option( $option, $value );
	}
}
	// Locks the editor cannot lift are reported; contentOnly is not.
	$codes = static function ( $m ) { return wp_list_pluck( \TFV\Studio\Editability::content_findings( $m ), 'code' ); };
	$inner = '<!-- wp:paragraph --><p>x</p><!-- /wp:paragraph -->';
	T::ok( in_array( 'locked_layout', $codes( '<!-- wp:group {"templateLock":"all"} --><div class="wp-block-group">' . $inner . '</div><!-- /wp:group -->' ), true ), 'templateLock all is reported' );
	T::ok( ! in_array( 'locked_layout', $codes( '<!-- wp:group {"templateLock":"contentOnly"} --><div class="wp-block-group">' . $inner . '</div><!-- /wp:group -->' ), true ), 'contentOnly lock is not reported' );
	T::ok( in_array( 'locked_block', $codes( '<!-- wp:paragraph {"lock":{"move":true,"remove":true}} --><p>x</p><!-- /wp:paragraph -->' ), true ), 'block lock is reported' );
	T::same( array(), $codes( '<!-- wp:paragraph {"lock":{"move":false,"remove":false}} --><p>x</p><!-- /wp:paragraph -->' ), 'an unlocked lock attribute is clean' );
	// Stable refs: a block keeps its ref when blocks above it come and go.
	$ref_page = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'draft', 'post_title' => 'Refs', 'post_content' => '<!-- wp:group --><div class="wp-block-group"></div><!-- /wp:group -->' ) );
	$para     = array( 'name' => 'core/paragraph', 'innerHTML' => '<p>Target</p>' );
	Abilities::run( 'edit-block-tree', array( 'post_id' => $ref_page, 'op' => 'insert-child', 'path' => '0', 'block' => $para ) );
	$ref_outline = \TFV\Studio\Page_Builder::outline( parse_blocks( get_post( $ref_page )->post_content ) );
	$target_ref  = isset( $ref_outline[1]['ref'] ) ? $ref_outline[1]['ref'] : '';
	T::ok( (bool) preg_match( '/^r[0-9a-f]{8}$/', $target_ref ), 'an inserted block gets a ref the outline shows' );
	$ref_res = Abilities::run( 'edit-block-tree', array( 'post_id' => $ref_page, 'ops' => array(
		array( 'op' => 'insert-child', 'path' => '0', 'position' => 0, 'block' => array( 'name' => 'core/paragraph', 'innerHTML' => '<p>Above</p>' ) ),
		array( 'op' => 'update-html', 'ref' => $target_ref, 'innerHTML' => '<p>Changed by ref</p>' ),
	) ) );
	T::ok( ! is_wp_error( $ref_res ), 'a batch addresses a block by ref after inserting above it' );
	T::contains( '<p>Changed by ref</p>', get_post( $ref_page )->post_content, 'the block with the ref was changed' );
	T::contains( '<p>Above</p>', get_post( $ref_page )->post_content, 'the block above is untouched' );
	$missing = Abilities::run( 'edit-block-tree', array( 'post_id' => $ref_page, 'op' => 'remove-block', 'ref' => 'r00000000' ) );
	T::same( 'ref_not_found', is_wp_error( $missing ) ? $missing->get_error_code() : '', 'an unknown ref is refused' );
	// save-pattern: a section becomes an unsynced pattern without refs.
	$sp = Abilities::run( 'save-pattern', array( 'title' => 'Intro section', 'post_id' => $ref_page, 'path' => '0', 'category' => 'TFV' ) );
	T::ok( ! is_wp_error( $sp ) && ! empty( $sp['pattern_id'] ), 'a section is saved as a pattern' );
	if ( ! is_wp_error( $sp ) && ! empty( $sp['pattern_id'] ) ) {
		T::same( 'wp_block', get_post_type( $sp['pattern_id'] ), 'it is a pattern of the site' );
		T::same( 'unsynced', get_post_meta( $sp['pattern_id'], 'wp_pattern_sync_status', true ), 'unsynced by default' );
		T::lacks( 'tfvRef', get_post( $sp['pattern_id'] )->post_content, 'refs are removed from the copy' );
		T::contains( 'Changed by ref', get_post( $sp['pattern_id'] )->post_content, 'the section content is in the pattern' );
		wp_delete_post( $sp['pattern_id'], true );
	}
	$bad = Abilities::run( 'save-pattern', array( 'title' => 'Bad', 'content' => '<!-- wp:html --><div>x</div><!-- /wp:html -->' ) );
	T::same( 'tfv_studio_not_editable', is_wp_error( $bad ) ? $bad->get_error_code() : '', 'Custom HTML is refused' );
	// Pattern usage: sections carry their pattern name and are counted.
	$lib = \TFV\Studio\Patterns::library();
	T::contains( '"tfvPattern":"cta-banner"', $lib['cta-banner']['content'], 'a library section carries its pattern name' );
	T::contains( '"tfvPattern":"hero-centered"', $lib['page-hotel-home']['content'], 'page templates mark their sections too' );
	$usage_page = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Usage', 'post_content' => $lib['cta-banner']['content'] . "\n\n" . $lib['cta-banner']['content'] ) );
	$usage      = Abilities::run( 'get-pattern-usage', array() );
	$cta        = array_values( array_filter( $usage['used'], static function ( $row ) { return 'tfv/cta-banner' === $row['pattern']; } ) );
	T::same( 2, $cta ? $cta[0]['count'] : 0, 'usage counts each inserted section' );
	T::ok( ! in_array( 'tfv/cta-banner', $usage['unused'], true ), 'a used pattern is not listed as unused' );
	wp_delete_post( $usage_page, true );
	// Guarded Files: a module that stays off until the owner switches it on.
	$gf_switches = \TFV\Studio\Modules::switches();
	T::same( false, $gf_switches['guarded-files'], 'Guarded Files is off by default' );
	T::ok( ! \TFV\Studio\Modules::active( 'guarded-files' ), 'and not active' );
	T::ok( ! class_exists( 'TFV_Guarded_Files', false ) || defined( 'TFV_GUARDED_FILES_STANDALONE_TEST' ), 'its code is not loaded while off' );
	T::same( md5_file( TFV_STUDIO_DIR . 'includes/guarded-files/class-tfv-guarded-files.php' ), md5_file( dirname( __DIR__, 4 ) . '/plugins/tfv-guarded-files/includes/class-tfv-guarded-files.php' ), 'the module code is identical to the reviewed plugin source' );
	// Network policy keeps the stored order, so Easy MCP AI's save check passes.
	$stored = array( 'other/plugin-a', 'tfv-studio/get-status', 'other/plugin-b', 'tfv-studio/list-patterns' );
	T::same( $stored, \TFV\Studio\MCP\Bridge::merge_policy( $stored, array( 'tfv-studio/list-patterns', 'tfv-studio/get-status' ) ), 'an unchanged list comes back exactly as stored' );
	T::same( array( 'other/plugin-a', 'other/plugin-b', 'tfv-studio/list-patterns', 'tfv-studio/save-pattern' ), \TFV\Studio\MCP\Bridge::merge_policy( $stored, array( 'tfv-studio/list-patterns', 'tfv-studio/save-pattern' ) ), 'abilities outside the policy are dropped, missing ones appended, other plugins kept' );
	// Delivery report: pages with scores, verdict and a customer guide.
	$lib       = \TFV\Studio\Patterns::library();
	$good_page = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Clean', 'post_content' => $lib['cta-banner']['content'] ) );
	$bad_page  = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Html', 'post_content' => '<!-- wp:html --><div>x</div><!-- /wp:html -->' ) );
	$report    = Abilities::run( 'get-delivery-report', array( 'limit' => 300 ) );
	$by_id     = array();
	foreach ( $report['pages'] as $row ) {
		$by_id[ $row['id'] ] = $row;
	}
	T::same( 100, $by_id[ $good_page ]['score'], 'a library section page scores 100 in the delivery report' );
	T::ok( $by_id[ $bad_page ]['score'] < 100, 'a Custom HTML page is reported' );
	T::same( false, $report['ready'], 'a site with a page to fix is not ready' );
	T::ok( count( $report['customer_guide']['steps'] ) >= 5, 'the report carries a customer guide' );
	T::same( 'So ändern Sie Ihre Website', \TFV\Studio\Delivery::guide( 'de_DE' )['title'], 'German guide for German sites' );
	T::same( 'Sitenizi nasıl değiştirirsiniz', \TFV\Studio\Delivery::guide( 'tr_TR' )['title'], 'Turkish guide for Turkish sites' );
	T::same( 'How to change your website', \TFV\Studio\Delivery::guide( 'hr' )['title'], 'English for other languages' );
	wp_delete_post( $good_page, true );
	wp_delete_post( $bad_page, true );
	// Animation settings and layout never make saved markup stale.
	$safety = new \TFV\Studio\Tree\Block_Safety();
	T::same( array(), $safety->check_mutation( 'core/paragraph', array( 'tfvAnimation' ), false ), 'tfvAnimation is not a stale-markup risk' );
	T::same( array(), $safety->check_mutation( 'core/group', array( 'layout', 'tfvAnimation' ), false ), 'layout is not a stale-markup risk' );
	T::ok( (bool) $safety->check_mutation( 'core/paragraph', array( 'content' ), false ), 'a content change without new HTML still warns' );
	// An unknown block is only reported when the audit runs for its own site.
	$unknown = '<!-- wp:acme/not-here /-->';
	T::ok( in_array( 'unknown_block', wp_list_pluck( \TFV\Studio\Editability::content_findings( $unknown ), 'code' ), true ), 'an unregistered block is reported on its own site' );
	if ( is_multisite() ) {
		$other = (int) wpmu_create_blog( 'localhost', '/unknown-check/', 'Unknown check', get_current_user_id() );
		if ( $other ) {
			switch_to_blog( $other );
			T::ok( ! in_array( 'unknown_block', wp_list_pluck( \TFV\Studio\Editability::content_findings( $unknown ), 'code' ), true ), 'audited for another network site, plugin blocks of that site are not guessed as unknown' );
			restore_current_blog();
			wp_delete_site( $other );
		}
	}
	// Video metadata: the network media code loads media.php as well as image.php.
	foreach ( array( 'class-assistant.php', 'class-media-fix.php', 'class-sync.php' ) as $nf ) {
		T::contains( "wp-admin/includes/media.php", file_get_contents( TFV_STUDIO_DIR . 'includes/network/' . $nf ), $nf . ' loads media.php for video metadata' );
	}
} )();
