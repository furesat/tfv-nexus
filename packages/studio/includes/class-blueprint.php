<?php
/**
 * Site Blueprint: one JSON description of a site that AI agents write and
 * people can read, turned into ordinary WordPress content.
 *
 * @package TFV\Studio
 */

namespace TFV\Studio;

use TFV\Studio\Markup as M;

defined( 'ABSPATH' ) || exit;

/**
 * Format (version 1; full JSON Schema in includes/blueprint.schema.json):
 *
 *     {
 *       "version": 1,
 *       "name": "Croatia Classic Tours",
 *       "design": { "preset": "classic-heritage", "tokens": { "primary": "#0b2a3c" } },
 *       "header": { "design": "header-sticky-dark" },
 *       "footer": { "blocks": "<!-- wp:group … -->" },
 *       "menu":   { "items": [ { "label": "Reisen", "page": "reisen" } ] },
 *       "pages":  [ {
 *         "slug": "startseite", "title": "Startseite", "front": true, "template": "tfv-landing",
 *         "sections": [
 *           { "pattern": "hero-cinematic",
 *             "content": { "0": { "heading": "Oldtimer-Reisen", "text": "…" } },
 *             "responsive": { "0": { "mobile": { "textAlign": "center" } } } },
 *           { "blocks": "<!-- wp:paragraph --><p>Free block markup</p><!-- /wp:paragraph -->" }
 *         ] } ]
 *     }
 *
 * Everything it creates is normal WordPress content: pages made of blocks, a
 * wp_navigation menu, header/footer template parts, the design preset. The
 * install is recorded so it can be removed again (Site_Kits::remove()).
 */
final class Blueprint {

	const VERSION = 1;

	/**
	 * The JSON Schema.
	 *
	 * @return array
	 */
	public static function schema() {
		$file = TFV_STUDIO_DIR . 'includes/blueprint.schema.json';
		$json = is_readable( $file ) ? json_decode( (string) file_get_contents( $file ), true ) : null; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local plugin file.
		if ( ! is_array( $json ) ) {
			return array();
		}
		// Presets and header/footer designs can be extended by kits and filters,
		// so the enums always reflect what this site can actually build.
		$json['properties']['design']['properties']['preset']['enum'] = array_keys( Design_System::presets() );
		$json['$defs']['part']['properties']['design']['enum']        = array_merge( array_keys( Theme_Builder::headers() ), array_keys( Theme_Builder::footers() ) );
		$fonts = array_keys( Design_System::fonts() );
		if ( $fonts ) {
			$json['properties']['design']['properties']['tokens']['properties']['heading_font']['enum'] = $fonts;
			$json['properties']['design']['properties']['tokens']['properties']['body_font']['enum']    = $fonts;
		}
		return $json;
	}

	/**
	 * Editable slots of every library pattern: block paths and what can be set.
	 *
	 * @return array slug => { title, category, slots: [ { path, block, set } ] }
	 */
	public static function pattern_slots() {
		$out = array();
		foreach ( Patterns::library() as $slug => $pattern ) {
			$slots = array();
			foreach ( Page_Builder::outline( Page_Builder::parse( $pattern['content'] ) ) as $entry ) {
				$set = self::settable( $entry['block'] );
				if ( ! $set ) {
					continue;
				}
				$slot = array(
					'path'  => $entry['path'],
					'block' => $entry['block'],
					'set'   => $set,
				);
				if ( isset( $entry['text'] ) ) {
					$slot['now'] = $entry['text'];
				} elseif ( isset( $entry['attributes']['heading'] ) ) {
					$slot['now'] = wp_strip_all_tags( (string) $entry['attributes']['heading'] );
				} elseif ( isset( $entry['attributes']['title'] ) ) {
					$slot['now'] = wp_strip_all_tags( (string) $entry['attributes']['title'] );
				}
				$slots[] = $slot;
			}
			$out[ $slug ] = array(
				'title'    => wp_strip_all_tags( $pattern['title'] ),
				'category' => $pattern['categories'][0],
				'page'     => ! empty( $pattern['page'] ),
				'slots'    => $slots,
			);
		}
		return $out;
	}

