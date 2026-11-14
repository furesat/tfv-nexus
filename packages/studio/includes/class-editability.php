<?php
/**
 * Editability audit: what keeps a customer from changing the site by hand.
 *
 * @package TFV\Studio
 */

namespace TFV\Studio;

defined( 'ABSPATH' ) || exit;

/**
 * Read-only checks of styles and page content against the rules in the AI
 * guide, each finding with a concrete fix.
 */
final class Editability {

	/**
	 * Run the audit on the current site.
	 *
	 * @param array $args post_id (one page) or limit (pages to scan, default 50).
	 * @return array|\WP_Error
	 */
	public static function audit( $args = array() ) {
		$findings = array();
		$styled   = array();
		foreach ( self::css_sources() as $label => $css ) {
			self::check_css( $label, $css, $findings, $styled );
		}
		$post_id = isset( $args['post_id'] ) ? absint( $args['post_id'] ) : 0;
		if ( $post_id ) {
			$post = get_post( $post_id );
			if ( ! $post ) {
				return new \WP_Error( 'tfv_unknown_post', __( 'Unknown page.', 'tfv-dynamic-studio' ), array( 'status' => 404 ) );
			}
			$posts = array( $post );
		} else {
			$posts = get_posts(
				array(
					'post_type'   => array( 'page', 'post', 'wp_template', 'wp_template_part' ),
					'post_status' => 'publish',
					'numberposts' => isset( $args['limit'] ) ? max( 1, min( 200, (int) $args['limit'] ) ) : 50,
					'orderby'     => 'modified',
				)
			);
		}
		foreach ( $posts as $post ) {
			self::check_content( $post, $findings, $styled );
		}
		$weights = array(
			'high'   => 10,
			'medium' => 4,
			'low'    => 1,
		);
		$penalty = 0;
		$counts  = array(
			'high'   => 0,
			'medium' => 0,
			'low'    => 0,
		);
		foreach ( $findings as $finding ) {
			++$counts[ $finding['severity'] ];
			$penalty += $weights[ $finding['severity'] ];
		}
		usort(
			$findings,
			static function ( $a, $b ) use ( $weights ) {
				return $weights[ $b['severity'] ] - $weights[ $a['severity'] ];
			}
		);
		$score = max( 0, 100 - $penalty );
		return array(
			'score'         => $score,
			'counts'        => $counts,
			'pages_checked' => count( $posts ),
			'target'        => 100,
			'verdict'       => $counts['high'] ? 'Not ready for delivery: fix the high findings first.' : ( 100 === $score ? 'Customer can edit everything in the editor.' : ( $score >= 80 ? 'Customer can edit this site in the editor; fix the remaining findings to reach 100.' : 'Editable, but several things will confuse the customer.' ) ),
			'next_step'     => 100 === $score ? 'Done: editability is 100. Keep the design excellent.' : 'Fix the findings (highest severity first), then run audit-editability again until the score is 100. Report the final score and any finding you left, with the reason.',
			'findings'      => array_slice( $findings, 0, 100 ),
		);
	}

	/**
	 * Site-wide CSS that can override editor settings.
	 *
	 * @return array Label => CSS.
	 */
	private static function css_sources() {
		$sources = array();
		if ( class_exists( '\\WP_Theme_JSON_Resolver' ) && wp_is_block_theme() ) {
			$user = \WP_Theme_JSON_Resolver::get_user_data()->get_raw_data();
			if ( ! empty( $user['styles']['css'] ) ) {
				$sources['Global Styles custom CSS'] = (string) $user['styles']['css'];
			}
			if ( ! empty( $user['styles']['blocks'] ) && is_array( $user['styles']['blocks'] ) ) {
				foreach ( $user['styles']['blocks'] as $name => $block ) {
					if ( ! empty( $block['css'] ) ) {
						$sources[ 'Global Styles CSS of ' . $name ] = (string) $block['css'];
					}
				}
			}
		}
		$custom = wp_get_custom_css();
		if ( $custom ) {
			$sources['Additional CSS (Customizer)'] = $custom;
		}
		return $sources;
	}

