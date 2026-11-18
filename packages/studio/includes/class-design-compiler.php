<?php
/**
 * Deterministic, fail-closed design IR -> editable Gutenberg compiler.
 *
 * @package TFV\Studio
 */

namespace TFV\Studio;

defined( 'ABSPATH' ) || exit;

/**
 * Design Compiler v1 works on an explicit, render-agnostic intermediate
 * representation (IR). A browser/source adapter produces this IR from a
 * rendered HTML/React page. This class never evaluates source CSS or JS.
 *
 * Fidelity is NOT assumed: unmapped style/behavior produces blockers, and
 * every compiled draft still requires browser comparison + editability audit.
 */
final class Design_Compiler {
	const SCHEMA    = 'tfv.design-ir.v1';
	const MAX_NODES = 1200;
	const MAX_DEPTH = 24;
	const MAX_BYTES = 524288;

	/**
	 * Compile a design IR to serialized editable WordPress blocks.
	 *
	 * @param array $document Design IR (schema, nodes, dependencies).
	 * @return array|\WP_Error Preview, report and native block markup.
	 */
	public static function compile( $document ) {
		if ( ! is_array( $document ) || self::SCHEMA !== ( isset( $document['schema'] ) ? $document['schema'] : '' ) ) {
			return new \WP_Error( 'tfv_design_schema', 'Expected a tfv.design-ir.v1 document.', array( 'status' => 400 ) );
		}
		if ( ! isset( $document['nodes'] ) || ! is_array( $document['nodes'] ) || ! self::is_list( $document['nodes'] ) ) {
			return new \WP_Error( 'tfv_design_nodes', 'Document nodes must be a list.', array( 'status' => 400 ) );
		}
		$bytes = strlen( wp_json_encode( $document ) );
		if ( $bytes > self::MAX_BYTES ) {
			return new \WP_Error( 'tfv_design_too_large', 'Design IR exceeds 512 KiB.', array( 'status' => 413 ) );
		}

		$schema = Json_Schema::load( TFV_STUDIO_DIR . 'includes/design-ir.schema.json' );
		if ( ! $schema ) {
			return new \WP_Error( 'tfv_design_schema_unavailable', 'Design IR validator schema not found.', array( 'status' => 500 ) );
		}
		$errors = Json_Schema::validate( $document, $schema );
		if ( $errors ) {
			return new \WP_Error(
				'tfv_design_invalid_ir',
				'Invalid design IR: ' . implode( '; ', $errors ),
				array(
					'status' => 400,
					'errors' => $errors,
				)
			);
		}
		$report = array(
			'converted'             => array(),
			'source_mappings'       => array(),
			'native_style_mappings' => array(),
			'blockers'              => array(),
			'warnings'              => array(),
			'node_count'            => 0,
			'visual_fidelity'       => 'unverified',
			'editor_validation'     => 'unverified',
			'editability_audit'     => 'unverified',
			'requires_manual_qa'    => true,
		);
		$deps   = isset( $document['dependencies'] ) && is_array( $document['dependencies'] ) ? $document['dependencies'] : array();
		foreach ( array( 'css', 'javascript', 'animations', 'fonts', 'external_assets', 'responsive_rules', 'interactions' ) as $dependency ) {
			if ( ! empty( $deps[ $dependency ] ) ) {
				self::blocker( $report, 'unmapped_dependency', '/dependencies/' . $dependency, 'Source ' . $dependency . ' requires explicit native mapping and visual QA.' );
			}
		}
		$markup = self::compile_children( $document['nodes'], $report, '/nodes', 0 );
		if ( '' === trim( $markup ) ) {
			self::blocker( $report, 'empty_design', '/nodes', 'Design produced no editable blocks.' );
		}
		$ready = ! $report['blockers'] && '' !== trim( $markup );
		return array(
			'schema'          => self::SCHEMA,
			'ready_for_draft' => $ready,
			'markup'          => $markup,
			'report'          => $report,
			'note'            => 'Draft readiness is not proof of visual fidelity. Compare source and WordPress on desktop, tablet and mobile; run audit-editability and editor validation before delivery.',
		);
	}

