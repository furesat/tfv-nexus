<?php
/**
 * Platform abilities: status, editability guard and block tree tools.
 *
 * They are ordinary Studio abilities (`tfv-studio/<name>`): Abilities merges
 * these definitions into its own, so they get the same validation, permission
 * check, Multisite `site_id`, audit log and REST fallback. Each group belongs
 * to a module (see Modules) and disappears when that module is switched off.
 *
 * @package TFV\Studio
 */

namespace TFV\Studio;

use TFV\Studio\Guard\Content_Lint;
use TFV\Studio\Guard\Editability_Guard;
use TFV\Studio\MCP\Bridge;
use TFV\Studio\MCP\Skills_Bridge;
use TFV\Studio\Tree\Block_Mutator;
use TFV\Studio\Tree\Block_Policy;
use TFV\Studio\Tree\Block_Safety;
use TFV\Studio\Tree\Block_Store;
use TFV\Studio\Tree\Page_Tools;

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/class-design-knowledge.php';

/**
 * Definitions and handlers of the platform abilities.
 */
final class Platform {

	const MAX_OPS = 50;

	const OPS = array( 'update-attrs', 'update-html', 'replace-block', 'remove-block', 'wrap-in-group', 'unwrap-group', 'insert-child', 'duplicate', 'move' );

	/**
	 * Hooks of the modules that are switched on.
	 */
	public static function init() {
		Bridge::init();
		if ( Modules::active( 'skills-bridge' ) ) {
			Skills_Bridge::init();
		}
		if ( Modules::active( 'editability-guard' ) ) {
			Editability_Guard::init();
		}
		// The stand-alone TFV Guarded Files plugin wins if it is active.
		if ( Modules::active( 'guarded-files' ) && ! class_exists( 'TFV_Guarded_Files' ) ) {
			require_once TFV_STUDIO_DIR . 'includes/guarded-files/class-tfv-nexus-file-lock.php';
			require_once TFV_STUDIO_DIR . 'includes/guarded-files/class-tfv-nexus-approval.php';
			require_once TFV_STUDIO_DIR . 'includes/guarded-files/class-tfv-guarded-files.php';
			\TFV_Guarded_Files::boot();
		}
	}

	/**
	 * Platform status for agents and the admin screen.
	 *
	 * @return array
	 */
	public static function status() {
		$modules  = array();
		$switches = Modules::switches();
		foreach ( array_keys( Modules::NEEDS ) as $id ) {
			$modules[ $id ] = array(
				'active'  => Modules::active( $id ),
				'enabled' => ! empty( $switches[ $id ] ),
				'missing' => Modules::missing( $id ),
			);
		}
		$status = array(
			'studio'          => TFV_STUDIO_VERSION,
			'wordpress'       => get_bloginfo( 'version' ),
			'multisite'       => is_multisite(),
			'site_id'         => get_current_blog_id(),
			'modules'         => $modules,
			'mcp'             => Bridge::status(),
			'skills'          => Modules::active( 'skills-bridge' ) ? Skills_Bridge::names() : array(),
			'design_priority' => Design_Priority::policy(),
			'rules'           => array(
				'Start every design or site task with tfv-studio/select-skills and follow the skills it returns.',
				'Both priorities require all customer content editable. In design-first, use approved scoped presentation styles or reviewed components when necessary; no opaque customer content, arbitrary scripts or permission bypass.',
				'Before initial design ask the owner for a priority. Audit honestly in both modes; full score 100 is required only in editability-first. Both modes need actual customer-role content editing and desktop/mobile verification.',
			),
		);
		if ( ! $status['mcp']['easy_mcp_ai'] ) {
			$status['warnings'][] = 'Easy MCP AI is not active: there is no MCP connection on this site.';
		}
		return $status;
	}

