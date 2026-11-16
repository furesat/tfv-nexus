<?php
/**
 * Read-only HTTP and source-reference checks for migrated pages.
 *
 * @package TFV\Studio
 */

namespace TFV\Studio\Network;

defined( 'ABSPATH' ) || exit;

/**
 * Fetch only the configured target site's own known migration URLs.
 */
final class Section_Verification {
	/**
	 * Read a checked target, returning a bounded network report.
	 *
	 * @param int  $site_id           Target ID.
	 * @param bool $include_published Permit read-only standalone published-site audit when no migration exists.
	 * @param int  $page_number       Published pages batch (five pages per call).
	 * @return array|\WP_Error
	 */
	public static function run( $site_id, $include_published = false, $page_number = 1 ) {
		$site_id = absint( $site_id );
		$site    = get_site( $site_id );
		if ( ! $site ) {
			return new \WP_Error( 'tfv_nm_verify_site', 'Unknown target site.', array( 'status' => 404 ) );
		}
		$base    = trailingslashit( get_home_url( $site_id, '/' ) );
		$reports = (array) get_site_option( Section_Migration::REPORTS, array() );
		$pages   = array();
		foreach ( $reports as $report ) {
			foreach ( isset( $report['pages'] ) ? $report['pages'] : array() as $page ) {
				$source_id = (int) $page['source_page_id'];
				if ( 0 === strpos( $page['target_url'], $base ) ) {
					$pages[ $page['target_url'] ] = $page;
				}
				unset( $source_id );
			}
		}
		$scope       = 'mapped';
		$pagination  = array();
		if ( ! $pages && $include_published ) {
			$inventory = self::published_page_inventory( $site_id, $page_number );
			$pages      = $inventory['pages'];
			$scope      = 'published';
			$pagination = array(
				'page'        => $inventory['page'],
				'per_page'    => 5,
				'total_pages' => $inventory['total_pages'],
				'total'       => $inventory['total'],
			);
		}
		if ( ! $pages ) {
			return new \WP_Error( 'tfv_nm_verify_empty', $include_published ? 'No published pages in this batch.' : 'No migration manifest exists for this target.', array( 'status' => 409 ) );
		}
		$checked = array();
		$errors  = array();
		$seen    = array();
		foreach ( $pages as $url => $page ) {
			$status = Core::on_site(
				$site_id,
				static function () use ( $page ) {
					$post = get_post( (int) $page['target_page_id'] );
					return $post && 'page' === $post->post_type ? $post->post_status : 'missing';
				}
			);
			$row    = array(
				'url'                   => $url,
				'post_id'               => (int) $page['target_page_id'],
				'post_status'           => $status,
				'http_status'           => 0,
				'title'                 => '',
				'canonical'             => '',
				'hreflang'              => array(),
				'broken_internal_links' => array(),
				'broken_images'         => array(),
				'old_links'             => array(),
			);
			if ( 'publish' !== $status ) {
				$errors[] = $url . ': page is ' . $status . ', not publicly verifiable';
			}
			$response = wp_remote_get(
				$url,
				array(
					'timeout'             => 12,
					'redirection'         => 0,
					'limit_response_size' => 1024 * 1024,
				)
			);
			if ( is_wp_error( $response ) ) {
				$errors[]  = $url . ': ' . $response->get_error_message();
				$checked[] = $row;
				continue;
			}
			$row['http_status'] = (int) wp_remote_retrieve_response_code( $response );
			if ( 200 !== $row['http_status'] ) {
				$errors[]  = $url . ': HTTP ' . $row['http_status'];
				$checked[] = $row;
				continue;
			}
			$html = (string) wp_remote_retrieve_body( $response );
			if ( preg_match( '~<title[^>]*>(.*?)</title>~is', $html, $match ) ) {
				$row['title'] = html_entity_decode( wp_strip_all_tags( $match[1] ), ENT_QUOTES, 'UTF-8' );
			} else {
				$errors[] = $url . ': missing HTML title';
			}
			if ( preg_match_all( '~<link\b[^>]*>~i', $html, $tags ) ) {
				foreach ( $tags[0] as $tag ) {
					if ( preg_match( '~\brel=["\']canonical["\']~i', $tag ) && preg_match( '~\bhref=["\']([^"\']+)~i', $tag, $href ) ) {
						$row['canonical'] = html_entity_decode( $href[1], ENT_QUOTES, 'UTF-8' );
					}
					if ( preg_match( '~\brel=["\']alternate["\']~i', $tag ) &&
						preg_match( '~\bhreflang=["\']([^"\']+)~i', $tag, $lang ) &&
						preg_match( '~\bhref=["\']([^"\']+)~i', $tag, $href ) ) {
						$row['hreflang'][ $lang[1] ] = $href[1];
					}
				}
			}
			if ( ! $row['canonical'] ) {
				$errors[] = $url . ': missing canonical';
			}
			if ( false !== strpos( $html, '/cct-en/' ) || false !== strpos( $html, '/cct-fr/' ) ||
				false !== strpos( $html, '/cct-hr/' ) ) {
				$row['old_links'][] = 'Legacy /cct-xx/ link remains';
				$errors[]           = $url . ': old section path remains';
			}
			if ( preg_match_all( '~<a\b[^>]*\bhref=["\']([^"\']+)~i', $html, $links ) ) {
				foreach ( $links[1] as $href ) {
					$absolute = self::local_url( html_entity_decode( $href, ENT_QUOTES, 'UTF-8' ), $base, $url );
					if ( ! $absolute || isset( $seen[ $absolute ] ) ) {
						continue;
					}
					$seen[ $absolute ] = true;
					$res               = wp_remote_get(
						$absolute,
						array(
							'timeout'             => 8,
							'redirection'         => 2,
							'limit_response_size' => 2048,
						)
					);
					$code              = is_wp_error( $res ) ? 0 : (int) wp_remote_retrieve_response_code( $res );
					if ( 0 === $code || $code >= 400 ) {
						$row['broken_internal_links'][] = array(
							'url'    => $absolute,
							'status' => $code,
						);
						$errors[]                       = $url . ': broken link to ' . $absolute;
					}
				}
			}
			if ( preg_match_all( '~<img\b[^>]*>~i', $html, $tags ) ) {
				foreach ( $tags[0] as $img ) {
					if ( ! preg_match( '~\bsrc=["\']([^"\']+)~i', $img, $match ) || '' === trim( $match[1] ) ) {
						$row['broken_images'][] = array(
							'url'    => '',
							'status' => 0,
						);
						$errors[]               = $url . ': img has no src';
						continue;
					}
					$asset = self::local_url( html_entity_decode( $match[1], ENT_QUOTES, 'UTF-8' ), $base, $url );
					if ( ! $asset || isset( $seen[ $asset ] ) ) {
						continue;
					}
					$seen[ $asset ] = true;
					$res            = wp_remote_get(
						$asset,
						array(
							'timeout'             => 8,
							'redirection'         => 2,
							'limit_response_size' => 2048,
						)
					);
					$code           = is_wp_error( $res ) ? 0 : (int) wp_remote_retrieve_response_code( $res );
					if ( 0 === $code || $code >= 400 ) {
						$row['broken_images'][] = array(
							'url'    => $asset,
							'status' => $code,
						);
						$errors[]               = $url . ': missing image ' . $asset;
					}
				}
			}
			$checked[] = $row;
		}
		return array(
			'site_id'       => $site_id,
			'site_archived' => (bool) $site->archived,
			'checked_pages' => count( $checked ),
			'errors'        => $errors,
			'error_count'   => count( $errors ),
			'ready'         => 'mapped' === $scope && 0 === count( $errors ),
			'batch_ready'   => 0 === count( $errors ),
			'scope'         => $scope,
			'pagination'    => $pagination,
			'note'          => 'published' === $scope ? 'Standalone audit checks one bounded batch of published pages; ready is reserved for a complete migration verification. Run each page of the inventory and review errors.' : '',
			'pages'         => $checked,
		);
	}

