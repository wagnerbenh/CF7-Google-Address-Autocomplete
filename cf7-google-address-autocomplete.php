<?php
/**
 * Plugin Name:  CF7 Google Address Autocomplete
 * Plugin URI:   https://github.com/
 * Description:  Integrates Google Address Autocomplete with Contact Form 7. It can be attached to any standard text field and can populate other fields with the address components (street, city, state, zip, country).
 * Version:      1.0.6
 * Author:       Ben Wagner
 * License:      GPL-2.0-or-later
 * License URI:  https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:  cf7gaa
 * Requires PHP: 7.4
 * Requires Plugins: contact-form-7
 */

defined( 'ABSPATH' ) || exit;

// ──────────────────────────────────────────────────────────────────────────────
// Constants
// ──────────────────────────────────────────────────────────────────────────────

define( 'CF7GAA_VERSION', '1.0.5' );
define( 'CF7GAA_PATH',    plugin_dir_path( __FILE__ ) );
define( 'CF7GAA_URL',     plugin_dir_url( __FILE__ ) );

// ──────────────────────────────────────────────────────────────────────────────
// Boot
// ──────────────────────────────────────────────────────────────────────────────

/**
 * Priority 20 ensures CF7 (which hooks at priority 10) has already loaded
 * and registered its own hooks before we attach ours.
 */
add_action( 'plugins_loaded', 'cf7gaa_boot', 20 );

function cf7gaa_boot() {
	if ( ! defined( 'WPCF7_VERSION' ) ) {
		add_action( 'admin_notices', 'cf7gaa_notice_missing_cf7' );
		return;
	}

	require_once CF7GAA_PATH . 'includes/functions.php';
	require_once CF7GAA_PATH . 'includes/class-cf7-enqueuer.php';
	require_once CF7GAA_PATH . 'admin/class-settings.php';

	new CF7GAA_Enqueuer();

	if ( is_admin() ) {
		new CF7GAA_Settings();
	}
}

/**
 * Admin notice shown when Contact Form 7 is not active.
 */
function cf7gaa_notice_missing_cf7() {
	echo '<div class="notice notice-error"><p>'
		. esc_html__(
			'CF7 Google Address Autocomplete requires Contact Form 7 to be installed and active.',
			'cf7gaa'
		)
		. '</p></div>';
}