	/**
	 * Ability definitions of the active modules.
	 *
	 * @return array
	 */
	public static function definitions() {
		$defs = array(
			'get-status' => array(
				'label'       => 'Get platform status',
				'description' => 'Read-only. Versions, active modules, the MCP ability profile and the skills served. Call it once at the start of a session.',
				'readonly'    => true,
				'properties'  => array(),
				'required'    => array(),
			),
		);
		if ( Modules::active( 'design-knowledge' ) ) {
			$defs['get-design-knowledge'] = array(
				'label'       => 'Design knowledge and research',
				'description' => 'Optional read-only creative resources for any agent, not a skill. Discover all MARS 1.0.3 research, typography, color, imagery, composition and originality references; search or read them, query font/palette/research records, recommend palette candidates with native design tokens, or calculate WCAG contrast. Use catalog first. No site mutation, no required creative process.',
				'readonly'    => true,
				'properties'  => array(
					'mode'        => array(
						'type' => 'string',
						'enum' => array( 'catalog', 'search', 'read', 'records', 'recommend-palettes', 'contrast' ),
					),
					'query'       => array(
						'type'        => 'string',
						'description' => 'Space-separated case-insensitive terms (all must match).',
					),
					'collection'  => array(
						'type' => 'string',
						'enum' => array_keys( Design_Knowledge::COLLECTIONS ),
					),
					'path'        => array(
						'type'        => 'string',
						'description' => 'Exact packaged reference path from catalog or search.',
					),
					'offset'      => array(
						'type'        => 'integer',
						'description' => 'Pagination offset; bytes in read mode.',
					),
					'limit'       => array(
						'type'        => 'integer',
						'description' => 'Records per page, default 8, max 25; read mode uses a bounded text chunk.',
					),
					'theme'       => array(
						'type'        => 'string',
						'enum'        => array( 'light', 'dark' ),
						'description' => 'Optional theme filter for recommend-palettes.',
					),
					'brand_color' => array(
						'type'        => 'string',
						'description' => 'Optional fixed #RRGGBB brand primary for recommend-palettes proposals.',
					),
					'foreground'  => array(
						'type'        => 'string',
						'description' => 'Foreground #RRGGBB in contrast mode.',
					),
					'background'  => array(
						'type'        => 'string',
						'description' => 'Background #RRGGBB in contrast mode.',
					),
				),
				'required'    => array(),
			);
		}
		if ( Modules::active( 'editability-guard' ) ) {
			$defs['lint-content']     = array(
				'label'       => 'Lint block markup',
				'description' => 'Read-only. Checks block markup BEFORE you write it with a general tool (wp_update_post, wp_update_post_blocks, wp_update_template …) and lists what the customer could not edit by hand: Custom HTML, classic content, <style>/<script>, !important, per-block CSS, hard-coded colors. Writes with such findings are paused for a person to approve.',
				'readonly'    => true,
				'properties'  => array(
					'content' => array(
						'type'        => 'string',
						'description' => 'Block markup to check.',
					),
				),
				'required'    => array( 'content' ),
			);
			$defs['get-guard-report'] = array(
				'label'       => 'Get editability guard report',
				'description' => 'Read-only. Editability score recorded after each successful MCP write to a page, post, template or template part, newest first, and the posts that are below 100. Call it before you report a task as done.',
				'readonly'    => true,
				'properties'  => array(
					'limit' => array(
						'type'        => 'integer',
						'description' => 'Entries to return (default 20, max 50).',
					),
				),
				'required'    => array(),
			);
		}
		if ( Modules::active( 'block-tree' ) ) {
			$defs['edit-block-tree']    = array(
				'label'       => 'Edit block tree',
				'description' => 'One structural change to the blocks of a page, post, template or template part, saved as one revision. op: update-attrs {attributes}, update-html {innerHTML}, replace-block {block}, remove-block, wrap-in-group {wrapper?}, unwrap-group, insert-child {block, position?}, duplicate, move {destination, count?}. path addresses the block as in tfv-studio/get-page-outline ("2.1" or [2,1]); or pass ref instead: the outline lists the ref of blocks that have one, and blocks these tools insert, replace or duplicate always get one. A ref stays with its block when blocks around it move, so prefer it in batches. A block is {name, attributes?, innerHTML?, innerBlocks?}; static core blocks need innerHTML, TFV blocks only attributes. Custom HTML and Classic blocks are refused. Use dry_run:true first: it validates, returns the editability lint of the result and writes nothing. Pass if_match (revision_id from the last result) to fail instead of overwriting someone else\'s edit. For several changes to one page send ops:[{op, path, …}, …] instead of op and path: they are saved as one revision or not at all.',
				'readonly'    => false,
				'properties'  => array(
					'post_id'            => array(
						'type'        => 'integer',
						'description' => 'ID of the page, post, template or template part.',
					),
					'ops'                => array(
						'type'        => 'array',
						'description' => 'Several operations saved together as ONE revision, all or nothing (max 50). Each item is an object with op, path and the parameters of that op. Paths refer to the tree as it is after the operations before it.',
						'items'       => array( 'type' => 'object' ),
					),
					'op'                 => array(
						'type' => 'string',
						'enum' => self::OPS,
					),
					'ref'                => array(
						'type'        => 'string',
						'description' => 'Stable block ref from the outline, instead of path.',
					),
					'path'               => array(
						'type'        => array( 'string', 'array' ),
						'items'       => array( 'type' => 'integer' ),
						'description' => 'Block path: "2.1" or [2,1].',
					),
					'attributes'         => array( 'type' => 'object' ),
					'innerHTML'          => array( 'type' => 'string' ),
					'block'              => array( 'type' => 'object' ),
					'wrapper'            => array( 'type' => 'object' ),
					'position'           => array(
						'type'        => array( 'string', 'integer' ),
						'description' => 'insert-child: "start", "end" (default) or an index.',
					),
					'destination'        => array(
						'type'        => array( 'string', 'array' ),
						'items'       => array( 'type' => 'integer' ),
						'description' => 'move: path the block should have afterwards, "0" or [3,0].',
					),
					'count'              => array( 'type' => 'integer' ),
					'allow_bound_writes' => array( 'type' => 'boolean' ),
					'dry_run'            => array( 'type' => 'boolean' ),
					'if_match'           => array(
						'type'        => 'integer',
						'description' => 'Expected newest revision ID of the post.',
					),
				),
				'required'    => array( 'post_id' ),
			);
			$defs['customize-template'] = array(
				'label'       => 'Make a template editable by ID',
				'description' => 'Header, footer and page templates that still come from the theme files have no post ID. This saves the editable copy the Site Editor would create on first save (same content, nothing changes on the site) and returns its post_id for edit-block-tree and tfv-studio/get-page-outline. If the copy exists it is returned unchanged. The customer can reset it in the Site Editor at any time.',
				'readonly'    => false,
				'properties'  => array(
					'template' => array(
						'type'        => 'string',
						'description' => 'Template ID as listed by wp_list_templates, for example "twentytwentyfive//header", or just the slug ("header") for the active theme.',
					),
					'type'     => array(
						'type'        => 'string',
						'enum'        => array( 'wp_template_part', 'wp_template' ),
						'description' => 'Optional. Default: template part first, then template.',
					),
				),
				'required'    => array( 'template' ),
			);
			$defs['insert-pattern']     = array(
				'label'       => 'Insert a pattern',
				'description' => 'Inserts a registered block pattern (core, theme or plugin; names from wp_list_patterns) or a synced pattern (numeric ID) as top-level blocks of a page, post, template or template part, in one revision. A registered pattern is inserted as its own editable blocks. A synced pattern is inserted as a reference (edits apply everywhere it is used) unless synced:false. Patterns with Custom HTML or Classic blocks are refused. For TFV patterns prefer tfv-studio/insert-section. Supports dry_run and if_match.',
				'readonly'    => false,
				'properties'  => array(
					'post_id'  => array(
						'type'        => 'integer',
						'description' => 'ID of the page, post, template or template part.',
					),
					'pattern'  => array(
						'type'        => 'string',
						'description' => 'Pattern name ("twentytwentyfive/hero-full-width-image") or the ID of a synced pattern.',
					),
					'position' => array(
						'type'        => array( 'string', 'integer' ),
						'description' => '"start", "end" (default) or the top-level index the first inserted block should have.',
					),
					'synced'   => array( 'type' => 'boolean' ),
					'dry_run'  => array( 'type' => 'boolean' ),
					'if_match' => array( 'type' => 'integer' ),
				),
				'required'    => array( 'post_id', 'pattern' ),
			);
			$defs['set-customer-mode']  = array(
				'label'       => 'Set customer mode for a page',
				'description' => 'mode "content": the layout of each top-level section is locked with WordPress\'s own content-only lock; the customer still changes every text, image and link in place, cannot move or delete blocks by accident, and lifts the lock any time with "Edit pattern" in the block sidebar ("Modify" in older WordPress). mode "open" removes the locks this tool set (never locks set by someone else). Use it on finished pages handed to a customer who asked for it; it is off unless you call it. Supports dry_run and if_match.',
				'readonly'    => false,
				'properties'  => array(
					'post_id'  => array(
						'type'        => 'integer',
						'description' => 'ID of the page, post, template or template part.',
					),
					'mode'     => array(
						'type' => 'string',
						'enum' => array( 'content', 'open' ),
					),
					'dry_run'  => array( 'type' => 'boolean' ),
					'if_match' => array( 'type' => 'integer' ),
				),
				'required'    => array( 'post_id', 'mode' ),
			);
			$defs['save-pattern']       = array(
				'label'       => 'Save a section as a pattern',
				'description' => 'Saves blocks as a pattern of this site, so the customer finds it in the inserter under Patterns → My patterns and reuses it. Source: content (block markup) or post_id with path or ref of one block (usually a top-level section). Unsynced by default (each insert is an independent copy); synced:true makes one shared block whose edits apply everywhere. Refs are removed from the copy. Content the customer cannot edit (Custom HTML, Classic, <style>, !important, per-block CSS) is refused. Supports dry_run. Insert it later with tfv-studio/insert-pattern {pattern: pattern_id}.',
				'readonly'    => false,
				'properties'  => array(
					'title'    => array(
						'type'        => 'string',
						'description' => 'Name the customer sees in the inserter, in the site language.',
					),
					'content'  => array(
						'type'        => 'string',
						'description' => 'Block markup to save.',
					),
					'post_id'  => array(
						'type'        => 'integer',
						'description' => 'Page, post, template or template part to copy a block from.',
					),
					'path'     => array(
						'type'        => array( 'string', 'array' ),
						'description' => 'Path of the block, as in the outline ("2").',
					),
					'ref'      => array(
						'type'        => 'string',
						'description' => 'Ref of the block, instead of path.',
					),
					'synced'   => array( 'type' => 'boolean' ),
					'category' => array(
						'type'        => 'string',
						'description' => 'Pattern category name; created if missing.',
					),
					'dry_run'  => array( 'type' => 'boolean' ),
				),
				'required'    => array( 'title' ),
			);
			$defs['name-sections']      = array(
				'label'       => 'Name the sections of a page',
				'description' => 'Gives every top-level section of a page a name in the editor\'s List View, taken from the section\'s own heading ("Our rooms" instead of "Group"), so the customer finds the part they want to change. A name it gave earlier follows the heading when the heading changed; a name somebody else set (the customer in the List View) is kept unless overwrite:true. Changes nothing a visitor sees. Run it as the last step on every page you built. Supports dry_run and if_match.',
				'readonly'    => false,
				'properties'  => array(
					'post_id'   => array(
						'type'        => 'integer',
						'description' => 'ID of the page, post, template or template part.',
					),
					'overwrite' => array( 'type' => 'boolean' ),
					'dry_run'   => array( 'type' => 'boolean' ),
					'if_match'  => array( 'type' => 'integer' ),
				),
				'required'    => array( 'post_id' ),
			);
		}
		$out = array();
		foreach ( $defs as $name => $def ) {
			$out[ $name ] = array(
				'label'       => $def['label'],
				'description' => $def['description'],
				'capability'  => 'customize-template' === $name ? 'edit_theme_options' : 'edit_posts',
				'readonly'    => $def['readonly'],
				'input'       => $def['properties'],
				'required'    => $def['required'],
				// Abilities::__callStatic() hands these to Platform::run().
				'callback'    => 'platform_' . str_replace( '-', '_', $name ),
			);
		}
		return $out;
	}