	/**
	 * Keys a blueprint may set on a block.
	 *
	 * @param string $name Block name.
	 * @return string[]
	 */
	private static function settable( $name ) {
		$core = array(
			'core/heading'   => array( 'text' ),
			'core/paragraph' => array( 'text' ),
			'core/button'    => array( 'text', 'url' ),
			'core/image'     => array( 'id', 'url', 'alt' ),
			'core/list-item' => array( 'text' ),
		);
		if ( isset( $core[ $name ] ) ) {
			return $core[ $name ];
		}
		if ( 0 === strpos( $name, 'tfv/' ) ) {
			$type = \WP_Block_Type_Registry::get_instance()->get_registered( $name );
			if ( $type && is_array( $type->attributes ) ) {
				return array_values(
					array_diff( array_keys( $type->attributes ), array( 'tfvResponsive', 'tfvVisibility', 'tfvAnimation', 'lock', 'metadata', 'className', 'style' ) )
				);
			}
		}
		return array();
	}

	/**
	 * Validate a blueprint. Errors stop apply(); warnings are advice.
	 *
	 * @param mixed $bp Blueprint (array or JSON string).
	 * @return array{valid: bool, errors: array, warnings: array, blueprint: array}
	 */
	public static function validate( $bp ) {
		if ( is_string( $bp ) ) {
			$bp = json_decode( $bp, true );
		}
		$errors   = array();
		$warnings = array();
		$err      = static function ( $path, $message ) use ( &$errors ) {
			$errors[] = array(
				'path'    => $path,
				'message' => $message,
			);
		};
		$warn     = static function ( $path, $message ) use ( &$warnings ) {
			$warnings[] = array(
				'path'    => $path,
				'message' => $message,
			);
		};
		if ( ! is_array( $bp ) ) {
			$err( '', 'Blueprint must be a JSON object.' );
			return array(
				'valid'     => false,
				'errors'    => $errors,
				'warnings'  => $warnings,
				'blueprint' => array(),
			);
		}
		foreach ( array_diff( array_keys( $bp ), array( '$schema', 'version', 'name', 'description', 'language', 'design', 'block_styles', 'component_styles', 'header', 'footer', 'menu', 'pages' ) ) as $key ) {
			$warn( '/' . $key, 'Unknown key, ignored.' );
		}
		if ( ! isset( $bp['version'] ) || self::VERSION !== (int) $bp['version'] ) {
			$err( '/version', 'version must be 1.' );
		}
		if ( empty( $bp['name'] ) || ! is_string( $bp['name'] ) ) {
			$err( '/name', 'name is required.' );
		}
		if ( isset( $bp['design'] ) ) {
			if ( ! empty( $bp['design']['preset'] ) && ! isset( Design_System::presets()[ $bp['design']['preset'] ] ) ) {
				$err( '/design/preset', 'Unknown preset. Valid: ' . implode( ', ', array_keys( Design_System::presets() ) ) );
			}
			if ( isset( $bp['design']['tokens'] ) ) {
				if ( ! is_array( $bp['design']['tokens'] ) ) {
					$err( '/design/tokens', 'tokens must be an object.' );
				} else {
					$clean = Design_System::sanitize_tokens( $bp['design']['tokens'] );
					foreach ( array_diff( array_keys( $bp['design']['tokens'] ), array_keys( $clean ) ) as $key ) {
						$err( '/design/tokens/' . $key, 'Unknown or invalid token value.' );
					}
				}
			}
		}
		if ( isset( $bp['block_styles'] ) ) {
			if ( ! is_array( $bp['block_styles'] ) ) {
				$err( '/block_styles', 'block_styles must be a list.' );
			} else {
				foreach ( array_values( $bp['block_styles'] ) as $i => $style ) {
					$checked = Block_Styles::validate( is_array( $style ) ? $style : array() );
					if ( is_wp_error( $checked ) ) {
						$err( '/block_styles/' . $i, $checked->get_error_message() );
					}
				}
			}
		}
		if ( isset( $bp['component_styles'] ) ) {
			$checked = is_array( $bp['component_styles'] ) ? Component_Styles::validate( isset( $bp['component_styles']['components'] ) ? $bp['component_styles'] : array( 'components' => $bp['component_styles'] ) ) : new \WP_Error( 'x', 'component_styles must be an object.' );
			if ( is_wp_error( $checked ) ) {
				$err( '/component_styles', $checked->get_error_message() );
			}
		}
		foreach ( array( 'header', 'footer' ) as $area ) {
			if ( ! isset( $bp[ $area ] ) ) {
				continue;
			}
			$designs = 'header' === $area ? Theme_Builder::headers() : Theme_Builder::footers();
			if ( ! empty( $bp[ $area ]['design'] ) && ! isset( $designs[ $bp[ $area ]['design'] ] ) ) {
				$err( '/' . $area . '/design', 'Unknown design. Valid: ' . implode( ', ', array_keys( $designs ) ) );
			} elseif ( ! empty( $bp[ $area ]['blocks'] ) ) {
				self::check_markup( $bp[ $area ]['blocks'], '/' . $area . '/blocks', $err, $warn );
			} elseif ( empty( $bp[ $area ]['design'] ) ) {
				$err( '/' . $area, 'Give design or blocks.' );
			}
		}
		$slugs = array();
		$pages = isset( $bp['pages'] ) && is_array( $bp['pages'] ) ? array_values( $bp['pages'] ) : array();
		if ( ! $pages ) {
			$err( '/pages', 'At least one page is required.' );
		}
		$library   = Patterns::library();
		$templates = wp_is_block_theme() ? wp_get_theme()->get_page_templates( null, 'page' ) : array();
		$fronts    = 0;
		foreach ( $pages as $i => $page ) {
			$at = '/pages/' . $i;
			if ( empty( $page['slug'] ) || sanitize_title( $page['slug'] ) !== $page['slug'] ) {
				$err( $at . '/slug', 'slug is required (lowercase letters, digits and hyphens).' );
			} elseif ( isset( $slugs[ $page['slug'] ] ) ) {
				$err( $at . '/slug', 'Duplicate slug.' );
			} else {
				$slugs[ $page['slug'] ] = true;
			}
			if ( empty( $page['title'] ) ) {
				$err( $at . '/title', 'title is required.' );
			}
			if ( ! empty( $page['front'] ) ) {
				++$fronts;
			}
			if ( ! empty( $page['template'] ) && 'default' !== $page['template'] && ! isset( $templates[ $page['template'] ] ) ) {
				$warn( $at . '/template', 'Template not available on this site; the default template is used.' );
			}
			if ( ! empty( $page['parent'] ) && ! isset( $slugs[ $page['parent'] ] ) ) {
				$err( $at . '/parent', 'parent must be the slug of an earlier page.' );
			}
			$sections = isset( $page['sections'] ) && is_array( $page['sections'] ) ? array_values( $page['sections'] ) : array();
			if ( ! $sections ) {
				$warn( $at . '/sections', 'Page has no sections; it will be empty.' );
			}
			foreach ( $sections as $j => $section ) {
				$sat = $at . '/sections/' . $j;
				if ( ! empty( $section['pattern'] ) ) {
					if ( ! isset( $library[ $section['pattern'] ] ) ) {
						$err( $sat . '/pattern', 'Unknown pattern. See pattern_slots in get-blueprint-schema.' );
						continue;
					}
					$blocks = Page_Builder::parse( $library[ $section['pattern'] ]['content'] );
				} elseif ( ! empty( $section['blocks'] ) ) {
					$blocks = self::check_markup( $section['blocks'], $sat . '/blocks', $err, $warn );
				} else {
					$err( $sat, 'Give pattern or blocks.' );
					continue;
				}
				foreach ( array( 'content', 'responsive' ) as $kind ) {
					if ( empty( $section[ $kind ] ) ) {
						continue;
					}
					if ( ! is_array( $section[ $kind ] ) ) {
						$err( $sat . '/' . $kind, $kind . ' must be an object keyed by block path.' );
						continue;
					}
					foreach ( $section[ $kind ] as $path => $values ) {
						$block = self::find( $blocks, (string) $path );
						if ( ! $block ) {
							$err( $sat . '/' . $kind . '/' . $path, 'No block at this path in the section.' );
							continue;
						}
						if ( 'content' === $kind ) {
							$allowed = self::settable( $block['blockName'] );
							foreach ( array_keys( (array) $values ) as $key ) {
								if ( ! in_array( $key, $allowed, true ) ) {
									$err( $sat . '/content/' . $path . '/' . $key, 'Cannot set "' . $key . '" on ' . $block['blockName'] . '. Settable: ' . implode( ', ', $allowed ) );
								}
							}
						} else {
							foreach ( array_keys( (array) $values ) as $device ) {
								if ( ! in_array( $device, Responsive::DEVICES, true ) ) {
									$err( $sat . '/responsive/' . $path . '/' . $device, 'Device must be desktop, tablet or mobile.' );
								}
							}
						}
					}
				}
			}
		}
		if ( $fronts > 1 ) {
			$err( '/pages', 'Only one page can be the front page.' );
		}
		if ( isset( $bp['menu']['items'] ) && is_array( $bp['menu']['items'] ) ) {
			foreach ( array_values( $bp['menu']['items'] ) as $i => $item ) {
				if ( empty( $item['label'] ) || ( empty( $item['page'] ) && empty( $item['url'] ) ) ) {
					$err( '/menu/items/' . $i, 'Each item needs label and page (slug) or url.' );
				} elseif ( ! empty( $item['page'] ) && ! isset( $slugs[ $item['page'] ] ) && ! get_page_by_path( $item['page'] ) ) {
					$err( '/menu/items/' . $i . '/page', 'Unknown page slug.' );
				}
			}
		}
		return array(
			'valid'     => ! $errors,
			'errors'    => $errors,
			'warnings'  => $warnings,
			'blueprint' => $bp,
		);
	}

