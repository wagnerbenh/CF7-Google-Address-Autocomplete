<?php
/**
 * Admin settings page for CF7 Google Address Autocomplete.
 *
 * Settings → CF7 Address Autocomplete
 */

defined( 'ABSPATH' ) || exit;

class CF7GAA_Settings {

	const PAGE_SLUG    = 'cf7gaa-settings';
	const OPTION_GROUP = 'cf7gaa_options';

	public function __construct() {
		add_action( 'admin_menu', [ $this, 'add_menu_page' ] );
		add_action( 'admin_init', [ $this, 'register_settings' ] );
	}

	// ──────────────────────────────────────────────────────────────────────────
	// Menu page
	// ──────────────────────────────────────────────────────────────────────────

	public function add_menu_page() {
		add_options_page(
			__( 'CF7 Address Autocomplete', 'cf7gaa' ),
			__( 'CF7 Address Autocomplete', 'cf7gaa' ),
			'manage_options',
			self::PAGE_SLUG,
			[ $this, 'render_settings_page' ]
		);
	}

	// ──────────────────────────────────────────────────────────────────────────
	// Settings registration
	// ──────────────────────────────────────────────────────────────────────────

	public function register_settings() {

		// ── Google Maps API key ───────────────────────────────────────────────
		register_setting( self::OPTION_GROUP, 'cf7gaa_google_maps_api_key', [
			'type'              => 'string',
			'sanitize_callback' => 'sanitize_text_field',
			'default'           => '',
		] );

		// ── Autocomplete behaviour ────────────────────────────────────────────
		register_setting( self::OPTION_GROUP, 'cf7gaa_country_restriction', [
			'type'              => 'string',
			'sanitize_callback' => [ $this, 'sanitize_country_restriction' ],
			'default'           => '',
		] );

		register_setting( self::OPTION_GROUP, 'cf7gaa_address_types', [
			'type'              => 'string',
			'sanitize_callback' => [ $this, 'sanitize_address_types' ],
			'default'           => 'address',
		] );

		// ── Target field ─────────────────────────────────────────────────────
		register_setting( self::OPTION_GROUP, 'cf7gaa_target_selector', [
			'type'              => 'string',
			'sanitize_callback' => 'sanitize_text_field',
			'default'           => 'input.cf7gaa-address',
		] );

		// ── Component field names ─────────────────────────────────────────────
		foreach ( [ 'street', 'city', 'state', 'zip', 'country' ] as $component ) {
			register_setting( self::OPTION_GROUP, 'cf7gaa_component_' . $component, [
				'type'              => 'string',
				'sanitize_callback' => 'sanitize_key',
				'default'           => '',
			] );
		}

		// ── Section: API ──────────────────────────────────────────────────────
		add_settings_section(
			'cf7gaa_section_api',
			__( 'Google Maps Configuration', 'cf7gaa' ),
			[ $this, 'render_section_api' ],
			self::PAGE_SLUG
		);
		add_settings_field( 'cf7gaa_google_maps_api_key',
			__( 'Google Maps API Key', 'cf7gaa' ),
			[ $this, 'render_field_api_key' ],
			self::PAGE_SLUG, 'cf7gaa_section_api'
		);

		// ── Section: Autocomplete behaviour ───────────────────────────────────
		add_settings_section(
			'cf7gaa_section_autocomplete',
			__( 'Autocomplete Behaviour', 'cf7gaa' ),
			'__return_null',
			self::PAGE_SLUG
		);
		add_settings_field( 'cf7gaa_country_restriction',
			__( 'Country Restriction', 'cf7gaa' ),
			[ $this, 'render_field_country' ],
			self::PAGE_SLUG, 'cf7gaa_section_autocomplete'
		);
		add_settings_field( 'cf7gaa_address_types',
			__( 'Address Type Filter', 'cf7gaa' ),
			[ $this, 'render_field_address_types' ],
			self::PAGE_SLUG, 'cf7gaa_section_autocomplete'
		);

		// ── Section: Target field ─────────────────────────────────────────────
		add_settings_section(
			'cf7gaa_section_target',
			__( 'Target Field', 'cf7gaa' ),
			[ $this, 'render_section_target' ],
			self::PAGE_SLUG
		);
		add_settings_field( 'cf7gaa_target_selector',
			__( 'CSS Selector', 'cf7gaa' ),
			[ $this, 'render_field_selector' ],
			self::PAGE_SLUG, 'cf7gaa_section_target'
		);

		// ── Section: Component fields ─────────────────────────────────────────
		add_settings_section(
			'cf7gaa_section_components',
			__( 'Auto-fill Component Fields (Optional)', 'cf7gaa' ),
			[ $this, 'render_section_components' ],
			self::PAGE_SLUG
		);
		$component_labels = [
			'street'  => __( 'Street (number + name)', 'cf7gaa' ),
			'city'    => __( 'City', 'cf7gaa' ),
			'state'   => __( 'State / Province', 'cf7gaa' ),
			'zip'     => __( 'ZIP / Postal Code', 'cf7gaa' ),
			'country' => __( 'Country', 'cf7gaa' ),
		];
		foreach ( $component_labels as $key => $label ) {
			add_settings_field(
				'cf7gaa_component_' . $key,
				$label,
				[ $this, 'render_field_component' ],
				self::PAGE_SLUG,
				'cf7gaa_section_components',
				[ 'component' => $key ]
			);
		}
	}

