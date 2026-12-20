<?php
/**
 * Bootstrap for the third-party plugin suite.
 *
 * The suite runs in the WordPress integration job of the WP compatibility
 * workflow, after install-wp-tests.sh has installed WordPress and its test
 * library, and after the job has unpacked WooCommerce, WP Store Locator, and
 * The Events Calendar into WordPress's plugin directory. It loads those
 * plugins and this one, so that each option is tested against the code of the
 * plugin it changes.
 *
 * @package OptimizationsAceMc
 */

$oam_tests_dir = getenv( 'WP_TESTS_DIR' );
$oam_tests_dir = false === $oam_tests_dir || '' === $oam_tests_dir ? '/tmp/wordpress-tests-lib' : $oam_tests_dir;

define( 'WP_TESTS_PHPUNIT_POLYFILLS_PATH', dirname( __DIR__, 2 ) . '/vendor/yoast/phpunit-polyfills' );

require_once $oam_tests_dir . '/includes/functions.php';

/**
 * Load the third-party plugins, then this plugin, as WordPress loads active plugins.
 */
function optimizations_ace_mc_tests_load_plugins(): void {
	foreach ( array( 'woocommerce/woocommerce.php', 'wp-store-locator/wp-store-locator.php', 'the-events-calendar/the-events-calendar.php' ) as $plugin ) {
		$file = WP_PLUGIN_DIR . '/' . $plugin;

		if ( ! is_file( $file ) ) {
			throw new RuntimeException( sprintf( 'The third-party plugin %s is not installed.', $plugin ) );
		}

		require $file;
	}

	require dirname( __DIR__, 2 ) . '/optimizations-ace-mc.php';
}

/**
 * Create the tables, options, and roles that WooCommerce and WP Store Locator
 * create when they are activated. The test library does not activate plugins.
 */
function optimizations_ace_mc_tests_install_plugins(): void {
	WC_Install::install();
	WPSL()->install( false );

	// WooCommerce adds roles and capabilities; reload them.
	$GLOBALS['wp_roles'] = null;
	wp_roles();
}

tests_add_filter( 'muplugins_loaded', 'optimizations_ace_mc_tests_load_plugins' );
tests_add_filter( 'setup_theme', 'optimizations_ace_mc_tests_install_plugins' );

require $oam_tests_dir . '/includes/bootstrap.php';
require __DIR__ . '/class-third-party-test-case.php';
