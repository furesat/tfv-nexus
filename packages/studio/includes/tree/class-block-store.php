<?php
/**
 * Storage and validation behind the block tree mutator.
 *
 * Block MCP's mutator talks to a large Block_CRUD/Block_Writer pair that needs
 * GravityKit Foundation. This class gives the mutator the same methods on top
 * of plain WordPress. Methods marked "Ported" keep the Block MCP logic
 * (wordpress-plugin/gk-block-mcp, commit 174acf0, GPL-2.0-or-later); the rest
 * is TFV code. See THIRD-PARTY-NOTICES.md.
 *
 * @package TFV\Studio
 */

namespace TFV\Studio\Tree;

defined( 'ABSPATH' ) || exit;

/**
 * Builds, validates and saves block trees.
 */
final class Block_Store {

	const CONTAINER_TAGS  = array( 'div', 'section', 'aside', 'main', 'header', 'footer', 'article' );
	const MAX_BLOCK_DEPTH = 32;
	const HTML_SOURCES    = array( 'html', 'rich-text', 'text', 'attribute', 'query', 'children', 'node' );

	/**
	 * Block policy.
	 *
	 * @var Block_Policy
	 */
	private $policy;

	/**
	 * Static-markup safety check.
	 *
	 * @var Block_Safety
	 */
	private $safety;

	/**
	 * Constructor.
	 *
	 * @param Block_Policy $policy Block policy.
	 * @param Block_Safety $safety Safety check.
	 */
	public function __construct( Block_Policy $policy, Block_Safety $safety ) {
		$this->policy = $policy;
		$this->safety = $safety;
	}

	/**
	 * Parse content the way TFV Dynamic Studio does: the blank lines between
	 * top-level blocks are not blocks, so a path means the same in every tool.
	 *
	 * @param string $content Post content.
	 * @return array
	 */
	public function parse_blocks( $content ) {
		return array_values(
			array_filter(
				parse_blocks( (string) $content ),
				static function ( $block ) {
					return null !== $block['blockName'] || '' !== trim( (string) $block['innerHTML'] );
				}
			)
		);
	}

	/**
	 * Rate limiting is left to Easy MCP AI, which limits every tool call.
	 *
	 * @param int    $post_id Post ID.
	 * @param string $type    Operation type.
	 * @return true
	 */
	public function check_rate_limit( $post_id, $type = 'write' ) {
		unset( $post_id, $type );
		return true;
	}

	/**
	 * See check_rate_limit().
	 *
	 * @param int    $post_id Post ID.
	 * @param string $type    Operation type.
	 */
	public function record_rate_limit( $post_id, $type = 'write' ) {
		unset( $post_id, $type );
	}

	/**
	 * Key of the stable block reference in a block's metadata. Agents address
	 * a block by it instead of by its path, which shifts when blocks above it
	 * are added or removed. Invisible to the customer; the editor keeps it.
	 */
	const REF_KEY = 'tfvRef';

	/**
	 * A new reference.
	 *
	 * @return string
	 */
	public static function new_ref() {
		return 'r' . substr( md5( uniqid( (string) wp_rand(), true ) ), 0, 8 );
	}

	/**
	 * Give every block that has none a reference.
	 *
	 * @param array $blocks Blocks, by reference.
	 */
	public function assign_missing_refs_recursive( &$blocks ) {
		self::refs( $blocks, false );
	}

	/**
	 * Give every block a new reference (copies must not share one).
	 *
	 * @param array $blocks Blocks, by reference.
	 */
	public function assign_fresh_refs_recursive( &$blocks ) {
		self::refs( $blocks, true );
	}

	/**
	 * Walk and set references.
	 *
	 * @param array $blocks Blocks, by reference.
	 * @param bool  $fresh  Overwrite existing ones.
	 */
	private static function refs( &$blocks, $fresh ) {
		foreach ( $blocks as &$block ) {
			if ( ! is_array( $block ) || empty( $block['blockName'] ) ) {
				continue;
			}
			if ( ! isset( $block['attrs'] ) || ! is_array( $block['attrs'] ) ) {
				$block['attrs'] = array();
			}
			if ( $fresh || empty( $block['attrs']['metadata'][ self::REF_KEY ] ) ) {
				$block['attrs']['metadata'][ self::REF_KEY ] = self::new_ref();
			}
			if ( ! empty( $block['innerBlocks'] ) ) {
				self::refs( $block['innerBlocks'], $fresh );
			}
		}
		unset( $block );
	}

