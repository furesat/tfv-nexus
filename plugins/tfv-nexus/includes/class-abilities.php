<?php
/**
 * TFV Nexus abilities (WordPress Abilities API). Easy MCP AI exposes them as
 * MCP tools named `wp_ability_tfv_nexus_<name>`.
 *
 * @package TFV\Nexus
 */

namespace TFV\Nexus;

use TFV\Nexus\Blocks\Block_Mutator;
use TFV\Nexus\Blocks\Block_Policy;
use TFV\Nexus\Blocks\Block_Safety;
use TFV\Nexus\Blocks\Block_Store;
use TFV\Nexus\Guard\Content_Lint;
use TFV\Nexus\Guard\Editability_Guard;

defined( 'ABSPATH' ) || exit;

/**
 * Registers and runs the abilities.
 */
final class Abilities {

	const CATEGORY = 'tfv-nexus';

	const OPS = array( 'update-attrs', 'update-html', 'replace-block', 'remove-block', 'wrap-in-group', 'unwrap-group', 'insert-child', 'duplicate', 'move' );

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'wp_abilities_api_categories_init', array( __CLASS__, 'register_category' ) );
		add_action( 'wp_abilities_api_init', array( __CLASS__, 'register' ) );
	}

	/**
	 * Category.
	 */
	public static function register_category() {
		if ( function_exists( 'wp_register_ability_category' ) ) {
			wp_register_ability_category(
				self::CATEGORY,
				array(
					'label'       => __( 'TFV Nexus', 'tfv-nexus' ),
					'description' => __( 'Platform status, editability guard and block tree editing for AI agents.', 'tfv-nexus' ),
				)
			);
		}
	}

	/**
	 * Ability definitions of the active modules.
	 *
	 * @return array
	 */
	public static function definitions() {
		$defs = array(
			'get-status' => array(
				'label'       => __( 'Get platform status', 'tfv-nexus' ),
				'description' => __( 'Read-only. Versions, active Nexus modules, the MCP ability profile and the skills served. Call it once at the start of a session.', 'tfv-nexus' ),
				'readonly'    => true,
				'properties'  => array(),
				'required'    => array(),
			),
		);
		if ( Modules::active( 'editability-guard' ) ) {
			$defs['lint-content']     = array(
				'label'       => __( 'Lint block markup', 'tfv-nexus' ),
				'description' => __( 'Read-only. Checks block markup BEFORE you write it with a general tool (wp_update_post, wp_update_post_blocks, wp_update_template …) and lists what the customer could not edit by hand: Custom HTML, classic content, <style>/<script>, !important, per-block CSS, hard-coded colors. Writes with such findings are paused for a person to approve.', 'tfv-nexus' ),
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
				'label'       => __( 'Get editability guard report', 'tfv-nexus' ),
				'description' => __( 'Read-only. Editability score recorded after each successful MCP write to a page, post, template or template part, newest first, and the posts that are below 100. Call it before you report a task as done.', 'tfv-nexus' ),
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
			$defs['edit-block-tree'] = array(
				'label'       => __( 'Edit block tree', 'tfv-nexus' ),
				'description' => __( 'One structural change to the blocks of a page, post, template or template part, saved as one revision. op: update-attrs {attributes}, update-html {innerHTML}, replace-block {block}, remove-block, wrap-in-group {wrapper?}, unwrap-group, insert-child {block, position?}, duplicate, move {destination, count?}. path addresses the block as in tfv-studio/get-page-outline ("2.1" or [2,1]). A block is {name, attributes?, innerHTML?, innerBlocks?}; static core blocks need innerHTML, TFV blocks only attributes. Custom HTML and Classic blocks are refused. Use dry_run:true first: it validates, returns the editability lint of the result and writes nothing. Pass if_match (revision_id from the last result) to fail instead of overwriting someone else\'s edit.', 'tfv-nexus' ),
				'readonly'    => false,
				'properties'  => array(
					'post_id'            => array(
						'type'        => 'integer',
						'description' => 'ID of the page, post, template or template part.',
					),
					'op'                 => array(
						'type' => 'string',
						'enum' => self::OPS,
					),
					'path'               => array(
						'description' => 'Block path: "2.1" or [2,1].',
					),
					'attributes'         => array( 'type' => 'object' ),
					'innerHTML'          => array( 'type' => 'string' ),
					'block'              => array( 'type' => 'object' ),
					'wrapper'            => array( 'type' => 'object' ),
					'position'           => array(
						'description' => 'insert-child: "start", "end" (default) or an index.',
					),
					'destination'        => array(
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
				'required'    => array( 'post_id', 'op', 'path' ),
			);
		}
		return $defs;
	}

	/**
	 * Register with the Abilities API.
	 */
	public static function register() {
		if ( ! function_exists( 'wp_register_ability' ) ) {
			return;
		}
		foreach ( self::definitions() as $name => $def ) {
			$args = array();
			if ( $def['properties'] ) {
				// Abilities without parameters must not declare an input schema, otherwise a call without input fails validation.
				$args['input_schema'] = array(
					'type'                 => 'object',
					'properties'           => $def['properties'],
					'required'             => $def['required'],
					'additionalProperties' => false,
				);
			}
			wp_register_ability(
				'tfv-nexus/' . $name,
				$args + array(
					'label'               => $def['label'],
					'description'         => $def['description'],
					'category'            => self::CATEGORY,
					'output_schema'       => array(
						'type'                 => 'object',
						'additionalProperties' => true,
					),
					'execute_callback'    => static function ( $input = array() ) use ( $name ) {
						return Abilities::run( $name, is_array( $input ) ? $input : array() );
					},
					'permission_callback' => static function ( $input = array() ) use ( $name ) {
						return Abilities::can( $name, is_array( $input ) ? $input : array() );
					},
					'meta'                => array(
						'show_in_rest' => true,
						'annotations'  => array(
							'readonly'    => $def['readonly'],
							'destructive' => false,
							'idempotent'  => $def['readonly'],
						),
						'mcp'          => array(
							'public' => true,
							'type'   => 'tool',
						),
					),
				)
			);
		}
	}

	/**
	 * Permission check. Everything runs as the connected WordPress user.
	 *
	 * @param string $name  Ability.
	 * @param array  $input Input.
	 * @return bool
	 */
	public static function can( $name, array $input ) {
		if ( 'edit-block-tree' === $name ) {
			$post_id = isset( $input['post_id'] ) ? absint( $input['post_id'] ) : 0;
			return $post_id && current_user_can( 'edit_post', $post_id );
		}
		return current_user_can( 'edit_posts' );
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
				return Plugin::status();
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
		}
		return new \WP_Error( 'tfv_nexus_unknown_ability', __( 'Unknown ability.', 'tfv-nexus' ), array( 'status' => 404 ) );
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
	 * Run one block tree operation.
	 *
	 * @param array $input Ability input.
	 * @return array|\WP_Error
	 */
	private static function edit_block_tree( array $input ) {
		$post_id = isset( $input['post_id'] ) ? absint( $input['post_id'] ) : 0;
		$post    = $post_id ? get_post( $post_id ) : null;
		if ( ! $post ) {
			return new \WP_Error( 'post_not_found', __( 'Post not found.', 'tfv-nexus' ), array( 'status' => 404 ) );
		}
		$op = isset( $input['op'] ) ? (string) $input['op'] : '';
		if ( ! in_array( $op, self::OPS, true ) ) {
			return new \WP_Error( 'invalid_op', __( 'Unknown operation.', 'tfv-nexus' ), array( 'status' => 400 ) );
		}
		$path = self::parse_path( isset( $input['path'] ) ? $input['path'] : null );
		if ( null === $path ) {
			return new \WP_Error( 'invalid_path', __( 'path must look like "2.1" or [2,1].', 'tfv-nexus' ), array( 'status' => 400 ) );
		}
		$params = array_intersect_key( $input, array_flip( array( 'attributes', 'innerHTML', 'block', 'wrapper', 'position', 'count', 'allow_bound_writes' ) ) );
		if ( isset( $input['destination'] ) ) {
			$params['destination'] = self::parse_path( $input['destination'] );
			if ( null === $params['destination'] ) {
				return new \WP_Error( 'invalid_path', __( 'destination must look like "0" or [3,0].', 'tfv-nexus' ), array( 'status' => 400 ) );
			}
		}

		$policy  = new Block_Policy();
		$store   = new Block_Store( $policy, new Block_Safety() );
		$mutator = new Block_Mutator( $store, $policy );
		$dry_run = ! empty( $input['dry_run'] );
		$current = $store->get_latest_revision_id( $post_id );
		if ( isset( $input['if_match'] ) && (int) $input['if_match'] !== $current ) {
			return new \WP_Error(
				'stale_revision',
				__( 'The post has changed since you read it. Read the outline again and retry.', 'tfv-nexus' ),
				array(
					'status'            => 412,
					'expected_revision' => (int) $input['if_match'],
					'current_revision'  => $current,
				)
			);
		}

		// Always simulate first: the result must not make the page less editable.
		$before = Content_Lint::scan( $post->post_content );
		$after  = self::lint_after( $post, $op, $path, $params, $mutator );
		if ( is_wp_error( $after ) ) {
			return $after;
		}
		$new_findings = array_values(
			array_filter(
				$after,
				static function ( $finding ) use ( $before ) {
					return ! in_array( $finding['code'], wp_list_pluck( $before, 'code' ), true );
				}
			)
		);
		if ( ! $dry_run && Content_Lint::blocking( $new_findings ) ) {
			return new \WP_Error(
				'tfv_nexus_not_editable',
				__( 'This change would add content the customer cannot edit in the editor. Nothing was saved.', 'tfv-nexus' ),
				array(
					'status'   => 400,
					'findings' => $new_findings,
				)
			);
		}

		$result = $mutator->mutate( $post_id, $op, $path, $params, $dry_run );
		if ( is_wp_error( $result ) ) {
			return $result;
		}
		$result['current_revision_id'] = $dry_run ? $current : $result['revision_id'];
		$result['editability']         = array(
			'new_findings' => $new_findings,
			'ok'           => ! Content_Lint::blocking( $new_findings ),
		);
		if ( ! $dry_run && class_exists( '\\TFV\\Studio\\Editability' ) ) {
			$audit = \TFV\Studio\Editability::audit( array( 'post_id' => $post_id ) );
			if ( is_array( $audit ) ) {
				$result['editability']['score']  = $audit['score'];
				$result['editability']['counts'] = $audit['counts'];
			}
		}
		return $result;
	}

	/**
	 * Lint the content an operation would produce, without saving.
	 *
	 * @param \WP_Post      $post    Post.
	 * @param string        $op      Operation.
	 * @param int[]         $path    Path.
	 * @param array         $params  Parameters.
	 * @param Block_Mutator $mutator Mutator.
	 * @return array|\WP_Error Findings.
	 */
	private static function lint_after( $post, $op, array $path, array $params, Block_Mutator $mutator ) {
		$dry = $mutator->mutate( $post->ID, $op, $path, $params, true );
		if ( is_wp_error( $dry ) ) {
			return $dry;
		}
		// The dry run validates but does not return the tree; lint what the call brings in.
		$incoming = '';
		foreach ( array( 'innerHTML' ) as $key ) {
			if ( isset( $params[ $key ] ) && is_string( $params[ $key ] ) ) {
				$incoming .= $params[ $key ];
			}
		}
		foreach ( array( 'block', 'wrapper' ) as $key ) {
			if ( isset( $params[ $key ] ) && is_array( $params[ $key ] ) ) {
				$incoming .= self::def_markup( $params[ $key ] );
			}
		}
		if ( isset( $params['attributes'] ) && is_array( $params['attributes'] ) ) {
			$incoming .= '<!-- wp:group ' . wp_json_encode( $params['attributes'] ) . ' /-->';
		}
		$findings = Content_Lint::scan( $incoming );
		// A fragment without block comments is not "classic content" here: it is the markup of one block.
		return array_values(
			array_filter(
				$findings,
				static function ( $finding ) use ( $incoming ) {
					return 'classic_content' !== $finding['code'] || false !== strpos( $incoming, 'wp:freeform' );
				}
			)
		);
	}

	/**
	 * Rough block markup of a block definition, for linting only.
	 *
	 * @param array $def   Block definition.
	 * @param int   $depth Depth.
	 * @return string
	 */
	private static function def_markup( array $def, $depth = 0 ) {
		$name  = isset( $def['name'] ) && is_string( $def['name'] ) ? $def['name'] : 'core/group';
		$short = 0 === strpos( $name, 'core/' ) ? substr( $name, 5 ) : $name;
		$out   = '<!-- wp:' . $short . ' ' . wp_json_encode( isset( $def['attributes'] ) && is_array( $def['attributes'] ) ? $def['attributes'] : array() ) . ' -->';
		$out  .= isset( $def['innerHTML'] ) && is_string( $def['innerHTML'] ) ? $def['innerHTML'] : '';
		if ( $depth < Block_Store::MAX_BLOCK_DEPTH && ! empty( $def['innerBlocks'] ) && is_array( $def['innerBlocks'] ) ) {
			foreach ( $def['innerBlocks'] as $child ) {
				if ( is_array( $child ) ) {
					$out .= self::def_markup( $child, $depth + 1 );
				}
			}
		}
		return $out . '<!-- /wp:' . $short . ' -->';
	}
}
