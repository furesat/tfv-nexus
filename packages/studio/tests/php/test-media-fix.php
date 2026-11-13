<?php
// phpcs:disable -- Integration test: fix-media links URL-only images to the media library and fills alt text, with rollback.
use TFV\Studio\Network\Abilities;
use TFV\Studio\Network\Core;
use TFV\Studio\Network\Operations;

$defs = Abilities::definitions();
T::ok( isset( $defs['fix-media'] ) && in_array( 'preview_token', $defs['fix-media']['schema']['required'], true ), 'fix-media is a confirmed write ability' );
if ( ! is_multisite() ) {
	echo "  (multisite part skipped)\n";
	return;
}

$ai = static function ( $action, $payload ) {
	$preview = Abilities::run( 'get-sync-preview', array( 'action' => $action, 'payload' => $payload ) );
	if ( is_wp_error( $preview ) ) {
		return $preview;
	}
	$result = Abilities::run( $action, array( 'preview_token' => $preview['preview_token'], 'confirmation' => $preview['confirmation'] ) );
	if ( is_array( $result ) ) {
		$result['preview'] = $preview;
	}
	return $result;
};

$writes_before = get_site_option( Operations::WRITE_OPTION, false );
update_site_option( Operations::WRITE_OPTION, true );
$main   = get_main_site_id();
$target = wpmu_create_blog( get_network()->domain, '/tfv-media-fix/', 'Media fix', get_current_user_id() );
$png    = base64_decode( 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==' );
$make   = static function ( $name, $alt ) use ( $png ) {
	$upload = wp_upload_bits( $name, null, $png );
	$id     = wp_insert_attachment( array( 'post_title' => $name, 'post_status' => 'inherit', 'post_mime_type' => 'image/png', 'guid' => $upload['url'] ), $upload['file'] );
	require_once ABSPATH . 'wp-admin/includes/image.php';
	wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $upload['file'] ) );
	if ( $alt ) {
		update_post_meta( $id, '_wp_attachment_image_alt', $alt );
	}
	return array( 'id' => $id, 'url' => wp_get_attachment_url( $id ) );
};
$logo = $make( 'tfv-test-logo.png', 'Main logo' );
register_shutdown_function(
	static function () use ( $target, $logo, $writes_before ) {
		update_site_option( Operations::WRITE_OPTION, $writes_before );
		wp_delete_attachment( $logo['id'], true );
		require_once ABSPATH . 'wp-admin/includes/ms.php';
		wpmu_delete_blog( $target, true );
	}
);

$ids = Core::on_site(
	$target,
	static function () use ( $make, $logo ) {
		$icon  = $make( 'tfv-test-icon.png', 'Icon from library' );
		$other = $make( 'tfv-test-sports-car.png', '' );
		$part  = wp_insert_post( array(
			'post_type'    => 'wp_template_part',
			'post_status'  => 'publish',
			'post_name'    => 'tfv-test-header',
			'post_title'   => 'Header',
			'post_content' => '<!-- wp:image {"width":"184px","sizeSlug":"full","className":"cct-logo"} --><figure class="wp-block-image size-full is-resized cct-logo"><a href="/"><img src="' . $logo['url'] . '" alt="Croatia Classic Tours" style="width:184px"/></a></figure><!-- /wp:image -->',
		) );
		$page  = wp_insert_post( array(
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_title'   => 'Media fix page',
			'post_content' => '<!-- wp:image {"id":' . $icon['id'] . ',"width":"78px"} --><figure class="wp-block-image is-resized"><img src="' . $icon['url'] . '" alt="" class="wp-image-' . $icon['id'] . '" style="width:78px"/></figure><!-- /wp:image -->'
				. "\n" . '<!-- wp:image {"id":' . $other['id'] . '} --><figure class="wp-block-image"><img src="' . $other['url'] . '" alt="" class="wp-image-' . $other['id'] . '"/></figure><!-- /wp:image -->'
				. "\n" . '<!-- wp:image --><figure class="wp-block-image"><img src="https://example.com/elsewhere.png" alt=""/></figure><!-- /wp:image -->'
				. "\n" . '<!-- wp:tfv/hero {"heading":"Hi","imageUrl":"' . $icon['url'] . '","imageAlt":""} /-->',
		) );
		return array( 'icon' => $icon['id'], 'other' => $other['id'], 'part' => $part, 'page' => $page );
	}
);

