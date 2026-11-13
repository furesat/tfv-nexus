<?php
/**
 * Move blocks from a custom CSS class to a block style, on any network site.
 *
 * @package TFV\Studio
 */

namespace TFV\Studio\Network;

defined( 'ABSPATH' ) || exit;

/**
 * Sites built with hand-written CSS mark blocks with custom classes
 * ("cct-section"). This adds a block style (is-style-<name>) to every block
 * with that class, optionally removes the old class, and keeps the block
 * markup the way the editor saves it (class list of the wrapper element).
 * The customer then sees and edits the look in the Styles panel.
 * Every run has a rollback backup.
 */
final class Style_Migration {

	/**
	 * Validate and preview.
	 *
	 * @param array $payload site_id, post_ids?, and either one conversion
	 *                       (class, style?, block?, remove_class?) or several in map [{...}].
	 * @return array|\WP_Error Clean data plus 'preview' and 'skipped'.
	 */
	public static function plan( $payload ) {
		$site_id = isset( $payload['site_id'] ) ? absint( $payload['site_id'] ) : 0;
		if ( ! $site_id || ! get_site( $site_id ) ) {
			return new \WP_Error( 'tfv_nm_style_input', 'Choose an existing site_id.', array( 'status' => 400 ) );
		}
		$raw   = isset( $payload['map'] ) && is_array( $payload['map'] ) ? array_values( $payload['map'] ) : array( $payload );
		$rules = array();
		foreach ( $raw as $i => $item ) {
			$item = is_array( $item ) ? $item : array();
			$rule = array(
				'class'        => isset( $item['class'] ) ? sanitize_html_class( (string) $item['class'] ) : '',
				'style'        => isset( $item['style'] ) ? sanitize_key( (string) $item['style'] ) : '',
				'block'        => isset( $item['block'] ) ? sanitize_text_field( (string) $item['block'] ) : '',
				'remove_class' => ! empty( $item['remove_class'] ),
				'add_class'    => isset( $item['add_class'] ) ? implode( ' ', array_filter( array_map( 'sanitize_html_class', preg_split( '~\s+~', trim( (string) $item['add_class'] ) ) ) ) ) : '',
				'attributes'   => isset( $item['attributes'] ) && is_array( $item['attributes'] ) ? $item['attributes'] : array(),
				'remove_block' => ! empty( $item['remove_block'] ),
			);
			if ( '' === $rule['class'] || ( '' === $rule['style'] && ! $rule['remove_class'] && '' === $rule['add_class'] && ! $rule['attributes'] && ! $rule['remove_block'] ) ) {
				return new \WP_Error( 'tfv_nm_style_input', 'Conversion ' . $i . ': give the class to find (e.g. "cct-section") and what to do: style (block style to add), remove_class: true, add_class, attributes (block settings to merge, for blocks rendered on the server such as core/navigation) or remove_block: true.', array( 'status' => 400 ) );
			}
			if ( $rule['attributes'] ) {
				$bad = self::check_attributes( $rule['attributes'], $rule['block'] );
				if ( $bad ) {
					return new \WP_Error( 'tfv_nm_style_input', 'Conversion ' . $i . ': ' . $bad, array( 'status' => 400 ) );
				}
			}
			$rules[] = $rule;
		}
		if ( count( $rules ) > 100 ) {
			return new \WP_Error( 'tfv_nm_style_input', 'At most 100 conversions per run.', array( 'status' => 400 ) );
		}
		$ids = array();
		if ( isset( $payload['post_ids'] ) ) {
			$ids = array_values( array_unique( array_filter( array_map( 'absint', (array) $payload['post_ids'] ) ) ) );
			sort( $ids );
		}
		$scan = Core::on_site(
			$site_id,
			static function () use ( $ids, $rules ) {
				$known = self::known( $rules );
				if ( is_wp_error( $known ) ) {
					return $known;
				}
				$posts = Media_Fix::target_posts( $ids );
				if ( is_wp_error( $posts ) ) {
					return $posts;
				}
				$changes = array();
				$skipped = array();
				$hashes  = array();
				foreach ( $posts as $post ) {
					$hashes[ $post->ID ] = hash( 'sha256', $post->post_content );
					$count               = 0;
					$wrong               = array();
					self::convert_all( $post->post_content, $rules, $known, $count, $wrong );
					if ( $count ) {
						$changes[] = $post->post_type . ' ' . $post->ID . ' "' . wp_strip_all_tags( get_the_title( $post ) ) . '": ' . $count . ' block(s)';
					}
					foreach ( array_unique( $wrong ) as $name ) {
						$skipped[] = $post->post_type . ' ' . $post->ID . ': ' . $name . ' (the style is not defined for this block type)';
					}
				}
				ksort( $hashes );
				return array(
					'ids'     => array_map( 'intval', array_keys( $hashes ) ),
					'hash'    => hash( 'sha256', wp_json_encode( $hashes ) ),
					'changes' => $changes,
					'skipped' => $skipped,
				);
			}
		);
		if ( is_wp_error( $scan ) ) {
			return $scan;
		}
		return array(
			'site_id'  => $site_id,
			'map'      => $rules,
			'post_ids' => $scan['ids'],
			'current'  => $scan['hash'],
			'preview'  => $scan['changes'],
			'skipped'  => $scan['skipped'],
		);
	}

