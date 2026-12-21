<?php
/**
 * The Events Calendar feature tests.
 *
 * @package OptimizationsAceMc
 */

use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Tests for the server-side geocoding key.
 *
 * WordPress applies the "http_request_args" filter to each request, then fires
 * the Requests library's "requests.before_request" hook as the
 * "requests-requests.before_request" action, with the URL by reference. That
 * the change reaches the request WordPress sends is left to the integration
 * suite, which runs against WordPress itself.
 */
final class EventsCalendarOptimizationsTest extends Oam_Test_Case {

	private const HOOK = 'requests-requests.before_request';

	private const ARGS_HOOK = 'http_request_args';

	/**
	 * The arguments of a request that WordPress sends with wp_remote_get().
	 */
	private const TRUSTED = array( 'reject_unsafe_urls' => false );

	/**
	 * The arguments of a request that WordPress sends with wp_safe_remote_get(), as for a pingback.
	 */
	private const UNTRUSTED = array( 'reject_unsafe_urls' => true );

	private const SERVER_KEY = 'AIzaServerSideKey_123-abc';

	private const GEOCODING_URL = 'https://maps.googleapis.com/maps/api/geocode/json?address=1+Main+St&key=AIzaBrowserKey';

	/**
	 * The feature with a key stored, its hooks registered.
	 *
	 * @param string $key Stored key.
	 */
	private function registered_feature( string $key = self::SERVER_KEY ): Optimizations_Ace_Mc_Events_Calendar_Optimizations {
		$feature = new Optimizations_Ace_Mc_Events_Calendar_Optimizations( $this->settings_with( array( 'tec_geocoding_api_key' => $key ) ) );
		$feature->register_hooks();

		return $feature;
	}

	/**
	 * Pass a request to the feature the way WordPress does, its arguments first, and return its URL as the feature left it.
	 *
	 * @param Optimizations_Ace_Mc_Events_Calendar_Optimizations $feature Feature.
	 * @param mixed                                              $url     URL.
	 * @param mixed                                              $args    Request arguments.
	 * @return mixed
	 */
	private static function filtered( Optimizations_Ace_Mc_Events_Calendar_Optimizations $feature, mixed $url, mixed $args = self::TRUSTED ): mixed {
		$feature->note_request_args( $args, $url );

		return self::sent( $feature, $url );
	}

	/**
	 * Pass a URL to the feature's request action alone, as for a redirect, and return it as the feature left it.
	 *
	 * @param Optimizations_Ace_Mc_Events_Calendar_Optimizations $feature Feature.
	 * @param mixed                                              $url     URL.
	 * @return mixed
	 */
	private static function sent( Optimizations_Ace_Mc_Events_Calendar_Optimizations $feature, mixed $url ): mixed {
		$feature->use_server_geocoding_key( $url );

		return $url;
	}

	/**
	 * Without a key, the feature adds no hook.
	 *
	 * @param mixed $stored Stored option value.
	 */
	#[DataProvider( 'provide_settings_without_a_key' )]
	public function test_no_key_adds_no_hook( mixed $stored ): void {
		( new Optimizations_Ace_Mc_Events_Calendar_Optimizations( $this->settings_with( $stored ) ) )->register_hooks();

		$this->assertSame( array(), $this->hooked_names() );
	}

	/**
	 * Stored settings that hold no usable key.
	 *
	 * @return array<string, array{0: mixed}>
	 */
	public static function provide_settings_without_a_key(): array {
		return array(
			'nothing stored'        => array( array() ),
			'empty key'             => array( array( 'tec_geocoding_api_key' => '' ) ),
			'invalid key'           => array( array( 'tec_geocoding_api_key' => 'not a key' ) ),
			'key of the wrong type' => array( array( 'tec_geocoding_api_key' => array( self::SERVER_KEY ) ) ),
			'every checkbox on'     => array( array_fill_keys( array( 'wpsl_show_store_categories', 'wpsl_disable_rest_api', 'admin_user_registration_date_column' ), '1' ) ),
		);
	}

	/**
	 * With a key, the feature listens for every outgoing request, in the admin and on the front end.
	 */
	public function test_key_adds_the_request_hooks_everywhere(): void {
		foreach ( array( true, false ) as $is_admin ) {
			oam_test_reset_state();
			$GLOBALS['oam_test']['is_admin'] = $is_admin;

			$feature = $this->registered_feature();

			$this->assertSame( array( self::ARGS_HOOK, self::HOOK ), $this->hooked_names() );
			$this->assertSame( 10, has_action( self::HOOK, array( $feature, 'use_server_geocoding_key' ) ) );
			$this->assertSame( 1, $GLOBALS['oam_test']['hooks'][ self::HOOK ][10][0]['accepted_args'] );
		}
	}

