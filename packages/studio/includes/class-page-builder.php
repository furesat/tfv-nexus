<?php
/**
 * Safe, validated manipulation of block content in posts.
 *
 * @package TFV\Studio
 */

namespace TFV\Studio;

defined( 'ABSPATH' ) || exit;

/**
 * Used by the AI/Abilities layer. Every write:
 *
 * - validates attributes against the registered block schema (unknown
 *   attributes and wrong types are rejected with a helpful message),
 * - sanitizes strings (wp_kses_post) and URLs (esc_url_raw),
 * - goes through wp_update_post(), so WordPress stores a revision that can
 *   be restored from the editor.
 *
 * Blocks are addressed by a path such as "2" (third top-level block) or
 * "2.0" (its first inner block), as returned by outline().
 */
final class Page_Builder {

	/**
	 * Loads a post the current user may edit.
	 *
	 * @param int $post_id Post ID.
	 * @return \WP_Post|\WP_Error
	 */
	public static function editable_post( $post_id ) {
		$post = get_post( (int) $post_id );
		if ( ! $post || 'trash' === $post->post_status ) {
			return new \WP_Error( 'tfv_not_found', __( 'Post not found.', 'tfv-dynamic-studio' ), array( 'status' => 404 ) );
		}
		if ( ! current_user_can( 'edit_post', $post->ID ) ) {
			return new \WP_Error( 'tfv_forbidden', __( 'You are not allowed to edit this post.', 'tfv-dynamic-studio' ), array( 'status' => 403 ) );
		}
		if ( ! use_block_editor_for_post_type( $post->post_type ) ) {
			return new \WP_Error( 'tfv_no_blocks', __( 'This post type does not use the block editor.', 'tfv-dynamic-studio' ), array( 'status' => 400 ) );
		}
		return $post;
	}

	/**
	 * Parses post content into real blocks (whitespace-only nodes removed at
	 * the top level; inner structures stay untouched for lossless output).
	 *
	 * @param string $content Post content.
	 * @return array
	 */
	public static function parse( $content ) {
		return array_values(
			array_filter(
				parse_blocks( (string) $content ),
				static function ( $block ) {
					return null !== $block['blockName'] || '' !== trim( $block['innerHTML'] );
				}
			)
		);
	}

	/**
	 * Serializes top-level blocks back to post content.
	 *
	 * @param array $blocks Blocks.
	 * @return string
	 */
	public static function serialize( $blocks ) {
		return implode( "\n\n", array_map( 'serialize_block', $blocks ) );
	}

	/**
	 * Saves blocks to a post (creates a revision).
	 *
	 * @param \WP_Post $post   Post.
	 * @param array    $blocks Top-level blocks.
	 * @return true|\WP_Error
	 */
	public static function save( $post, $blocks ) {
		$result = wp_update_post(
			wp_slash(
				array(
					'ID'           => $post->ID,
					'post_content' => self::serialize( $blocks ),
				)
			),
			true
		);
		return is_wp_error( $result ) ? $result : true;
	}