	/**
	 * Path of the block with this reference.
	 *
	 * @param array  $blocks Blocks as Block_Store::parse_blocks() returns them.
	 * @param string $ref    Reference.
	 * @param array  $prefix Path so far.
	 * @return int[]|null
	 */
	public static function find_ref( array $blocks, $ref, array $prefix = array() ) {
		foreach ( array_values( $blocks ) as $i => $block ) {
			if ( isset( $block['attrs']['metadata'][ self::REF_KEY ] ) && $block['attrs']['metadata'][ self::REF_KEY ] === $ref ) {
				return array_merge( $prefix, array( $i ) );
			}
			if ( ! empty( $block['innerBlocks'] ) ) {
				$found = self::find_ref( $block['innerBlocks'], $ref, array_merge( $prefix, array( $i ) ) );
				if ( null !== $found ) {
					return $found;
				}
			}
		}
		return null;
	}

	/**
	 * Attributes are not derived from markup here, so no block is treated as
	 * dual-storage; update-html replaces the markup and leaves attributes as they are.
	 *
	 * @param string $block_name Block name.
	 * @return bool
	 */
	public function is_block_dual_storage( $block_name ) {
		unset( $block_name );
		return false;
	}

	/**
	 * See is_block_dual_storage().
	 *
	 * @param string $block_name    Block name.
	 * @param array  $current_attrs Current attributes.
	 * @param string $inner_html    New markup.
	 * @return null
	 */
	public function auto_derive_dual_attributes( $block_name, $current_attrs, $inner_html ) {
		unset( $block_name, $current_attrs, $inner_html );
		return null;
	}

	/**
	 * See is_block_dual_storage().
	 *
	 * @param string $block_name Block name.
	 * @return \WP_Error
	 */
	public function dual_storage_error( $block_name ) {
		return new \WP_Error(
			'dual_storage_requires_both',
			/* translators: %s: block name */
			sprintf( __( 'Block "%s" needs attributes and innerHTML together. Use replace-block.', 'tfv-dynamic-studio' ), $block_name ),
			array( 'status' => 400 )
		);
	}

	/**
	 * Refuse to overwrite attributes that a block binding fills in. Ported.
	 *
	 * @param array $attributes         Attributes to write.
	 * @param mixed $block_attrs        Current block attributes.
	 * @param bool  $allow_bound_writes Skip the guard.
	 * @return \WP_Error|null
	 */
	public function reject_bound_write( array $attributes, $block_attrs, $allow_bound_writes ) {
		if ( $allow_bound_writes || empty( $attributes ) || ! is_array( $block_attrs ) ) {
			return null;
		}
		$bindings = isset( $block_attrs['metadata']['bindings'] ) && is_array( $block_attrs['metadata']['bindings'] )
			? $block_attrs['metadata']['bindings']
			: array();
		if ( empty( $bindings ) ) {
			return null;
		}
		$blocked = array();
		foreach ( array_keys( $attributes ) as $attr_key ) {
			if ( 'metadata' !== $attr_key && isset( $bindings[ $attr_key ] ) ) {
				$blocked[] = $attr_key;
			}
		}
		if ( empty( $blocked ) ) {
			return null;
		}
		return new \WP_Error(
			'bound_attribute',
			sprintf(
				/* translators: %s: comma-separated list of bound attribute names */
				__( 'Cannot overwrite bound attribute(s): %s. These are resolved dynamically from a binding source. Pass allow_bound_writes:true to force the update.', 'tfv-dynamic-studio' ),
				implode( ', ', $blocked )
			),
			array(
				'status'           => 400,
				'bound_attributes' => $blocked,
			)
		);
	}

	/**
	 * Markup as an editor would store it. Ported.
	 *
	 * @param string $html Markup.
	 * @return string
	 */
	public static function sanitize_inner_html( $html ) {
		$html = wp_kses_post( (string) $html );
		return (string) preg_replace( '#<!--\s*/?\s*wp:.*?-->#is', '', $html );
	}