	/**
	 * Parse and sanity-check free block markup.
	 *
	 * @param string   $markup Markup.
	 * @param string   $at JSON path.
	 * @param callable $err Error collector.
	 * @param callable $warn Warning collector.
	 * @return array Blocks.
	 */
	private static function check_markup( $markup, $at, $err, $warn ) {
		$blocks = is_string( $markup ) ? Page_Builder::parse( $markup ) : array();
		if ( ! $blocks ) {
			$err( $at, 'blocks must be serialized block markup (<!-- wp:… -->).' );
			return array();
		}
		$registry = \WP_Block_Type_Registry::get_instance();
		$walk     = static function ( $children ) use ( &$walk, $registry, $at, $err, $warn ) {
			foreach ( $children as $block ) {
				if ( null === $block['blockName'] ) {
					if ( '' !== trim( (string) $block['innerHTML'] ) ) {
						$warn( $at, 'Contains classic HTML outside blocks; the customer cannot edit it visually.' );
					}
					continue;
				}
				if ( 'core/html' === $block['blockName'] ) {
					$warn( $at, 'Uses Custom HTML; rebuild it with blocks so the customer can edit it.' );
				} elseif ( ! $registry->is_registered( $block['blockName'] ) ) {
					// Kept as is (content is never lost), but the editor shows it as unsupported.
					$warn( $at, 'Block ' . $block['blockName'] . ' is not registered on this site; the editor will show it as unsupported.' );
				}
				$walk( $block['innerBlocks'] );
			}
		};
		$walk( $blocks );
		return $blocks;
	}

