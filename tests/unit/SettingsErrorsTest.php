<?php
/**
 * Settings error tests with the Settings API present.
 *
 * @package OptimizationsAceMc
 */

use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests for the error the settings page shows when a submitted key is not saved.
 *
 * Each test runs in its own process, because the Settings API function that
 * these tests define cannot be removed again, and the other tests need it to
 * be missing.
 */
#[RunTestsInSeparateProcesses]
#[PreserveGlobalState( false )]
final class SettingsErrorsTest extends Oam_Test_Case {

	private const KEY = 'tec_geocoding_api_key';

	/**
	 * Define the Settings API function for this process.
	 */
	protected function setUp(): void {
		parent::setUp();
		oam_test_define_settings_api();
	}

	/**
	 * A submitted key that is not saved is reported once on the settings page.
	 */
	public function test_rejected_key_is_reported(): void {
		$result = ( new Optimizations_Ace_Mc_Settings() )->sanitize_settings( array( self::KEY => 'not a key' ) );

		$this->assertSame( '', $result[ self::KEY ] );
		$this->assertCount( 1, $GLOBALS['oam_test']['settings_errors'] );
		$error = $GLOBALS['oam_test']['settings_errors'][0];
		$this->assertSame( 'optimizations_ace_mc_settings', $error['setting'] );
		$this->assertSame( 'tec_geocoding_api_key_rejected', $error['code'] );
		$this->assertSame( 'error', $error['type'] );
		$this->assertNotSame( '', $error['message'] );
	}

	/**
	 * A valid key, an empty or blank field, a value that is not text, and an empty submission report nothing.
	 */
	public function test_nothing_is_reported_without_a_rejected_key(): void {
		$settings = new Optimizations_Ace_Mc_Settings();

		foreach ( array( array( self::KEY => 'AIzaKey' ), array( self::KEY => '' ), array( self::KEY => '  ' ), array( self::KEY => array( 'x' ) ), array(), null ) as $submitted ) {
			$settings->sanitize_settings( $submitted );
		}

		$this->assertSame( array(), $GLOBALS['oam_test']['settings_errors'] );
	}

	/**
	 * A submitted key that is not valid leaves the stored key in place; the other settings are saved.
	 */
	public function test_rejected_key_does_not_replace_the_stored_key(): void {
		$settings = $this->settings_with(
			array(
				self::KEY                    => 'AIzaStored',
				'wpsl_disable_rest_api'      => true,
				'wpsl_show_store_categories' => false,
			)
		);

		$result = $settings->sanitize_settings(
			array(
				self::KEY                    => 'not a key',
				'wpsl_show_store_categories' => '1',
			)
		);

		$this->assertSame( 'AIzaStored', $result[ self::KEY ] );
		$this->assertTrue( $result['wpsl_show_store_categories'] );
		$this->assertFalse( $result['wpsl_disable_rest_api'] );
		$this->assertCount( 1, $GLOBALS['oam_test']['settings_errors'] );
	}

	/**
	 * The key that stays is the one stored at that moment, not the one read when the request began.
	 */
	public function test_rejected_key_keeps_the_key_stored_now(): void {
		$settings = $this->settings_with( array( self::KEY => 'AIzaOld' ) );
		$this->settings_with( array( self::KEY => 'AIzaNew' ) );

		$this->assertSame( 'AIzaNew', $settings->sanitize_settings( array( self::KEY => 'not a key' ) )[ self::KEY ] );
	}

	/**
	 * A valid key replaces the stored key, and an empty field or an empty submission removes it.
	 */
	public function test_valid_or_empty_key_replaces_the_stored_key(): void {
		$settings = $this->settings_with( array( self::KEY => 'AIzaStored' ) );

		$this->assertSame( 'AIzaNew', $settings->sanitize_settings( array( self::KEY => 'AIzaNew' ) )[ self::KEY ] );
		$this->assertSame( '', $settings->sanitize_settings( array( self::KEY => '' ) )[ self::KEY ] );
		$this->assertSame( '', $settings->sanitize_settings( array( self::KEY => '  ' ) )[ self::KEY ] );
		$this->assertSame( '', $settings->sanitize_settings( array() )[ self::KEY ] );
		$this->assertSame( '', $settings->sanitize_settings( null )[ self::KEY ] );
	}

	/**
	 * Reading a stored key that is not valid drops it without reporting anything.
	 */
	public function test_reading_a_stored_invalid_key_reports_nothing(): void {
		$settings = $this->settings_with( array( self::KEY => 'not a key' ) );

		$this->assertSame( '', $settings->text( self::KEY ) );
		$this->assertSame( array(), $GLOBALS['oam_test']['settings_errors'] );
	}

	/**
	 * The message goes through the translation of the site.
	 */
	public function test_message_is_translated(): void {
		$this->use_translation_with_markup();

		( new Optimizations_Ace_Mc_Settings() )->sanitize_settings( array( self::KEY => 'not a key' ) );

		$this->assertStringEndsWith( self::MARKUP, $GLOBALS['oam_test']['settings_errors'][0]['message'] );
	}
}
