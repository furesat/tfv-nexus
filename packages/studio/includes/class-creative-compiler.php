<?php
/**
 * Design-first creative layout compiler: native content plus scoped presentation.
 *
 * @package TFV\Studio
 */

namespace TFV\Studio;

defined( 'ABSPATH' ) || exit;

/** Atelier processing and validation. */
final class Creative_Compiler {
	const SCHEMA    = 'tfv.creative-layout.v1';
	const MAX_BYTES = 262144;
	const MAX_NODES = 64;
	const MAX_DEPTH = 8;

	/**
	 * Supported presentation vocabulary. Not a template library. New properties
	 * can be added after security review and browser tests.
	 */
	const PROPERTIES = array(
		'display',
		'grid-template-columns',
		'grid-template-rows',
		'grid-auto-flow',
		'grid-auto-columns',
		'grid-auto-rows',
		'grid-column',
		'grid-row',
		'flex-direction',
		'flex-wrap',
		'flex-grow',
		'flex-shrink',
		'flex-basis',
		'align-items',
		'align-self',
		'align-content',
		'justify-items',
		'justify-self',
		'justify-content',
		'gap',
		'row-gap',
		'column-gap',
		'order',
		'width',
		'min-width',
		'max-width',
		'height',
		'min-height',
		'max-height',
		'aspect-ratio',
		'box-sizing',
		'margin',
		'margin-top',
		'margin-right',
		'margin-bottom',
		'margin-left',
		'padding',
		'padding-top',
		'padding-right',
		'padding-bottom',
		'padding-left',
		'position',
		'top',
		'right',
		'bottom',
		'left',
		'z-index',
		'isolation',
		'overflow',
		'overflow-x',
		'overflow-y',
		'background',
		'background-color',
		'background-image',
		'background-size',
		'background-position',
		'background-repeat',
		'color',
		'border',
		'border-top',
		'border-right',
		'border-bottom',
		'border-left',
		'border-radius',
		'box-shadow',
		'font-family',
		'font-size',
		'font-weight',
		'font-style',
		'line-height',
		'letter-spacing',
		'text-align',
		'text-transform',
		'text-decoration',
		'white-space',
		'overflow-wrap',
		'writing-mode',
		'text-orientation',
		'transform',
		'transform-origin',
		'clip-path',
	);

	const FUNCTIONS = array(
		'calc',
		'min',
		'max',
		'clamp',
		'minmax',
		'repeat',
		'fit-content',
		'rgb',
		'rgba',
		'hsl',
		'hsla',
		'oklch',
		'oklab',
		'lab',
		'lch',
		'linear-gradient',
		'radial-gradient',
		'conic-gradient',
		'repeating-linear-gradient',
		'repeating-radial-gradient',
		'translate',
		'translatex',
		'translatey',
		'scale',
		'scalex',
		'scaley',
		'rotate',
		'skew',
		'skewx',
		'skewy',
		'matrix',
		'inset',
		'circle',
		'ellipse',
		'polygon',
	);

	/**
	 * Error.
	 *
	 * @param mixed $message Input value.
	 * @return mixed
	 */
	private static function error( $message ) {
		return new \WP_Error( 'tfv_creative_layout', $message, array( 'status' => 400 ) );
	}

	/**
	 * Slug.
	 *
	 * @param mixed $value Input value.
	 * @return mixed
	 */
	private static function slug( $value ) {
		return is_string( $value ) && preg_match( '/^[a-z][a-z0-9-]{0,39}$/D', $value );
	}

	/**
	 * List array.
	 *
	 * @param mixed $value Input value.
	 * @return mixed
	 */
	private static function list_array( $value ) {
		return is_array( $value ) && ( array() === $value || array_keys( $value ) === range( 0, count( $value ) - 1 ) );
	}

	/**
	 * Strict token grammar: no selectors, URL functions, escapes, comments,
	 * at-rules, custom properties, strings or declaration delimiters.
	 * Browser support and visual effects still require actual preview.
	 *
	 * @param mixed $property Input value.
	 * @param mixed $value Input value.
	 */
	private static function declaration( $property, $value ) {
		if ( ! in_array( $property, self::PROPERTIES, true ) || ! is_string( $value ) || strlen( $value ) > 240 ) {
			return false;
		}
		$value = trim( $value );
		if ( '' === $value || ! preg_match( '~^[a-zA-Z0-9 #%.,()+*/-]+$~D', $value ) || false !== strpos( $value, '/*' ) || false !== strpos( $value, '*/' ) ) {
			return false;
		}
		if ( preg_match_all( '/([a-zA-Z][a-zA-Z0-9-]*)\s*\(/', $value, $matches ) ) {
			foreach ( $matches[1] as $function ) {
				if ( ! in_array( strtolower( $function ), self::FUNCTIONS, true ) ) {
					return false;
				}
			}
		}
		$depth = 0;
		foreach ( str_split( $value ) as $char ) {
			if ( '(' === $char && ++$depth > 6 ) {
				return false;
			}
			if ( ')' === $char && --$depth < 0 ) {
				return false;
			}
		}
		if ( 0 !== $depth ) {
			return false;
		}
		if ( 'position' === $property && ! in_array( $value, array( 'static', 'relative', 'absolute', 'sticky' ), true ) ) {
			return false;
		}
		if ( 'display' === $property && ! in_array( $value, array( 'block', 'inline-block', 'flex', 'inline-flex', 'grid', 'inline-grid', 'flow-root', 'inline' ), true ) ) {
			return false;
		}
		if ( 'z-index' === $property && ! preg_match( '/^(auto|-?[0-9]{1,2})$/D', $value ) ) {
			return false;
		}
		return $value;
	}