	/**
	 * Block at a path (read only).
	 *
	 * @param array  $blocks Blocks.
	 * @param string $path Path.
	 * @return array|null
	 */
	private static function find( $blocks, $path ) {
		$ref = &self::ref( $blocks, $path );
		return $ref;
	}

	/**
	 * Reference to the block at a path.
	 *
	 * @param array  $blocks Blocks.
	 * @param string $path Path such as "0" or "2.1".
	 * @return array|null
	 */
	private static function &ref( &$blocks, $path ) {
		$null = null;
		$list = &$blocks;
		$node = null;
		foreach ( explode( '.', $path ) as $step ) {
			if ( ! ctype_digit( $step ) ) {
				return $null;
			}
			$named = array();
			foreach ( array_keys( $list ) as $key ) {
				if ( null !== $list[ $key ]['blockName'] ) {
					$named[] = $key;
				}
			}
			if ( ! isset( $named[ (int) $step ] ) ) {
				return $null;
			}
			$node = &$list[ $named[ (int) $step ] ];
			$list = &$node['innerBlocks'];
		}
		return $node;
	}

	/**
	 * Set text/link/image on a core block, keeping its saved HTML valid.
	 *
	 * @param array $block Block (by reference).
	 * @param array $values Values.
	 * @return void
	 */
	private static function set_core( &$block, $values ) {
		$inline = array(
			'em'     => array(),
			'strong' => array(),
			'br'     => array(),
			'span'   => array( 'class' => true ),
			'a'      => array(
				'href'   => true,
				'target' => true,
				'rel'    => true,
			),
		);
		$name   = $block['blockName'];
		$html   = (string) $block['innerHTML'];
		if ( in_array( $name, array( 'core/heading', 'core/paragraph', 'core/list-item' ), true ) && isset( $values['text'] ) ) {
			$html = preg_replace( '~^(\s*<[a-z0-9]+[^>]*>).*(</[a-z0-9]+>\s*)$~s', '$1' . str_replace( array( '\\', '$' ), array( '\\\\', '\\$' ), wp_kses( (string) $values['text'], $inline ) ) . '$2', $html );
		} elseif ( 'core/button' === $name ) {
			$tag = new \WP_HTML_Tag_Processor( $html );
			if ( $tag->next_tag( 'a' ) && isset( $values['url'] ) ) {
				$tag->set_attribute( 'href', esc_url_raw( (string) $values['url'] ) );
			}
			$html = $tag->get_updated_html();
			if ( isset( $values['text'] ) ) {
				$html = preg_replace( '~(<a[^>]*>).*?(</a>)~s', '$1' . str_replace( array( '\\', '$' ), array( '\\\\', '\\$' ), wp_kses( (string) $values['text'], $inline ) ) . '$2', $html );
			}
		} elseif ( 'core/image' === $name ) {
			$id  = isset( $values['id'] ) ? absint( $values['id'] ) : 0;
			$url = isset( $values['url'] ) ? (string) $values['url'] : ( $id ? (string) wp_get_attachment_image_url( $id, 'large' ) : '' );
			$tag = new \WP_HTML_Tag_Processor( $html );
			if ( $tag->next_tag( 'img' ) ) {
				if ( $url ) {
					$tag->set_attribute( 'src', esc_url_raw( $url ) );
				}
				if ( isset( $values['alt'] ) ) {
					$tag->set_attribute( 'alt', sanitize_text_field( (string) $values['alt'] ) );
				}
				if ( $id ) {
					$tag->set_attribute( 'class', 'wp-image-' . $id );
					$block['attrs']['id'] = $id;
				}
			}
			$html = $tag->get_updated_html();
		}
		$block['innerHTML'] = $html;
		if ( 1 === count( $block['innerContent'] ) ) {
			$block['innerContent'] = array( $html );
		}
	}