	/**
	 * Apply a confirmed conversion.
	 *
	 * @param array $data Plan.
	 * @return array|\WP_Error
	 */
	public static function apply( $data ) {
		$site_id = (int) $data['site_id'];
		$state   = array( 'posts' => array() );
		$backup  = Operations::save_backup( 'apply-block-style', $site_id, $state );
		$result  = Core::on_site(
			$site_id,
			static function () use ( $data, $backup, &$state ) {
				$known = self::known( $data['map'] );
				$posts = Media_Fix::target_posts( $data['post_ids'] );
				if ( is_wp_error( $known ) ) {
					return $known;
				}
				if ( is_wp_error( $posts ) ) {
					return $posts;
				}
				$total   = 0;
				$updated = array();
				foreach ( $posts as $post ) {
					$count   = 0;
					$wrong   = array();
					$content = self::convert_all( $post->post_content, $data['map'], $known, $count, $wrong );
					if ( ! $count || $content === $post->post_content ) {
						continue;
					}
					$state['posts'][ $post->ID ] = $post->post_content;
					Operations::update_backup_state( $backup, $state );
					$saved = wp_update_post(
						wp_slash(
							array(
								'ID'           => $post->ID,
								'post_content' => $content,
							)
						),
						true
					);
					if ( is_wp_error( $saved ) ) {
						return $saved;
					}
					$total    += $count;
					$updated[] = (int) $post->ID;
				}
				return array(
					'site_id'        => (int) get_current_blog_id(),
					'updated_posts'  => $updated,
					'blocks_changed' => $total,
				);
			}
		);
		if ( is_wp_error( $result ) ) {
			return $result;
		}
		$result['backup_id'] = $backup;
		return $result;
	}

	/**
	 * Block types of each style used by the rules, on the current site.
	 *
	 * @param array $rules Conversions.
	 * @return array|\WP_Error Style => block types.
	 */
	private static function known( $rules ) {
		$styles = get_option( 'tfv_studio_block_styles', array() );
		$styles = is_array( $styles ) ? $styles : array();
		$known  = array();
		foreach ( $rules as $rule ) {
			if ( '' === $rule['style'] ) {
				continue;
			}
			if ( ! isset( $styles[ $rule['style'] ] ) ) {
				return new \WP_Error( 'tfv_nm_style_missing', 'Block style "' . $rule['style'] . '" does not exist on this site. Create it first with tfv-studio/save-block-style (site_id).', array( 'status' => 404 ) );
			}
			$known[ $rule['style'] ] = (array) $styles[ $rule['style'] ]['blocks'];
		}
		return $known;
	}