	/**
	 * Flat outline of all blocks with their paths.
	 *
	 * @param array  $blocks Blocks.
	 * @param string $prefix Path prefix.
	 * @return array
	 */
	public static function outline( $blocks, $prefix = '' ) {
		$out   = array();
		$index = 0;
		foreach ( $blocks as $block ) {
			if ( null === $block['blockName'] ) {
				continue;
			}
			$path  = '' === $prefix ? (string) $index : $prefix . '.' . $index;
			$entry = array(
				'path'  => $path,
				'block' => $block['blockName'],
			);
			if ( ! empty( $block['attrs']['metadata']['tfvRef'] ) ) {
				$entry['ref'] = (string) $block['attrs']['metadata']['tfvRef'];
			}
			if ( 0 === strpos( $block['blockName'], 'tfv/' ) ) {
				$entry['attributes'] = $block['attrs'];
			} else {
				$text = trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( $block['innerHTML'] ) ) );
				if ( '' !== $text ) {
					$entry['text'] = mb_substr( $text, 0, 120 );
				}
			}
			$out[] = $entry;
			if ( ! empty( $block['innerBlocks'] ) ) {
				$out = array_merge( $out, self::outline( $block['innerBlocks'], $path ) );
			}
			++$index;
		}
		return $out;
	}

	/**
	 * Returns a reference to the block at a path.
	 *
	 * @param array  $blocks Blocks (by reference).
	 * @param string $path   Path such as "2.0".
	 * @return array|null Reference to the block or null.
	 */
	private static function &block_at( &$blocks, $path ) {
		$null  = null;
		$parts = array_map( 'intval', explode( '.', (string) $path ) );
		$list  = &$blocks;
		$found = &$null;
		foreach ( $parts as $depth => $wanted ) {
			$index = 0;
			$hit   = false;
			foreach ( $list as $key => $block ) {
				if ( null === $block['blockName'] ) {
					continue;
				}
				if ( $index === $wanted ) {
					$found = &$list[ $key ];
					$hit   = true;
					break;
				}
				++$index;
			}
			if ( ! $hit ) {
				return $null;
			}
			if ( $depth < count( $parts ) - 1 ) {
				$list = &$found['innerBlocks'];
			}
		}
		return $found;
	}

	/**
	 * Resolves a block reference (path, or block name + occurrence) to a path.
	 *
	 * @param array  $blocks     Top-level blocks.
	 * @param string $reference  Path ("1.0") or block name ("tfv/hero").
	 * @param int    $occurrence 1-based occurrence when a name is given.
	 * @return string|\WP_Error
	 */
	public static function resolve( $blocks, $reference, $occurrence = 1 ) {
		$reference = trim( (string) $reference );
		$outline   = self::outline( $blocks );
		if ( preg_match( '/^\d+(\.\d+)*$/', $reference ) ) {
			foreach ( $outline as $entry ) {
				if ( $entry['path'] === $reference ) {
					return $reference;
				}
			}
			return new \WP_Error( 'tfv_block_not_found', __( 'No block exists at this path. Call get-page-outline to see the current structure.', 'tfv-dynamic-studio' ), array( 'status' => 404 ) );
		}
		$seen = 0;
		foreach ( $outline as $entry ) {
			if ( $reference === $entry['block'] && max( 1, (int) $occurrence ) === ++$seen ) {
				return $entry['path'];
			}
		}
		/* translators: %s: block name. */
		return new \WP_Error( 'tfv_block_not_found', sprintf( __( 'The page contains no (further) "%s" block.', 'tfv-dynamic-studio' ), $reference ), array( 'status' => 404 ) );
	}

	/**
	 * Validates and sanitizes attributes for a TFV block.
	 *
	 * @param string $block_name Block name.
	 * @param mixed  $attributes Raw attributes.
	 * @return array|\WP_Error Clean attributes.
	 */
	public static function prepare_attributes( $block_name, $attributes ) {
		$type = \WP_Block_Type_Registry::get_instance()->get_registered( $block_name );
		if ( ! $type || 0 !== strpos( $block_name, 'tfv/' ) ) {
			/* translators: %s: block name. */
			return new \WP_Error( 'tfv_unknown_block', sprintf( __( 'Unknown TFV block "%s". Call list-blocks for the available blocks.', 'tfv-dynamic-studio' ), $block_name ), array( 'status' => 400 ) );
		}
		if ( null === $attributes ) {
			return array();
		}
		if ( ! is_array( $attributes ) ) {
			return new \WP_Error( 'tfv_invalid_attributes', __( 'Attributes must be an object.', 'tfv-dynamic-studio' ), array( 'status' => 400 ) );
		}

		$clean = array();
		foreach ( $attributes as $key => $value ) {
			if ( ! isset( $type->attributes[ $key ] ) ) {
				return new \WP_Error(
					'tfv_unknown_attribute',
					/* translators: 1: attribute name, 2: block name, 3: list of valid attribute names. */
					sprintf( __( 'Unknown attribute "%1$s" for %2$s. Valid attributes: %3$s', 'tfv-dynamic-studio' ), $key, $block_name, implode( ', ', array_keys( $type->attributes ) ) ),
					array( 'status' => 400 )
				);
			}
			$schema = $type->attributes[ $key ];
			unset( $schema['default'], $schema['description'], $schema['source'], $schema['selector'] );
			if ( isset( $schema['type'] ) ) {
				// JSON numbers such as 3.0 are fine for numeric attributes.
				$valid = rest_validate_value_from_schema( $value, $schema, $key );
				if ( is_wp_error( $valid ) ) {
					return new \WP_Error( 'tfv_invalid_attribute', $valid->get_error_message(), array( 'status' => 400 ) );
				}
				$value = rest_sanitize_value_from_schema( $value, $schema, $key );
				if ( is_wp_error( $value ) ) {
					return new \WP_Error( 'tfv_invalid_attribute', $value->get_error_message(), array( 'status' => 400 ) );
				}
			}
			$clean[ $key ] = self::sanitize_value( $key, $value );
		}

		if ( isset( $clean['tfvAnimation'] ) ) {
			$normalized = Animations::normalize( $clean['tfvAnimation'] );
			if ( $normalized ) {
				$clean['tfvAnimation'] = $normalized;
			} else {
				unset( $clean['tfvAnimation'] );
			}
		}
		if ( isset( $clean['tfvStyle'] ) ) {
			$clean['tfvStyle'] = Style_Overrides::normalize( $clean['tfvStyle'] );
			if ( ! $clean['tfvStyle'] ) {
				unset( $clean['tfvStyle'] );
			}
		}
		if ( isset( $clean['gradient'] ) && ! preg_match( '/^(linear|radial|conic)-gradient\([^;{}<>]+\)$/', $clean['gradient'] ) ) {
			unset( $clean['gradient'] );
		}
		if ( isset( $clean['collection'] ) && '' !== $clean['collection'] && ! Collections::is_collection( $clean['collection'] ) ) {
			/* translators: %s: list of collection slugs. */
			return new \WP_Error( 'tfv_unknown_collection', sprintf( __( 'Unknown or disabled collection. Enabled collections: %s', 'tfv-dynamic-studio' ), implode( ', ', array_keys( Collections::enabled() ) ) ), array( 'status' => 400 ) );
		}

		return self::resolve_media( $clean );
	}

	/**
	 * Recursively sanitizes a value. Strings keep inline HTML (as RichText
	 * produces it); keys that hold URLs are cleaned as URLs.
	 *
	 * @param string|int $key   Attribute or array key.
	 * @param mixed      $value Value.
	 * @return mixed
	 */
	private static function sanitize_value( $key, $value ) {
		if ( is_array( $value ) ) {
			$out = array();
			foreach ( $value as $child_key => $child ) {
				$out[ $child_key ] = self::sanitize_value( is_int( $child_key ) ? $key : $child_key, $child );
			}
			return $out;
		}
		if ( is_string( $value ) ) {
			if ( is_string( $key ) && preg_match( '/url$/i', $key ) ) {
				return esc_url_raw( $value );
			}
			return current_user_can( 'unfiltered_html' ) ? $value : wp_kses_post( $value );
		}
		return $value;
	}

	/**
	 * Fills image URLs from Media Library IDs so the editor preview and the
	 * frontend fallback always have a URL, and rejects IDs that are not
	 * images on this site.
	 *
	 * @param array $attributes Clean attributes.
	 * @return array|\WP_Error
	 */
	private static function resolve_media( $attributes ) {
		$pairs = array(
			'imageId'       => 'imageUrl',
			'mobileImageId' => 'mobileImageUrl',
		);
		foreach ( $pairs as $id_key => $url_key ) {
			if ( empty( $attributes[ $id_key ] ) ) {
				continue;
			}
			$id = (int) $attributes[ $id_key ];
			if ( ! wp_attachment_is_image( $id ) ) {
				/* translators: %d: attachment ID. */
				return new \WP_Error( 'tfv_invalid_media', sprintf( __( 'Attachment %d is not an image in this site\'s Media Library.', 'tfv-dynamic-studio' ), $id ), array( 'status' => 400 ) );
			}
			$attributes[ $url_key ] = (string) wp_get_attachment_image_url( $id, 'imageId' === $id_key && isset( $attributes['overlayStyle'] ) ? 'full' : 'large' );
			if ( 'imageId' === $id_key && ! isset( $attributes['imageAlt'] ) ) {
				$attributes['imageAlt'] = (string) get_post_meta( $id, '_wp_attachment_image_alt', true );
			}
		}
		if ( isset( $attributes['images'] ) && is_array( $attributes['images'] ) ) {
			foreach ( $attributes['images'] as $index => $image ) {
				$id = isset( $image['id'] ) ? (int) $image['id'] : 0;
				if ( $id ) {
					if ( ! wp_attachment_is_image( $id ) ) {
						/* translators: %d: attachment ID. */
						return new \WP_Error( 'tfv_invalid_media', sprintf( __( 'Attachment %d is not an image in this site\'s Media Library.', 'tfv-dynamic-studio' ), $id ), array( 'status' => 400 ) );
					}
					$attributes['images'][ $index ]['url'] = (string) wp_get_attachment_image_url( $id, 'large' );
					if ( ! isset( $image['alt'] ) ) {
						$attributes['images'][ $index ]['alt'] = (string) get_post_meta( $id, '_wp_attachment_image_alt', true );
					}
				} elseif ( empty( $image['url'] ) ) {
					unset( $attributes['images'][ $index ] );
				}
			}
			$attributes['images'] = array_values( $attributes['images'] );
		}
		return $attributes;
	}

	/**
	 * Builds a parsed TFV block from name, attributes and child definitions.
	 *
	 * @param string $block_name Block name.
	 * @param mixed  $attributes Raw attributes.
	 * @param mixed  $children   Raw children [ { block, attributes } ].
	 * @return array|\WP_Error Parsed block.
	 */
	public static function build_block( $block_name, $attributes = array(), $children = array() ) {
		$clean = self::prepare_attributes( $block_name, $attributes );
		if ( is_wp_error( $clean ) ) {
			return $clean;
		}
		$type  = \WP_Block_Type_Registry::get_instance()->get_registered( $block_name );
		$inner = '';
		if ( $children ) {
			if ( ! is_array( $children ) ) {
				return new \WP_Error( 'tfv_invalid_children', __( 'inner_blocks must be a list.', 'tfv-dynamic-studio' ), array( 'status' => 400 ) );
			}
			$allowed = isset( $type->allowed_blocks ) && is_array( $type->allowed_blocks ) ? $type->allowed_blocks : array();
			$parts   = array();
			foreach ( $children as $child ) {
				$child_name = is_array( $child ) && isset( $child['block'] ) ? (string) $child['block'] : ( $allowed ? $allowed[0] : '' );
				if ( ! in_array( $child_name, $allowed, true ) ) {
					/* translators: 1: parent block, 2: allowed child blocks. */
					return new \WP_Error( 'tfv_invalid_children', sprintf( __( '%1$s only accepts these inner blocks: %2$s', 'tfv-dynamic-studio' ), $block_name, $allowed ? implode( ', ', $allowed ) : '–' ), array( 'status' => 400 ) );
				}
				$child_attrs = self::prepare_attributes( $child_name, is_array( $child ) && isset( $child['attributes'] ) ? $child['attributes'] : array() );
				if ( is_wp_error( $child_attrs ) ) {
					return $child_attrs;
				}
				$parts[] = Markup::block( $child_name, $child_attrs );
			}
			$inner = implode( "\n", $parts );
		}
		$parsed = parse_blocks( Markup::block( $block_name, $clean, $inner ) );
		return $parsed[0];
	}

	/**
	 * Inserts top-level blocks at a position.
	 *
	 * @param array      $blocks   Existing top-level blocks.
	 * @param array      $new_blocks Blocks to insert.
	 * @param string|int $position 'start', 'end' or a 0-based index.
	 * @return array
	 */
	public static function insert( $blocks, $new_blocks, $position = 'end' ) {
		if ( 'start' === $position ) {
			$index = 0;
		} elseif ( is_numeric( $position ) ) {
			$index = min( count( $blocks ), max( 0, (int) $position ) );
		} else {
			$index = count( $blocks );
		}
		array_splice( $blocks, $index, 0, $new_blocks );
		return $blocks;
	}

	/**
	 * Merge per-device responsive settings into any block (TFV, core or
	 * third-party). Only the block comment changes, so the saved HTML stays
	 * valid for the editor.
	 *
	 * @param array  $blocks Blocks.
	 * @param string $path Block path.
	 * @param string $device desktop, tablet or mobile.
	 * @param array  $settings hide, paddingTop/Bottom/Left/Right, marginTop/Bottom, minHeight, maxWidth, textAlign, fontScale, order.
	 * @return array|\WP_Error
	 */
	public static function set_responsive( $blocks, $path, $device, $settings ) {
		$block = &self::block_at( $blocks, $path );
		if ( null === $block ) {
			return new \WP_Error( 'tfv_block_not_found', __( 'Block not found.', 'tfv-dynamic-studio' ), array( 'status' => 404 ) );
		}
		if ( ! in_array( $device, Responsive::DEVICES, true ) ) {
			return new \WP_Error( 'tfv_bad_device', __( 'device must be desktop, tablet or mobile.', 'tfv-dynamic-studio' ), array( 'status' => 400 ) );
		}
		$current  = isset( $block['attrs']['tfvResponsive'] ) && is_array( $block['attrs']['tfvResponsive'] ) ? $block['attrs']['tfvResponsive'] : array();
		$settings = (array) $settings;
		if ( array_key_exists( 'hide', $settings ) ) {
			$current['hide'][ $device ] = (bool) $settings['hide'];
			unset( $settings['hide'] );
		}
		$current[ $device ] = array_merge( isset( $current[ $device ] ) && is_array( $current[ $device ] ) ? $current[ $device ] : array(), $settings );
		$clean              = Responsive::normalize( $current );
		if ( $clean ) {
			$block['attrs']['tfvResponsive'] = $clean;
		} else {
			unset( $block['attrs']['tfvResponsive'] );
		}
		return $blocks;
	}

	/**
	 * Merges attributes into the block at a path.
	 *
	 * @param array  $blocks     Top-level blocks.
	 * @param string $path       Block path.
	 * @param array  $attributes Raw attributes to merge.
	 * @return array|\WP_Error Updated blocks.
	 */
	public static function update( $blocks, $path, $attributes ) {
		$block = &self::block_at( $blocks, $path );
		if ( null === $block ) {
			return new \WP_Error( 'tfv_block_not_found', __( 'Block not found.', 'tfv-dynamic-studio' ), array( 'status' => 404 ) );
		}
		if ( 0 !== strpos( (string) $block['blockName'], 'tfv/' ) ) {
			return new \WP_Error( 'tfv_not_tfv_block', __( 'Only TFV blocks can be updated through this ability. Use the regular content tools for core blocks.', 'tfv-dynamic-studio' ), array( 'status' => 400 ) );
		}
		$clean = self::prepare_attributes( $block['blockName'], $attributes );
		if ( is_wp_error( $clean ) ) {
			return $clean;
		}
		$block['attrs'] = array_merge( $block['attrs'], $clean );
		return $blocks;
	}

	/**
	 * Appends inner blocks to the TFV container at a path.
	 *
	 * @param array  $blocks   Top-level blocks.
	 * @param string $path     Container path.
	 * @param array  $children Raw children [ { block?, attributes } ].
	 * @return array|\WP_Error Updated blocks.
	 */
	public static function append_children( $blocks, $path, $children ) {
		$block = &self::block_at( $blocks, $path );
		if ( null === $block ) {
			return new \WP_Error( 'tfv_block_not_found', __( 'Block not found.', 'tfv-dynamic-studio' ), array( 'status' => 404 ) );
		}
		$built = self::build_block( (string) $block['blockName'], array(), $children );
		if ( is_wp_error( $built ) ) {
			return $built;
		}
		$inner   = array_values(
			array_filter(
				array_merge( $block['innerBlocks'], $built['innerBlocks'] ),
				static function ( $child ) {
					return null !== $child['blockName'];
				}
			)
		);
		$content = array( "\n" );
		foreach ( $inner as $unused ) {
			$content[] = null;
			$content[] = "\n";
		}
		$block['innerBlocks']  = $inner;
		$block['innerContent'] = $content;
		$block['innerHTML']    = str_repeat( "\n", count( $inner ) + 1 );
		return $blocks;
	}

	/**
	 * Removes the block at a path.
	 *
	 * @param array  $blocks Top-level blocks.
	 * @param string $path   Block path.
	 * @return array|\WP_Error Updated blocks.
	 */
	public static function remove( $blocks, $path ) {
		$parts = explode( '.', (string) $path );
		$last  = (int) array_pop( $parts );
		if ( $parts ) {
			$parent = &self::block_at( $blocks, implode( '.', $parts ) );
			if ( null === $parent ) {
				return new \WP_Error( 'tfv_block_not_found', __( 'Block not found.', 'tfv-dynamic-studio' ), array( 'status' => 404 ) );
			}
			if ( 0 !== strpos( (string) $parent['blockName'], 'tfv/' ) ) {
				return new \WP_Error( 'tfv_not_tfv_block', __( 'Inner blocks can only be removed from TFV containers through this ability.', 'tfv-dynamic-studio' ), array( 'status' => 400 ) );
			}
			$inner = array_values(
				array_filter(
					$parent['innerBlocks'],
					static function ( $child ) {
						return null !== $child['blockName'];
					}
				)
			);
			if ( ! isset( $inner[ $last ] ) ) {
				return new \WP_Error( 'tfv_block_not_found', __( 'Block not found.', 'tfv-dynamic-studio' ), array( 'status' => 404 ) );
			}
			array_splice( $inner, $last, 1 );
			$content = array( "\n" );
			foreach ( $inner as $unused ) {
				$content[] = null;
				$content[] = "\n";
			}
			$parent['innerBlocks']  = $inner;
			$parent['innerContent'] = $content;
			$parent['innerHTML']    = str_repeat( "\n", count( $inner ) + 1 );
			return $blocks;
		}
		$index = 0;
		foreach ( $blocks as $key => $block ) {
			if ( null === $block['blockName'] ) {
				continue;
			}
			if ( $index === $last ) {
				array_splice( $blocks, $key, 1 );
				return $blocks;
			}
			++$index;
		}
		return new \WP_Error( 'tfv_block_not_found', __( 'Block not found.', 'tfv-dynamic-studio' ), array( 'status' => 404 ) );
	}
}