	/**
	 * Inspect one CSS source.
	 *
	 * @param string $label Where it lives.
	 * @param string $css CSS.
	 * @param array  $findings Findings.
	 * @param array  $styled Custom classes styled with !important.
	 * @return void
	 */
	private static function check_css( $label, $css, &$findings, &$styled ) {
		$css       = preg_replace( '~/\*.*?\*/~s', '', $css );
		$important = substr_count( $css, '!important' );
		$overrides = 0;
		if ( preg_match_all( '~([^{}]+)\{([^{}]*)\}~', $css, $rules, PREG_SET_ORDER ) ) {
			foreach ( $rules as $rule ) {
				if ( false === strpos( $rule[2], '!important' ) ) {
					continue;
				}
				if ( preg_match( '~\.(tfv-|wp-block-|has-)~', $rule[1] ) ) {
					++$overrides;
				}
				if ( preg_match_all( '~\.([a-z][a-z0-9_-]*)~i', $rule[1], $classes ) ) {
					foreach ( $classes[1] as $class ) {
						if ( ! preg_match( '~^(wp-|tfv-|has-|is-|alignwide|alignfull)~', $class ) ) {
							$styled[ $class ] = true;
						}
					}
				}
			}
		}
		if ( $overrides ) {
			$findings[] = array(
				'severity' => 'high',
				'area'     => 'styles',
				'where'    => $label,
				'issue'    => $overrides . ' CSS rules with !important target TFV/core block classes. The customer changes these blocks in the editor and nothing happens.',
				'fix'      => 'Move the values into design tokens (update-design-tokens) or block attributes (update-block), then delete these rules.',
			);
		} elseif ( $important > 10 ) {
			$findings[] = array(
				'severity' => 'medium',
				'area'     => 'styles',
				'where'    => $label,
				'issue'    => $important . ' !important declarations.',
				'fix'      => 'Remove !important; use tokens and block settings so editor changes win.',
			);
		}
		$length = strlen( $css );
		if ( $length > 15000 ) {
			$findings[] = array(
				'severity' => 'medium',
				'area'     => 'styles',
				'where'    => $label,
				'issue'    => 'Design depends on ' . round( $length / 1024 ) . ' KB of hand-written CSS that the customer cannot edit visually.',
				'fix'      => 'Express layout with block settings (columns, spacing, colors) and brand with tokens; keep CSS to small, documented effects.',
			);
		}
		if ( preg_match_all( '~#[0-9a-f]{6}\b|#[0-9a-f]{3}\b~i', $css, $hex ) ) {
			$colors = count( array_unique( array_map( 'strtolower', $hex[0] ) ) );
			if ( $colors > 8 ) {
				$findings[] = array(
					'severity' => 'medium',
					'area'     => 'styles',
					'where'    => $label,
					'issue'    => $colors . ' hard-coded colors. The customer cannot change the brand color in one place.',
					'fix'      => 'Use var(--tfv-color-primary), var(--tfv-color-accent) … and set the values with update-design-tokens.',
				);
			}
		}
	}

	/**
	 * Inspect one post's blocks.
	 *
	 * @param \WP_Post $post Post.
	 * @param array    $findings Findings.
	 * @param array    $styled Custom classes styled with !important.
	 * @return void
	 */
	private static function check_content( $post, &$findings, $styled ) {
		$where = get_post_type( $post ) . ' ' . $post->ID . ' "' . wp_strip_all_tags( get_the_title( $post ) ) . '"';
		foreach ( self::content_findings( $post->post_content, $styled ) as $finding ) {
			$findings[] = array(
				'severity' => $finding['severity'],
				'code'     => $finding['code'],
				'area'     => 'content',
				'where'    => $where,
				'post_id'  => (int) $post->ID,
				'issue'    => $finding['issue'],
				'fix'      => $finding['fix'],
			);
		}
	}