	// ──────────────────────────────────────────────────────────────────────────
	// Sanitization callbacks
	// ──────────────────────────────────────────────────────────────────────────

	public function sanitize_country_restriction( $value ) {
		$value   = sanitize_text_field( $value );
		$parts   = explode( ',', $value );
		$cleaned = [];
		foreach ( $parts as $code ) {
			$code = trim( preg_replace( '/[^a-zA-Z]/', '', $code ) );
			if ( '' !== $code ) {
				$cleaned[] = strtolower( $code );
			}
		}
		return implode( ',', $cleaned );
	}

	public function sanitize_address_types( $value ) {
		$allowed = [ 'address', 'geocode', '(cities)', '(regions)', '' ];
		return in_array( $value, $allowed, true ) ? $value : 'address';
	}

	// ──────────────────────────────────────────────────────────────────────────
	// Section renderers
	// ──────────────────────────────────────────────────────────────────────────

	public function render_section_api() {
		echo '<p>' . esc_html__(
			'Enter your Google Maps API key, or define it as a PHP constant in wp-config.php for better security.',
			'cf7gaa'
		) . '</p>';
		echo '<div class="notice notice-info inline" style="margin:0 0 10px;">'
			. '<p><strong>' . esc_html__( 'Recommended:', 'cf7gaa' ) . '</strong> '
			. esc_html__( 'Add this line to wp-config.php to keep the key out of the database:', 'cf7gaa' )
			. '</p><code>define( \'CF7GAA_GOOGLE_MAPS_API_KEY\', \'AIza...\' );</code></div>';
	}

	public function render_section_target() {
		echo '<p>' . esc_html__(
			'The plugin attaches Google Places Autocomplete to any existing form field that matches this CSS selector. '
			. 'Add the matching class to a standard CF7 text field — no custom tag needed.',
			'cf7gaa'
		) . '</p>';
		echo '<p>' . esc_html__( 'Example CF7 tag:', 'cf7gaa' ) . '</p>';
		echo '<code>[text* address class:cf7gaa-address placeholder "Start typing your address..."]</code>';
	}

	public function render_section_components() {
		echo '<p>' . esc_html__(
			'When a suggestion is selected, the plugin can automatically populate other fields in the same form '
			. 'with individual address parts. Enter the CF7 field name (the "name" attribute value) for each component you want filled. '
			. 'Leave blank to skip that component.',
			'cf7gaa'
		) . '</p>';
	}

	// ──────────────────────────────────────────────────────────────────────────
	// Field renderers
	// ──────────────────────────────────────────────────────────────────────────