	/**
	 * Merge attributes and/or replace markup on one parsed block. Ported, without
	 * Block MCP's HTML auto-transform: a static block whose attributes change gets
	 * the stale-markup warning instead.
	 *
	 * @param array       $block      Parsed block, by reference.
	 * @param array       $attributes Attributes to merge.
	 * @param string|null $inner_html New markup or null.
	 * @param array|null  $warnings   Collected warnings, by reference.
	 */
	public function apply_block_update_in_place( &$block, $attributes, $inner_html, &$warnings = null ) {
		$block_name = isset( $block['blockName'] ) ? (string) $block['blockName'] : '';

		if ( ! empty( $attributes ) ) {
			$existing_attrs = isset( $block['attrs'] ) && is_array( $block['attrs'] ) ? $block['attrs'] : array();
			if ( isset( $attributes['metadata'] ) && is_array( $attributes['metadata'] ) ) {
				$existing_meta          = isset( $existing_attrs['metadata'] ) && is_array( $existing_attrs['metadata'] )
					? $existing_attrs['metadata']
					: array();
				$attributes['metadata'] = array_merge( $existing_meta, $attributes['metadata'] );
			}
			$block['attrs']  = array_merge( $existing_attrs, $attributes );
			$safety_warnings = $this->safety->check_mutation( $block_name, array_keys( $attributes ), null !== $inner_html );
			if ( is_array( $warnings ) && ! empty( $safety_warnings ) ) {
				$warnings = array_merge( $warnings, $safety_warnings );
			}
		}

		if ( null !== $inner_html ) {
			$block['innerHTML'] = self::sanitize_inner_html( $inner_html );
			if ( ! empty( $block['innerBlocks'] ) ) {
				$block['innerContent'] = self::wrapper_inner_content( $block['innerHTML'], count( $block['innerBlocks'] ) );
			} else {
				$block['innerContent'] = array( $block['innerHTML'] );
			}
		}
	}

	/**
	 * Check a block name against the registry and the block policy.
	 *
	 * @param string $block_name Block name.
	 * @return array { error: \WP_Error|null, warnings: array }
	 */
	public function validate_block_def( $block_name ) {
		$warnings = array();
		if ( ! is_string( $block_name ) || '' === $block_name || ! \WP_Block_Type_Registry::get_instance()->is_registered( $block_name ) ) {
			return array(
				'error'    => new \WP_Error(
					'invalid_block',
					/* translators: %s: block name */
					sprintf( __( 'Block "%s" is not registered on this site. List the block types first.', 'tfv-dynamic-studio' ), is_string( $block_name ) ? $block_name : '' ),
					array( 'status' => 400 )
				),
				'warnings' => $warnings,
			);
		}
		$score = $this->policy->get_block_score( $block_name );
		if ( 'legacy' === $score['tier'] ) {
			return array(
				'error'    => new \WP_Error(
					'legacy_block',
					/* translators: 1: block name, 2: reason */
					sprintf( __( 'Block "%1$s" is not allowed: %2$s', 'tfv-dynamic-studio' ), $block_name, $score['reason'] ),
					array(
						'status'                => 400,
						'suggested_replacement' => $this->policy->get_replacement( $block_name ),
					)
				),
				'warnings' => $warnings,
			);
		}
		if ( 'avoid' === $score['tier'] ) {
			$warnings[] = array(
				'block'                 => $block_name,
				'message'               => $score['reason'],
				'suggested_replacement' => $this->policy->get_replacement( $block_name ),
			);
		}
		return array(
			'error'    => null,
			'warnings' => $warnings,
		);
	}

	/**
	 * A static block that keeps attributes in its markup needs that markup. Ported.
	 *
	 * @param string $block_name       Block name.
	 * @param array  $attrs            Attributes of the new block.
	 * @param bool   $has_inner_html   Markup was given.
	 * @param bool   $has_inner_blocks Children were given.
	 * @return \WP_Error|null
	 */
	public function require_inner_html_for_source_bound_attrs( $block_name, array $attrs, $has_inner_html, $has_inner_blocks ) {
		if ( $has_inner_html || $has_inner_blocks || empty( $attrs ) ) {
			return null;
		}
		$block_type = \WP_Block_Type_Registry::get_instance()->get_registered( $block_name );
		if ( ! $block_type ) {
			return null;
		}
		$type_attrs = isset( $block_type->attributes ) && is_array( $block_type->attributes ) ? $block_type->attributes : array();
		$missing    = array();
		foreach ( $type_attrs as $attr_name => $attr_def ) {
			if ( ! is_array( $attr_def ) || empty( $attr_def['source'] ) || ! in_array( $attr_def['source'], self::HTML_SOURCES, true ) ) {
				continue;
			}
			if ( array_key_exists( $attr_name, $attrs ) ) {
				$missing[] = $attr_name;
			}
		}
		if ( empty( $missing ) ) {
			return null;
		}
		return new \WP_Error(
			'inner_html_required',
			sprintf(
				/* translators: 1: block name, 2: comma-separated attribute names */
				__( 'Block "%1$s" stores attribute(s) [%2$s] in HTML markup. Without innerHTML the editor reports invalid content. Include innerHTML with the same content (for example "<p>…</p>" for core/paragraph).', 'tfv-dynamic-studio' ),
				$block_name,
				implode( ', ', $missing )
			),
			array(
				'status'                  => 400,
				'block'                   => $block_name,
				'source_bound_attributes' => $missing,
			)
		);
	}

