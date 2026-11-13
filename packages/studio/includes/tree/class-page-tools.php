<?php
/**
 * Page-level block tools: insert a pattern, name the sections of a page.
 *
 * The insert_pattern() method follows Block MCP's Block_Writer::insert_pattern()
 * (wordpress-plugin/gk-block-mcp, commit 174acf0, GPL-2.0-or-later): pattern
 * lookup in the registry or by synced-pattern ID, a `core/block` reference for
 * a synced insert, an inline copy otherwise. Saving, the block policy and the
 * editability check are TFV code. See THIRD-PARTY-NOTICES.md.
 *
 * The name_sections() method is TFV code. The idea of labelling container blocks
 * for the List View comes from the WordPress AI plugin ("Block Container Label
 * Generation"); here the label is taken from the section's own heading, so no
 * AI provider is needed.
 *
 * @package TFV\Studio
 */

namespace TFV\Studio\Tree;

use TFV\Studio\Guard\Content_Lint;

defined( 'ABSPATH' ) || exit;

/**
 * Pattern insertion and section names.
 */
final class Page_Tools {

	const NAME_LENGTH = 48;

	/**
	 * Insert a registered pattern or a synced pattern into a post.
	 *
	 * @param array $input post_id, pattern, position?, synced?, dry_run?, if_match?.
	 * @return array|\WP_Error
	 */
	public static function insert_pattern( array $input ) {
		$post_id = isset( $input['post_id'] ) ? absint( $input['post_id'] ) : 0;
		$pattern = isset( $input['pattern'] ) ? trim( (string) $input['pattern'] ) : '';
		$dry_run = ! empty( $input['dry_run'] );
		$policy  = new Block_Policy();
		$store   = new Block_Store( $policy, new Block_Safety() );
		if ( ! $store->begin( $post_id ) ) {
			return new \WP_Error( 'post_not_found', __( 'Post not found.', 'tfv-dynamic-studio' ), array( 'status' => 404 ) );
		}
		$stale = self::check_if_match( $store, $post_id, $input );
		if ( is_wp_error( $stale ) ) {
			return $stale;
		}

		$synced = false;
		if ( is_numeric( $pattern ) ) {
			$pattern_post = get_post( (int) $pattern );
			if ( ! $pattern_post || 'wp_block' !== $pattern_post->post_type || 'publish' !== $pattern_post->post_status || ! current_user_can( 'read_post', $pattern_post->ID ) ) {
				return new \WP_Error( 'pattern_not_found', __( 'Synced pattern not found.', 'tfv-dynamic-studio' ), array( 'status' => 404 ) );
			}
			$title   = $pattern_post->post_title;
			$content = $pattern_post->post_content;
			$synced  = ! isset( $input['synced'] ) || ! empty( $input['synced'] );
		} else {
			$registry = \WP_Block_Patterns_Registry::get_instance();
			if ( '' === $pattern || ! $registry->is_registered( $pattern ) ) {
				return new \WP_Error(
					'pattern_not_found',
					/* translators: %s: pattern name */
					sprintf( __( 'Pattern "%s" is not registered. List the patterns first (tfv-studio/list-patterns, wp_list_patterns).', 'tfv-dynamic-studio' ), $pattern ),
					array( 'status' => 404 )
				);
			}
			$registered = $registry->get_registered( $pattern );
			$title      = isset( $registered['title'] ) ? $registered['title'] : $pattern;
			$content    = isset( $registered['content'] ) ? (string) $registered['content'] : '';
		}

		if ( $synced ) {
			$new_blocks = array(
				array(
					'blockName'    => 'core/block',
					'attrs'        => array( 'ref' => (int) $pattern ),
					'innerHTML'    => '',
					'innerContent' => array(),
					'innerBlocks'  => array(),
				),
			);
		} else {
			$new_blocks = array_values(
				array_filter(
					parse_blocks( $content ),
					static function ( $block ) {
						return ! empty( $block['blockName'] );
					}
				)
			);
			if ( ! $new_blocks ) {
				return new \WP_Error( 'empty_pattern', __( 'Pattern has no block content.', 'tfv-dynamic-studio' ), array( 'status' => 400 ) );
			}
			$refused = self::first_refused_block( $new_blocks, $policy );
			if ( $refused ) {
				return new \WP_Error(
					'legacy_block',
					/* translators: 1: pattern title, 2: block name */
					sprintf( __( 'Pattern "%1$s" contains "%2$s", which the customer cannot edit visually. Choose another pattern or build the section from native blocks.', 'tfv-dynamic-studio' ), $title, $refused ),
					array( 'status' => 400 )
				);
			}
		}

		$blocks   = $store->parse_blocks( $store->pending_content() );
		$count    = count( $blocks );
		$position = isset( $input['position'] ) ? $input['position'] : 'end';
		if ( 'start' === $position ) {
			$index = 0;
		} elseif ( 'end' === $position ) {
			$index = $count;
		} elseif ( is_numeric( $position ) && (int) $position >= 0 ) {
			$index = min( (int) $position, $count );
		} else {
			return new \WP_Error( 'invalid_position', __( 'position must be "start", "end" or the index the first inserted block should have.', 'tfv-dynamic-studio' ), array( 'status' => 400 ) );
		}
		$original = $store->pending_content();
		array_splice( $blocks, $index, 0, $new_blocks );
		$buffered = $store->save_blocks( $post_id, $blocks );
		if ( is_wp_error( $buffered ) ) {
			$store->commit( false );
			return $buffered;
		}

		$new_findings = self::new_findings( $original, $store->pending_content() );
		if ( Content_Lint::blocking( $new_findings ) && ! $dry_run ) {
			$store->commit( false );
			return new \WP_Error(
				'tfv_studio_not_editable',
				__( 'This pattern would add content the customer cannot edit in the editor. Nothing was saved.', 'tfv-dynamic-studio' ),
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
		return self::with_score(
			array(
				'success'             => true,
				'dry_run'             => $dry_run,
				'changed'             => $saved['changed'],
				'inserted'            => array(
					'pattern' => $title,
					'synced'  => $synced,
					'path'    => (string) $index,
					'blocks'  => count( $new_blocks ),
				),
				'before_revision_id'  => $saved['before_revision_id'],
				'revision_id'         => $saved['revision_id'],
				'current_revision_id' => $saved['revision_id'],
				'editability'         => array(
					'ok'           => ! Content_Lint::blocking( $new_findings ),
					'new_findings' => $new_findings,
				),
			),
			$post_id,
			$dry_run
		);
	}

	/**
	 * Give the top-level sections of a post a name for the List View, taken
	 * from their own heading. A named section is one the customer finds.
	 *
	 * @param array $input post_id, overwrite?, dry_run?, if_match?.
	 * @return array|\WP_Error
	 */
	public static function name_sections( array $input ) {
		$post_id   = isset( $input['post_id'] ) ? absint( $input['post_id'] ) : 0;
		$dry_run   = ! empty( $input['dry_run'] );
		$overwrite = ! empty( $input['overwrite'] );
		$store     = new Block_Store( new Block_Policy(), new Block_Safety() );
		if ( ! $store->begin( $post_id ) ) {
			return new \WP_Error( 'post_not_found', __( 'Post not found.', 'tfv-dynamic-studio' ), array( 'status' => 404 ) );
		}
		$stale = self::check_if_match( $store, $post_id, $input );
		if ( is_wp_error( $stale ) ) {
			return $stale;
		}
		$blocks  = $store->parse_blocks( $store->pending_content() );
		$named   = array();
		$kept    = array();
		$skipped = array();
		$used    = array();
		foreach ( $blocks as $index => $block ) {
			$name     = (string) $block['blockName'];
			$existing = isset( $block['attrs']['metadata']['name'] ) ? (string) $block['attrs']['metadata']['name'] : '';
			if ( '' !== $existing && ! $overwrite ) {
				$kept[]            = array(
					'path' => (string) $index,
					'name' => $existing,
				);
				$used[ $existing ] = true;
				continue;
			}
			if ( ! self::supports_renaming( $name ) ) {
				continue;
			}
			$label = self::label_for( $block );
			if ( '' === $label ) {
				// A lone heading, paragraph or image already shows its own text in the List View.
				if ( ! empty( $block['innerBlocks'] ) || 0 === strpos( $name, 'tfv/' ) ) {
					$skipped[] = array(
						'path'   => (string) $index,
						'block'  => $name,
						'reason' => 'No heading or title inside to take a name from. Name it with edit-block-tree update-attrs {metadata:{name}}.',
					);
				}
				continue;
			}
			$unique = $label;
			$suffix = 2;
			while ( isset( $used[ $unique ] ) ) {
				$unique = $label . ' ' . $suffix;
				++$suffix;
			}
			$used[ $unique ] = true;
			$store->apply_block_update_in_place( $blocks[ $index ], array( 'metadata' => array( 'name' => $unique ) ), null );
			$named[] = array(
				'path'  => (string) $index,
				'block' => $name,
				'name'  => $unique,
			);
		}
		if ( $named ) {
			$buffered = $store->save_blocks( $post_id, $blocks );
			if ( is_wp_error( $buffered ) ) {
				$store->commit( false );
				return $buffered;
			}
		}
		$saved = $store->commit( ! $dry_run );
		if ( is_wp_error( $saved ) ) {
			return $saved;
		}
		return array(
			'success'             => true,
			'dry_run'             => $dry_run,
			'changed'             => $saved['changed'],
			'named'               => $named,
			'already_named'       => $kept,
			'skipped'             => $skipped,
			'before_revision_id'  => $saved['before_revision_id'],
			'revision_id'         => $saved['revision_id'],
			'current_revision_id' => $saved['revision_id'],
		);
	}

	/**
	 * Does the block take a custom name in the List View?
	 *
	 * @param string $block_name Block name.
	 * @return bool
	 */
	private static function supports_renaming( $block_name ) {
		$type = \WP_Block_Type_Registry::get_instance()->get_registered( $block_name );
		if ( ! $type ) {
			return false;
		}
		return ! ( is_array( $type->supports ) && array_key_exists( 'renaming', $type->supports ) && false === $type->supports['renaming'] );
	}

	/**
	 * A short name for a section: its own heading attribute, or the first
	 * heading inside it.
	 *
	 * @param array $block Parsed block.
	 * @param int   $depth Depth.
	 * @return string
	 */
	private static function label_for( array $block, $depth = 0 ) {
		$attrs = isset( $block['attrs'] ) && is_array( $block['attrs'] ) ? $block['attrs'] : array();
		if ( $depth > 0 && 'core/heading' === $block['blockName'] ) {
			return self::clean( (string) $block['innerHTML'] );
		}
		if ( 'core/heading' !== $block['blockName'] ) {
			foreach ( array( 'heading', 'title' ) as $key ) {
				if ( isset( $attrs[ $key ] ) && is_string( $attrs[ $key ] ) && '' !== self::clean( $attrs[ $key ] ) ) {
					return self::clean( $attrs[ $key ] );
				}
			}
		}
		if ( $depth < 6 && ! empty( $block['innerBlocks'] ) ) {
			foreach ( $block['innerBlocks'] as $inner ) {
				$label = self::label_for( $inner, $depth + 1 );
				if ( '' !== $label ) {
					return $label;
				}
			}
		}
		return '';
	}

	/**
	 * Plain, short text.
	 *
	 * @param string $text Text or markup.
	 * @return string
	 */
	private static function clean( $text ) {
		$text = trim( (string) preg_replace( '/\s+/', ' ', html_entity_decode( wp_strip_all_tags( $text ), ENT_QUOTES, 'UTF-8' ) ) );
		// Users without unfiltered_html (every administrator on Multisite) get & < > stored as entities,
		// which the List View would show literally. Keep the name free of them.
		$text = trim( (string) preg_replace( '/\s+/', ' ', str_replace( array( '&', '<', '>' ), array( '+', '', '' ), $text ) ) );
		if ( function_exists( 'mb_strlen' ) && mb_strlen( $text ) > self::NAME_LENGTH ) {
			$text = rtrim( mb_substr( $text, 0, self::NAME_LENGTH - 1 ) ) . '…';
		}
		return $text;
	}

	/**
	 * First block (any depth) the block policy refuses.
	 *
	 * @param array        $blocks Parsed blocks.
	 * @param Block_Policy $policy Policy.
	 * @return string Block name or ''.
	 */
	private static function first_refused_block( array $blocks, Block_Policy $policy ) {
		foreach ( $blocks as $block ) {
			if ( empty( $block['blockName'] ) ) {
				continue;
			}
			$score = $policy->get_block_score( $block['blockName'] );
			if ( 'legacy' === $score['tier'] ) {
				return (string) $block['blockName'];
			}
			if ( ! empty( $block['innerBlocks'] ) ) {
				$inner = self::first_refused_block( $block['innerBlocks'], $policy );
				if ( '' !== $inner ) {
					return $inner;
				}
			}
		}
		return '';
	}

	/**
	 * Lint findings the change adds.
	 *
	 * @param string $before Content before.
	 * @param string $after  Content after.
	 * @return array
	 */
	public static function new_findings( $before, $after ) {
		$codes = wp_list_pluck( Content_Lint::scan( $before ), 'code' );
		return array_values(
			array_filter(
				Content_Lint::scan( $after ),
				static function ( $finding ) use ( $codes ) {
					return ! in_array( $finding['code'], $codes, true );
				}
			)
		);
	}

	/**
	 * Refuse when the post changed since the caller read it.
	 *
	 * @param Block_Store $store   Store.
	 * @param int         $post_id Post ID.
	 * @param array       $input   Ability input.
	 * @return true|\WP_Error
	 */
	public static function check_if_match( Block_Store $store, $post_id, array $input ) {
		$current = $store->get_latest_revision_id( $post_id );
		if ( isset( $input['if_match'] ) && (int) $input['if_match'] !== $current ) {
			$store->commit( false );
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
		return true;
	}

	/**
	 * Add the Studio audit score after a real write.
	 *
	 * @param array $response Response.
	 * @param int   $post_id  Post ID.
	 * @param bool  $dry_run  Dry run.
	 * @return array
	 */
	public static function with_score( array $response, $post_id, $dry_run ) {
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
