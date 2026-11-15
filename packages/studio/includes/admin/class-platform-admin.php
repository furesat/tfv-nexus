<?php
/**
 * Admin screen: status, module switches and the MCP ability profile.
 *
 * @package TFV\Studio
 */

namespace TFV\Studio\Admin;

use TFV\Studio\Guard\Editability_Guard;
use TFV\Studio\MCP\Bridge;
use TFV\Studio\Modules;
use TFV\Studio\Platform;

defined( 'ABSPATH' ) || exit;

/**
 * TFV Studio → MCP & Guard.
 */
final class Platform_Admin {

	const SLUG = 'tfv-studio-platform';
	const CAP  = 'manage_options';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 20 );
		add_action( 'admin_post_tfv_studio_platform_save', array( __CLASS__, 'save' ) );
	}

	/**
	 * Menu entry.
	 */
	public static function menu() {
		add_submenu_page( Admin::SLUG, __( 'MCP & Guard', 'tfv-dynamic-studio' ), __( 'MCP & Guard', 'tfv-dynamic-studio' ), self::CAP, self::SLUG, array( __CLASS__, 'render' ) );
	}

	/**
	 * Save switches and profile.
	 */
	public static function save() {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( esc_html__( 'You are not allowed to change these settings.', 'tfv-dynamic-studio' ), 403 );
		}
		check_admin_referer( 'tfv_studio_platform_save' );
		if ( Bridge::network_settings() ) {
			wp_die( esc_html__( 'TFV permissions are managed in Network Admin → TFV Network Manager → AI & MCP Permissions.', 'tfv-dynamic-studio' ), 403 );
		}
		$on = isset( $_POST['modules'] ) ? array_map( 'sanitize_key', (array) wp_unslash( $_POST['modules'] ) ) : array();
		Modules::save( $on );
		$notice = 'saved';
		if ( isset( $_POST['profile'] ) && Modules::active( 'mcp-bridge' ) ) {
			$result = Bridge::apply_profile( sanitize_key( wp_unslash( $_POST['profile'] ) ) );
			$notice = is_wp_error( $result ) ? 'profile_failed' : 'saved';
		}
		wp_safe_redirect(
			add_query_arg(
				array(
					'page'         => self::SLUG,
					'tfv_platform' => $notice,
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	/**
	 * Render the screen.
	 */
	public static function render() {
		if ( ! current_user_can( self::CAP ) ) {
			return;
		}
		$status   = Platform::status();
		$switches = Modules::switches();
		$profiles = array(
			'off'   => __( 'Off – no TFV ability is opened from here', 'tfv-dynamic-studio' ),
			'read'  => __( 'Read – inspect only', 'tfv-dynamic-studio' ),
			'build' => __( 'Build – read and non-destructive changes on this site', 'tfv-dynamic-studio' ),
			'full'  => __( 'Full – every TFV ability, including network and destructive ones (approvals still apply)', 'tfv-dynamic-studio' ),
		);
		$notice   = isset( $_GET['tfv_platform'] ) ? sanitize_key( wp_unslash( $_GET['tfv_platform'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only.
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'MCP & Guard', 'tfv-dynamic-studio' ); ?></h1>
			<?php if ( Bridge::network_settings() ) : ?>
				<div class="notice notice-info"><p>TFV permissions and modules are managed centrally in Network Admin → TFV Network Manager → AI &amp; MCP Permissions.</p></div>
			<?php endif; ?>
			<?php if ( 'saved' === $notice ) : ?>
				<div class="notice notice-success"><p><?php esc_html_e( 'Saved.', 'tfv-dynamic-studio' ); ?></p></div>
			<?php elseif ( 'profile_failed' === $notice ) : ?>
				<div class="notice notice-error"><p><?php esc_html_e( 'The profile could not be applied. Is Easy MCP AI active?', 'tfv-dynamic-studio' ); ?></p></div>
			<?php endif; ?>
			<?php foreach ( isset( $status['warnings'] ) ? $status['warnings'] : array() as $warning ) : ?>
				<div class="notice notice-warning inline"><p><?php echo esc_html( $warning ); ?></p></div>
			<?php endforeach; ?>

			<h2><?php esc_html_e( 'Status', 'tfv-dynamic-studio' ); ?></h2>
			<table class="widefat striped" style="max-width:720px">
				<tbody>
					<tr><th>Native network MCP</th><td><?php echo esc_html( ! empty( $status['mcp']['native_mcp'] ) ? $status['mcp']['native_mcp'] : __( 'not active', 'tfv-dynamic-studio' ) ); ?></td></tr>
					<tr><th>Easy MCP AI</th><td><?php echo esc_html( $status['mcp']['easy_mcp_ai'] ? $status['mcp']['easy_mcp_ai'] : __( 'not active', 'tfv-dynamic-studio' ) ); ?></td></tr>
					<tr><th><?php esc_html_e( 'TFV abilities open in MCP', 'tfv-dynamic-studio' ); ?></th><td><?php echo esc_html( $status['mcp']['tfv_enabled'] . ' / ' . $status['mcp']['tfv_abilities'] ); ?></td></tr>
					<tr><th><?php esc_html_e( 'Skills served', 'tfv-dynamic-studio' ); ?></th><td><?php echo esc_html( $status['skills'] ? implode( ', ', $status['skills'] ) : '–' ); ?></td></tr>
				</tbody>
			</table>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<fieldset <?php disabled( (bool) Bridge::network_settings(), true ); ?>>
				<input type="hidden" name="action" value="tfv_studio_platform_save" />
				<?php wp_nonce_field( 'tfv_studio_platform_save' ); ?>

				<h2><?php esc_html_e( 'Modules', 'tfv-dynamic-studio' ); ?></h2>
				<?php foreach ( Modules::all() as $id => $module ) : ?>
					<?php $missing = Modules::missing( $id ); ?>
					<p>
						<label>
							<input type="checkbox" name="modules[]" value="<?php echo esc_attr( $id ); ?>" <?php checked( ! empty( $switches[ $id ] ) ); ?> />
							<strong><?php echo esc_html( $module['label'] ); ?></strong> – <?php echo esc_html( $module['description'] ); ?>
						</label>
						<?php if ( $missing ) : ?>
							<br /><em>
							<?php
							/* translators: %s: list of missing plugins */
							echo esc_html( sprintf( __( 'Not running: needs %s.', 'tfv-dynamic-studio' ), implode( ', ', $missing ) ) );
							?>
							</em>
						<?php endif; ?>
					</p>
				<?php endforeach; ?>

				<h2><?php esc_html_e( 'MCP ability profile', 'tfv-dynamic-studio' ); ?></h2>
				<p><?php esc_html_e( 'Which TFV abilities AI clients see through Easy MCP AI. Abilities you ticked yourself in Easy MCP AI are never removed.', 'tfv-dynamic-studio' ); ?></p>
				<?php foreach ( $profiles as $value => $label ) : ?>
					<p><label><input type="radio" name="profile" value="<?php echo esc_attr( $value ); ?>" <?php checked( $status['mcp']['profile'], $value ); ?> /> <?php echo esc_html( $label ); ?></label></p>
				<?php endforeach; ?>

				<?php submit_button( __( 'Save', 'tfv-dynamic-studio' ) ); ?>
				</fieldset>
			</form>

			<h2><?php esc_html_e( 'Editability after MCP writes', 'tfv-dynamic-studio' ); ?></h2>
			<?php $report = Editability_Guard::report( 20 ); ?>
			<?php if ( ! $report['entries'] ) : ?>
				<p><?php esc_html_e( 'No audited write yet.', 'tfv-dynamic-studio' ); ?></p>
			<?php else : ?>
				<table class="widefat striped" style="max-width:920px">
					<thead><tr><th><?php esc_html_e( 'Time (UTC)', 'tfv-dynamic-studio' ); ?></th><th><?php esc_html_e( 'Tool', 'tfv-dynamic-studio' ); ?></th><th><?php esc_html_e( 'Post', 'tfv-dynamic-studio' ); ?></th><th><?php esc_html_e( 'Score', 'tfv-dynamic-studio' ); ?></th></tr></thead>
					<tbody>
					<?php foreach ( $report['entries'] as $entry ) : ?>
						<tr>
							<td><?php echo esc_html( $entry['time'] ); ?></td>
							<td><code><?php echo esc_html( $entry['tool'] ); ?></code></td>
							<td><a href="<?php echo esc_url( (string) get_edit_post_link( $entry['post_id'] ) ); ?>"><?php echo esc_html( get_the_title( $entry['post_id'] ) . ' (#' . $entry['post_id'] . ')' ); ?></a></td>
							<td><?php echo esc_html( null === $entry['score'] ? '–' : $entry['score'] . ' / 100' ); ?></td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>
		</div>
		<?php
	}
}
