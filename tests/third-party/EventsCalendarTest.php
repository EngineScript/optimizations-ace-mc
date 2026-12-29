<?php
/**
 * The Events Calendar tests.
 *
 * @package OptimizationsAceMc
 */

/**
 * The server-side geocoding key against The Events Calendar's own geocoding code.
 *
 * The Events Calendar geocodes addresses on the server through
 * Tribe__Utils__Coordinates_Provider, in its shared Tribe Common library.
 * Events Calendar Pro, which geocodes venues, is not on WordPress.org and is
 * not installed here.
 */
final class EventsCalendarTest extends Optimizations_Ace_Mc_Third_Party_Test_Case {

	private const SERVER_KEY = 'AIzaServerKey_123-abc';

	private const ADDRESS = '1 Main St, Springfield';

	/**
	 * Start each test without resolved addresses, so that the provider sends a request.
	 */
	public function set_up() {
		parent::set_up();
		delete_transient( Tribe__Utils__Coordinates_Provider::$transient_name );
	}

	/**
	 * Geocode the test address with The Events Calendar, and return the URL of the request it sent.
	 */
	private function geocoding_url(): string {
		return $this->url_sent_by(
			static function (): void {
				( new Tribe__Utils__Coordinates_Provider() )->provide_coordinates_for_address( self::ADDRESS );
			}
		);
	}

	/**
	 * The Events Calendar and its geocoding class are loaded.
	 */
	public function test_the_events_calendar_is_loaded() {
		$this->assertTrue( class_exists( 'Tribe__Events__Main' ) );
		$this->assertTrue( class_exists( 'Tribe__Utils__Coordinates_Provider' ) );
	}

	/**
	 * The settings page says that The Events Calendar is not active only when it is not.
	 */
	public function test_settings_page_sees_that_the_plugin_is_active() {
		// The test library removes post types that a plugin registered after each test.
		if ( ! post_type_exists( 'tribe_events' ) ) {
			Tribe__Events__Main::instance()->registerPostType();
		}
		$this->assertSame( '', $this->section_text( 'tec_section' ) );

		unregister_post_type( 'tribe_events' );
		$this->assertStringContainsString( 'The Events Calendar is not active.', $this->section_text( 'tec_section' ) );
	}

	/**
	 * Without the option, The Events Calendar's geocoding request carries no key of its own.
	 */
	public function test_geocoding_request_without_the_option_carries_no_key() {
		$feature = new Optimizations_Ace_Mc_Events_Calendar_Optimizations( $this->settings_with( array() ) );
		$feature->register_hooks();

		$url = $this->geocoding_url();

		$this->assertStringStartsWith( 'https://maps.googleapis.com/maps/api/geocode/json?', $url );
		$this->assertSame( array( 'address' => self::ADDRESS ), self::query_of( $url ) );
	}

	/**
	 * With the option, The Events Calendar's geocoding request goes out with the server-side key.
	 */
	public function test_geocoding_request_goes_out_with_the_server_key() {
		$feature = new Optimizations_Ace_Mc_Events_Calendar_Optimizations( $this->settings_with( array( 'tec_geocoding_api_key' => self::SERVER_KEY ) ) );
		$feature->register_hooks();

		$url = $this->geocoding_url();

		$this->assertStringStartsWith( 'https://maps.googleapis.com/maps/api/geocode/json?', $url );
		$this->assertSame(
			array(
				'address' => self::ADDRESS,
				'key'     => self::SERVER_KEY,
			),
			self::query_of( $url )
		);
	}

	/**
	 * A pingback whose source is a geocoding URL makes WordPress fetch it without the key.
	 *
	 * Any visitor can send a pingback, and WordPress fetches its source URL with
	 * wp_safe_remote_get(). With the key on that request, a visitor could make the
	 * site spend the key's quota.
	 */
	public function test_pingback_source_request_carries_no_key() {
		require_once ABSPATH . WPINC . '/class-IXR.php';
		require_once ABSPATH . WPINC . '/class-wp-xmlrpc-server.php';

		$feature = new Optimizations_Ace_Mc_Events_Calendar_Optimizations( $this->settings_with( array( 'tec_geocoding_api_key' => self::SERVER_KEY ) ) );
		$feature->register_hooks();

		$source  = 'https://maps.googleapis.com/maps/api/geocode/json?address=x';
		$target  = (string) get_permalink( self::factory()->post->create( array( 'ping_status' => 'open' ) ) );
		$address = $_SERVER['REMOTE_ADDR'] ?? null;

		$_SERVER['REMOTE_ADDR'] = '192.0.2.1';

		try {
			$url = $this->url_sent_by(
				static function () use ( $source, $target ): void {
					( new wp_xmlrpc_server() )->pingback_ping( array( $source, $target ) );
				}
			);
		} finally {
			if ( null === $address ) {
				unset( $_SERVER['REMOTE_ADDR'] );
			} else {
				$_SERVER['REMOTE_ADDR'] = $address;
			}
		}

		$this->assertSame( $source, $url );
	}

	/**
	 * The server-side key replaces The Events Calendar's built-in key in a geocoding request that carries it.
	 */
	public function test_server_key_replaces_a_key_in_the_request() {
		$feature = new Optimizations_Ace_Mc_Events_Calendar_Optimizations( $this->settings_with( array( 'tec_geocoding_api_key' => self::SERVER_KEY ) ) );
		$feature->register_hooks();

		$url = $this->url_sent_by(
			static function (): void {
				wp_remote_get( 'https://maps.googleapis.com/maps/api/geocode/json?address=x&key=' . Tribe__Events__Google__Maps_API_Key::$default_api_key );
			}
		);

		$this->assertSame( self::SERVER_KEY, self::query_of( $url )['key'] );
	}
}
