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
 * WordPress fires the Requests library's "requests.before_request" hook as the
 * "requests-requests.before_request" action, with the URL by reference. That
 * the change reaches the request WordPress sends is left to the integration
 * suite, which runs against WordPress itself.
 */
final class EventsCalendarOptimizationsTest extends Oam_Test_Case {

	private const HOOK = 'requests-requests.before_request';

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
	 * Pass a URL to the feature the way WordPress does, and return it as the feature left it.
	 *
	 * @param Optimizations_Ace_Mc_Events_Calendar_Optimizations $feature Feature.
	 * @param mixed                                              $url     URL.
	 * @return mixed
	 */
	private static function filtered( Optimizations_Ace_Mc_Events_Calendar_Optimizations $feature, mixed $url ): mixed {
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
	public function test_key_adds_the_request_action_everywhere(): void {
		foreach ( array( true, false ) as $is_admin ) {
			oam_test_reset_state();
			$GLOBALS['oam_test']['is_admin'] = $is_admin;

			$feature = $this->registered_feature();

			$this->assertSame( array( self::HOOK ), $this->hooked_names() );
			$this->assertSame( 10, has_action( self::HOOK, array( $feature, 'use_server_geocoding_key' ) ) );
			$this->assertSame( 1, $GLOBALS['oam_test']['hooks'][ self::HOOK ][10][0]['accepted_args'] );
		}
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