	/**
	 * Build one section's blocks.
	 *
	 * @param array $section Section.
	 * @return array|\WP_Error Blocks.
	 */
	public static function section( $section ) {
		$library = Patterns::library();
		$blocks  = ! empty( $section['pattern'] ) ? Page_Builder::parse( $library[ $section['pattern'] ]['content'] ) : Page_Builder::parse( (string) $section['blocks'] );
		foreach ( isset( $section['content'] ) ? (array) $section['content'] : array() as $path => $values ) {
			$block = self::find( $blocks, (string) $path );
			if ( ! $block ) {
				continue;
			}
			if ( 0 === strpos( $block['blockName'], 'tfv/' ) ) {
				$updated = Page_Builder::update( $blocks, (string) $path, (array) $values );
				if ( is_wp_error( $updated ) ) {
					return $updated;
				}
				$blocks = $updated;
			} else {
				$ref = &self::ref( $blocks, (string) $path );
				self::set_core( $ref, (array) $values );
				unset( $ref );
			}
		}
		foreach ( isset( $section['responsive'] ) ? (array) $section['responsive'] : array() as $path => $devices ) {
			foreach ( (array) $devices as $device => $settings ) {
				$updated = Page_Builder::set_responsive( $blocks, (string) $path, $device, (array) $settings );
				if ( ! is_wp_error( $updated ) ) {
					$blocks = $updated;
				}
			}
		}
		return $blocks;
	}