	/**
	 * Styles.
	 *
	 * @param mixed $styles Input value.
	 * @param mixed $selector Input value.
	 * @param mixed $rules Input value.
	 * @return mixed
	 */
	private static function styles( $styles, $selector, &$rules ) {
		if ( ! is_array( $styles ) || array_diff( array_keys( $styles ), array( 'base', 'tablet', 'mobile' ) ) ) {
			return self::error( 'Styles must use base, tablet and mobile objects.' );
		}
		foreach ( array( 'base', 'tablet', 'mobile' ) as $viewport ) {
			$values = $styles[ $viewport ] ?? array();
			if ( ! is_array( $values ) || count( $values ) > count( self::PROPERTIES ) ) {
				return self::error( 'Invalid style object.' );
			}
			$css = array();
			foreach ( $values as $property => $value ) {
				$clean = self::declaration( $property, $value );
				if ( false === $clean ) {
					return self::error( 'Unsupported or unsafe declaration: ' . sanitize_text_field( (string) $property ) );
				}
				$css[] = $property . ':' . $clean;
			}
			if ( $css ) {
				$rules[ $viewport ][] = $selector . '{' . implode( ';', $css ) . '}';
			}
		}
		return true;
	}

	/**
	 * Only allow native content nodes in this first bridge. The existing
	 * compiler owns escaping and media validation. Special blocks are a
	 * separate reviewed component route, not arbitrary source execution.
	 *
	 * @param mixed $value Input value.
	 */
	private static function inline_safe( $value ) {
		return wp_kses(
			$value,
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
		) === $value;
	}

	/**
	 * Content nodes.
	 *
	 * @param mixed $nodes Input value.
	 * @param mixed $depth Input value.
	 * @return mixed
	 */
	private static function content_nodes( $nodes, $depth = 0 ) {
		if ( ! self::list_array( $nodes ) || $depth > 16 ) {
			return false;
		}
		$fields = array(
			'group'     => array( 'children' ),
			'section'   => array( 'children' ),
			'heading'   => array( 'level', 'text', 'html' ),
			'paragraph' => array( 'text', 'html' ),
			'image'     => array( 'media_id', 'alt' ),
			'buttons'   => array( 'items' ),
			'list'      => array( 'items' ),
			'columns'   => array( 'children' ),
			'column'    => array( 'width', 'children' ),
		);
		foreach ( $nodes as $node ) {
			if ( ! is_array( $node ) || ! is_string( $node['type'] ?? null ) || ! isset( $fields[ $node['type'] ] ) || array_diff( array_keys( $node ), array_merge( array( 'type' ), $fields[ $node['type'] ] ) ) ) {
				return false;
			}
			if ( isset( $node['text'], $node['html'] ) ) {
				return false;
			}
			if ( isset( $node['children'] ) && ! self::content_nodes( $node['children'], $depth + 1 ) ) {
				return false;
			}
			// Reject ambiguous or unsafe inline text rather than silently deleting it.
			foreach ( array( 'text', 'html' ) as $key ) {
				if ( isset( $node[ $key ] ) && ( ! is_string( $node[ $key ] ) || ! self::inline_safe( $node[ $key ] ) ) ) {
					return false;
				}
			}
			if ( in_array( $node['type'], array( 'buttons', 'list' ), true ) ) {
				if ( ! self::list_array( $node['items'] ?? null ) || ! $node['items'] ) {
					return false;
				}
				foreach ( $node['items'] as $item ) {
					if ( 'list' === $node['type'] ) {
						if ( ! is_string( $item ) || ! self::inline_safe( $item ) ) {
							return false;
						}
					} elseif ( ! is_array( $item ) || ! is_string( $item['text'] ?? null ) || ! self::inline_safe( $item['text'] ) || ! is_string( $item['url'] ?? null ) || '' === esc_url_raw( $item['url'] ) ) {
						return false;
					}
				}
			}
		}
		return true;
	}