	/**
	 * The content rules, for a saved post or for markup that is about to be
	 * written. One list for the audit and for the editability guard
	 * (Guard\Content_Lint), so the two cannot drift apart.
	 *
	 * @param string $content Block markup.
	 * @param array  $styled  Custom classes styled with !important (from the site CSS), keyed by class.
	 * @return array List of { code, severity, issue, fix }.
	 */
	public static function content_findings( $content, $styled = array() ) {
		$content = (string) $content;
		$stats   = array(
			'html'      => 0,
			'classic'   => 0,
			'unknown'   => array(),
			'alt'       => 0,
			'url_only'  => 0,
			'css_class' => array(),
			'shortcode' => 0,
			'block_css' => 0,
			'hex'       => 0,
			'tpl_lock'  => 0,
			'lock'      => 0,
		);
		self::walk( parse_blocks( $content ), $stats, $styled );
		$out = array();
		$add = static function ( $code, $severity, $issue, $fix ) use ( &$out ) {
			$out[] = array(
				'code'     => $code,
				'severity' => $severity,
				'issue'    => $issue,
				'fix'      => $fix,
			);
		};
		if ( $stats['html'] ) {
			$add( 'custom_html', 'high', $stats['html'] . ' Custom HTML block(s): text and images inside cannot be edited visually.', 'Rebuild them with TFV or core blocks (insert-section, update-block) and remove the HTML blocks.' );
		}
		if ( $stats['classic'] ) {
			$add( 'classic_content', 'high', 'Classic (non-block) content.', 'Convert to blocks: rebuild the content with core/TFV blocks.' );
		}
		if ( preg_match( '/<style[\s>]/i', $content ) ) {
			$add( 'style_tag', 'high', '<style> in content overrides what the customer sets in the editor.', 'Use block settings, design tokens or a saved block style.' );
		}
		if ( preg_match( '/<script[\s>]/i', $content ) ) {
			$add( 'script_tag', 'high', '<script> in content cannot be edited or reviewed by the customer.', 'Use a block with built-in behaviour (TFV blocks, Interactivity API).' );
		}
		if ( false !== stripos( $content, '!important' ) ) {
			$add( 'important', 'high', '!important in content overrides the customer\'s own settings.', 'Remove it and set the value in the block or in Global Styles.' );
		}
		if ( $stats['unknown'] ) {
			$add( 'unknown_block', 'high', 'Blocks of inactive plugins: ' . implode( ', ', array_slice( array_unique( $stats['unknown'] ), 0, 5 ) ) . '. The editor shows them as unsupported.', 'Activate the plugin or replace these blocks.' );
		}
		if ( $stats['tpl_lock'] ) {
			$add( 'locked_layout', 'medium', $stats['tpl_lock'] . ' block(s) with templateLock "all" or "insert": the customer cannot add, move or remove blocks inside and the editor has no switch to lift it.', 'Remove templateLock (update-block), or use set-customer-mode, whose lock the customer lifts with "Edit pattern".' );
		}
		if ( $stats['lock'] ) {
			$add( 'locked_block', 'low', $stats['lock'] . ' block(s) locked against moving or removing. The customer can unlock them with the lock icon in the block toolbar, but may not know why they are locked.', 'Remove the lock (update-block lock:{}) unless the customer asked for it; then tell them about the lock icon.' );
		}
		if ( $stats['block_css'] ) {
			$add( 'block_custom_css', 'medium', $stats['block_css'] . ' block(s) with per-block custom CSS: the look is hidden from the editor controls.', 'Use block supports (color, spacing, border, typography) or a saved block style.' );
		}
		if ( $stats['css_class'] ) {
			$classes = array_slice( array_keys( $stats['css_class'] ), 0, 8 );
			$add( 'css_class', 'medium', 'Blocks styled only by custom CSS classes (' . implode( ', ', $classes ) . '). Sidebar settings do not change their look.', 'Set colors, spacing and sizes as block attributes or tokens and remove the !important rules for these classes.' );
		}
		if ( $stats['url_only'] ) {
			$add( 'url_only_image', 'medium', $stats['url_only'] . ' image(s) linked by URL only, not by media ID.', 'Set imageId / id so the customer can replace the image from the media library.' );
		}
		if ( $stats['alt'] ) {
			$add( 'missing_alt', 'low', $stats['alt'] . ' image(s) without alt text.', 'Add alt text (accessibility and SEO).' );
		}
		if ( $stats['shortcode'] ) {
			$add( 'shortcode', 'low', $stats['shortcode'] . ' shortcode(s) in text blocks.', 'Prefer blocks; shortcodes are not previewed in the editor.' );
		}
		if ( $stats['hex'] ) {
			$add( 'hardcoded_color', 'low', $stats['hex'] . ' block(s) with a hard-coded color: it will not follow the palette when the customer changes the brand colors.', 'Use a palette color (backgroundColor/textColor slug or var:preset|color|…).' );
		}
		return $out;
	}

