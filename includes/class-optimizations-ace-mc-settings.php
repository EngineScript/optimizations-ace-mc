<?php
/**
 * Settings storage and sanitization.
 *
 * @package OptimizationsAceMc
 * @since   1.0.9
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Settings storage and sanitization.
 *
 * @since 1.0.9
 */
final class Optimizations_Ace_Mc_Settings {

	public const string OPTION_GROUP = 'optimizations_ace_mc_group';
	public const string OPTION_NAME  = 'optimizations_ace_mc_settings';
	public const string PAGE_SLUG    = 'optimizations-ace-mc';

	/**
	 * Default settings, in the order of the settings page. A boolean default
	 * marks a checkbox, a string default a text field.
	 *
	 * @since 1.0.9
	 * @var array<string, bool|string>
	 */
	private const array DEFAULT_SETTINGS = [
		'woocommerce_show_empty_categories'   => false,
		'woocommerce_hide_category_count'     => false,
		'woocommerce_user_order_count_column' => false,
		'wpsl_show_store_categories'          => false,
		'wpsl_disable_rest_api'               => false,
		'tec_geocoding_api_key'               => '',
		'admin_user_registration_date_column' => false,
	];

	/**
	 * A Google API key: letters, digits, hyphens, and underscores.
	 *
	 * @since 1.8.0
	 */
	private const string API_KEY_PATTERN = '/\A[A-Za-z0-9_-]{1,100}\z/';

	/**
	 * Plugin settings.
	 *
	 * @since 1.0.9
	 * @var array<string, bool|string>
	 */
	private array $settings;

	/**
	 * Constructor.
	 *
	 * @since 1.0.9
	 */
	public function __construct() {
		$this->refresh();
	}

	/**
	 * Delete the stored settings when the plugin is deleted.
	 *
	 * Registered with register_uninstall_hook(), which only accepts static callbacks.
	 *
	 * @since 1.6.0
	 */
	public static function uninstall(): void {
		delete_option( self::OPTION_NAME );
	}

	/**
	 * Reload settings from the database.
	 *
	 * @since 1.0.9
	 */
	public function refresh(): void {
		// A stored value that is not an array is treated as nothing stored.
		$this->settings = $this->normalize( get_option( self::OPTION_NAME, [] ) );
	}

	/**
	 * Get all default settings.
	 *
	 * @since 1.0.9
	 * @return array<string, bool|string>
	 */
	public function defaults(): array {
		return self::DEFAULT_SETTINGS;
	}

	/**
	 * Check whether a checkbox setting is enabled.
	 *
	 * @since 1.0.9
	 * @param string $key Setting key.
	 * @return bool Setting value.
	 */
	public function is_enabled( string $key ): bool {
		return true === ( $this->settings[ $key ] ?? false );
	}

	/**
	 * Get the value of a text setting.
	 *
	 * @since 1.8.0
	 * @param string $key Setting key.
	 * @return string Setting value, or an empty string for a setting that is not text.
	 */
	public function text( string $key ): string {
		$value = $this->settings[ $key ] ?? '';

		return is_string( $value ) ? $value : '';
	}

	/**
	 * Check whether a setting is a checkbox.
	 *
	 * @since 1.8.0
	 * @param string $key Setting key.
	 */
	public function is_checkbox( string $key ): bool {
		return is_bool( self::DEFAULT_SETTINGS[ $key ] ?? null );
	}

	/**
	 * Check whether a setting is a text field.
	 *
	 * @since 1.8.0
	 * @param string $key Setting key.
	 */
	public function is_text( string $key ): bool {
		return is_string( self::DEFAULT_SETTINGS[ $key ] ?? null );
	}

	/**
	 * Sanitize submitted settings.
	 *
	 * Core passes null when every checkbox is cleared, so any non-array input
	 * is treated as an empty submission. A submitted API key that is not valid
	 * is reported on the settings page, and the stored key stays.
	 *
	 * @since 1.0.9
	 * @param mixed $input Raw input data.
	 * @return array<string, bool|string> Sanitized settings.
	 * @psalm-api
	 */
	public function sanitize_settings( mixed $input ): array {
		$sanitized = $this->normalize( $input );

		if ( ! is_array( $input ) ) {
			return $sanitized;
		}

		$rejected = $this->rejected_api_keys( $input, $sanitized );
		$this->report_rejected_api_keys( $rejected );

		// A mistyped key must not erase the one in use; only an empty field does.
		$stored = $this->normalize( get_option( self::OPTION_NAME, [] ) );

		return array_merge( $sanitized, array_intersect_key( $stored, array_flip( $rejected ) ) );
	}

