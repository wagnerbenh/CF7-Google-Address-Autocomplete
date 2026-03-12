<?php
/**
 * Enqueues the Google Maps API and the plugin's frontend assets.
 *
 * The plugin no longer registers a custom CF7 form tag. Instead it attaches
 * Google Places Autocomplete to any existing <input> that matches a CSS
 * selector configured on the settings page (default: input.cf7gaa-address).
 *
 * Usage in a CF7 form:
 *   [text* address class:cf7gaa-address placeholder "Start typing..."]
 *
 * That is an ordinary CF7 text field — all CF7/theme styling applies
 * automatically. The plugin's JS hooks into it after the Maps API loads.
 */

defined( 'ABSPATH' ) || exit;

class CF7GAA_Enqueuer {

	public function __construct() {
		add_action( 'wp_enqueue_scripts', [ $this, 'enqueue_assets' ] );

		// Exclude the Maps script from performance-optimiser lazy loaders so
		// the callback fires as early as possible after user interaction.
		add_filter( 'w3tc_minify_js_do_tag_minification', [ $this, 'w3tc_exclude_maps' ], 10, 3 );
		add_filter( 'rocket_delay_js_exclusions',          [ $this, 'exclude_maps' ] );
		add_filter( 'litespeed_optm_js_defer_exc',         [ $this, 'exclude_maps' ] );
		add_filter( 'autoptimize_filter_js_exclude',       [ $this, 'autoptimize_exclude_maps' ] );
	}

	// ──────────────────────────────────────────────────────────────────────────
	// Asset enqueueing
	// ──────────────────────────────────────────────────────────────────────────

	public function enqueue_assets() {
		$api_key = cf7gaa_get_api_key();
		if ( '' === $api_key ) {
			return;
		}

		// Maps API — callback=initCF7GAA means Maps calls our global bootstrap
		// function when it is fully loaded. This works in both load orders:
		//   A) our script runs first → defines initCF7GAA → Maps calls it later
		//   B) Maps runs first → calls initCF7GAA (silent skip if undefined) →
		//      our script detects google.maps.places and calls init() directly.
		$maps_url = add_query_arg(
			[
				'key'       => $api_key,
				'libraries' => 'places',
				'loading'   => 'async',
				'callback'  => 'initCF7GAA',
			],
			'https://maps.googleapis.com/maps/api/js'
		);

		wp_register_script( 'google-maps-places', $maps_url, [], null, true );
		wp_script_add_data( 'google-maps-places', 'strategy', 'async' );

		wp_register_script(
			'cf7gaa-frontend',
			CF7GAA_URL . 'assets/js/cf7-address-autocomplete.js',
			[ 'google-maps-places' ],
			CF7GAA_VERSION,
			true
		);

		// Build the component-fields map, omitting any that are left blank.
		$components = array_filter( [
			'street'  => sanitize_key( (string) get_option( 'cf7gaa_component_street',  '' ) ),
			'city'    => sanitize_key( (string) get_option( 'cf7gaa_component_city',    '' ) ),
			'state'   => sanitize_key( (string) get_option( 'cf7gaa_component_state',   '' ) ),
			'zip'     => sanitize_key( (string) get_option( 'cf7gaa_component_zip',     '' ) ),
			'country' => sanitize_key( (string) get_option( 'cf7gaa_component_country', '' ) ),
		] );

		$country_raw = (string) get_option( 'cf7gaa_country_restriction', '' );
		$countries   = array_values( array_filter(
			array_map( 'trim', explode( ',', $country_raw ) )
		) );

		wp_localize_script(
			'cf7gaa-frontend',
			'CF7GAA',
			[
				'countries'    => $countries,
				'addressTypes' => sanitize_text_field( (string) get_option( 'cf7gaa_address_types', 'address' ) ),
				'selector'     => (string) get_option( 'cf7gaa_target_selector', 'input.cf7gaa-address' ),
				'components'   => $components,
			]
		);

		wp_enqueue_script( 'google-maps-places' );
		wp_enqueue_script( 'cf7gaa-frontend' );

		wp_enqueue_style(
			'cf7gaa-frontend',
			CF7GAA_URL . 'assets/css/cf7-address-autocomplete.css',
			[],
			CF7GAA_VERSION
		);
	}

	// ──────────────────────────────────────────────────────────────────────────
	// Performance-optimiser exclusion callbacks
	// ──────────────────────────────────────────────────────────────────────────

	/** W3 Total Cache: prevent minification of the Maps script tag. */
	public function w3tc_exclude_maps( $do_minify, $script_tag, $src ) {
		if ( false !== strpos( (string) $src, 'maps.googleapis.com' ) ) {
			return false;
		}
		return $do_minify;
	}

	/** WP Rocket / LiteSpeed: add Maps URL to JS-exclusion list. */
	public function exclude_maps( $exclusions ) {
		$pattern = 'maps.googleapis.com';
		if ( is_array( $exclusions ) ) {
			if ( ! in_array( $pattern, $exclusions, true ) ) {
				$exclusions[] = $pattern;
			}
		} else {
			$parts = array_map( 'trim', explode( ',', (string) $exclusions ) );
			if ( ! in_array( $pattern, $parts, true ) ) {
				$parts[] = $pattern;
			}
			$exclusions = implode( ',', $parts );
		}
		return $exclusions;
	}

	/** Autoptimize: exclude Maps from JS optimisation. */
	public function autoptimize_exclude_maps( $exclusions ) {
		$pattern = 'maps.googleapis.com';
		$parts   = array_map( 'trim', explode( ',', (string) $exclusions ) );
		if ( ! in_array( $pattern, $parts, true ) ) {
			$parts[] = $pattern;
		}
		return implode( ', ', array_filter( $parts ) );
	}
}