	/**
	 * Run every conversion on one post's content, in order.
	 *
	 * @param string $content Markup.
	 * @param array  $rules Conversions.
	 * @param array  $known Style => block types.
	 * @param int    $count Blocks changed.
	 * @param array  $wrong Skipped block types.
	 * @return string
	 */
	private static function convert_all( $content, $rules, $known, &$count, &$wrong ) {
		foreach ( $rules as $rule ) {
			$content = self::transform( $content, $rule, '' !== $rule['style'] ? $known[ $rule['style'] ] : array(), true, $count, $wrong );
		}
		return $content;
	}

	/**
	 * Validate a copy of block styles between sites.
	 *
	 * @param array $payload source_site_id, target_site_id, names?.
	 * @return array|\WP_Error
	 */
	public static function plan_sync( $payload ) {
		$from = isset( $payload['source_site_id'] ) ? absint( $payload['source_site_id'] ) : 0;
		$to   = isset( $payload['target_site_id'] ) ? absint( $payload['target_site_id'] ) : 0;
		if ( ! $from || ! $to || $from === $to || ! get_site( $from ) || ! get_site( $to ) ) {
			return new \WP_Error( 'tfv_nm_style_input', 'Choose distinct existing source_site_id and target_site_id.', array( 'status' => 400 ) );
		}
		$styles = Core::on_site(
			$from,
			static function () {
				$all = get_option( 'tfv_studio_block_styles', array() );
				return is_array( $all ) ? $all : array();
			}
		);
		if ( ! empty( $payload['names'] ) ) {
			$styles = array_intersect_key( $styles, array_flip( array_map( 'sanitize_key', (array) $payload['names'] ) ) );
		}
		if ( ! $styles ) {
			return new \WP_Error( 'tfv_nm_style_missing', 'The source site has no block styles to copy.', array( 'status' => 404 ) );
		}
		ksort( $styles );
		return array(
			'source_site_id' => $from,
			'target_site_id' => $to,
			'styles'         => $styles,
		);
	}

	/**
	 * Copy block styles to the target site.
	 *
	 * @param array $data Plan.
	 * @return array
	 */
	public static function apply_sync( $data ) {
		$to       = (int) $data['target_site_id'];
		$previous = Core::on_site(
			$to,
			static function () {
				return get_option( 'tfv_studio_block_styles', null );
			}
		);
		$backup   = Operations::save_backup( 'sync-block-styles', $to, array( 'styles' => $previous ) );
		Core::on_site(
			$to,
			static function () use ( $data, $previous ) {
				$merged = array_merge( is_array( $previous ) ? $previous : array(), $data['styles'] );
				ksort( $merged );
				update_option( 'tfv_studio_block_styles', $merged, false );
			}
		);
		return array(
			'target_site_id' => $to,
			'copied'         => array_keys( $data['styles'] ),
			'backup_id'      => $backup,
		);
	}

	/**
	 * Undo a block style copy.
	 *
	 * @param int   $site_id Target site.
	 * @param array $state Snapshot.
	 * @return true
	 */
	public static function restore_sync( $site_id, $state ) {
		return Core::on_site(
			$site_id,
			static function () use ( $state ) {
				if ( null === $state['styles'] ) {
					delete_option( 'tfv_studio_block_styles' );
				} else {
					update_option( 'tfv_studio_block_styles', $state['styles'], false );
				}
				return true;
			}
		);
	}

	/**
	 * Undo: restore the saved content.
	 *
	 * @param int   $site_id Site.
	 * @param array $state Snapshot.
	 * @return true
	 */
	public static function restore( $site_id, $state ) {
		return Media_Fix::restore( $site_id, array( 'posts' => isset( $state['posts'] ) ? $state['posts'] : array() ) );
	}