	/**
	 * Determine whether an array has consecutive numeric keys.
	 *
	 * @param mixed $value Data.
	 * @return bool Whether it is an ordered list.
	 */
	private static function is_list( $value ) {
		return array_keys( $value ) === range( 0, count( $value ) - 1 ) || array() === $value;
	}

	/**
	 * Add a structured loss-of-fidelity blocker.
	 *
	 * @param array  $report  Mutable compilation report.
	 * @param string $code    Blocker code.
	 * @param string $path    IR node location.
	 * @param string $message Human-readable problem.
	 * @return void
	 */
	private static function blocker( &$report, $code, $path, $message ) {
		$report['blockers'][] = array(
			'code'    => $code,
			'path'    => $path,
			'message' => $message,
		);
	}

	/**
	 * Record a generated native block.
	 *
	 * @param array  $report Mutable compilation report.
	 * @param string $name   Registered block name.
	 * @return void
	 */
	private static function converted( &$report, $name ) {
		$report['converted'][ $name ] = isset( $report['converted'][ $name ] ) ? $report['converted'][ $name ] + 1 : 1;
	}

	/**
	 * Sanitize supported inline markup; no external HTML layouts.
	 *
	 * @param mixed $html Candidate inline markup.
	 * @return string Sanitized markup.
	 */
	private static function inline( $html ) {
		return wp_kses(
			is_string( $html ) ? $html : '',
			array(
				'a'      => array(
					'href'  => true,
					'title' => true,
				),
				'strong' => array(),
				'em'     => array(),
				'br'     => array(),
				'code'   => array(),
			)
		);
	}

	/**
	 * Parse a deliberately narrow CSS declaration set into a native alignment
	 * control. All declarations must be consumed; one unknown declaration blocks
	 * the import rather than being silently dropped.
	 *
	 * @param string $declarations Raw inline styles of a heading/paragraph.
	 * @param array  $report Compiler report.
	 * @param string $path IR path.
	 * @return array Native typography and alignment map.
	 */
	private static function text_styles( $declarations, &$report, $path ) {
		$styles = array(
			'align'      => '',
			'typography' => array(),
		);
		$seen   = array();
		foreach ( explode( ';', (string) $declarations ) as $declaration ) {
			$declaration = trim( $declaration );
			if ( '' === $declaration ) {
				continue;
			}
			if ( ! preg_match( '/^([a-z-]+)\s*:\s*(.+)$/i', $declaration, $match ) ) {
				self::blocker( $report, 'unmapped_css_declaration', $path, 'Expected a supported CSS property/value declaration.' );
				continue;
			}
			$name  = strtolower( $match[1] );
			$value = trim( $match[2] );
			if ( isset( $seen[ $name ] ) ) {
				self::blocker( $report, 'duplicate_css_declaration', $path, 'Duplicate CSS property: ' . sanitize_text_field( $name ) );
				continue;
			}
			$seen[ $name ] = true;
			$mapped        = '';
			switch ( $name ) {
				case 'text-align':
					if ( in_array( strtolower( $value ), array( 'left', 'center', 'right' ), true ) ) {
						$styles['align'] = strtolower( $value );
						$mapped          = 'textAlign';
					}
					break;
				case 'font-size':
					if ( preg_match( '/^([0-9]{1,3})(?:\.([0-9]{1,3}))?(px|rem|em)$/i', $value, $size ) ) {
						$number = (float) $size[1] + ( isset( $size[2] ) ? (float) ( '0.' . $size[2] ) : 0 );
						$unit   = strtolower( $size[3] );
						if ( ( 'px' === $unit && $number >= 8 && $number <= 180 ) || ( 'px' !== $unit && $number >= 0.5 && $number <= 12 ) ) {
							$styles['typography']['fontSize'] = strtolower( $value );
							$mapped                           = 'style.typography.fontSize';
						}
					}
					break;
				case 'line-height':
					if ( preg_match( '/^[0-9](?:\.[0-9]{1,2})?$/', $value ) && (float) $value >= 0.8 && (float) $value <= 3 ) {
						$styles['typography']['lineHeight'] = $value;
						$mapped                             = 'style.typography.lineHeight';
					}
					break;
			}
			if ( '' === $mapped ) {
				self::blocker( $report, 'unmapped_css_declaration', $path, 'CSS property/value has no verified Gutenberg mapping: ' . sanitize_text_field( $name ) );
				continue;
			}
			$report['native_style_mappings'][] = array(
				'path'            => $path,
				'css_property'    => $name,
				'block_attribute' => $mapped,
				'value'           => $value,
			);
		}
		return $styles;
	}