	/**
	 * Walk blocks recursively.
	 *
	 * @param array $blocks Blocks.
	 * @param array $stats Counters.
	 * @param array $styled Custom classes styled with !important.
	 * @return void
	 */
	private static function walk( $blocks, &$stats, $styled ) {
		$registry = \WP_Block_Type_Registry::get_instance();
		foreach ( $blocks as $block ) {
			$name  = $block['blockName'];
			$attrs = is_array( $block['attrs'] ) ? $block['attrs'] : array();
			$html  = isset( $block['innerHTML'] ) ? (string) $block['innerHTML'] : '';
			if ( null === $name ) {
				if ( '' !== trim( $html ) ) {
					++$stats['classic'];
				}
				continue;
			}
			if ( 'core/html' === $name ) {
				++$stats['html'];
			} elseif ( ! $registry->is_registered( $name ) && 'core/missing' !== $name && ! self::other_site() ) {
				// Run for another network site (switch_to_blog), the registry only
				// knows the blocks of plugins active here, not there: skip.
				$stats['unknown'][] = $name;
			}
			if ( in_array( $name, array( 'core/image', 'core/cover', 'core/media-text' ), true ) ) {
				if ( empty( $attrs['id'] ) && empty( $attrs['mediaId'] ) && preg_match( '~<img~', $html ) ) {
					++$stats['url_only'];
				}
				if ( preg_match( '~<img[^>]*alt=""~', $html ) || ( preg_match( '~<img~', $html ) && ! preg_match( '~<img[^>]*alt=~', $html ) ) ) {
					++$stats['alt'];
				}
			}
			if ( ! empty( $attrs['imageUrl'] ) && empty( $attrs['imageId'] ) ) {
				++$stats['url_only'];
			}
			// TFV blocks: an image without its own alt text falls back to the
			// Media Library's; report it only when both are empty.
			if ( ! empty( $attrs['imageId'] ) && self::alt_missing( $attrs['imageId'], isset( $attrs['imageAlt'] ) ? $attrs['imageAlt'] : '' ) ) {
				++$stats['alt'];
			}
			if ( 'tfv/gallery' === $name && ! empty( $attrs['images'] ) && is_array( $attrs['images'] ) ) {
				foreach ( $attrs['images'] as $image ) {
					if ( is_array( $image ) && ( ! empty( $image['id'] ) || ! empty( $image['url'] ) ) && self::alt_missing( isset( $image['id'] ) ? $image['id'] : 0, isset( $image['alt'] ) ? $image['alt'] : '' ) ) {
						++$stats['alt'];
					}
				}
			}
			// Depth Scene stores its poster as an editable Media Library ID and
			// uses a separately editable alternative-text field.
			if ( 'tfv/depth-scene' === $name && ! empty( $attrs['poster'] ) && empty( trim( (string) ( isset( $attrs['poster_alt'] ) ? $attrs['poster_alt'] : '' ) ) ) ) {
				++$stats['alt'];
			}
			if ( isset( $attrs['style']['css'] ) && '' !== trim( (string) $attrs['style']['css'] ) ) {
				++$stats['block_css'];
			}
			if ( isset( $attrs['style'] ) && preg_match( '/#[0-9a-f]{3,8}\b/i', (string) wp_json_encode( $attrs['style'] ) ) ) {
				++$stats['hex'];
			}
			if ( ! empty( $attrs['className'] ) ) {
				foreach ( preg_split( '~\s+~', (string) $attrs['className'] ) as $class ) {
					if ( isset( $styled[ $class ] ) ) {
						$stats['css_class'][ $class ] = true;
					}
				}
			}
			if ( in_array( $name, array( 'core/paragraph', 'core/shortcode' ), true ) && preg_match( '~\[[a-z_-]+[^\]]*\]~i', $html ) ) {
				++$stats['shortcode'];
			}
			// "all"/"insert" locks have no switch in the editor; contentOnly
			// is lifted with "Edit pattern", so it is not reported.
			if ( isset( $attrs['templateLock'] ) && in_array( $attrs['templateLock'], array( 'all', 'insert' ), true ) ) {
				++$stats['tpl_lock'];
			}
			if ( ! empty( $attrs['lock']['move'] ) || ! empty( $attrs['lock']['remove'] ) ) {
				++$stats['lock'];
			}
			if ( ! empty( $block['innerBlocks'] ) ) {
				self::walk( $block['innerBlocks'], $stats, $styled );
			}
		}
	}

	/**
	 * Whether an image has no alt text, neither its own nor the Media Library's.
	 *
	 * @param int    $id  Attachment ID (0 for none).
	 * @param string $alt Alt text set on the block.
	 * @return bool
	 */
	private static function alt_missing( $id, $alt ) {
		if ( '' !== trim( (string) $alt ) ) {
			return false;
		}
		return ! $id || '' === trim( (string) get_post_meta( (int) $id, '_wp_attachment_image_alt', true ) );
	}

	/**
	 * Whether the audit runs for another network site than the request's
	 * own: then plugins active only on that site are not loaded.
	 *
	 * @return bool
	 */
	private static function other_site() {
		return is_multisite() && function_exists( 'ms_is_switched' ) && ms_is_switched();
	}
}
