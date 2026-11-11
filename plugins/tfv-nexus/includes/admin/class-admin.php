<?php
/**
 * Admin screen: status, module switches and the MCP ability profile.
 *
 * @package TFV\Nexus
 */

namespace TFV\Nexus\Admin;

use TFV\Nexus\Guard\Editability_Guard;
use TFV\Nexus\MCP\Bridge;
use TFV\Nexus\Modules;
use TFV\Nexus\Plugin;

defined( 'ABSPATH' ) || exit;

/**
 * Tools → TFV Nexus.
 */
final class Admin {

	const SLUG = 'tfv-nexus';
	const CAP  = 'manage_options';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_post_tfv_nexus_save', array( __CLASS__, 'save' ) );
	}

	/**
	 * Menu entry.
	 */
	public static function menu() {
		add_management_page( 'TFV Nexus', 'TFV Nexus', self::CAP, self::SLUG, array( __CLASS__, 'render' ) );
	}

	/**
	 * Save switches and profile.
	 */
	public static function save() {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( esc_html__( 'You are not allowed to change these settings.', 'tfv-nexus' ), 403 );
		}
		check_admin_referer( 'tfv_nexus_save' );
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
					'page'      => self::SLUG,
					'tfv_nexus' => $notice,
				),
				admin_url( 'tools.php' )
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
		$status   = Plugin::status();
		$switches = Modules::switches();
		$profiles = array(
			'off'   => __( 'Off – Nexus opens no TFV ability', 'tfv-nexus' ),
			'read'  => __( 'Read – inspect only', 'tfv-nexus' ),
			'build' => __( 'Build – read and non-destructive changes on this site', 'tfv-nexus' ),
			'full'  => __( 'Full – every TFV ability, including network and destructive ones (approvals still apply)', 'tfv-nexus' ),
		);
		$notice   = isset( $_GET['tfv_nexus'] ) ? sanitize_key( wp_unslash( $_GET['tfv_nexus'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only.
		?>
		<div class="wrap">
			<h1>TFV Nexus <?php echo esc_html( TFV_NEXUS_VERSION ); ?></h1>
			<?php if ( 'saved' === $notice ) : ?>
				<div class="notice notice-success"><p><?php esc_html_e( 'Saved.', 'tfv-nexus' ); ?></p></div>
			<?php elseif ( 'profile_failed' === $notice ) : ?>
				<div class="notice notice-error"><p><?php esc_html_e( 'The profile could not be applied. Is Easy MCP AI active?', 'tfv-nexus' ); ?></p></div>
			<?php endif; ?>
			<?php foreach ( isset( $status['warnings'] ) ? $status['warnings'] : array() as $warning ) : ?>
				<div class="notice notice-warning inline"><p><?php echo esc_html( $warning ); ?></p></div>
			<?php endforeach; ?>

			<h2><?php esc_html_e( 'Status', 'tfv-nexus' ); ?></h2>
			<table class="widefat striped" style="max-width:720px">
				<tbody>
					<tr><th>Easy MCP AI</th><td><?php echo esc_html( $status['mcp']['easy_mcp_ai'] ? $status['mcp']['easy_mcp_ai'] : __( 'not active', 'tfv-nexus' ) ); ?></td></tr>
					<tr><th>TFV Dynamic Studio</th><td><?php echo esc_html( $status['studio'] ? $status['studio'] . ' (' . $status['studio_source'] . ')' : __( 'not active', 'tfv-nexus' ) ); ?></td></tr>
					<tr><th><?php esc_html_e( 'TFV abilities open in MCP', 'tfv-nexus' ); ?></th><td><?php echo esc_html( $status['mcp']['tfv_enabled'] . ' / ' . $status['mcp']['tfv_abilities'] ); ?></td></tr>
					<tr><th><?php esc_html_e( 'Skills served', 'tfv-nexus' ); ?></th><td><?php echo esc_html( $status['skills'] ? implode( ', ', $status['skills'] ) : '–' ); ?></td></tr>
				</tbody>
			</table>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="tfv_nexus_save" />
				<?php wp_nonce_field( 'tfv_nexus_save' ); ?>

				<h2><?php esc_html_e( 'Modules', 'tfv-nexus' ); ?></h2>
				<?php foreach ( Modules::all() as $id => $module ) : ?>
					<?php $missing = Modules::missing( $id ); ?>
					<p>
						<label>
							<input type="checkbox" name="modules[]" value="<?php echo esc_attr( $id ); ?>" <?php checked( ! empty( $switches[ $id ] ) ); ?> />
							<strong><?php echo esc_html( $module['label'] ); ?></strong> – <?php echo esc_html( $module['description'] ); ?>
						</label>
						<?php if ( 'studio' === $id && ! Modules::active( 'studio' ) ) : ?>
							<br /><em>
							<?php
							if ( ! \TFV\Nexus\Studio_Module::bundled() ) {
								esc_html_e( 'Not running: this installation of TFV Nexus carries no Studio copy.', 'tfv-nexus' );
							} elseif ( \TFV\Nexus\Studio_Module::standalone_active() ) {
								esc_html_e( 'Not running: the separate TFV Dynamic Studio plugin is active and stays in charge. Deactivate it to use the bundled copy; content and settings stay.', 'tfv-nexus' );
							} else {
								esc_html_e( 'Switched off.', 'tfv-nexus' );
							}
							?>
							</em>
						<?php endif; ?>
						<?php if ( $missing ) : ?>
							<br /><em>
							<?php
							/* translators: %s: list of missing plugins */
							echo esc_html( sprintf( __( 'Not running: needs %s.', 'tfv-nexus' ), implode( ', ', $missing ) ) );
							?>
							</em>
						<?php endif; ?>
					</p>
				<?php endforeach; ?>

				<h2><?php esc_html_e( 'MCP ability profile', 'tfv-nexus' ); ?></h2>
				<p><?php esc_html_e( 'Which TFV abilities AI clients see through Easy MCP AI. Abilities you ticked yourself in Easy MCP AI are never removed.', 'tfv-nexus' ); ?></p>
				<?php foreach ( $profiles as $value => $label ) : ?>
					<p><label><input type="radio" name="profile" value="<?php echo esc_attr( $value ); ?>" <?php checked( $status['mcp']['profile'], $value ); ?> /> <?php echo esc_html( $label ); ?></label></p>
				<?php endforeach; ?>

				<?php submit_button( __( 'Save', 'tfv-nexus' ) ); ?>
			</form>

			<h2><?php esc_html_e( 'Editability after MCP writes', 'tfv-nexus' ); ?></h2>
			<?php $report = Editability_Guard::report( 20 ); ?>
			<?php if ( ! $report['entries'] ) : ?>
				<p><?php esc_html_e( 'No audited write yet.', 'tfv-nexus' ); ?></p>
			<?php else : ?>
				<table class="widefat striped" style="max-width:920px">
					<thead><tr><th><?php esc_html_e( 'Time (UTC)', 'tfv-nexus' ); ?></th><th><?php esc_html_e( 'Tool', 'tfv-nexus' ); ?></th><th><?php esc_html_e( 'Post', 'tfv-nexus' ); ?></th><th><?php esc_html_e( 'Score', 'tfv-nexus' ); ?></th></tr></thead>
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