	/**
	 * The arguments filter runs last, after the filters that could change "reject_unsafe_urls", and reads the URL too.
	 */
	public function test_arguments_filter_runs_last_with_the_url(): void {
		$feature = $this->registered_feature();

		$this->assertSame( PHP_INT_MAX, has_filter( self::ARGS_HOOK, array( $feature, 'note_request_args' ) ) );
		$this->assertSame( 2, $GLOBALS['oam_test']['hooks'][ self::ARGS_HOOK ][ PHP_INT_MAX ][0]['accepted_args'] );
	}

	/**
	 * The arguments filter returns every value it is given unchanged.
	 *
	 * @param mixed $args Request arguments.
	 */
	#[DataProvider( 'provide_request_args' )]
	public function test_arguments_are_returned_unchanged( mixed $args ): void {
		$feature = $this->registered_feature();

		$this->assertSame( $args, $feature->note_request_args( $args, self::GEOCODING_URL ) );
		$this->assertSame( $args, $feature->note_request_args( $args, 'https://example.org/' ) );
	}

	/**
	 * Request arguments, as WordPress or another plugin's filter could leave them.
	 *
	 * @return array<string, array{0: mixed}>
	 */
	public static function provide_request_args(): array {
		return array(
			'trusted'      => array( self::TRUSTED ),
			'untrusted'    => array( self::UNTRUSTED ),
			'more keys'    => array(
				array(
					'reject_unsafe_urls' => false,
					'timeout'            => 5,
					'headers'            => array( 'Accept' => 'application/json' ),
				),
			),
			'empty'        => array( array() ),
			'not an array' => array( 'reject_unsafe_urls=0' ),
			'null'         => array( null ),
		);
	}

	/**
	 * A geocoding request for a URL that its caller does not trust goes out without the key.
	 *
	 * WordPress's pingback handler fetches the source URL that any visitor
	 * names with wp_safe_remote_get(), which sets "reject_unsafe_urls"; a
	 * visitor must not be able to make the site spend the key's quota.
	 *
	 * @param mixed $args Request arguments.
	 */
	#[DataProvider( 'provide_args_that_refuse_the_key' )]
	public function test_untrusted_geocoding_request_gets_no_key( mixed $args ): void {
		$this->assertSame( self::GEOCODING_URL, self::filtered( $this->registered_feature(), self::GEOCODING_URL, $args ) );
	}

	/**
	 * Request arguments that do not show a trusted request; each fails closed.
	 *
	 * @return array<string, array{0: mixed}>
	 */
	public static function provide_args_that_refuse_the_key(): array {
		return array(
			'wp_safe_remote_get()'          => array( self::UNTRUSTED ),
			'truthy value from a filter'    => array( array( 'reject_unsafe_urls' => 1 ) ),
			'falsy value of the wrong type' => array( array( 'reject_unsafe_urls' => 0 ) ),
			'argument removed by a filter'  => array( array( 'timeout' => 5 ) ),
			'arguments not an array'        => array( 'reject_unsafe_urls=0' ),
		);
	}

	/**
	 * A request whose arguments the feature never saw goes out without the key.
	 */
	public function test_request_without_seen_arguments_gets_no_key(): void {
		$this->assertSame( self::GEOCODING_URL, self::sent( $this->registered_feature(), self::GEOCODING_URL ) );
	}

	/**
	 * The key goes into one request only: a redirect that the request follows fires the action again, without the key.
	 */
	public function test_key_goes_into_one_request_only(): void {
		$feature = $this->registered_feature();

		$this->assertSame( 'https://maps.googleapis.com/maps/api/geocode/json?address=1+Main+St&key=' . self::SERVER_KEY, self::filtered( $feature, self::GEOCODING_URL ) );
		$this->assertSame( self::GEOCODING_URL, self::sent( $feature, self::GEOCODING_URL ) );
	}

	/**
	 * A trusted request to another address that redirects to a geocoding URL does not carry the key there.
	 */
	public function test_redirect_to_a_geocoding_url_gets_no_key(): void {
		$feature = $this->registered_feature();

		$this->assertSame( 'https://example.org/', self::filtered( $feature, 'https://example.org/' ) );
		$this->assertSame( self::GEOCODING_URL, self::sent( $feature, self::GEOCODING_URL ) );
	}

	/**
	 * Each request's arguments decide anew: an untrusted request after a trusted one gets no key.
	 */
	public function test_each_request_is_decided_by_its_own_arguments(): void {
		$feature = $this->registered_feature();

		$feature->note_request_args( self::TRUSTED, self::GEOCODING_URL );
		$feature->note_request_args( self::UNTRUSTED, self::GEOCODING_URL );

		$this->assertSame( self::GEOCODING_URL, self::sent( $feature, self::GEOCODING_URL ) );
	}

	/**
	 * The callback takes the URL by reference, so that WordPress hands it the request's own URL.
	 */
	public function test_callback_takes_the_url_by_reference(): void {
		$parameters = ( new ReflectionMethod( Optimizations_Ace_Mc_Events_Calendar_Optimizations::class, 'use_server_geocoding_key' ) )->getParameters();

		$this->assertCount( 1, $parameters );
		$this->assertTrue( $parameters[0]->isPassedByReference() );
	}