	/**
	 * Find a bounded batch of published pages on a standalone Multisite blog.
	 * This does not change the migration verification gate used during cutover.
	 *
	 * @param int $site_id Target blog.
	 * @param int $page_number Current batch (starts at one).
	 * @return array
	 */
	public static function published_page_inventory( $site_id, $page_number = 1 ) {
		$page_number = max( 1, (int) $page_number );
		return Core::on_site(
			(int) $site_id,
			static function () use ( $page_number ) {
				$query = new \WP_Query(
					array(
						'post_type'           => 'page',
						'post_status'         => 'publish',
						'posts_per_page'      => 5,
						'paged'               => $page_number,
						'orderby'             => 'ID',
						'order'               => 'ASC',
						'ignore_sticky_posts' => true,
					)
				);
				$pages = array();
				foreach ( $query->posts as $post ) {
					$url = get_permalink( $post->ID );
					if ( is_string( $url ) && $url ) {
						$pages[ $url ] = array( 'target_page_id' => (int) $post->ID );
					}
				}
				return array(
					'pages'       => $pages,
					'page'        => $page_number,
					'total_pages' => (int) $query->max_num_pages,
					'total'       => (int) $query->found_posts,
				);
			}
		);
	}

	/**
	 * Restrict follow-up HTTP checks to same-origin URLs under the target blog.
	 *
	 * @param string $href Candidate.
	 * @param string $home Blog base URL.
	 * @param string $current Current page.
	 * @return string
	 */
	private static function local_url( $href, $home, $current ) {
		if ( ! $href || '#' === $href[0] || preg_match( '~^(mailto:|tel:|javascript:|data:)~i', $href ) ) {
			return '';
		}
		if ( 0 === strpos( $href, '//' ) ) {
			return '';
		}
		$absolute = wp_http_validate_url( $href ) ? $href : '';
		if ( ! $absolute && '/' === $href[0] ) {
			$parts    = wp_parse_url( $home );
			$absolute = $parts['scheme'] . '://' . $parts['host'] . $href;
		}
		if ( ! $absolute ) {
			$absolute = trailingslashit( $current ) . ltrim( $href, '/' );
		}
		$base = trailingslashit( $home );
		return 0 === strpos( $absolute, $base ) ? $absolute : '';
	}
}