	/**
	 * Run an ability.
	 *
	 * @param string $name  Ability.
	 * @param array  $input Input.
	 * @return array|\WP_Error
	 */
	public static function run( $name, array $input ) {
		switch ( $name ) {
			case 'get-status':
				return self::status();
			case 'get-design-knowledge':
				return Design_Knowledge::run( $input );
			case 'lint-content':
				$findings = Content_Lint::scan( isset( $input['content'] ) ? (string) $input['content'] : '' );
				return array(
					'ok'             => ! Content_Lint::blocking( $findings ),
					'findings'       => $findings,
					'needs_approval' => Content_Lint::blocking( $findings ),
				);
			case 'get-guard-report':
				return Editability_Guard::report( isset( $input['limit'] ) ? (int) $input['limit'] : 20 );
			case 'edit-block-tree':
				return self::edit_block_tree( $input );
			case 'customize-template':
				return self::customize_template( $input );
			case 'insert-pattern':
				return Page_Tools::insert_pattern( $input );
			case 'name-sections':
				return Page_Tools::name_sections( $input );
			case 'set-customer-mode':
				return Page_Tools::set_customer_mode( $input );
			case 'save-pattern':
				return Page_Tools::save_pattern( $input );
		}
		return new \WP_Error( 'tfv_unknown_ability', __( 'Unknown ability.', 'tfv-dynamic-studio' ), array( 'status' => 404 ) );
	}