	/**
	 * A geocoding request URL gets the server-side key in place of the one it carried; the rest is kept.
	 */
	public function test_geocoding_url_gets_the_server_key(): void {
		$url = self::filtered( $this->registered_feature(), self::GEOCODING_URL );

		$this->assertSame( 'https://maps.googleapis.com/maps/api/geocode/json?address=1+Main+St&key=' . self::SERVER_KEY, $url );
	}

	/**
	 * A geocoding request URL without a key gets one, in every response format.
	 *
	 * @param string $url      Request URL.
	 * @param string $expected URL after the feature.
	 */
	#[DataProvider( 'provide_urls_without_a_key' )]
	public function test_geocoding_url_without_a_key_gets_one( string $url, string $expected ): void {
		$this->assertSame( $expected, self::filtered( $this->registered_feature(), $url ) );
	}

	/**
	 * Geocoding URLs without a key, and each with the key.
	 *
	 * @return array<string, array{0: string, 1: string}>
	 */
	public static function provide_urls_without_a_key(): array {
		return array(
			'JSON'           => array( 'https://maps.googleapis.com/maps/api/geocode/json?address=x', 'https://maps.googleapis.com/maps/api/geocode/json?address=x&key=' . self::SERVER_KEY ),
			'XML, reverse'   => array( 'https://maps.googleapis.com/maps/api/geocode/xml?latlng=1%2C2', 'https://maps.googleapis.com/maps/api/geocode/xml?latlng=1%2C2&key=' . self::SERVER_KEY ),
			'no query'       => array( 'https://maps.googleapis.com/maps/api/geocode/json', 'https://maps.googleapis.com/maps/api/geocode/json?key=' . self::SERVER_KEY ),
			'empty key'      => array( 'https://maps.googleapis.com/maps/api/geocode/json?key=&address=x', 'https://maps.googleapis.com/maps/api/geocode/json?key=' . self::SERVER_KEY . '&address=x' ),
			'with fragment'  => array( 'https://maps.googleapis.com/maps/api/geocode/json?address=x#top', 'https://maps.googleapis.com/maps/api/geocode/json?address=x&key=' . self::SERVER_KEY . '#top' ),
		);
	}

	/**
	 * A URL that carries the server-side key already keeps it once.
	 */
	public function test_url_with_the_server_key_keeps_it_once(): void {
		$url = 'https://maps.googleapis.com/maps/api/geocode/json?address=x&key=' . self::SERVER_KEY;

		$this->assertSame( $url, self::filtered( $this->registered_feature(), $url ) );
	}

	/**
	 * Requests to any other address are left alone.
	 *
	 * @param string $url Request URL.
	 */
	#[DataProvider( 'provide_other_urls' )]
	public function test_other_urls_are_left_alone( string $url ): void {
		$this->assertSame( $url, self::filtered( $this->registered_feature(), $url ) );
	}

	/**
	 * URLs that are not Google Geocoding API requests.
	 *
	 * @return array<string, array{0: string}>
	 */
	public static function provide_other_urls(): array {
		return array(
			'another site'                => array( 'https://example.org/maps/api/geocode/json?key=x' ),
			'another Google Maps API'     => array( 'https://maps.googleapis.com/maps/api/place/textsearch/json?key=x' ),
			'the Maps Embed API'          => array( 'https://www.google.com/maps/embed/v1/place?key=x' ),
			'plain HTTP'                  => array( 'http://maps.googleapis.com/maps/api/geocode/json?key=x' ),
			'a host that only starts so'  => array( 'https://maps.googleapis.com.example.org/maps/api/geocode/json?key=x' ),
			'the geocoding path in query' => array( 'https://example.org/?next=https://maps.googleapis.com/maps/api/geocode/json' ),
		);
	}

	/**
	 * A URL of the wrong type, from another plugin, is left as it is.
	 */
	public function test_url_of_the_wrong_type_is_left_alone(): void {
		$feature = $this->registered_feature();

		foreach ( array( null, false, 7, array( self::GEOCODING_URL ) ) as $foreign ) {
			$this->assertSame( $foreign, self::filtered( $feature, $foreign ) );

			// Approved for a geocoding URL, the request action still refuses a URL of another type.
			$feature->note_request_args( self::TRUSTED, self::GEOCODING_URL );
			$this->assertSame( $foreign, self::sent( $feature, $foreign ) );
		}
	}

	/**
	 * A feature built with no key changes nothing, even when its callback is reached.
	 */
	public function test_callback_without_a_key_changes_nothing(): void {
		$feature = new Optimizations_Ace_Mc_Events_Calendar_Optimizations( new Optimizations_Ace_Mc_Settings() );

		$this->assertSame( self::GEOCODING_URL, self::filtered( $feature, self::GEOCODING_URL ) );
	}
}