	/**
	 * Build the site from a blueprint on the current site.
	 *
	 * @param mixed $bp Blueprint.
	 * @param array $args status (draft|publish, overrides pages), design, parts, front (bool), source (label).
	 * @return array|\WP_Error
	 */
	public static function apply( $bp, $args = array() ) {
		$check = self::validate( $bp );
		if ( ! $check['valid'] ) {
			$lines = array();
			foreach ( array_slice( $check['errors'], 0, 5 ) as $error ) {
				$lines[] = $error['path'] . ' ' . $error['message'];
			}
			return new \WP_Error(
				'tfv_blueprint_invalid',
				'Blueprint has errors: ' . implode( '; ', $lines ),
				array(
					'status' => 400,
					'errors' => $check['errors'],
				)
			);
		}
		$bp          = $check['blueprint'];
		$args        = wp_parse_args(
			$args,
			array(
				'status' => '',
				'design' => true,
				'parts'  => true,
				'front'  => true,
				'source' => 'blueprint',
			)
		);
		$can_publish = current_user_can( 'publish_pages' );
		$id          = 'kit' . gmdate( 'YmdHis' ) . strtolower( wp_generate_password( 4, false, false ) );
		$record      = array(
			'kit'           => $args['source'],
			'name'          => $bp['name'],
			'created'       => array(),
			'skipped'       => array(),
			'menu'          => 0,
			'parts'         => array(),
			'design_before' => get_option( Design_System::OPTION, null ),
			'show_on_front' => get_option( 'show_on_front' ),
			'page_on_front' => (int) get_option( 'page_on_front' ),
			'time'          => time(),
		);
		$ids         = array();
		$front       = 0;
		$menu_pages  = array();
		foreach ( $bp['pages'] as $page ) {
			$existing = get_page_by_path( ( ! empty( $page['parent'] ) ? $page['parent'] . '/' : '' ) . $page['slug'], OBJECT, 'page' );
			if ( $existing && 'trash' !== $existing->post_status ) {
				$record['skipped'][]  = $page['slug'];
				$ids[ $page['slug'] ] = (int) $existing->ID;
			} else {
				$blocks = array();
				foreach ( isset( $page['sections'] ) ? $page['sections'] : array() as $section ) {
					$built = self::section( $section );
					if ( is_wp_error( $built ) ) {
						return $built;
					}
					$blocks = array_merge( $blocks, $built );
				}
				$status  = $args['status'] ? $args['status'] : ( isset( $page['status'] ) ? $page['status'] : 'draft' );
				$status  = 'publish' === $status && $can_publish ? 'publish' : 'draft';
				$post_id = wp_insert_post(
					wp_slash(
						array(
							'post_type'    => 'page',
							'post_status'  => $status,
							'post_title'   => $page['title'],
							'post_name'    => $page['slug'],
							'post_parent'  => ! empty( $page['parent'] ) && isset( $ids[ $page['parent'] ] ) ? $ids[ $page['parent'] ] : 0,
							'post_excerpt' => isset( $page['excerpt'] ) ? $page['excerpt'] : '',
							'post_content' => Page_Builder::serialize( $blocks ),
							'menu_order'   => count( $ids ),
						)
					),
					true
				);
				if ( is_wp_error( $post_id ) ) {
					return $post_id;
				}
				update_post_meta( $post_id, Site_Kits::META, $id );
				$template = isset( $page['template'] ) ? $page['template'] : 'tfv-landing';
				$valid    = wp_get_theme()->get_page_templates( get_post( $post_id ), 'page' );
				if ( isset( $valid[ $template ] ) ) {
					update_post_meta( $post_id, '_wp_page_template', $template );
				}
				if ( ! empty( $page['seo'] ) && is_array( $page['seo'] ) ) {
					self::seo( $post_id, $page['seo'] );
				}
				$record['created'][]  = (int) $post_id;
				$ids[ $page['slug'] ] = (int) $post_id;
			}
			if ( ! empty( $page['front'] ) ) {
				$front = $ids[ $page['slug'] ];
			} elseif ( ! isset( $page['menu'] ) || $page['menu'] ) {
				$menu_pages[] = array(
					'label' => $page['title'],
					'page'  => $page['slug'],
				);
			}
		}
		$items = isset( $bp['menu']['items'] ) && is_array( $bp['menu']['items'] ) ? $bp['menu']['items'] : $menu_pages;
		$menu  = '';
		foreach ( $items as $item ) {
			$page_id = ! empty( $item['page'] ) ? ( isset( $ids[ $item['page'] ] ) ? $ids[ $item['page'] ] : (int) ( get_page_by_path( $item['page'] ) ? get_page_by_path( $item['page'] )->ID : 0 ) ) : 0;
			$attrs   = $page_id ? array(
				'label' => $item['label'],
				'type'  => 'page',
				'id'    => $page_id,
				'url'   => get_permalink( $page_id ),
				'kind'  => 'post-type',
			) : array(
				'label' => $item['label'],
				'url'   => esc_url_raw( $item['url'] ),
				'kind'  => 'custom',
			);
			$menu   .= M::block( 'navigation-link', $attrs );
		}
		$menu_id = wp_insert_post(
			wp_slash(
				array(
					'post_type'    => 'wp_navigation',
					'post_status'  => 'publish',
					'post_title'   => $bp['name'] . ' – ' . __( 'Main menu', 'tfv-dynamic-studio' ),
					'post_content' => $menu,
				)
			),
			true
		);
		if ( ! is_wp_error( $menu_id ) ) {
			$record['menu'] = (int) $menu_id;
		}
		if ( $args['design'] && ! empty( $bp['design'] ) ) {
			if ( ! empty( $bp['design']['preset'] ) ) {
				Design_System::apply_preset( $bp['design']['preset'] );
			}
			if ( ! empty( $bp['design']['tokens'] ) ) {
				Design_System::update_tokens( $bp['design']['tokens'] );
			}
		}
		if ( $args['design'] && ! empty( $bp['block_styles'] ) && is_array( $bp['block_styles'] ) ) {
			foreach ( $bp['block_styles'] as $style ) {
				$saved = Block_Styles::save( (array) $style );
				if ( ! is_wp_error( $saved ) ) {
					$record['block_styles'][] = $saved['saved']['name'];
				}
			}
			Block_Styles::register();
		}
		if ( $args['design'] && ! empty( $bp['component_styles'] ) && is_array( $bp['component_styles'] ) ) {
			$saved = Component_Styles::save( $bp['component_styles'] );
			if ( ! is_wp_error( $saved ) ) {
				$record['component_styles'] = true;
			}
		}
		if ( $args['parts'] && wp_is_block_theme() ) {
			foreach ( array( 'header', 'footer' ) as $area ) {
				if ( empty( $bp[ $area ] ) ) {
					continue;
				}
				$applied = ! empty( $bp[ $area ]['design'] )
					? Theme_Builder::apply_part( $area, $bp[ $area ]['design'], $record['menu'] )
					: Theme_Builder::apply_markup( $area, (string) $bp[ $area ]['blocks'], $record['menu'] );
				if ( ! is_wp_error( $applied ) ) {
					$record['parts'][] = $area;
				}
			}
		}
		if ( $args['front'] && $front ) {
			update_option( 'show_on_front', 'page' );
			update_option( 'page_on_front', $front );
		}
		$installs        = Site_Kits::installs();
		$installs[ $id ] = $record;
		update_option( Site_Kits::INSTALLS, $installs, false );
		$pages = array();
		foreach ( $record['created'] as $post_id ) {
			$pages[] = array(
				'post_id'  => $post_id,
				'title'    => get_the_title( $post_id ),
				'slug'     => get_post_field( 'post_name', $post_id ),
				'status'   => get_post_status( $post_id ),
				'edit_url' => admin_url( 'post.php?post=' . $post_id . '&action=edit' ),
			);
		}
		return array(
			'summary'    => 'Blueprint applied: ' . $bp['name'] . ' (' . count( $record['created'] ) . ' pages)',
			'install_id' => $id,
			'pages'      => $pages,
			'skipped'    => $record['skipped'],
			'menu_id'    => $record['menu'],
			'parts'      => $record['parts'],
			'warnings'   => $check['warnings'],
			'next'       => 'Review the pages, replace remaining placeholder texts and images, then run audit-editability. remove-site-kit with install_id undoes everything.',
		);
	}