	/**
	 * Turn "2.1" or [2,1] into a list of integers.
	 *
	 * @param mixed $path Path.
	 * @return int[]|null
	 */
	public static function parse_path( $path ) {
		if ( is_int( $path ) || ( is_string( $path ) && preg_match( '/^\d+(\.\d+)*$/', $path ) ) ) {
			$path = explode( '.', (string) $path );
		}
		if ( ! is_array( $path ) || ! $path ) {
			return null;
		}
		$out = array();
		foreach ( $path as $segment ) {
			if ( ! is_numeric( $segment ) || (int) $segment < 0 || (string) (int) $segment !== (string) $segment ) {
				return null;
			}
			$out[] = (int) $segment;
		}
		return $out;
	}

	/**
	 * Save the editable copy of a theme template or template part.
	 *
	 * @param array $input Ability input.
	 * @return array|\WP_Error
	 */
	private static function customize_template( array $input ) {
		$id = isset( $input['template'] ) ? trim( (string) $input['template'] ) : '';
		if ( '' === $id || ! preg_match( '#^([a-z0-9_.-]+//)?[a-z0-9_-]+$#i', $id ) ) {
			return new \WP_Error( 'invalid_template', __( 'template must look like "theme//slug" or "slug".', 'tfv-dynamic-studio' ), array( 'status' => 400 ) );
		}
		if ( false === strpos( $id, '//' ) ) {
			$id = get_stylesheet() . '//' . $id;
		}
		$types    = isset( $input['type'] ) && in_array( $input['type'], array( 'wp_template_part', 'wp_template' ), true ) ? array( $input['type'] ) : array( 'wp_template_part', 'wp_template' );
		$template = null;
		foreach ( $types as $type ) {
			$template = get_block_template( $id, $type );
			if ( $template ) {
				break;
			}
		}
		if ( ! $template ) {
			return new \WP_Error( 'template_not_found', __( 'No template or template part with this ID. List them first.', 'tfv-dynamic-studio' ), array( 'status' => 404 ) );
		}
		$created = false;
		$post_id = (int) $template->wp_id;
		if ( ! $post_id ) {
			$terms = array( 'wp_theme' => array( $template->theme ) );
			if ( 'wp_template_part' === $template->type && ! empty( $template->area ) ) {
				$terms['wp_template_part_area'] = array( $template->area );
			}
			$post_id = wp_insert_post(
				wp_slash(
					array(
						'post_type'    => $template->type,
						'post_status'  => 'publish',
						'post_name'    => $template->slug,
						'post_title'   => $template->title ? $template->title : $template->slug,
						'post_excerpt' => (string) $template->description,
						'post_content' => (string) $template->content,
						'tax_input'    => $terms,
					)
				),
				true
			);
			if ( is_wp_error( $post_id ) ) {
				return $post_id;
			}
			$created = true;
		}
		return array(
			'post_id'  => (int) $post_id,
			'template' => $id,
			'type'     => $template->type,
			'area'     => isset( $template->area ) ? $template->area : null,
			'created'  => $created,
			'next'     => 'Read the outline (tfv-studio/get-page-outline with this post_id), then use tfv-studio/edit-block-tree.',
		);
	}

