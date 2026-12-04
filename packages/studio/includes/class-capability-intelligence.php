<?php
/**
 * Read-only project capability discovery. Registration is not quality evidence.
 *
 * @package TFV\Studio
 */

namespace TFV\Studio;

defined( 'ABSPATH' ) || exit;

/** Rank reusable capabilities without prescribing the design. */
final class Capability_Intelligence {

	const VERSION = 'tfv.capability-intelligence.v1';

	/**
	 * Normalize bounded search text to distinct whole-word tokens.
	 *
	 * @param string $text Search text.
	 * @return array
	 */
	private static function tokens( $text ) {
		$text  = strtolower( remove_accents( $text ) );
		$words = preg_split( '/[^a-z0-9]+/', $text, -1, PREG_SPLIT_NO_EMPTY );
		$stop  = array( 'the', 'and', 'for', 'with', 'from', 'this', 'that', 'website', 'design', 'site', 'native', 'block', 'tfv', 'v1', 'und', 'mit', 'fur', 'eine', 'der', 'die', 'das', 'icin', 'bir', 've' );
		return array_values( array_unique( array_diff( $words, $stop ) ) );
	}

	/**
	 * Explicit search aliases, not an embedding or a model.
	 *
	 * @param array $terms Normalized query.
	 * @return array
	 */
	private static function expand( array $terms ) {
		$groups = array(
			array( 'story', 'storytelling', 'narrative', 'cinematic', 'geschichte', 'hikaye' ),
			array( 'motion', 'animation', 'animated', 'kinetic', 'marquee', 'bewegung', 'animasyon' ),
			array( 'filter', 'search', 'filterable', 'collection', 'catalog', 'catalogue', 'suche', 'filtre' ),
			array( 'estimate', 'estimator', 'calculator', 'calculation', 'quote', 'rechner', 'hesaplama' ),
			array( 'gallery', 'photo', 'lightbox', 'galerie', 'galeri' ),
			array( 'tabs', 'selector', 'selection', 'explorer', 'choice', 'auswahl', 'secim' ),
			array( 'inquiry', 'contact', 'form', 'anfrage', 'kontakt', 'iletisim' ),
			array( 'cart', 'basket', 'warenkorb', 'sepet' ),
			array( 'tour', 'trip', 'route', 'travel', 'reise', 'rota', 'seyahat' ),
			array( 'timeline', 'chronological', 'chronicle', 'zeitstrahl', 'kronoloji' ),
			array( 'editorial', 'asymmetric', 'split', 'triptych', 'asymmetrical', 'asymmetrisch', 'asimetrik' ),
		);
		$out    = $terms;
		foreach ( $groups as $group ) {
			if ( array_intersect( $terms, $group ) ) {
				$out = array_merge( $out, $group );
			}
		}
		return array_values( array_unique( $out ) );
	}

	/**
	 * Match a candidate and retain the actual evidence for ranking.
	 *
	 * @param array  $row Candidate.
	 * @param string $details Trusted local catalogue description.
	 * @param array  $terms Original query tokens.
	 * @param array  $expanded Expanded query tokens.
	 * @return array|null
	 */
	private static function match( array $row, $details, array $terms, array $expanded ) {
		$names   = self::tokens( $row['id'] . ' ' . $row['title'] . ' ' . $row['block'] );
		$all     = array_unique( array_merge( $names, self::tokens( $details ) ) );
		$exact   = array_values( array_intersect( $terms, $all ) );
		$related = array_values( array_diff( array_intersect( $expanded, $all ), $exact ) );
		if ( ! $exact && ! $related ) {
			return null;
		}
		$row['score']         = 5 * count( $exact ) + 3 * count( array_intersect( $terms, $names ) ) + count( $related );
		$row['matched_terms'] = $exact;
		$row['related_terms'] = $related;
		return $row;
	}

	/**
	 * Order candidates without letting many variants of one block hide alternatives.
	 *
	 * @param array $rows Matching rows.
	 * @param int   $limit Maximum rows.
	 * @return array
	 */
	private static function rank( array $rows, $limit ) {
		usort(
			$rows,
			static function ( $a, $b ) {
				return $b['score'] !== $a['score'] ? $b['score'] <=> $a['score'] : strcmp( $a['id'], $b['id'] );
			}
		);
		$out  = array();
		$seen = array();
		foreach ( $rows as $row ) {
			$key = $row['block'] ? $row['block'] : $row['id'];
			if ( ( $seen[ $key ] ?? 0 ) >= 2 ) {
				continue;
			}
			$seen[ $key ] = ( $seen[ $key ] ?? 0 ) + 1;
			$out[]        = $row;
			if ( count( $out ) >= $limit ) {
				break;
			}
		}
		return $out;
	}