	/**
	 * Convert the blocks of one post (block style and class only).
	 *
	 * @param string   $content Markup.
	 * @param string   $css_class Class to find.
	 * @param string   $style Style to add ('' for none).
	 * @param string[] $known Block types the style is defined for.
	 * @param string   $only Only this block type ('' for any).
	 * @param bool     $remove Remove the old class.
	 * @param bool     $write Return new markup (false: count only).
	 * @param int      $count Blocks changed.
	 * @param string[] $wrong Block types skipped because the style does not cover them.
	 * @return string
	 */
	public static function convert( $content, $css_class, $style, $known, $only, $remove, $write, &$count, &$wrong ) {
		return self::transform(
			$content,
			array(
				'class'        => $css_class,
				'style'        => $style,
				'block'        => $only,
				'remove_class' => $remove,
			),
			$known,
			$write,
			$count,
			$wrong
		);
	}

	/**
	 * Apply one conversion rule to the blocks of one post.
	 *
	 * @param string   $content Markup.
	 * @param array    $rule class, style, block, remove_class, add_class, attributes, remove_block.
	 * @param string[] $known Block types the style is defined for.
	 * @param bool     $write Return new markup (false: count only).
	 * @param int      $count Blocks changed.
	 * @param string[] $wrong Skipped block types.
	 * @return string
	 */
	public static function transform( $content, $rule, $known, $write, &$count, &$wrong ) {
		$rule = array_merge(
			array(
				'style'        => '',
				'block'        => '',
				'remove_class' => false,
				'add_class'    => '',
				'attributes'   => array(),
				'remove_block' => false,
			),
			$rule
		);
		if ( false === strpos( $content, $rule['class'] ) ) {
			return $content;
		}
		$blocks = parse_blocks( $content );
		$before = $count;
		self::walk( $blocks, $rule, $known, $count, $wrong );
		return ( $write && $count > $before ) ? serialize_blocks( $blocks ) : $content;
	}

	/**
	 * Why a set of attributes cannot be merged, or '' when it can. Only blocks
	 * rendered on the server qualify: their saved markup does not repeat the
	 * attributes, so changing them keeps the block valid in the editor.
	 *
	 * @param array  $attributes Attributes.
	 * @param string $block Block type the rule is limited to.
	 * @return string
	 */
	private static function check_attributes( $attributes, $block ) {
		if ( '' === $block ) {
			return 'attributes need block (e.g. "core/navigation").';
		}
		$type = \WP_Block_Type_Registry::get_instance()->get_registered( $block );
		if ( ! $type || ! $type->is_dynamic() ) {
			return 'attributes can only be changed on blocks rendered on the server (core/navigation, core/navigation-link, TFV blocks); change the look of ' . $block . ' with a block style.';
		}
		foreach ( array_keys( $attributes ) as $name ) {
			if ( 'className' === $name || ! isset( $type->attributes[ $name ] ) ) {
				return '"' . $name . '" is not an attribute of ' . $block . ( 'className' === $name ? ' you can set here (use add_class)' : '' ) . '.';
			}
		}
		$json = wp_json_encode( $attributes );
		if ( ! $json || strlen( $json ) > 4000 || preg_match( '~[<>]|javascript:|expression\s*\(~i', $json ) ) {
			return 'attributes contain unsafe values.';
		}
		return '';
	}

