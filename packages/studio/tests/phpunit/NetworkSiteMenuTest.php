<?php
/**
 * Integration coverage for Multisite site-language toolbar labels.
 *
 * @group multisite
 * @package TFV\Studio
 */

use TFV\Studio\Network\Site_Menu;

final class TFV_Network_Site_Menu_Test extends WP_UnitTestCase {

	public function test_root_is_not_mistaken_for_default_editor_locale() {
		if ( ! is_multisite() ) {
			$this->markTestSkipped( 'Multisite only.' );
		}

		$main_site = get_main_site_id();
		delete_blog_option( $main_site, 'tfv_nm_language' );
		$this->assertSame( 'ROOT', Site_Menu::language_for_site( $main_site ) );
	}

	public function test_language_path_wins_over_stale_configured_locale() {
		if ( ! is_multisite() ) {
			$this->markTestSkipped( 'Multisite only.' );
		}

		$site = self::factory()->blog->create( array( 'path' => '/fr/' ) );
		update_blog_option( $site, 'tfv_nm_language', 'de' );
		update_blog_option( $site, 'WPLANG', 'en_US' );

		$this->assertSame( 'FR', Site_Menu::language_for_site( $site ) );
		$this->assertSame( '', Site_Menu::language_for_site( 2147483647 ) );
	}

	public function test_admin_bar_labels_do_not_change_links_or_duplicate() {
		if ( ! is_multisite() ) {
			$this->markTestSkipped( 'Multisite only.' );
		}

		$site = self::factory()->blog->create( array( 'path' => '/en/' ) );
		$user = self::factory()->user->create( array( 'role' => 'administrator' ) );
		wp_set_current_user( $user );
		$bar       = new WP_Admin_Bar();
		$bar->user = (object) array(
			'blogs' => array( (object) array( 'userblog_id' => $site ) ),
		);

		$url = get_admin_url( $site );
		$bar->add_node(
			array(
				'id'     => 'blog-' . $site,
				'parent' => 'my-sites-list',
				'title'  => '<div class="blavatar"></div>Croatia Classic Tours',
				'href'   => $url,
			)
		);

		Site_Menu::label_sites( $bar );
		Site_Menu::label_sites( $bar );
		$node = $bar->get_node( 'blog-' . $site );

		$this->assertSame( $url, $node->href );
		$this->assertSame( 'my-sites-list', $node->parent );
		$this->assertSame( 1, substr_count( $node->title, '(EN)' ) );
		$this->assertStringContainsString( 'Croatia Classic Tours', $node->title );
	}
}