	/**
	 * Compile an ordered list of normalized nodes to block markup.
	 *
	 * @param array  $nodes  IR nodes.
	 * @param array  $report Mutable compilation report.
	 * @param string $path   IR path.
	 * @param int    $depth  Current nesting depth.
	 * @return string Serialized blocks.
	 */
	private static function compile_children( $nodes, &$report, $path, $depth ) {
		if ( ! is_array( $nodes ) || ! self::is_list( $nodes ) ) {
			self::blocker( $report, 'invalid_children', $path, 'Expected an ordered list of nodes.' );
			return '';
		}
		if ( $depth > self::MAX_DEPTH ) {
			self::blocker( $report, 'maximum_depth', $path, 'Nested design depth exceeds 24.' );
			return '';
		}
		$out = array();
		foreach ( $nodes as $i => $node ) {
			if ( $report['node_count'] >= self::MAX_NODES ) {
				self::blocker( $report, 'maximum_nodes', $path, 'Design exceeds 1200 nodes.' );
				break;
			}
			++$report['node_count'];
			$block = self::compile_node( $node, $report, $path . '/' . $i, $depth );
			if ( '' !== $block ) {
				$out[] = $block;
			}
		}
		return implode( "\n\n", $out );
	}

	/**
	 * Compile a manual TFV card container with editable native child cards.
	 *
	 * Only the registered tfv/cards > tfv/card contract is permitted in v1.
	 * Arbitrary nested TFV blocks or external layout markup must fail closed.
	 *
	 * @param array  $node   Normalized parent IR.
	 * @param array  $attrs  Validated parent Gutenberg attributes.
	 * @param array  $report Mutable quality report.
	 * @param string $path   Parent IR path.
	 * @return string Serialized nested native blocks.
	 */
	private static function compile_native_cards( $node, $attrs, &$report, $path ) {
		$children = isset( $node['children'] ) ? $node['children'] : array();
		if ( ! self::is_list( $children ) || count( $children ) < 1 || count( $children ) > 12 ) {
			self::blocker( $report, 'invalid_native_cards', $path, 'Manual card grids require 1-12 ordered tfv/card children.' );
			return '';
		}
		if ( 'manual' !== ( isset( $attrs['source'] ) ? $attrs['source'] : 'manual' ) ) {
			self::blocker( $report, 'unsupported_native_children', $path, 'Collection-backed cards do not accept manual child cards.' );
			return '';
		}
		$parent_type = \WP_Block_Type_Registry::get_instance()->get_registered( 'tfv/cards' );
		$child_type  = \WP_Block_Type_Registry::get_instance()->get_registered( 'tfv/card' );
		if ( ! $parent_type || ! $child_type || ! in_array( 'tfv/card', (array) $parent_type->allowed_blocks, true ) || ! in_array( 'tfv/cards', (array) $child_type->parent, true ) ) {
			self::blocker( $report, 'unregistered_component_contract', $path, 'Registered editor metadata must allow tfv/card inside tfv/cards.' );
			return '';
		}
		$inner = array();
		foreach ( $children as $index => $child ) {
			$child_path = $path . '/children/' . $index;
			if ( ! is_array( $child ) || 'tfv-block' !== ( isset( $child['type'] ) ? $child['type'] : '' ) || 'tfv/card' !== ( isset( $child['name'] ) ? $child['name'] : '' ) ) {
				self::blocker( $report, 'invalid_native_card_child', $child_path, 'Only registered tfv/card children are allowed in manual card grids.' );
				continue;
			}
			// All visual and behavioral facts must be represented by editor attributes.
			if ( array_diff( array_keys( $child ), array( 'type', 'name', 'attributes' ) ) ) {
				self::blocker( $report, 'unmapped_native_card_source', $child_path, 'Unmapped CSS, interactions or nested children on a card require a native mapping.' );
				continue;
			}
			$child_attrs = Page_Builder::prepare_attributes( 'tfv/card', isset( $child['attributes'] ) ? $child['attributes'] : array() );
			if ( is_wp_error( $child_attrs ) ) {
				self::blocker( $report, 'invalid_native_card_attributes', $child_path, $child_attrs->get_error_message() );
				continue;
			}
			if ( empty( $child_attrs['title'] ) || ! is_string( $child_attrs['title'] ) || '' === trim( wp_strip_all_tags( $child_attrs['title'] ) ) ) {
				self::blocker( $report, 'missing_native_card_title', $child_path, 'Each editor card needs a non-empty visible title.' );
				continue;
			}
			$image_id  = isset( $child_attrs['imageId'] ) ? (int) $child_attrs['imageId'] : 0;
			$image_url = isset( $child_attrs['imageUrl'] ) ? (string) $child_attrs['imageUrl'] : '';
			if ( ( $image_url && ! $image_id ) || ( $image_id && ( empty( $child_attrs['imageAlt'] ) || ! wp_attachment_is_image( $image_id ) ) ) ) {
				self::blocker( $report, 'unmapped_native_card_media', $child_path, 'Card images must have a valid local Media Library ID and descriptive alt text.' );
				continue;
			}
			if ( ! empty( $child_attrs['buttonText'] ) && empty( $child_attrs['buttonUrl'] ) ) {
				self::blocker( $report, 'unmapped_native_card_link', $child_path, 'A visible card action needs a safe native link target.' );
				continue;
			}
			self::converted( $report, 'tfv/card' );
			$inner[] = Markup::block( 'tfv/card', $child_attrs );
		}
		if ( ! $inner ) {
			return '';
		}
		self::converted( $report, 'tfv/cards' );
		return Markup::block( 'tfv/cards', $attrs, implode( "\n\n", $inner ) );
	}