	/**
	 * Walk blocks.
	 *
	 * @param array    $blocks Blocks (by reference).
	 * @param array    $rule Rule.
	 * @param string[] $known Block types of the style.
	 * @param int      $count Count.
	 * @param string[] $wrong Skipped types.
	 * @return void
	 */
	private static function walk( &$blocks, $rule, $known, &$count, &$wrong ) {
		$css_class = $rule['class'];
		$style     = $rule['style'];
		$keep      = array();
		foreach ( $blocks as $index => &$block ) {
			$classes = isset( $block['attrs']['className'] ) ? preg_split( '~\s+~', trim( (string) $block['attrs']['className'] ) ) : array();
			if ( $block['blockName'] && in_array( $css_class, $classes, true ) && ( '' === $rule['block'] || $rule['block'] === $block['blockName'] ) ) {
				if ( $rule['remove_block'] ) {
					++$count;
					continue;
				}
				if ( '' !== $style && ! in_array( $block['blockName'], $known, true ) ) {
					$wrong[] = $block['blockName'];
				} else {
					$add  = array_filter( array_merge( '' !== $style ? array( 'is-style-' . $style ) : array(), '' !== $rule['add_class'] ? explode( ' ', $rule['add_class'] ) : array() ) );
					$drop = array();
					foreach ( $classes as $name ) {
						if ( ( $rule['remove_class'] && $name === $css_class ) || ( '' !== $style && 0 === strpos( $name, 'is-style-' ) && 'is-style-' . $style !== $name ) ) {
							$drop[] = $name;
						}
					}
					$next = array_values( array_diff( $classes, $drop ) );
					foreach ( $add as $name ) {
						if ( ! in_array( $name, $next, true ) ) {
							$next[] = $name;
						}
					}
					$changed = false;
					if ( $next !== $classes ) {
						self::set_classes( $block, $next, $drop, $add );
						$changed = true;
					}
					if ( $rule['attributes'] ) {
						$merged = array_replace_recursive( $block['attrs'], $rule['attributes'] );
						if ( $merged !== $block['attrs'] ) {
							$block['attrs'] = $merged;
							$changed        = true;
						}
					}
					if ( $changed ) {
						++$count;
					}
				}
			}
			if ( ! empty( $block['innerBlocks'] ) ) {
				$inner = count( $block['innerBlocks'] );
				self::walk( $block['innerBlocks'], $rule, $known, $count, $wrong );
				if ( count( $block['innerBlocks'] ) !== $inner ) {
					self::sync_inner_content( $block );
				}
			}
			$keep[] = $index;
		}
		unset( $block );
		if ( count( $keep ) !== count( $blocks ) ) {
			$blocks = array_values( array_intersect_key( $blocks, array_flip( $keep ) ) );
		}
	}

	/**
	 * After inner blocks were removed, drop their placeholders from innerContent.
	 * Every null in innerContent stands for one inner block, in order; the markup
	 * between removed blocks is whitespace or a newline, so it is dropped with them.
	 *
	 * @param array $block Block (by reference).
	 * @return void
	 */
	private static function sync_inner_content( &$block ) {
		$need = count( $block['innerBlocks'] );
		$have = 0;
		foreach ( $block['innerContent'] as $part ) {
			$have += null === $part ? 1 : 0;
		}
		$out = array();
		foreach ( $block['innerContent'] as $part ) {
			if ( null === $part ) {
				if ( $have > $need ) {
					--$have;
					continue;
				}
			}
			$out[] = $part;
		}
		$block['innerContent'] = $out;
	}

	/**
	 * Write the class list to the block attribute and its wrapper element.
	 *
	 * @param array    $block Block (by reference).
	 * @param string[] $classes New className list.
	 * @param string[] $drop Classes removed.
	 * @param string[] $add Classes added.
	 * @return void
	 */
	private static function set_classes( &$block, $classes, $drop, $add ) {
		if ( $classes ) {
			$block['attrs']['className'] = implode( ' ', $classes );
		} else {
			unset( $block['attrs']['className'] );
		}
		$edit = static function ( $markup ) use ( $drop, $add ) {
			$tags = new \WP_HTML_Tag_Processor( $markup );
			if ( ! $tags->next_tag() ) {
				return $markup;
			}
			foreach ( $drop as $name ) {
				$tags->remove_class( $name );
			}
			foreach ( (array) $add as $name ) {
				$tags->add_class( $name );
			}
			return $tags->get_updated_html();
		};
		if ( ! empty( $block['innerContent'] ) && is_string( $block['innerContent'][0] ) && '' !== trim( $block['innerContent'][0] ) ) {
			$block['innerContent'][0] = $edit( $block['innerContent'][0] );
			$block['innerHTML']       = $edit( $block['innerHTML'] );
		}
	}
}