	public function render_field_api_key() {
		if ( cf7gaa_api_key_is_constant() ) {
			echo '<p class="description">'
				. '<span class="dashicons dashicons-yes-alt" style="color:#46b450;vertical-align:middle;margin-right:4px;"></span>'
				. esc_html__( 'API key is set via the CF7GAA_GOOGLE_MAPS_API_KEY constant and takes precedence over this field.', 'cf7gaa' )
				. '</p>';
			return;
		}
		$value = get_option( 'cf7gaa_google_maps_api_key', '' );
		printf(
			'<input type="password" id="cf7gaa_api_key" name="cf7gaa_google_maps_api_key"
				value="%s" class="regular-text" autocomplete="off" />
			<p class="description">%s</p>',
			esc_attr( $value ),
			esc_html__( 'Your Google Maps API key with the Places API enabled. Restrict it to your domain in Google Cloud Console.', 'cf7gaa' )
		);
	}

	public function render_field_country() {
		$value = get_option( 'cf7gaa_country_restriction', '' );
		printf(
			'<input type="text" id="cf7gaa_country" name="cf7gaa_country_restriction"
				value="%s" class="regular-text" placeholder="us,ca,gb" />
			<p class="description">%s</p>',
			esc_attr( $value ),
			esc_html__( 'Comma-separated ISO 3166-1 alpha-2 country codes (e.g. us,ca,gb). Leave blank for worldwide. Supports up to 5 countries.', 'cf7gaa' )
		);
	}

	public function render_field_address_types() {
		$value   = get_option( 'cf7gaa_address_types', 'address' );
		$options = [
			'address'   => __( 'Street addresses only (recommended)', 'cf7gaa' ),
			'geocode'   => __( 'Any geocodeable location', 'cf7gaa' ),
			'(cities)'  => __( 'Cities / localities only', 'cf7gaa' ),
			'(regions)' => __( 'Regions / administrative areas', 'cf7gaa' ),
			''          => __( 'No restriction (all place types)', 'cf7gaa' ),
		];
		echo '<select id="cf7gaa_address_types" name="cf7gaa_address_types">';
		foreach ( $options as $key => $label ) {
			printf(
				'<option value="%s"%s>%s</option>',
				esc_attr( $key ),
				selected( $value, $key, false ),
				esc_html( $label )
			);
		}
		echo '</select>';
	}

	public function render_field_selector() {
		$value = get_option( 'cf7gaa_target_selector', 'input.cf7gaa-address' );
		printf(
			'<input type="text" id="cf7gaa_target_selector" name="cf7gaa_target_selector"
				value="%s" class="regular-text" placeholder="input.cf7gaa-address" />
			<p class="description">%s</p>',
			esc_attr( $value ),
			esc_html__(
				'Any valid CSS selector. The default targets inputs with the class "cf7gaa-address". '
				. 'You can also use an ID, e.g. #input-your-address, to target a single specific field.',
				'cf7gaa'
			)
		);
	}

	public function render_field_component( $args ) {
		$component = $args['component'];
		$option    = 'cf7gaa_component_' . $component;
		$value     = get_option( $option, '' );
		$examples  = [
			'street'  => 'your-street',
			'city'    => 'your-city',
			'state'   => 'your-state',
			'zip'     => 'your-zip',
			'country' => 'your-country',
		];
		printf(
			'<input type="text" id="%1$s" name="%1$s" value="%2$s"
				class="regular-text" placeholder="%3$s" />
			<p class="description">%4$s</p>',
			esc_attr( $option ),
			esc_attr( $value ),
			esc_attr( $examples[ $component ] ?? '' ),
			esc_html__(
				'CF7 field name (the text inside the square brackets, e.g. "your-city"). Leave blank to skip.',
				'cf7gaa'
			)
		);
	}

	// ──────────────────────────────────────────────────────────────────────────
	// Page render
	// ──────────────────────────────────────────────────────────────────────────

	public function render_settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'CF7 Address Autocomplete Settings', 'cf7gaa' ); ?></h1>
			<form method="post" action="options.php">
				<?php
				settings_fields( self::OPTION_GROUP );
				do_settings_sections( self::PAGE_SLUG );
				submit_button();
				?>
			</form>
		</div>
		<?php
	}
}