	/**
	 * Parameters of one operation, with paths parsed.
	 *
	 * @param array $input Operation as sent.
	 * @return array|\WP_Error { op, path, params }
	 */
	private static function parse_op( array $input ) {
		$op = isset( $input['op'] ) ? (string) $input['op'] : '';
		if ( ! in_array( $op, self::OPS, true ) ) {
			return new \WP_Error( 'invalid_op', __( 'Unknown operation.', 'tfv-dynamic-studio' ), array( 'status' => 400 ) );
		}
		$path = self::parse_path( isset( $input['path'] ) ? $input['path'] : null );
		if ( null === $path ) {
			return new \WP_Error( 'invalid_path', __( 'path must look like "2.1" or [2,1].', 'tfv-dynamic-studio' ), array( 'status' => 400 ) );
		}
		$params = array_intersect_key( $input, array_flip( array( 'attributes', 'innerHTML', 'block', 'wrapper', 'position', 'count', 'allow_bound_writes' ) ) );
		if ( isset( $input['destination'] ) ) {
			$params['destination'] = self::parse_path( $input['destination'] );
			if ( null === $params['destination'] ) {
				return new \WP_Error( 'invalid_path', __( 'destination must look like "0" or [3,0].', 'tfv-dynamic-studio' ), array( 'status' => 400 ) );
			}
		}
		return array(
			'op'     => $op,
			'path'   => $path,
			'params' => $params,
		);
	}