	/**
	 * Compile a semantic node; unsupported features must not disappear silently.
	 *
	 * @param array  $node   Source node.
	 * @param array  $report Mutable report.
	 * @param string $path   Node path.
	 * @param int    $depth  Nesting depth.
	 * @return string Serialized block or empty string.
	 */
	private static function compile_node( $node, &$report, $path, $depth ) {
		if ( ! is_array( $node ) || ! isset( $node['type'] ) || ! is_string( $node['type'] ) ) {
			self::blocker( $report, 'invalid_node', $path, 'Node type missing or invalid.' );
			return '';
		}
		if ( ! empty( $node['source_class'] ) ) {
			self::blocker( $report, 'unmapped_css', $path, 'Source CSS classes have not been proven equivalent to editable native block styles.' );
		}
		$native_text = array(
			'align'      => '',
			'typography' => array(),
		);
		if ( ! empty( $node['source_style'] ) ) {
			if ( in_array( $node['type'], array( 'heading', 'paragraph' ), true ) ) {
				$native_text = self::text_styles( $node['source_style'], $report, $path );
			} else {
				self::blocker( $report, 'unmapped_css', $path, 'Inline CSS must be fully mapped to native editable block controls.' );
			}
		}
		$responsive = array();
		if ( isset( $node['responsive'] ) ) {
			if ( ! in_array( $node['type'], array( 'heading', 'paragraph' ), true ) ) {
				self::blocker( $report, 'unmapped_responsive', $path, 'Responsive mapping currently supports only editable heading/paragraph text alignment.' );
			} else {
				$responsive = Responsive::normalize( $node['responsive'] );
				if ( empty( $responsive['mobile']['textAlign'] ) ) {
					self::blocker( $report, 'unmapped_responsive', $path, 'Responsive text alignment is invalid or unsupported.' );
				} else {
					$report['native_style_mappings'][] = array(
						'path'            => $path,
						'css_property'    => '@media(max-width:600px) text-align',
						'block_attribute' => 'tfvResponsive.mobile.textAlign',
						'value'           => $responsive['mobile']['textAlign'],
					);
				}
			}
		}
		if ( ! empty( $node['behavior'] ) ) {
			self::blocker( $report, 'unmapped_behavior', $path, 'Source interaction needs an audited native implementation.' );
		}
		$type = $node['type'];
		switch ( $type ) {
			case 'group':
			case 'section':
				$tag   = 'section' === $type ? 'section' : 'div';
				$inner = self::compile_children( isset( $node['children'] ) ? $node['children'] : array(), $report, $path . '/children', $depth + 1 );
				self::converted( $report, 'core/group' );
				return Markup::group( $inner, array( 'tag' => $tag ) );

			case 'heading':
				$level = isset( $node['level'] ) ? (int) $node['level'] : 2;
				if ( $level < 1 || $level > 6 ) {
					self::blocker( $report, 'invalid_heading_level', $path, 'Heading level must be 1-6.' );
					$level = 2;
				}
				$raw  = isset( $node['html'] ) ? $node['html'] : ( isset( $node['text'] ) ? $node['text'] : '' );
				$text = self::inline( $raw );
				if ( ! is_string( $raw ) || '' === trim( wp_strip_all_tags( $text ) ) ) {
					self::blocker( $report, 'empty_heading', $path, 'Heading needs valid visible text.' );
				}
				self::converted( $report, 'core/heading' );
				return Markup::heading( $text, $level, '', $native_text['align'], $native_text['typography'], $responsive );

			case 'paragraph':
				$raw  = isset( $node['html'] ) ? $node['html'] : ( isset( $node['text'] ) ? $node['text'] : '' );
				$text = self::inline( $raw );
				if ( ! is_string( $raw ) || '' === trim( wp_strip_all_tags( $text ) ) ) {
					self::blocker( $report, 'empty_paragraph', $path, 'Paragraph needs visible text.' );
				}
				self::converted( $report, 'core/paragraph' );
				return Markup::paragraph( $text, '', $native_text['align'], $native_text['typography'], $responsive );

			case 'image':
				$id  = isset( $node['media_id'] ) ? (int) $node['media_id'] : 0;
				$url = isset( $node['url'] ) ? esc_url_raw( (string) $node['url'] ) : '';
				$alt = isset( $node['alt'] ) ? sanitize_text_field( $node['alt'] ) : '';
				if ( $id && 'attachment' === get_post_type( $id ) && wp_attachment_is_image( $id ) ) {
					$url = wp_get_attachment_image_url( $id, 'large' );
				} else {
					$id = 0;
					self::blocker( $report, 'media_unlinked', $path, 'Map the image to a valid local WordPress Media Library ID and provide alt text.' );
				}
				if ( ! $url || '' === trim( $alt ) ) {
					self::blocker( $report, 'image_missing_details', $path, 'Image URL and descriptive alt text are required.' );
				}
				self::converted( $report, 'core/image' );
				return $url ? Markup::image( $url, $alt, $id, '' ) : '';

			case 'buttons':
				$buttons = isset( $node['items'] ) && is_array( $node['items'] ) ? $node['items'] : array();
				if ( ! self::is_list( $buttons ) ) {
					self::blocker( $report, 'invalid_buttons', $path, 'Buttons must be a list.' );
					return '';
				}
				$prepared = array();
				foreach ( $buttons as $index => $button ) {
					if ( ! is_array( $button ) ) {
						self::blocker( $report, 'invalid_button', $path . '/items/' . $index, 'Button must be an object.' );
						continue;
					}
					$url  = isset( $button['url'] ) ? esc_url_raw( (string) $button['url'] ) : '';
					$text = isset( $button['text'] ) ? self::inline( $button['text'] ) : '';
					if ( '' === $url || '' === trim( $text ) ) {
						self::blocker( $report, 'button_missing_details', $path . '/items/' . $index, 'Button needs safe URL and text.' );
						continue;
					}
					$prepared[] = array(
						'text'    => $text,
						'url'     => $url,
						'outline' => ! empty( $button['outline'] ),
					);
				}
				if ( ! $prepared ) {
					return '';
				}
				self::converted( $report, 'core/buttons' );
				return Markup::buttons( $prepared );

			case 'list':
				$items = isset( $node['items'] ) && is_array( $node['items'] ) ? $node['items'] : array();
				if ( ! self::is_list( $items ) ) {
					self::blocker( $report, 'invalid_list', $path, 'List items must be an array.' );
					return '';
				}
				$items = array_map( array( __CLASS__, 'inline' ), $items );
				self::converted( $report, 'core/list' );
				return Markup::bullets( $items );

			case 'columns':
				$columns = isset( $node['children'] ) && is_array( $node['children'] ) ? $node['children'] : array();
				if ( ! self::is_list( $columns ) || count( $columns ) < 2 || count( $columns ) > 4 ) {
					self::blocker( $report, 'invalid_columns', $path, 'Columns require 2-4 ordered column children.' );
					return '';
				}
				$output = array();
				foreach ( $columns as $i => $column ) {
					if ( ! is_array( $column ) || 'column' !== ( isset( $column['type'] ) ? $column['type'] : '' ) ) {
						self::blocker( $report, 'invalid_column', $path . '/children/' . $i, 'Expected type column.' );
						continue;
					}
					if ( ! empty( $column['source_style'] ) || ! empty( $column['source_class'] ) ) {
						self::blocker( $report, 'unmapped_css', $path . '/children/' . $i, 'Column styles need editable mapping.' );
					}
					$width = isset( $column['width'] ) ? (string) $column['width'] : '';
					if ( '' !== $width && ! preg_match( '/^(100|[1-9]?[0-9])(?:\\.[0-9]{1,2})?%$/', $width ) ) {
						self::blocker( $report, 'invalid_column_width', $path . '/children/' . $i, 'Column width must be a percentage.' );
						$width = '';
					}
					$output[] = array(
						'width'   => $width,
						'content' => self::compile_children( isset( $column['children'] ) ? $column['children'] : array(), $report, $path . '/children/' . $i . '/children', $depth + 1 ),
					);
				}
				if ( count( $output ) < 2 ) {
					return '';
				}
				self::converted( $report, 'core/columns' );
				return Markup::columns( $output, array( 'align' => '' ) );

			case 'design-element':
				$id      = isset( $node['id'] ) && is_string( $node['id'] ) ? $node['id'] : '';
				$matched = Design_Elements::discover( array( 'id' => $id ) );
				if ( is_wp_error( $matched ) || empty( $matched['element'] ) || 'implemented' !== ( isset( $matched['element']['status'] ) ? $matched['element']['status'] : '' ) || empty( $matched['element']['block'] ) ) {
					self::blocker( $report, 'unmapped_design_element', $path, 'Stable design element ID has no implemented block mapping.' );
					return '';
				}
				$entry                       = $matched['element'];
				$report['source_mappings'][] = array(
					'id'         => $id,
					'block'      => $entry['block'],
					'source_ref' => isset( $matched['source_ref'] ) ? $matched['source_ref'] : '',
				);
				return self::compile_node(
					array(
						'type'       => 'tfv-block',
						'name'       => $entry['block'],
						'attributes' => isset( $node['attributes'] ) ? $node['attributes'] : array(),
					),
					$report,
					$path . '/mapping',
					$depth
				);

			case 'tfv-block':
				$name = isset( $node['name'] ) ? $node['name'] : '';
				if ( ! is_string( $name ) || 0 !== strpos( $name, 'tfv/' ) || ! \WP_Block_Type_Registry::get_instance()->is_registered( $name ) ) {
					self::blocker( $report, 'unregistered_component', $path, 'An explicit registered TFV block mapping is required.' );
					return '';
				}
				// A child-only block cannot be imported at the document root.
				if ( 'tfv/card' === $name ) {
					self::blocker( $report, 'native_card_parent_required', $path, 'A tfv/card must be inside a manual tfv/cards container.' );
					return '';
				}
				$attrs = isset( $node['attributes'] ) ? $node['attributes'] : array();
				$clean = Page_Builder::prepare_attributes( $name, $attrs );
				if ( is_wp_error( $clean ) ) {
					self::blocker( $report, 'invalid_component', $path, $clean->get_error_message() );
					return '';
				}
				if ( 'tfv/cards' === $name && 'manual' === ( isset( $clean['source'] ) ? $clean['source'] : 'manual' ) ) {
					return self::compile_native_cards( $node, $clean, $report, $path );
				}
				if ( isset( $node['children'] ) ) {
					self::blocker( $report, 'component_children_unmapped', $path, 'Only the verified manual tfv/cards > tfv/card editor contract accepts nested children.' );
					return '';
				}
				self::converted( $report, $name );
				return Markup::block( $name, $clean );

			default:
				self::blocker( $report, 'unsupported_node', $path, 'No safe native mapping for node type ' . sanitize_text_field( $type ) . '.' );
				return '';
		}
	}
}
