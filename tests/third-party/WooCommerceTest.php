<?php
/**
 * WooCommerce tests.
 *
 * @package OptimizationsAceMc
 */

/**
 * The WooCommerce options against WooCommerce's own code.
 */
final class WooCommerceTest extends Optimizations_Ace_Mc_Third_Party_Test_Case {

	/**
	 * The test library removes post types and taxonomies that a plugin
	 * registered after each test; register WooCommerce's again.
	 */
	public function set_up() {
		parent::set_up();

		if ( ! taxonomy_exists( 'product_cat' ) ) {
			WC_Post_Types::register_taxonomies();
		}

		if ( ! post_type_exists( 'product' ) ) {
			WC_Post_Types::register_post_types();
		}
	}

	/**
	 * The feature with the given settings, its hooks registered.
	 *
	 * @param array<string, mixed> $stored Stored settings.
	 */
	private function feature( array $stored ): Optimizations_Ace_Mc_WooCommerce_Optimizations {
		$feature = new Optimizations_Ace_Mc_WooCommerce_Optimizations( $this->settings_with( $stored ) );
		$feature->register_hooks();

		return $feature;
	}

	/**
	 * A product category.
	 *
	 * @param string $name   Name.
	 * @param int    $parent Parent category ID.
	 */
	private static function category( string $name, int $parent = 0 ): int {
		return self::factory()->term->create(
			array(
				'taxonomy' => 'product_cat',
				'name'     => $name,
				'parent'   => $parent,
			)
		);
	}

	/**
	 * A published product in the given category.
	 *
	 * @param int $category Category ID.
	 */
	private static function product_in( int $category ): int {
		$product = new WC_Product_Simple();
		$product->set_name( 'Probe Product' );
		$product->set_status( 'publish' );
		$product->set_category_ids( array( $category ) );

		return $product->save();
	}

	/**
	 * IDs of the subcategories that WooCommerce lists under a category on a classic shop page.
	 *
	 * @param int $parent Parent category ID.
	 * @return array<int, int>
	 */
	private static function listed_subcategories( int $parent ): array {
		$ids = array_map( 'intval', wp_list_pluck( woocommerce_get_product_subcategories( $parent ), 'term_id' ) );
		sort( $ids );

		return $ids;
	}

	/**
	 * What WooCommerce prints as a category's title in the classic product loop.
	 *
	 * @param int $category Category ID.
	 */
	private static function category_title( int $category ): string {
		ob_start();
		woocommerce_template_loop_category_title( get_term( $category, 'product_cat' ) );

		return (string) ob_get_clean();
	}

	/**
	 * WooCommerce, its template functions, and its order count lookup are loaded.
	 */
	public function test_woocommerce_is_loaded() {
		$this->assertTrue( class_exists( 'WooCommerce' ) );
		$this->assertTrue( function_exists( 'woocommerce_get_product_subcategories' ) );
		$this->assertTrue( function_exists( 'woocommerce_template_loop_category_title' ) );
		$this->assertTrue( function_exists( 'wc_get_customer_order_count' ) );
	}

	/**
	 * WooCommerce leaves empty subcategories out; the option lists them.
	 */
	public function test_empty_subcategories_are_listed_only_with_the_option() {
		$parent = self::category( 'Parent' );
		$filled = self::category( 'Filled', $parent );
		$empty  = self::category( 'Empty', $parent );
		self::product_in( $filled );

		$this->assertSame( array( $filled ), self::listed_subcategories( $parent ) );

		$this->feature( array( 'woocommerce_show_empty_categories' => '1' ) );

		$expected = array( $filled, $empty );
		sort( $expected );
		$this->assertSame( $expected, self::listed_subcategories( $parent ) );
	}

	/**
	 * WooCommerce prints the product count after a category's name; the option leaves it out.
	 */
	public function test_category_count_is_hidden_only_with_the_option() {
		$category = self::category( 'Counted' );
		self::product_in( $category );

		$this->assertStringContainsString( '<mark class="count">(1)</mark>', self::category_title( $category ) );

		$this->feature( array( 'woocommerce_hide_category_count' => '1' ) );

		$title = self::category_title( $category );
		$this->assertStringContainsString( 'Counted', $title );
		$this->assertStringNotContainsString( '<mark', $title );
	}

	/**
	 * The users table column shows the number of WooCommerce orders of each user, whatever their status.
	 */
	public function test_order_count_column_counts_the_orders_of_the_user() {
		$this->use_admin_screen();
		$feature  = $this->feature( array( 'woocommerce_user_order_count_column' => '1' ) );
		$customer = self::factory()->user->create( array( 'role' => 'customer' ) );
		$other    = self::factory()->user->create( array( 'role' => 'customer' ) );

		foreach ( array( 'completed', 'processing', 'cancelled' ) as $status ) {
			$order = wc_create_order( array( 'customer_id' => $customer ) );
			$order->set_status( $status );
			$order->save();
		}
		wc_create_order( array( 'customer_id' => $other ) );

		$this->assertArrayHasKey( 'user_order_count', apply_filters( 'manage_users_columns', array() ) );
		$this->assertSame( '3', apply_filters( 'manage_users_custom_column', '', 'user_order_count', $customer ) );
		$this->assertSame( '1', apply_filters( 'manage_users_custom_column', '', 'user_order_count', $other ) );
		$this->assertSame( 'kept', $feature->display_user_order_count_column( 'kept', 'another_column', $customer ) );
	}
}