	/**
	 * Build a parsed block (with children, any depth) from a definition
	 * { name, attributes?, innerHTML?, innerBlocks? }. Ported.
	 *
	 * @param array $block_def Definition.
	 * @param array $warnings  Collected warnings, by reference.
	 * @return array|\WP_Error
	 */
	public function build_block_from_def( array $block_def, array &$warnings ) {
		$name       = isset( $block_def['name'] ) ? $block_def['name'] : '';
		$validation = $this->validate_block_def( $name );
		if ( $validation['error'] ) {
			return $validation['error'];
		}
		$warnings = array_merge( $warnings, $validation['warnings'] );

		$attrs      = isset( $block_def['attributes'] ) && is_array( $block_def['attributes'] ) ? $block_def['attributes'] : array();
		$inner_html = isset( $block_def['innerHTML'] ) ? self::sanitize_inner_html( $block_def['innerHTML'] ) : '';
		$children   = array();

		$required = $this->require_inner_html_for_source_bound_attrs( $name, $attrs, '' !== $inner_html, ! empty( $block_def['innerBlocks'] ) );
		if ( is_wp_error( $required ) ) {
			return $required;
		}

		if ( ! empty( $block_def['innerBlocks'] ) && is_array( $block_def['innerBlocks'] ) ) {
			foreach ( $block_def['innerBlocks'] as $child_def ) {
				if ( ! is_array( $child_def ) ) {
					return new \WP_Error( 'invalid_block', __( 'Every inner block must be an object with a "name".', 'tfv-dynamic-studio' ), array( 'status' => 400 ) );
				}
				$child = $this->build_block_from_def( $child_def, $warnings );
				if ( is_wp_error( $child ) ) {
					return $child;
				}
				$children[] = $child;
			}
		}

		if ( ! empty( $children ) ) {
			return array(
				'blockName'    => $name,
				'attrs'        => $attrs,
				'innerHTML'    => '',
				'innerContent' => self::wrapper_inner_content( $inner_html, count( $children ) ),
				'innerBlocks'  => $children,
			);
		}

		return array(
			'blockName'    => $name,
			'attrs'        => $attrs,
			'innerHTML'    => $inner_html,
			'innerContent' => '' !== (string) $inner_html ? array( $inner_html ) : array(),
			'innerBlocks'  => array(),
		);
	}

	/**
	 * Split wrapper markup around its children. Ported.
	 *
	 * @param string $inner_html  Wrapper markup.
	 * @param int    $child_count Number of children.
	 * @return array
	 */
	public static function wrapper_inner_content( $inner_html, $child_count ) {
		$first_close = '' === (string) $inner_html ? false : strpos( $inner_html, '>' );
		if ( false === $first_close ) {
			return array_fill( 0, $child_count, null );
		}
		$inner_content = array( substr( $inner_html, 0, $first_close + 1 ) );
		for ( $i = 0; $i < $child_count; $i++ ) {
			$inner_content[] = null;
		}
		$inner_content[] = substr( $inner_html, $first_close + 1 );
		return $inner_content;
	}

	/**
	 * Deepest nesting level of a tree. Ported.
	 *
	 * @param array $blocks       Blocks.
	 * @param int   $depth_so_far Depth above.
	 * @return int
	 */
	public static function tree_depth( array $blocks, int $depth_so_far = 0 ): int {
		if ( $depth_so_far > self::MAX_BLOCK_DEPTH || empty( $blocks ) ) {
			return $depth_so_far;
		}
		$max = $depth_so_far;
		foreach ( $blocks as $block ) {
			if ( ! is_array( $block ) ) {
				continue;
			}
			$child_depth = $depth_so_far + 1;
			if ( ! empty( $block['innerBlocks'] ) && is_array( $block['innerBlocks'] ) ) {
				$child_depth = self::tree_depth( $block['innerBlocks'], $depth_so_far + 1 );
			}
			$max = max( $max, $child_depth );
		}
		return $max;
	}

	/**
	 * Newest revision of a post, 0 when it has none. Ported.
	 *
	 * @param int $post_id Post ID.
	 * @return int
	 */
	public function get_latest_revision_id( $post_id ) {
		$revisions = wp_get_post_revisions(
			$post_id,
			array(
				'posts_per_page' => 1,
				'orderby'        => 'ID',
				'order'          => 'DESC',
			)
		);
		return is_array( $revisions ) && ! empty( $revisions ) ? (int) key( $revisions ) : 0;
	}

	/**
	 * Open batch: { post_id, original, content } or null.
	 *
	 * @var array|null
	 */
	private $batch = null;

