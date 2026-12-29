<?php
/**
 * Base test case for the third-party plugin suite.
 *
 * @package OptimizationsAceMc
 */

/**
 * Stores this plugin's settings and builds its features against the loaded
 * third-party plugins.
 */
abstract class Optimizations_Ace_Mc_Third_Party_Test_Case extends WP_UnitTestCase {

	protected const OPTION = 'optimizations_ace_mc_settings';

	/**
	 * Remove the settings, and any admin screen a test set.
	 */
	public function tear_down() {
		delete_option( self::OPTION );
		unset( $GLOBALS['current_screen'] );
		parent::tear_down();
	}

	/**
	 * Store settings and return a repository that has read them.
	 *
	 * @param array<string, mixed> $stored Stored settings.
	 */
	protected function settings_with( array $stored ): Optimizations_Ace_Mc_Settings {
		update_option( self::OPTION, $stored );

		return new Optimizations_Ace_Mc_Settings();
	}

	/**
	 * What the settings page prints above the settings of a section.
	 *
	 * @param string $section Section ID.
	 */
	protected function section_text( string $section ): string {
		ob_start();
		( new Optimizations_Ace_Mc_Admin_Page( new Optimizations_Ace_Mc_Settings() ) )->section_callback( array( 'id' => $section ) );

		return (string) ob_get_clean();
	}

	/**
	 * Make is_admin() true, as on the users screen of the admin.
	 */
	protected function use_admin_screen(): void {
		require_once ABSPATH . 'wp-admin/includes/admin.php';
		set_current_screen( 'users' );
		$this->assertTrue( is_admin() );
	}

	/**
	 * Run a callback that sends an HTTP request with WordPress, and return the
	 * URL that the Requests library was about to send it to.
	 *
	 * A callback on the same action, after this plugin's, records the URL and
	 * stops the request, so nothing leaves the machine.
	 *
	 * @param callable $send Callback that sends the request.
	 */
	protected function url_sent_by( callable $send ): string {
		$sent = null;
		$stop = static function ( &$url ) use ( &$sent ) {
			$sent = $url;
			throw new RuntimeException( 'optimizations-ace-mc test: request stopped' );
		};

		add_action( 'requests-requests.before_request', $stop, 99 );

		try {
			$send();
			$this->fail( 'No request was sent.' );
		} catch ( RuntimeException $exception ) {
			$this->assertSame( 'optimizations-ace-mc test: request stopped', $exception->getMessage() );
		} finally {
			remove_action( 'requests-requests.before_request', $stop, 99 );
		}

		$this->assertIsString( $sent );

		return $sent;
	}

	/**
	 * The query parameters of a URL.
	 *
	 * @param string $url URL.
	 * @return array<string, mixed>
	 */
	protected static function query_of( string $url ): array {
		parse_str( (string) wp_parse_url( $url, PHP_URL_QUERY ), $parameters );

		return $parameters;
	}
}
