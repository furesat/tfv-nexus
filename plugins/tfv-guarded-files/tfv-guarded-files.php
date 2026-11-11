<?php
/**
 * Plugin Name: TFV Nexus - Guarded Files (Development Preview)
 * Description: Opt-in, previewed and reversible theme/plugin file changes via WordPress Abilities API.
 * Version: 0.2.0
 * Requires at least: 6.9
 * Requires PHP: 7.4
 * License: GPL-2.0-or-later
 * Text Domain: tfv-guarded-files
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/includes/class-tfv-nexus-file-lock.php';
require_once __DIR__ . '/includes/class-tfv-nexus-approval.php';
require_once __DIR__ . '/includes/class-tfv-guarded-files.php';

add_action( 'plugins_loaded', array( 'TFV_Guarded_Files', 'boot' ) );
