<?php
/**
 * Isolated WordPress Multisite tests for the language cutover.
 *
 * @group multisite
 * @package TFV\Studio
 */

use TFV\Studio\Network\Root_Language;
use TFV\Studio\Network\Section_Migration;
use TFV\Studio\Network\Operations;
use TFV\Studio\Network\Core;
use TFV\Studio\Network\Abilities;

final class TFV_Network_Language_Cutover_Test extends WP_UnitTestCase {
	public function test_accept_language_q_values_and_aliases() {
		$this->assertSame( 'fr', Root_Language::parse_language( 'de;q=0.2,fr-FR;q=0.9,en;q=0.5' ) );
		$this->assertSame( 'hr', Root_Language::parse_language( 'sr-Latn-RS,fr;q=0.2' ) );
		$this->assertSame( 'hr', Root_Language::parse_language( 'bs-BA,en;q=0.7' ) );
		$this->assertSame( 'en', Root_Language::parse_language( 'it-IT,it;q=0.9' ) );
		$this->assertSame( 'en', Root_Language::parse_language( 'de;q=0, en;q=1' ) );
		$this->assertSame( 'de', Root_Language::parse_language( 'de;q=0.5,fr;q=0.5' ) );
	}

	public function test_all_write_abilities_use_preview_tokens() {
		$definitions = Abilities::definitions();
		$this->assertTrue( $definitions['verify-site']['readonly'] );
		foreach ( array( 'migrate-section', 'prepare-site', 'redirect-section', 'configure-root-redirect' ) as $ability ) {
			$this->assertArrayHasKey( $ability, $definitions );
			$this->assertContains( 'preview_token', $definitions[ $ability ]['schema']['required'] );
			$this->assertContains( 'confirmation', $definitions[ $ability ]['schema']['required'] );
		}
		if ( is_multisite() ) {
			$this->assertWPError( Abilities::run( 'migrate-section', array( 'preview_token' => 'invalid', 'confirmation' => 'CONFIRM MIGRATE-SECTION' ) ) );
		}
	}

	public function test_root_path_exclusions_without_side_effects() {
		if ( ! is_multisite() ) {
			$this->markTestSkipped( 'Multisite required.' );
		}
		$original = $_SERVER['REQUEST_URI'] ?? null;
		$method = $_SERVER['REQUEST_METHOD'] ?? null;
		$_SERVER['REQUEST_METHOD'] = 'GET';
		$_SERVER['REQUEST_URI'] = '/reisen/istrien-classic/';
		$this->assertFalse( Root_Language::is_root_request() );
		$_SERVER['REQUEST_URI'] = '/wp-admin/';
		$this->assertFalse( Root_Language::is_root_request() );
		$_SERVER['REQUEST_URI'] = '/wp-json/';
		$this->assertFalse( Root_Language::is_root_request() );
		$_SERVER['REQUEST_URI'] = '/';
		if ( get_current_blog_id() === get_main_site_id() ) {
			$this->assertTrue( Root_Language::is_root_request() );
		}
		if ( null === $original ) {
			unset( $_SERVER['REQUEST_URI'] );
		} else {
			$_SERVER['REQUEST_URI'] = $original;
		}
		if ( null === $method ) {
			unset( $_SERVER['REQUEST_METHOD'] );
		} else {
			$_SERVER['REQUEST_METHOD'] = $method;
		}
	}

	/**
	 * Populate a realistic 14-page language tree with block URLs and media.
	 *
	 * @param int    $site_id Source blog.
	 * @param string $code Language.
	 * @param int    $image_id Source image ID.
	 * @return array
	 */
	private function build_section( $site_id, $code, $image_id ) {
		return Core::on_site( $site_id, static function () use ( $code, $image_id ) {
			$parent = wp_insert_post( array(
				'post_type' => 'page', 'post_status' => 'publish', 'post_name' => 'cct-' . $code,
				'post_title' => strtoupper( $code ) . ' Croatia Classic Tours',
			) );
			$reisen = wp_insert_post( array(
				'post_type' => 'page', 'post_status' => 'publish', 'post_parent' => $parent,
				'post_name' => 'reisen', 'post_title' => 'Reisen',
			) );
			$first = 0;
			foreach ( array( 'istrien-classic', 'kvarner-bucht', 'plitvicer-seen', 'dalmatien-classic', 'zentral-kroatien', 'kroatien-herbsttour' ) as $index => $slug ) {
				$url = home_url( '/cct-' . $code . '/reisen/istrien-classic/' );
				$markup = '<!-- wp:tfv/hero {"imageId":' . $image_id . ',"buttonUrl":"' . $url . '"} /-->' .
					'<!-- wp:paragraph --><p><a href="' . $url . '">Book</a></p><!-- /wp:paragraph -->';
				$id = wp_insert_post( wp_slash( array(
					'post_type' => 'page',
					'post_status' => 'publish',
					'post_parent' => $reisen,
					'post_name' => $slug,
					'post_title' => $slug,
					'post_content' => $markup,
					'menu_order' => $index,
				) ) );
				if ( ! $first ) {
					$first = $id;
					if ( $image_id ) {
						set_post_thumbnail( $id, $image_id );
					}
				}
			}
			foreach ( array( 'ueber-uns', 'reiseberichte', 'faq', 'kontakt', 'impressum', 'datenschutz' ) as $slug ) {
				wp_insert_post( array(
					'post_type' => 'page', 'post_status' => 'publish', 'post_parent' => $parent,
					'post_name' => $slug, 'post_title' => $slug,
				) );
			}
			return array( 'root' => $parent, 'reisen' => $reisen, 'first' => $first );
		} );
	}