	/**
	 * Read submitted or stored settings: every setting, each of its own type.
	 *
	 * @since 1.8.0
	 * @param mixed $input Raw input data.
	 * @return array<string, bool|string> Settings.
	 */
	private function normalize( mixed $input ): array {
		if ( ! is_array( $input ) ) {
			$input = [];
		}

		$sanitized = [];

		foreach ( self::DEFAULT_SETTINGS as $key => $default ) {
			$sanitized[ $key ] = is_bool( $default ) ? $this->is_checked( $input[ $key ] ?? $default ) : $this->api_key( $input[ $key ] ?? $default );
		}

		return $sanitized;
	}

	/**
	 * Read a submitted or stored value as an API key.
	 *
	 * @since 1.8.0
	 * @param mixed $value Raw value.
	 * @return string The key without surrounding white space, or an empty string when it is not a valid key.
	 */
	private function api_key( mixed $value ): string {
		if ( ! is_string( $value ) ) {
			return '';
		}

		$value = trim( $value );

		return 1 === preg_match( self::API_KEY_PATTERN, $value ) ? $value : '';
	}

	/**
	 * Get the settings whose submitted API key is not valid. An empty field is not among them.
	 *
	 * @since 1.8.1
	 * @param array<array-key, mixed>    $input     Submitted settings.
	 * @param array<string, bool|string> $sanitized Sanitized settings.
	 * @return array<int, string> Setting keys.
	 */
	private function rejected_api_keys( array $input, array $sanitized ): array {
		return array_keys(
			array_filter(
				$sanitized,
				fn ( bool|string $value, string $key ): bool => '' === $value && $this->is_filled( $input[ $key ] ?? '' ),
				ARRAY_FILTER_USE_BOTH
			)
		);
	}

	/**
	 * Tell the user when a submitted API key was not saved.
	 *
	 * The Settings API function is only loaded in the admin; outside it, such
	 * as when the option is updated from WP-CLI, the key is refused silently.
	 *
	 * @since 1.8.0
	 * @param array<int, string> $rejected Settings whose submitted API key is not valid.
	 */
	private function report_rejected_api_keys( array $rejected ): void {
		if ( ! function_exists( 'add_settings_error' ) ) {
			return;
		}

		foreach ( $rejected as $key ) {
			add_settings_error(
				self::OPTION_NAME,
				$key . '_rejected',
				__( 'The Google Maps API key was not saved, and the earlier setting was kept. A key holds only letters, digits, hyphens, and underscores. To remove the key, empty the field.', 'optimizations-ace-mc' )
			);
		}
	}

	/**
	 * Check whether a submitted value is text with more than white space in it.
	 *
	 * @since 1.8.0
	 * @param mixed $value Raw value.
	 */
	private function is_filled( mixed $value ): bool {
		return is_string( $value ) && '' !== trim( $value );
	}

	/**
	 * Read a submitted or stored value as a checkbox state.
	 *
	 * @since 1.6.1
	 * @param mixed $value Raw value.
	 * @return bool Whether the value means "on".
	 */
	private function is_checked( mixed $value ): bool {
		return is_scalar( $value ) && filter_var( $value, FILTER_VALIDATE_BOOLEAN );
	}

	/**
	 * Get the description for a settings field.
	 *
	 * @since 1.0.9
	 * @param string $name Field name.
	 * @return string Field description.
	 */
	public function get_field_description( string $name ): string {
		return match ( $name ) {
			'woocommerce_show_empty_categories' => __( 'Show empty product categories when WooCommerce lists subcategories on classic shop and category pages.', 'optimizations-ace-mc' ),
			'woocommerce_hide_category_count' => __( 'Hide the product count next to category names when WooCommerce lists subcategories on classic shop and category pages.', 'optimizations-ace-mc' ),
			'woocommerce_user_order_count_column' => __( 'Add a column to the WordPress users admin table showing the total number of WooCommerce orders for each user, across all order statuses.', 'optimizations-ace-mc' ),
			'wpsl_show_store_categories' => __( 'Display store categories in the store locator info windows.', 'optimizations-ace-mc' ),
			'wpsl_disable_rest_api' => __( 'Disable the REST API endpoint for the WP Store Locator post type for security. The endpoint for the store categories stays on, because WP Store Locator\'s blocks need it in the editor.', 'optimizations-ace-mc' ),
			'tec_geocoding_api_key' => __( 'A second Google Maps API key, used only for the geocoding requests that the server sends, such as when The Events Calendar looks up a venue address. Restrict it to this server\'s IP address and to the Geocoding API. The key under Events > Settings > Integrations stays in use for the maps in the browser. Leave empty to turn this off.', 'optimizations-ace-mc' ),
			'admin_user_registration_date_column' => __( 'Add a registration date column to the WordPress users admin table.', 'optimizations-ace-mc' ),
			default => '',
		};
	}
}