	/**
	 * Layout.
	 *
	 * @param mixed $node Input value.
	 * @param mixed $scope Input value.
	 * @param mixed $state Input value.
	 * @param mixed $depth Input value.
	 * @return mixed
	 */
	private static function layout( $node, $scope, &$state, $depth = 0 ) {
		if ( ! is_array( $node ) || $depth > self::MAX_DEPTH || ++$state['count'] > self::MAX_NODES || array_diff( array_keys( $node ), array( 'id', 'kind', 'tag', 'styles', 'children', 'content_id' ) ) ) {
			return self::error( 'Layout node invalid or budget exceeded.' );
		}
		$id = $node['id'] ?? '';
		if ( ! self::slug( $id ) || isset( $state['ids'][ $id ] ) ) {
			return self::error( 'Every layout node needs a distinct stable slug.' );
		}
		$state['ids'][ $id ] = true;
		$class               = $scope . '-' . $id;
		$selector            = 0 === $depth ? '.' . $scope . '.' . $class : '.' . $scope . ' .' . $class;
		$styles              = self::styles( $node['styles'] ?? array(), $selector, $state['rules'] );
		if ( is_wp_error( $styles ) ) {
			return $styles;
		}
		$tag = $node['tag'] ?? 'div';
		if ( ! in_array( $tag, array( 'div', 'section', 'article', 'aside', 'header', 'footer' ), true ) ) {
			return self::error( 'Unsupported semantic container tag.' );
		}
		$kind  = $node['kind'] ?? '';
		$inner = '';
		if ( 'slot' === $kind ) {
			$content_id = $node['content_id'] ?? '';
			if ( 0 === $depth || ! self::slug( $content_id ) || ! isset( $state['content'][ $content_id ] ) || isset( $state['used'][ $content_id ] ) || array_key_exists( 'children', $node ) ) {
				return self::error( 'Each content slot must refer to one unique native content region.' );
			}
			$state['used'][ $content_id ] = true;
			$region                       = $state['content'][ $content_id ];
			$inner                        = $region['markup'];
			$state['map'][]               = array(
				'content_id'      => $content_id,
				'wrapper_class'   => $class,
				'editor'          => 'NATIVE_GUTENBERG',
				'component'       => $region['component'] ?? null,
				'content_fields'  => $region['content_fields'] ?? array(),
				'required_checks' => $region['required_checks'] ?? array(),
				'verification'    => 'CUSTOMER_ROLE_NOT_RUN',
			);
		} elseif ( 'group' === $kind ) {
			if ( array_key_exists( 'content_id', $node ) || ! self::list_array( $node['children'] ?? null ) || ! $node['children'] ) {
				return self::error( 'A layout group needs ordered child nodes.' );
			}
			foreach ( $node['children'] as $child ) {
				$compiled = self::layout( $child, $scope, $state, $depth + 1 );
				if ( is_wp_error( $compiled ) ) {
					return $compiled;
				}
				$inner .= $compiled;
			}
		} else {
			return self::error( 'Unknown layout kind; use group or slot.' );
		}
		return Markup::group(
			$inner,
			array(
				'class'  => ( 0 === $depth ? $scope . ' ' : '' ) . $class,
				'tag'    => $tag,
				'align'  => 0 === $depth ? 'full' : '',
				'layout' => array( 'type' => 'default' ),
			)
		);
	}