// Dry preview lists every image it will touch and writes nothing.
$preview = Abilities::run( 'get-sync-preview', array( 'action' => 'fix-media', 'payload' => array( 'site_id' => $target, 'alts' => array( 'tfv-test-sports-car.png' => 'Sports car' ) ) ) );
T::ok( is_array( $preview ), 'fix-media preview works' );
$listed = is_array( $preview ) ? implode( "\n", $preview['changes'] ) : '';
T::contains( 'tfv-test-logo.png: copy into this media library', $listed, 'Preview lists the cross-site logo copy' );
T::contains( 'alt "Icon from library"', $listed, 'Preview lists the alt from the attachment' );
T::contains( 'alt "Sports car"', $listed, 'Preview lists the alt from the alts map (file name key)' );
T::lacks( 'elsewhere.png', $listed, 'Unknown external images are left alone' );
T::same( 0, (int) Core::on_site( $target, static function () { return count( get_posts( array( 'post_type' => 'attachment', 'post_status' => 'inherit', 'numberposts' => -1, 'name' => 'tfv-test-logo-png' ) ) ); } ), 'Preview copies nothing' );

$run = $ai( 'fix-media', array( 'site_id' => $target, 'alts' => array( 'tfv-test-sports-car.png' => 'Sports car' ) ) );
T::ok( is_array( $run ) && ! empty( $run['backup_id'] ), 'fix-media applies with a backup' );
$after = Core::on_site(
	$target,
	static function () use ( $ids ) {
		return array( 'part' => get_post_field( 'post_content', $ids['part'] ), 'page' => get_post_field( 'post_content', $ids['page'] ), 'uploads' => wp_get_upload_dir()['baseurl'] );
	}
);
$part_blocks = parse_blocks( $after['part'] );
$logo_id     = isset( $part_blocks[0]['attrs']['id'] ) ? (int) $part_blocks[0]['attrs']['id'] : 0;
T::ok( $logo_id > 0 && 'attachment' === Core::on_site( $target, static function () use ( $logo_id ) { return get_post_type( $logo_id ); } ), 'Logo linked to an attachment of the subsite' );
T::contains( 'wp-image-' . $logo_id, $after['part'], 'Logo img carries the wp-image class' );
T::contains( $after['uploads'], $after['part'], 'Logo src points to the subsite upload folder' );
T::contains( 'alt="Croatia Classic Tours"', $after['part'], 'Existing alt is kept' );
T::contains( 'style="width:184px"', $after['part'], 'Other image markup is kept' );
T::contains( 'alt="Icon from library"', $after['page'], 'Empty alt filled from the attachment alt' );
T::contains( 'alt="Sports car"', $after['page'], 'Empty alt filled from the alts map' );
T::contains( '"imageAlt":"Icon from library"', $after['page'], 'TFV block alt filled' );
T::contains( 'https://example.com/elsewhere.png" alt=""', $after['page'], 'Unknown image untouched' );

// Idempotent: a second run finds nothing to do.
$again = Abilities::run( 'get-sync-preview', array( 'action' => 'fix-media', 'payload' => array( 'site_id' => $target, 'alts' => array( 'tfv-test-sports-car.png' => 'Sports car' ) ) ) );
T::contains( 'No image on site', is_array( $again ) ? implode( "\n", $again['changes'] ) : '', 'Second run has nothing left to fix' );

// Rollback restores the content and removes the copied logo.
$ai( 'rollback-operation', array( 'backup_id' => $run['backup_id'] ) );
$back = Core::on_site( $target, static function () use ( $ids, $logo_id ) { return array( get_post_field( 'post_content', $ids['part'] ), get_post_type( $logo_id ) ); } );
T::lacks( 'wp-image-', $back[0], 'Rollback restores the template part' );
T::ok( ! $back[1], 'Rollback removes the copied attachment' );