	public function test_four_sections_preserve_hierarchy_links_media_idempotency_and_restore() {
		if ( ! is_multisite() ) {
			$this->markTestSkipped( 'Multisite required.' );
		}
		$source = get_main_site_id();
		$main_before = get_current_blog_id();
		$image_id = Core::on_site( $source, static function () {
			$png = base64_decode( 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/Xn8AAAAASUVORK5CYII=', true );
			$bits = wp_upload_bits( 'migration-test.png', null, $png );
			if ( ! empty( $bits['error'] ) ) {
				return 0;
			}
			return wp_insert_attachment( array(
				'post_type' => 'attachment', 'post_mime_type' => 'image/png',
				'post_title' => 'Migration test', 'post_status' => 'inherit',
			), $bits['file'] );
		} );
		$this->assertGreaterThan( 0, $image_id );
		foreach ( array( 'en', 'fr', 'hr' ) as $lang ) {
			$target = self::factory()->blog->create( array( 'path' => '/' . $lang . '/' ) );
			$section = $this->build_section( $source, $lang, $image_id );
			$plan = Section_Migration::plan( array(
				'source_site_id' => $source, 'source_root_page_id' => $section['root'],
				'target_site_id' => $target, 'mode' => 'draft', 'overwrite_policy' => 'skip',
			) );
			$this->assertIsArray( $plan );
			$this->assertSame( 14, $plan['page_count'] );
			$first = Section_Migration::migrate( $plan );
			$this->assertIsArray( $first );
			$this->assertCount( 14, $first['pages'] );
			$this->assertSame( array(), $first['unresolved_links'] );
			$this->assertSame( array(), $first['missing_media'] );
			$first_id = $first['pages'][0]['target_page_id'];
			Core::on_site( $target, static function () use ( $lang, $first_id ) {
				$page = get_page_by_path( 'reisen/istrien-classic', OBJECT, 'page' );
				if ( ! $page ) {
					throw new RuntimeException( 'Expected translated tour page missing.' );
				}
				if ( false !== strpos( $page->post_content, '/cct-' . $lang . '/' ) ) {
					throw new RuntimeException( 'Unrewritten source link remains.' );
				}
				if ( (int) get_option( 'page_on_front' ) !== $first_id ) {
					throw new RuntimeException( 'Front page not mapped.' );
				}
			} );
			$again = Section_Migration::migrate( $plan );
			$this->assertCount( 14, $again['pages'] );
			$this->assertSame( $first_id, $again['pages'][0]['target_page_id'] );
			$backups = Operations::backups();
			$this->assertTrue( Section_Migration::restore( $target, $backups[ $again['backup_id'] ]['state'] ) );
			$this->assertTrue( Section_Migration::restore( $target, $backups[ $first['backup_id'] ]['state'] ) );
			$this->assertSame( $main_before, get_current_blog_id() );
		}
	}
	/**
	 * Root DE migration must exclude two unrelated site-1 pages.
	 */
	public function test_german_root_tree_has_fourteen_pages_and_excludes_unrelated_pages() {
		if ( ! is_multisite() ) {
			$this->markTestSkipped( 'Multisite required.' );
		}
		$source = get_main_site_id();
		$target = self::factory()->blog->create( array( 'path' => '/de/' ) );
		$front = Core::on_site( $source, static function () {
			$front_id = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => 'de-front', 'post_title' => 'German home' ) );
			update_option( 'show_on_front', 'page' );
			update_option( 'page_on_front', $front_id );
			$reisen_id = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => 'reisen', 'post_title' => 'Reisen' ) );
			foreach ( array( 'istrien-classic', 'kvarner-bucht', 'plitvicer-seen', 'dalmatien-classic', 'zentral-kroatien', 'kroatien-herbsttour' ) as $slug ) {
				wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_parent' => $reisen_id, 'post_name' => $slug, 'post_title' => $slug ) );
			}
			foreach ( array( 'ueber-uns', 'reiseberichte', 'faq', 'kontakt', 'impressum', 'datenschutz' ) as $slug ) {
				wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => $slug, 'post_title' => $slug ) );
			}
			wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => 'tfv-dynamic-studio-demo', 'post_title' => 'Do not copy' ) );
			wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => 'klassikauto-touren', 'post_title' => 'Do not copy' ) );
			return $front_id;
		} );
		$plan = Section_Migration::plan( array(
			'source_site_id' => $source, 'source_root_page_id' => 0,
			'target_site_id' => $target, 'mode' => 'draft', 'overwrite_policy' => 'skip',
		) );
		$this->assertIsArray( $plan );
		$this->assertSame( 14, $plan['page_count'] );
		$staged = Section_Migration::migrate( $plan );
		$this->assertIsArray( $staged );
		$this->assertCount( 14, $staged['pages'] );
		$target_front = Core::on_site( $target, static function () {
			return (int) get_option( 'page_on_front' );
		} );
		$this->assertSame( $staged['pages'][0]['target_page_id'], $target_front );
		$unrelated = Core::on_site( $target, static function () {
			return get_page_by_path( 'klassikauto-touren', OBJECT, 'page' );
		} );
		$this->assertNull( $unrelated );
		$backups = Operations::backups();
		$this->assertTrue( Section_Migration::restore( $target, $backups[ $staged['backup_id'] ]['state'] ) );
	}


}