	/**
	 * Write SEO title/description for the active SEO plugin (Yoast, Rank Math)
	 * and always as TFV meta.
	 *
	 * @param int   $post_id Page.
	 * @param array $seo title, description.
	 * @return void
	 */
	private static function seo( $post_id, $seo ) {
		$title = isset( $seo['title'] ) ? sanitize_text_field( $seo['title'] ) : '';
		$desc  = isset( $seo['description'] ) ? sanitize_text_field( $seo['description'] ) : '';
		$keys  = array(
			'tfv_seo_title'         => $title,
			'tfv_seo_description'   => $desc,
			'_yoast_wpseo_title'    => defined( 'WPSEO_VERSION' ) ? $title : '',
			'_yoast_wpseo_metadesc' => defined( 'WPSEO_VERSION' ) ? $desc : '',
			'rank_math_title'       => class_exists( '\\RankMath' ) ? $title : '',
			'rank_math_description' => class_exists( '\\RankMath' ) ? $desc : '',
		);
		foreach ( $keys as $key => $value ) {
			if ( '' !== $value ) {
				update_post_meta( $post_id, $key, $value );
			}
		}
	}

	/**
	 * Describe the current site as a blueprint (pages as free block markup).
	 *
	 * @param array $args limit (pages, default 30), include_content (default true).
	 * @return array
	 */
	public static function export( $args = array() ) {
		$state = Design_System::state();
		$bp    = array(
			'$schema' => 'https://tfv.studio/schema/blueprint-1.json',
			'version' => self::VERSION,
			'name'    => get_bloginfo( 'name' ),
			'design'  => array( 'preset' => $state['preset'] ),
		);
		if ( $state['overrides'] ) {
			$bp['design']['tokens'] = $state['overrides'];
		}
		if ( Block_Styles::all() ) {
			$bp['block_styles'] = array_values( Block_Styles::all() );
		}
		$components = Component_Styles::get();
		if ( $components['components'] ) {
			$bp['component_styles'] = $components;
		}
		if ( wp_is_block_theme() ) {
			foreach ( array( 'header', 'footer' ) as $area ) {
				$part = get_block_template( get_stylesheet() . '//' . $area, 'wp_template_part' );
				if ( $part && '' !== trim( (string) $part->content ) ) {
					$bp[ $area ] = array( 'blocks' => $part->content );
				}
			}
		}
		$front       = (int) get_option( 'page_on_front' );
		$pages       = get_pages(
			array(
				'post_status' => 'publish',
				'number'      => isset( $args['limit'] ) ? max( 1, min( 200, (int) $args['limit'] ) ) : 30,
				'sort_column' => 'menu_order,post_title',
			)
		);
		$bp['pages'] = array();
		$known       = array();
		foreach ( $pages as $page ) {
			$known[ $page->ID ] = $page->post_name;
		}
		foreach ( $pages as $page ) {
			$entry    = array(
				'slug'  => $page->post_name,
				'title' => $page->post_title,
			);
			$template = get_page_template_slug( $page );
			if ( $template ) {
				$entry['template'] = $template;
			}
			if ( $page->post_parent && isset( $known[ $page->post_parent ] ) ) {
				$entry['parent'] = $known[ $page->post_parent ];
			}
			if ( $front === (int) $page->ID ) {
				$entry['front'] = true;
			}
			if ( ! isset( $args['include_content'] ) || $args['include_content'] ) {
				$entry['sections'] = array( array( 'blocks' => $page->post_content ) );
			}
			$bp['pages'][] = $entry;
		}
		// Parents must come before children.
		$ordered = array();
		$placed  = array();
		$pending = $bp['pages'];
		while ( $pending ) {
			$progress = false;
			foreach ( $pending as $key => $entry ) {
				if ( empty( $entry['parent'] ) || isset( $placed[ $entry['parent'] ] ) ) {
					$ordered[]                = $entry;
					$placed[ $entry['slug'] ] = true;
					unset( $pending[ $key ] );
					$progress = true;
				}
			}
			if ( ! $progress ) {
				foreach ( $pending as $entry ) {
					unset( $entry['parent'] );
					$ordered[] = $entry;
				}
				break;
			}
		}
		$bp['pages'] = $ordered;
		return $bp;
	}
}
