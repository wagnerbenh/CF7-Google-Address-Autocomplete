<?php
/**
 * Shared helper functions for CF7 Google Address Autocomplete.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Return the Google Maps API key.
 *
 * Checks for the CF7GAA_GOOGLE_MAPS_API_KEY PHP constant first (defined in
 * wp-config.php — never stored in the DB or source-controlled). Falls back
 * to the database option set on the settings page.
 *
 * @return string  API key, or empty string if not configured.
 */
function cf7gaa_get_api_key() {
	if ( defined( 'CF7GAA_GOOGLE_MAPS_API_KEY' ) && '' !== CF7GAA_GOOGLE_MAPS_API_KEY ) {
		return CF7GAA_GOOGLE_MAPS_API_KEY;
	}
	return (string) get_option( 'cf7gaa_google_maps_api_key', '' );
}

/**
 * Return true if the API key is currently provided via a PHP constant.
 * Used by the settings page to display the appropriate notice.
 *
 * @return bool
 */
function cf7gaa_api_key_is_constant() {
	return defined( 'CF7GAA_GOOGLE_MAPS_API_KEY' ) && '' !== CF7GAA_GOOGLE_MAPS_API_KEY;
}