	/**
	 * Inspect actual names in a reusable pattern without returning its markup.
	 *
	 * @param array $tree Parsed blocks.
	 * @return array
	 */
	private static function pattern_blocks( array $tree ) {
		$names = array();
		foreach ( $tree as $node ) {
			if ( ! empty( $node['blockName'] ) ) {
				$names[] = $node['blockName'];
			}
			if ( ! empty( $node['innerBlocks'] ) ) {
				$names = array_merge( $names, self::pattern_blocks( $node['innerBlocks'] ) );
			}
		}
		return array_values( array_unique( $names ) );
	}

	/**
	 * Discover against current server registrations and pinned source metadata.
	 * No site content, external network requests, code execution or writes.
	 *
	 * @param array $input Search query and optional per-group limit.
	 * @return array|\WP_Error
	 */
	public static function discover( array $input ) {
		if ( ! current_user_can( 'edit_pages' ) ) {
			return new \WP_Error( 'tfv_capability_forbidden', 'Capability discovery requires edit_pages.', array( 'status' => 403 ) );
		}
		$query = $input['query'] ?? null;
		$limit = $input['limit'] ?? 8;
		if ( ! is_string( $query ) || strlen( $query ) > 600 || ! is_int( $limit ) || $limit < 1 || $limit > 12 ) {
			return new \WP_Error( 'tfv_capability_query', 'Provide a bounded query and limit 1-12.', array( 'status' => 400 ) );
		}
		$terms = self::tokens( $query );
		if ( ! $terms || count( $terms ) > 40 ) {
			return new \WP_Error( 'tfv_capability_query', 'Provide 1-40 specific capability or visitor-task terms.', array( 'status' => 400 ) );
		}
		$expanded = self::expand( $terms );
		$registry = \WP_Block_Type_Registry::get_instance();
		$patterns = \WP_Block_Patterns_Registry::get_instance();
		$catalog  = Design_Elements::catalog();
		$groups   = array(
			'native'   => array(),
			'elements' => array(),
			'patterns' => array(),
			'adapters' => array(),
			'gaps'     => array(),
		);
		$core     = array( 'core/details', 'core/gallery', 'core/cover', 'core/media-text', 'core/columns', 'core/navigation', 'core/query', 'core/search', 'core/table', 'core/video', 'core/buttons' );
		foreach ( $registry->get_all_registered() as $name => $type ) {
			if ( 0 !== strpos( $name, 'tfv/' ) && ! in_array( $name, $core, true ) ) {
				continue;
			}
			$row   = array(
				'id'         => 'native:' . $name,
				'title'      => $type->title ? $type->title : $name,
				'block'      => $name,
				'status'     => 'REGISTERED_QA_REQUIRED',
				'parents'    => (array) $type->parent,
				'ancestors'  => (array) $type->ancestor,
				'attributes' => array_keys( (array) $type->attributes ),
				'next'       => 'Inspect block schema and placement restrictions; test the actual editor, visitor task and accessibility.',
			);
			$match = self::match( $row, $type->description . ' ' . implode( ' ', (array) $type->keywords ), $terms, $expanded );
			if ( $match ) {
				$groups['native'][] = $match;
			}
		}
		foreach ( Patterns::library() as $slug => $definition ) {
			$name    = 'tfv/' . $slug;
			$blocks  = self::pattern_blocks( parse_blocks( $definition['content'] ?? '' ) );
			$missing = array();
			foreach ( $blocks as $block_name ) {
				if ( ! $registry->is_registered( $block_name ) ) {
					$missing[] = $block_name;
				}
			}
			$available = $patterns->is_registered( $name ) && $blocks && ! $missing;
			$row       = array(
				'id'             => 'pattern:' . $name,
				'title'          => $definition['title'] ?? $name,
				'block'          => '',
				'pattern'        => $name,
				'blocks'         => $blocks,
				'missing_blocks' => $missing,
				'status'         => $available ? 'REGISTERED_QA_REQUIRED' : 'MISSING_REGISTRATION',
				'next'           => 'Inspect the reusable structure; replace demonstration content and assets, adapt the composition, then verify actual editor and browser evidence.',
			);
			$details   = ( $definition['description'] ?? '' ) . ' ' . implode( ' ', (array) ( $definition['categories'] ?? array() ) ) . ' ' . implode( ' ', $blocks );
			$match     = self::match( $row, $details, $terms, $expanded );
			if ( $match ) {
				$group              = $available ? 'patterns' : 'gaps';
				$groups[ $group ][] = $match;
			}
		}
		foreach ( $catalog['elements'] as $element ) {
			$status      = $element['status'];
			$block       = $element['block'] ?? '';
			$pattern     = $element['pattern'] ?? '';
			$source_only = ! preg_match( '/^(implemented|source-implemented|native-demo-basket-implemented|existing-block-mapping)/', $status );
			$mapped      = 0 === strpos( $status, 'existing-block-mapping' );
			$available   = ( $block || $pattern ) && ( ! $block || $registry->is_registered( $block ) ) && ( ! $pattern || $patterns->is_registered( $pattern ) ) && ( empty( $element['child_block'] ) || $registry->is_registered( $element['child_block'] ) );
			if ( $source_only ) {
				$state = 'SOURCE_ONLY';
			} elseif ( ! $available ) {
				$state = 'MISSING_REGISTRATION';
			} elseif ( $mapped ) {
				$state = 'MAPPED_QA_REQUIRED';
			} else {
				$state = 'REGISTERED_QA_REQUIRED';
			}
			$row   = array(
				'id'                => $element['id'],
				'title'             => $element['title'],
				'block'             => $block,
				'pattern'           => $pattern,
				'status'            => $state,
				'catalog_status'    => $status,
				'design_role'       => $element['design_role'],
				'editable'          => $element['editable'],
				'source_site'       => $element['source_site'],
				'source_repository' => $catalog['source_repository'],
				'source_ref'        => $element['source_ref'] ?? $catalog['source_ref'],
				'next'              => in_array( $state, array( 'SOURCE_ONLY', 'MISSING_REGISTRATION' ), true ) ? 'Research or implement and review a native capability; do not claim this is usable.' : 'Inspect native contract and adapt the behavior to this project; verify actual interaction, responsive and editor evidence.',
			);
			$match = self::match( $row, $element['design_role'] . ' ' . implode( ' ', $element['editable'] ), $terms, $expanded );
			if ( $match ) {
				$group              = in_array( $state, array( 'SOURCE_ONLY', 'MISSING_REGISTRATION' ), true ) ? 'gaps' : 'elements';
				$groups[ $group ][] = $match;
			}
		}
		if ( Modules::active( 'atelier' ) ) {
			$adapters = Atelier_Components::discover();
			if ( ! is_wp_error( $adapters ) ) {
				foreach ( $adapters['components'] as $entry ) {
					$row   = array(
						'id'           => 'adapter:' . $entry['id'],
						'title'        => $entry['id'],
						'block'        => $entry['block'],
						'status'       => $entry['status'],
						'source_ids'   => $entry['source_ids'] ?? array(),
						'contract'     => $entry['contract'] ?? '',
						'content'      => $entry['content'],
						'presentation' => $entry['presentation'],
						'checks'       => $entry['checks'],
						'next'         => 'Use the explicit Atelier adapter contract only when available; run its listed checks.',
					);
					$match = self::match( $row, implode( ' ', array_merge( $entry['content'], $entry['checks'] ) ), $terms, $expanded );
					if ( $match ) {
						$group              = 'RUNTIME_REGISTERED_UNVERIFIED' === $entry['status'] ? 'adapters' : 'gaps';
						$groups[ $group ][] = $match;
					}
				}
			}
		}
		$counts = array_map( 'count', $groups );
		foreach ( $groups as $group => $rows ) {
			$groups[ $group ] = self::rank( $rows, $limit );
		}
		return array(
			'schema'            => self::VERSION,
			'site_id'           => get_current_blog_id(),
			'terms'             => $terms,
			'match_counts'      => $counts,
			'candidates'        => $groups,
			'status'            => array_sum( $counts ) ? 'MATCHES_FOUND' : 'NO_MATCHES',
			'method'            => 'Deterministic token and explicit synonym ranking of local metadata. Groups distinguish registrations, reusable patterns, mappings, adapters and gaps. No semantic AI ranking, audience-fit proof or editor availability guarantee.',
			'decision'          => 'Adopt, adapt, combine, create or decline after reviewing the visitor task, audience, editability and accessibility. No required component count. Research is optional in creative freedom; capability discovery is separate.',
			'visual_status'     => 'NOT_RUN',
			'publish_authority' => 'NOT_GRANTED',
		);
	}
}
