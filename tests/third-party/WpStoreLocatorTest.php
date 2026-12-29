<?php
/**
 * WP Store Locator tests.
 *
 * @package OptimizationsAceMc
 */

/**
 * The store locator options against WP Store Locator's own code.
 */
final class WpStoreLocatorTest extends Optimizations_Ace_Mc_Third_Party_Test_Case {

	/**
	 * The test library removes post types and taxonomies that a plugin
	 * registered after each test; register WP Store Locator's again.
	 */
	public function set_up() {
		parent::set_up();

		if ( ! post_type_exists( 'wpsl_stores' ) || ! taxonomy_exists( 'wpsl_store_category' ) ) {
			WPSL()->register_post_types();
		}
	}

	/**
	 * The feature with the given settings, its hooks registered.
	 *
	 * @param array<string, mixed> $stored Stored settings.
	 */
	private function feature( array $stored ): Optimizations_Ace_Mc_Wpsl_Optimizations {
		$feature = new Optimizations_Ace_Mc_Wpsl_Optimizations( $this->settings_with( $stored ) );
		$feature->register_hooks();

		return $feature;
	}

	/**
	 * A published store with the given categories.
	 *
	 * @param array<int, string> $categories Category names.
	 */
	private function store_with_categories( array $categories ): int {
		$store = self::factory()->post->create(
			array(
				'post_type'   => 'wpsl_stores',
				'post_title'  => 'Probe Store',
				'post_status' => 'publish',
			)
		);
		$terms = array();

		foreach ( $categories as $name ) {
			$terms[] = self::factory()->term->create(
				array(
					'taxonomy' => 'wpsl_store_category',
					'name'     => $name,
				)
			);
		}

		wp_set_object_terms( $store, $terms, 'wpsl_store_category' );

		return $store;
	}

	/**
	 * Store data for one store, as WP Store Locator builds it for a search result.
	 *
	 * @param int $store Store ID.
	 * @return array<string, mixed>
	 */
	private static function store_data( int $store ): array {
		$data = wpsl_get_service( 'store_data' )->get_meta_data( array( (object) array( 'ID' => $store ) ) );

		return $data[0];
	}

	/**
	 * Count the transients that hold WP Store Locator's cached store data.
	 */
	private static function cached_store_data_rows(): int {
		global $wpdb;

		return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->options} WHERE option_name LIKE '\\_transient\\_wpsl\\_auto\\_v%'" );
	}

	/**
	 * WP Store Locator, its post type and taxonomy, and its cache function are loaded.
	 */
	public function test_wp_store_locator_is_loaded() {
		$this->assertTrue( function_exists( 'WPSL' ) );
		$this->assertTrue( post_type_exists( 'wpsl_stores' ) );
		$this->assertTrue( taxonomy_exists( 'wpsl_store_category' ) );
		$this->assertTrue( function_exists( 'wpsl_flush_store_cache' ) );
	}

	/**
	 * The settings page says that WP Store Locator is not active only when it is not.
	 */
	public function test_settings_page_sees_that_the_plugin_is_active() {
		$this->assertSame( '', $this->section_text( 'wpsl_section' ) );

		unregister_post_type( 'wpsl_stores' );
		$this->assertStringContainsString( 'WP Store Locator is not active.', $this->section_text( 'wpsl_section' ) );
	}

	/**
	 * The categories go into WP Store Locator's info window template, in front of its action links, and the rest of the template is kept.
	 */
	public function test_info_window_shows_the_categories_before_the_actions() {
		$original = wpsl_get_service( 'template_sections' )->info_window();
		$this->feature( array( 'wpsl_show_store_categories' => '1' ) );

		$filtered = wpsl_get_service( 'template_sections' )->info_window();

		$this->assertStringContainsString( 'createInfoWindowActions(', $original );
		$this->assertStringContainsString( '<% if ( typeof terms !== "undefined" && terms ) { %>', $filtered );
		$this->assertStringContainsString( '<p>Certifications: <%= terms %></p>', $filtered );
		$this->assertLessThan( strpos( $filtered, 'createInfoWindowActions(' ), strpos( $filtered, '<%= terms %>' ) );
		$this->assertSame( $original, preg_replace( '/\t<% if \( typeof terms.*?<% \} %>\r\n/s', '', $filtered ) );
	}

	/**
	 * The store data that WP Store Locator sends to the map holds the store's category names, escaped.
	 */
	public function test_store_data_carries_the_category_names() {
		$store = $this->store_with_categories( array( 'Sales & Service', 'Certified Installer' ) );

		$this->assertArrayNotHasKey( 'terms', self::store_data( $store ), 'Without the option, WP Store Locator sends no category text.' );

		$this->feature( array( 'wpsl_show_store_categories' => '1' ) );

		$this->assertSame( 'Certified Installer, Sales &amp; Service', self::store_data( $store )['terms'] );
	}

	/**
	 * The REST switch takes WP Store Locator's post type out of the REST API.
	 */
	public function test_rest_switch_takes_the_store_post_type_out_of_rest() {
		$this->assertTrue( get_post_type_object( 'wpsl_stores' )->show_in_rest, 'WP Store Locator shows its post type in the REST API.' );

		$this->feature( array( 'wpsl_disable_rest_api' => '1' ) );
		WPSL()->register_post_types();

		$type = get_post_type_object( 'wpsl_stores' );
		$this->assertFalse( $type->show_in_rest );
		$this->assertSame( 'store', $type->capability_type, 'The other arguments are WP Store Locator\'s own.' );
		$this->assertNotContains( 'wpsl_stores', get_post_types( array( 'show_in_rest' => true ) ) );
	}

	/**
	 * Turning the category option on or off drops WP Store Locator's cached store data; changing another setting does not.
	 */
	public function test_changing_the_category_setting_drops_the_store_cache() {
		$this->use_admin_screen();
		$this->feature( array() );

		set_transient( 'wpsl_auto_v1_probe', array( 'cached' ) );
		$this->assertSame( 1, self::cached_store_data_rows() );

		update_option( self::OPTION, array( 'wpsl_disable_rest_api' => true ) );
		$this->assertSame( 1, self::cached_store_data_rows(), 'Another setting changed.' );

		update_option( self::OPTION, array( 'wpsl_show_store_categories' => true ) );
		$this->assertSame( 0, self::cached_store_data_rows(), 'The category option turned on.' );

		set_transient( 'wpsl_auto_v1_probe', array( 'cached' ) );
		update_option( self::OPTION, array() );
		$this->assertSame( 0, self::cached_store_data_rows(), 'The category option turned off.' );
	}
}
