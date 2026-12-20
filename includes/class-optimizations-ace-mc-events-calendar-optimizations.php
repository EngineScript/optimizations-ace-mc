<?php
/**
 * The Events Calendar optimizations.
 *
 * @package OptimizationsAceMc
 * @since   1.8.0
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * The Events Calendar optimizations.
 *
 * The Events Calendar sends one Google Maps API key both to the browser, for
 * its maps, and from the server, to geocode venue addresses. A key restricted
 * to the site's domain works in the browser but fails on the server, and a key
 * restricted to the server's IP address fails in the browser. The server-side
 * geocoding key option puts a second, IP-restricted key into the server's
 * geocoding requests, so that each key can carry the restriction it needs.
 *
 * @since 1.8.0
 */
final readonly class Optimizations_Ace_Mc_Events_Calendar_Optimizations {

	/**
	 * The start of every Google Geocoding API request URL.
	 *
	 * @since 1.8.0
	 */
	private const string GEOCODING_URL = 'https://maps.googleapis.com/maps/api/geocode/';

	/**
	 * Constructor.
	 *
	 * @since 1.8.0
	 * @param Optimizations_Ace_Mc_Settings $settings Settings repository.
	 */
	public function __construct( private Optimizations_Ace_Mc_Settings $settings ) {
	}

	/**
	 * Register The Events Calendar hooks.
	 *
	 * WordPress sends every HTTP request through the Requests library, and fires
	 * that library's "requests.before_request" hook as this action, with the URL
	 * passed by reference, just before the request goes out. Changing the URL
	 * there changes the request itself: nothing is sent twice.
	 *
	 * Geocoding runs when a venue is saved in the admin and, with Events
	 * Calendar Pro, for a location search on the front end, so the action is
	 * added on every request.
	 *
	 * @since 1.8.0
	 */
	public function register_hooks(): void {
		if ( '' !== $this->settings->text( 'tec_geocoding_api_key' ) ) {
			add_action( 'requests-requests.before_request', [ $this, 'use_server_geocoding_key' ] );
		}
	}

	/**
	 * Put the server-side key into a Google Geocoding API request URL, in place of any key it carries.
	 *
	 * @since 1.8.0
	 * @param mixed $url Request URL, changed in place.
	 * @psalm-api
	 */
	public function use_server_geocoding_key( mixed &$url ): void {
		if ( ! is_string( $url ) || ! str_starts_with( $url, self::GEOCODING_URL ) ) {
			return;
		}

		$key = $this->settings->text( 'tec_geocoding_api_key' );

		// The key holds only URL-safe characters, so it needs no encoding.
		if ( '' !== $key ) {
			$url = add_query_arg( 'key', $key, $url );
		}
	}
}
