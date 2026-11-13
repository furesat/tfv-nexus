<?php
/**
 * Uninstall routine.
 *
 * Removes the plugin's own options on every site of the installation.
 * Content is never deleted: collection entries, pages and media stay in the
 * database, so reinstalling the plugin brings everything back.
 *
 * @package TFV\Studio
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

// Studio keeps running as a bundled module of another plugin (TFV Nexus): its design, settings and presets stay.
if ( defined( 'TFV_STUDIO_HOST_PLUGIN' ) ) {
	return;
}

/**
 * Deletes the plugin options of the current site.
 */
function tfv_studio_uninstall_site() {
	foreach ( array( 'tfv_studio_settings', 'tfv_studio_design', 'tfv_studio_design_history', 'tfv_studio_audit_log', 'tfv_studio_demo', 'tfv_studio_custom_presets', 'tfv_studio_version' ) as $tfv_studio_option ) {
		delete_option( $tfv_studio_option );
	}
}

if ( is_multisite() ) {
	$tfv_studio_sites = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);
	foreach ( $tfv_studio_sites as $tfv_studio_site_id ) {
		switch_to_blog( $tfv_studio_site_id );
		tfv_studio_uninstall_site();
		restore_current_blog();
	}
} else {
	tfv_studio_uninstall_site();
}