	/**
	 * Start collecting operations on a post; nothing is written until commit().
	 *
	 * @param int $post_id Post ID.
	 * @return bool False when the post does not exist.
	 */
	public function begin( $post_id ) {
		$post = get_post( $post_id );
		if ( ! $post ) {
			return false;
		}
		$this->batch = array(
			'post_id'  => (int) $post_id,
			'original' => (string) $post->post_content,
			'content'  => (string) $post->post_content,
		);
		return true;
	}

	/**
	 * Content as it stands after the collected operations.
	 *
	 * @return string
	 */
	public function pending_content() {
		return $this->batch ? $this->batch['content'] : '';
	}

	/**
	 * The post an operation works on: inside a batch it carries the content
	 * of the operations before it.
	 *
	 * @param int $post_id Post ID.
	 * @return \WP_Post|null
	 */
	public function load_post( $post_id ) {
		$post = get_post( $post_id );
		if ( ! $post ) {
			return null;
		}
		if ( $this->batch && $this->batch['post_id'] === (int) $post_id ) {
			$post               = clone $post;
			$post->post_content = $this->batch['content'];
		}
		return $post;
	}

	/**
	 * Take the result of one operation. Inside a batch it is kept in memory;
	 * otherwise it is saved as one revision.
	 *
	 * @param int         $post_id  Post ID.
	 * @param array       $blocks   Parsed blocks.
	 * @param string|null $expected post_content the mutation started from.
	 * @return array|\WP_Error { before_revision_id, revision_id }
	 */
	public function save_blocks( $post_id, array $blocks, $expected = null ) {
		$depth = self::tree_depth( $blocks );
		if ( $depth > self::MAX_BLOCK_DEPTH ) {
			return new \WP_Error(
				'block_depth_exceeded',
				/* translators: 1: max depth, 2: actual depth */
				sprintf( __( 'Block tree exceeds the maximum nesting depth (%1$d levels, got %2$d).', 'tfv-dynamic-studio' ), self::MAX_BLOCK_DEPTH, $depth ),
				array( 'status' => 400 )
			);
		}
		$content = implode( "\n\n", array_map( 'serialize_block', $blocks ) );
		if ( $this->batch && $this->batch['post_id'] === (int) $post_id ) {
			$this->batch['content'] = $content;
			return array(
				'before_revision_id' => null,
				'revision_id'        => null,
			);
		}
		return $this->write( $post_id, $content, $expected );
	}

	/**
	 * Save the collected operations as one revision, or drop them.
	 *
	 * @param bool $save False to drop the batch (dry run, error).
	 * @return array|\WP_Error { before_revision_id, revision_id, changed }
	 */
	public function commit( $save = true ) {
		$batch       = $this->batch;
		$this->batch = null;
		if ( ! $batch ) {
			return new \WP_Error( 'tfv_studio_no_batch', __( 'No operation was started.', 'tfv-dynamic-studio' ), array( 'status' => 500 ) );
		}
		$current = $this->get_latest_revision_id( $batch['post_id'] );
		if ( ! $save || $batch['content'] === $batch['original'] ) {
			return array(
				'before_revision_id' => $current,
				'revision_id'        => $current,
				'changed'            => false,
			);
		}
		$result = $this->write( $batch['post_id'], $batch['content'], $batch['original'] );
		if ( ! is_wp_error( $result ) ) {
			$result['changed'] = true;
		}
		return $result;
	}

	/**
	 * Write content as one revision, unless the post changed in between.
	 *
	 * @param int         $post_id  Post ID.
	 * @param string      $content  New content.
	 * @param string|null $expected post_content the change started from.
	 * @return array|\WP_Error
	 */
	private function write( $post_id, $content, $expected ) {
		$current = get_post( $post_id );
		if ( ! $current ) {
			return new \WP_Error( 'post_not_found', __( 'Post not found.', 'tfv-dynamic-studio' ), array( 'status' => 404 ) );
		}
		if ( null !== $expected && $current->post_content !== $expected ) {
			return new \WP_Error( 'stale_revision', __( 'The post changed while this edit was prepared. Read the outline again and retry.', 'tfv-dynamic-studio' ), array( 'status' => 412 ) );
		}
		$before = $this->get_latest_revision_id( $post_id );
		$saved  = wp_update_post(
			wp_slash(
				array(
					'ID'           => $post_id,
					'post_content' => $content,
				)
			),
			true
		);
		if ( is_wp_error( $saved ) ) {
			return $saved;
		}
		return array(
			'before_revision_id' => $before,
			'revision_id'        => $this->get_latest_revision_id( $post_id ),
		);
	}
}
