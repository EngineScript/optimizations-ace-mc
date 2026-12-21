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
final class Optimizations_Ace_Mc_Events_Calendar_Optimizations {

	/**
	 * The start of every Google Geocoding API request URL.
	 *
	 * @since 1.8.0
	 */
	private const string GEOCODING_URL = 'https://maps.googleapis.com/maps/api/geocode/';

	/**
	 * Whether the request that WordPress is about to send may carry the key.
	 *
	 * @since 1.8.0
	 * @var bool
	 */
	private bool $key_allowed = false;

	/**
	 * Constructor.
	 *
	 * @since 1.8.0
	 * @param Optimizations_Ace_Mc_Settings $settings Settings repository.
	 */
	public function __construct( private readonly Optimizations_Ace_Mc_Settings $settings ) {
	}

	/**
	 * Register The Events Calendar hooks.
	 *
	 * WordPress sends every HTTP request through the Requests library, and fires
	 * that library's "requests.before_request" hook as this action, with the URL
	 * passed by reference, just before the request goes out. Changing the URL
	 * there changes the request itself: nothing is sent twice.
	 *
	 * That action does not show the request's WordPress arguments, so the
	 * "http_request_args" filter, which WordPress applies to each request first,
	 * decides whether the request may carry the key. It runs last, so that it
	 * reads the arguments that the other filters leave.
	 *
	 * Geocoding runs when a venue is saved in the admin and, with Events
	 * Calendar Pro, for a location search on the front end, so the hooks are
	 * added on every request.
	 *
	 * @since 1.8.0
	 */
	public function register_hooks(): void {
		if ( '' !== $this->settings->text( 'tec_geocoding_api_key' ) ) {
			// phpcs:ignore WordPressVIPMinimum.Hooks.RestrictedHooks.http_request_args -- Reads "reject_unsafe_urls" and returns the arguments unchanged; the timeout is not touched.
			add_filter( 'http_request_args', [ $this, 'note_request_args' ], PHP_INT_MAX, 2 );
			add_action( 'requests-requests.before_request', [ $this, 'use_server_geocoding_key' ] );
		}
	}

	/**
	 * Decide whether the request that WordPress is about to send may carry the key.
	 *
	 * Only a geocoding request that WordPress sends without "reject_unsafe_urls"
	 * may carry it. WordPress sets that argument for a URL that the request's
	 * caller does not trust, as wp_safe_remote_get() does for the source URL of a
	 * pingback, which any visitor can choose. Such a request goes out without the
	 * key, so that a visitor cannot spend the key's quota. A site that turns
	 * "reject_unsafe_urls" on for every request, through the
	 * "http_request_reject_unsafe_urls" filter, sends no request with the key.
	 *
	 * @since 1.8.0
	 * @param mixed $args Request arguments, returned unchanged.
	 * @param mixed $url  Request URL.
	 * @psalm-api
	 */
	public function note_request_args( mixed $args, mixed $url ): mixed {
		$this->key_allowed = is_array( $args )
			&& false === ( $args['reject_unsafe_urls'] ?? true )
			&& $this->is_geocoding_url( $url );

		return $args;
	}

	/**
	 * Put the server-side key into a Google Geocoding API request URL, in place of any key it carries.
	 *
	 * The key goes only into the request that note_request_args() allowed, once:
	 * a redirect that the request follows fires this action again, and goes out
	 * without the key.
	 *
	 * @since 1.8.0
	 * @param mixed $url Request URL, changed in place.
	 * @psalm-api
	 */
	public function use_server_geocoding_key( mixed &$url ): void {
		$allowed           = $this->key_allowed;
		$this->key_allowed = false;

		if ( ! $allowed || ! $this->is_geocoding_url( $url ) ) {
			return;
		}

		$key = $this->settings->text( 'tec_geocoding_api_key' );

		// The key holds only URL-safe characters, so it needs no encoding.
		if ( '' !== $key ) {
			$url = add_query_arg( 'key', $key, $url );
		}
	}

	/**
	 * Whether a URL is a Google Geocoding API request URL.
	 *
	 * @since 1.8.0
	 * @param mixed $url URL.
	 * @phpstan-assert-if-true string $url
	 * @psalm-assert-if-true string $url
	 */
	private function is_geocoding_url( mixed $url ): bool {
		return is_string( $url ) && str_starts_with( $url, self::GEOCODING_URL );
	}
}