	/**
	 * Read-only compiler. Produces separate native markup, scoped CSS and
	 * explicit capability blockers. No CSS application, post creation,
	 * raw HTML import, or execution of source scripts.
	 *
	 * @param array $document Creative layout document.
	 * @return array|\WP_Error
	 */
	public static function compile( $document ) {
		if ( ! is_array( $document ) || self::SCHEMA !== ( $document['schema'] ?? '' ) || array_diff( array_keys( $document ), array( 'schema', 'layout', 'content', 'unresolved_features' ) ) ) {
			return self::error( 'Expected tfv.creative-layout.v1.' );
		}
		$json = wp_json_encode( $document );
		if ( ! $json || strlen( $json ) > self::MAX_BYTES || ! self::list_array( $document['content'] ?? null ) || ! $document['content'] || count( $document['content'] ) > self::MAX_NODES || ! self::list_array( $document['unresolved_features'] ?? null ) || count( $document['unresolved_features'] ) > 32 ) {
			return self::error( 'Document exceeds limits or is missing content/unresolved features.' );
		}
		$hash     = hash( 'sha256', $json );
		$scope    = 'tfv-atelier-' . substr( $hash, 0, 20 );
		$state    = array(
			'count'   => 0,
			'ids'     => array(),
			'content' => array(),
			'used'    => array(),
			'map'     => array(),
			'rules'   => array(
				'base'   => array(),
				'tablet' => array(),
				'mobile' => array(),
			),
		);
		$blockers = array();
		foreach ( $document['unresolved_features'] as $feature ) {
			if ( ! is_string( $feature ) || '' === trim( $feature ) || strlen( $feature ) > 400 || wp_strip_all_tags( $feature ) !== $feature ) {
				return self::error( 'Unresolved features must be bounded plain text.' );
			}
			$blockers[] = array(
				'code'    => 'REVIEWED_COMPONENT_NEEDED',
				'feature' => $feature,
			);
		}
		foreach ( $document['content'] as $region ) {
			if ( ! is_array( $region ) || array_diff( array_keys( $region ), array( 'id', 'document', 'component' ) ) || ! self::slug( $region['id'] ?? null ) || isset( $state['content'][ $region['id'] ] ) || array_key_exists( 'document', $region ) === array_key_exists( 'component', $region ) ) {
				return self::error( 'Each region needs a distinct ID and exactly one native document or reviewed component.' );
			}
			if ( array_key_exists( 'component', $region ) ) {
				$result = Atelier_Components::compile( $region['component'] );
				if ( is_wp_error( $result ) ) {
					return $result;
				}
				if ( empty( $result['ready_for_draft'] ) ) {
					$blockers[] = array(
						'code'       => 'INTERACTIVE_COMPONENT_BLOCKED',
						'content_id' => $region['id'],
						'details'    => $result['blockers'],
					);
				}
			} else {
				if ( ! is_array( $region['document'] ) || ! self::content_nodes( $region['document']['nodes'] ?? null ) ) {
					return self::error( 'Invalid native content region.' );
				}
				$result = Design_Compiler::compile( $region['document'] );
				if ( is_wp_error( $result ) ) {
					return $result;
				}
				if ( empty( $result['ready_for_draft'] ) ) {
					$blockers[] = array(
						'code'       => 'NATIVE_CONTENT_BLOCKED',
						'content_id' => $region['id'],
						'details'    => $result['report']['blockers'],
					);
				}
			}
			$state['content'][ $region['id'] ] = $result;
		}
		$markup = self::layout( $document['layout'] ?? null, $scope, $state );
		if ( is_wp_error( $markup ) ) {
			return $markup;
		}
		if ( array_diff( array_keys( $state['content'] ), array_keys( $state['used'] ) ) ) {
			return self::error( 'Unplaced customer content is not allowed.' );
		}
		$css = implode( "\n", $state['rules']['base'] );
		foreach ( array(
			'tablet' => 1024,
			'mobile' => 600,
		) as $viewport => $width ) {
			if ( $state['rules'][ $viewport ] ) {
				$css .= "\n@media (max-width:" . $width . "px){\n" . implode( "\n", $state['rules'][ $viewport ] ) . "\n}";
			}
		}
		return array(
			'schema'                          => self::SCHEMA,
			'document_sha256'                 => $hash,
			'scope_class'                     => $scope,
			'markup'                          => $markup,
			'scoped_css'                      => $css,
			'content_map'                     => $state['map'],
			'blockers'                        => $blockers,
			'ready_for_guarded_draft_preview' => ! $blockers,
			'status'                          => $blockers ? 'BLOCKED' : 'PREVIEW_ONLY',
			'visual_status'                   => 'NOT_RUN',
			'editor_status'                   => 'NOT_RUN',
			'publish_authority'               => 'NOT_GRANTED',
			'next'                            => 'Review generated markup and scoped CSS; use existing guarded draft and site style operations only after authorization. Test actual customer edits and desktop/tablet/mobile fidelity. Unreported source features and unsupported CSS values are not automatically detected.',
		);
	}

	/**
	 * Scope the creative route to an actual owner-selected design-first run.
	 *
	 * @param array $input Ability input.
	 * @return array|\WP_Error
	 */
	public static function preview( $input ) {
		if ( ! Modules::active( 'atelier' ) || ! is_user_logged_in() || ! current_user_can( 'edit_pages' ) ) {
			return new \WP_Error( 'tfv_creative_forbidden', 'Atelier is disabled or not permitted.', array( 'status' => 403 ) );
		}
		$run = Skill_Runs::get( $input['run_id'] ?? '' );
		if ( is_wp_error( $run ) ) {
			return $run;
		}
		if ( get_current_blog_id() !== (int) $run['site_id'] || get_current_user_id() !== (int) $run['user'] || 'design-first' !== $run['priority'] || 'SELECTED' !== ( $run['project_design']['stage'] ?? '' ) ) {
			return new \WP_Error( 'tfv_creative_choice_required', 'Complete the actual design-first owner choices on this site before creative compilation.', array( 'status' => 409 ) );
		}
		return self::compile( $input['document'] ?? null );
	}
}