	/**
	 * Add the index of the failing operation to a batch error.
	 *
	 * @param \WP_Error $error Error.
	 * @param int       $index Operation index.
	 * @param bool      $batch Several operations were sent.
	 * @return \WP_Error
	 */
	private static function op_error( \WP_Error $error, $index, $batch ) {
		if ( ! $batch ) {
			return $error;
		}
		$data = (array) $error->get_error_data();
		return new \WP_Error(
			$error->get_error_code(),
			/* translators: 1: operation number, 2: error message */
			sprintf( __( 'Operation %1$d: %2$s Nothing was saved.', 'tfv-dynamic-studio' ), $index, $error->get_error_message() ),
			array( 'failed_op' => $index ) + $data
		);
	}

	/**
	 * Run one operation, or several as one revision (all or nothing).
	 *
	 * @param array $input Ability input.
	 * @return array|\WP_Error
	 */
	private static function edit_block_tree( array $input ) {
		$post_id = isset( $input['post_id'] ) ? absint( $input['post_id'] ) : 0;
		$batch   = isset( $input['ops'] );
		$raw_ops = $batch ? $input['ops'] : array( $input );
		if ( ! is_array( $raw_ops ) || ! $raw_ops ) {
			return new \WP_Error( 'empty_batch', __( 'ops must list at least one operation.', 'tfv-dynamic-studio' ), array( 'status' => 400 ) );
		}
		if ( count( $raw_ops ) > self::MAX_OPS ) {
			/* translators: %d: maximum number of operations */
			return new \WP_Error( 'batch_too_large', sprintf( __( 'At most %d operations per call.', 'tfv-dynamic-studio' ), self::MAX_OPS ), array( 'status' => 400 ) );
		}

		$policy  = new Block_Policy();
		$store   = new Block_Store( $policy, new Block_Safety() );
		$mutator = new Block_Mutator( $store, $policy );
		$dry_run = ! empty( $input['dry_run'] );
		if ( ! $store->begin( $post_id ) ) {
			return new \WP_Error( 'post_not_found', __( 'Post not found.', 'tfv-dynamic-studio' ), array( 'status' => 404 ) );
		}
		$original = $store->pending_content();
		$current  = $store->get_latest_revision_id( $post_id );
		if ( isset( $input['if_match'] ) && (int) $input['if_match'] !== $current ) {
			return new \WP_Error(
				'stale_revision',
				__( 'The post has changed since you read it. Read the outline again and retry.', 'tfv-dynamic-studio' ),
				array(
					'status'            => 412,
					'expected_revision' => (int) $input['if_match'],
					'current_revision'  => $current,
				)
			);
		}

		$results  = array();
		$incoming = false;
		foreach ( array_values( $raw_ops ) as $index => $raw ) {
			if ( is_array( $raw ) && ! isset( $raw['path'] ) && isset( $raw['ref'] ) ) {
				$found = Block_Store::find_ref( $store->parse_blocks( $store->pending_content() ), (string) $raw['ref'] );
				if ( null === $found ) {
					$store->commit( false );
					return self::op_error( new \WP_Error( 'ref_not_found', __( 'No block has this ref. Read the page outline again (tfv-studio/get-page-outline).', 'tfv-dynamic-studio' ), array( 'status' => 404 ) ), $index, $batch );
				}
				$raw['path'] = $found;
			}
			$parsed = is_array( $raw ) ? self::parse_op( $raw ) : new \WP_Error( 'invalid_op', __( 'Each operation must be an object.', 'tfv-dynamic-studio' ), array( 'status' => 400 ) );
			$result = is_wp_error( $parsed ) ? $parsed : $mutator->mutate( $post_id, $parsed['op'], $parsed['path'], $parsed['params'] );
			if ( is_wp_error( $result ) ) {
				$store->commit( false );
				return self::op_error( $result, $index, $batch );
			}
			// What the call brings in, before sanitizing removes it (a <script> in innerHTML, per-block CSS in attributes).
			$incoming  = $incoming || Editability_Guard::arguments_break_editability( $parsed['params'] );
			$results[] = array_intersect_key( $result, array_flip( array( 'op', 'path', 'block', 'warnings' ) ) );
		}

		// The result must not be less editable than the page was.
		$before       = wp_list_pluck( Content_Lint::scan( $original ), 'code' );
		$new_findings = array_values(
			array_filter(
				Content_Lint::scan( $store->pending_content() ),
				static function ( $finding ) use ( $before ) {
					return ! in_array( $finding['code'], $before, true );
				}
			)
		);
		$blocked      = $incoming || Content_Lint::blocking( $new_findings );
		if ( $blocked && ! $dry_run ) {
			$store->commit( false );
			return new \WP_Error(
				'tfv_studio_not_editable',
				__( 'This change would add content the customer cannot edit in the editor (Custom HTML, classic content, <style>/<script>, !important or per-block CSS). Nothing was saved.', 'tfv-dynamic-studio' ),
				array(
					'status'   => 400,
					'findings' => $new_findings,
				)
			);
		}

		$saved = $store->commit( ! $dry_run );
		if ( is_wp_error( $saved ) ) {
			return $saved;
		}
		$response = array(
			'success'             => true,
			'dry_run'             => $dry_run,
			'changed'             => $saved['changed'],
			'before_revision_id'  => $saved['before_revision_id'],
			'revision_id'         => $saved['revision_id'],
			'current_revision_id' => $saved['revision_id'],
			'editability'         => array(
				'ok'           => ! $blocked,
				'new_findings' => $new_findings,
			),
		);
		if ( $batch ) {
			$response['results'] = $results;
		} else {
			$response += $results[0];
		}
		if ( ! $dry_run && class_exists( '\\TFV\\Studio\\Editability' ) ) {
			$audit = \TFV\Studio\Editability::audit( array( 'post_id' => $post_id ) );
			if ( is_array( $audit ) ) {
				$response['editability']['score']  = $audit['score'];
				$response['editability']['counts'] = $audit['counts'];
			}
		}
		return $response;
	}
}
