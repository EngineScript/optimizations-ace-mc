<?php
/**
 * Settings page UI.
 *
 * @package OptimizationsAceMc
 * @since   1.0.9
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Settings page UI.
 *
 * @since 1.0.9
 */
final class Optimizations_Ace_Mc_Admin_Page {

	/**
	 * Settings page hook suffix for conditional asset loading.
	 *
	 * @since 1.0.9
	 * @var string
	 */
	private string $settings_page_hook = '';

	/**
	 * Constructor.
	 *
	 * @since 1.0.9
	 * @param Optimizations_Ace_Mc_Settings $settings Settings repository.
	 */
	public function __construct( private readonly Optimizations_Ace_Mc_Settings $settings ) {
	}

	/**
	 * Register admin page hooks.
	 *
	 * @since 1.0.9
	 */
	public function register_hooks(): void {
		add_action( 'admin_menu', [ $this, 'add_admin_menu' ] );
		add_action( 'admin_init', [ $this, 'register_settings' ] );
		add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_admin_styles' ] );
	}

	/**
	 * Add admin menu.
	 *
	 * @since 1.0.9
	 */
	public function add_admin_menu(): void {
		// Core prints the menu title without escaping, so escape both titles here.
		$this->settings_page_hook = (string) add_options_page(
			esc_html__( 'ACE MC Optimizations', 'optimizations-ace-mc' ),
			esc_html__( 'ACE MC Optimizations', 'optimizations-ace-mc' ),
			'manage_options',
			Optimizations_Ace_Mc_Settings::PAGE_SLUG,
			[ $this, 'render' ]
		);
	}

	/**
	 * Enqueue admin styles on the plugin settings page only.
	 *
	 * @since 1.0.9
	 * @param string $hook_suffix The current admin page hook suffix.
	 */
	public function enqueue_admin_styles( string $hook_suffix ): void {
		if ( '' === $this->settings_page_hook || $hook_suffix !== $this->settings_page_hook ) {
			return;
		}

		wp_enqueue_style(
			'optimizations-ace-mc-admin',
			plugins_url( 'assets/css/admin.css', OPTIMIZATIONS_ACE_MC_PLUGIN_FILE ),
			[],
			OPTIMIZATIONS_ACE_MC_VERSION
		);
	}

	/**
	 * Register settings, sections, and fields.
	 *
	 * @since 1.0.9
	 */
	public function register_settings(): void {
		register_setting(
			Optimizations_Ace_Mc_Settings::OPTION_GROUP,
			Optimizations_Ace_Mc_Settings::OPTION_NAME,
			[
				'type'              => 'array',
				'sanitize_callback' => [ $this->settings, 'sanitize_settings' ],
				'default'           => $this->settings->defaults(),
			]
		);

		$this->register_woocommerce_settings();
		$this->register_wpsl_settings();
		$this->register_tec_settings();
		$this->register_admin_settings();
	}

	/**
	 * Register WooCommerce settings section.
	 *
	 * @since 1.0.9
	 */
	private function register_woocommerce_settings(): void {
		add_settings_section(
			'woocommerce_section',
			esc_html__( 'WooCommerce Optimizations', 'optimizations-ace-mc' ),
			[ $this, 'section_callback' ],
			Optimizations_Ace_Mc_Settings::PAGE_SLUG
		);

		$this->add_checkbox_field( 'woocommerce_show_empty_categories', esc_html__( 'Show Empty Categories', 'optimizations-ace-mc' ), 'woocommerce_section' );
		$this->add_checkbox_field( 'woocommerce_hide_category_count', esc_html__( 'Hide Category Product Count', 'optimizations-ace-mc' ), 'woocommerce_section' );
		$this->add_checkbox_field( 'woocommerce_user_order_count_column', esc_html__( 'User Order Count Column', 'optimizations-ace-mc' ), 'woocommerce_section' );
	}

	/**
	 * Register WP Store Locator settings section.
	 *
	 * @since 1.0.9
	 */
	private function register_wpsl_settings(): void {
		add_settings_section(
			'wpsl_section',
			esc_html__( 'WP Store Locator Optimizations', 'optimizations-ace-mc' ),
			[ $this, 'section_callback' ],
			Optimizations_Ace_Mc_Settings::PAGE_SLUG
		);

		$this->add_checkbox_field( 'wpsl_show_store_categories', esc_html__( 'Show Store Categories', 'optimizations-ace-mc' ), 'wpsl_section' );
		$this->add_checkbox_field( 'wpsl_disable_rest_api', esc_html__( 'Disable Store Locator REST API', 'optimizations-ace-mc' ), 'wpsl_section' );
	}

	/**
	 * Register The Events Calendar settings section.
	 *
	 * @since 1.8.0
	 */
	private function register_tec_settings(): void {
		add_settings_section(
			'tec_section',
			esc_html__( 'The Events Calendar Optimizations', 'optimizations-ace-mc' ),
			[ $this, 'section_callback' ],
			Optimizations_Ace_Mc_Settings::PAGE_SLUG
		);

		$this->add_field( 'tec_geocoding_api_key', esc_html__( 'Server-Side Geocoding API Key', 'optimizations-ace-mc' ), 'tec_section', [ $this, 'text_field_callback' ], [ 'label_for' => 'tec_geocoding_api_key' ] );
	}

	/**
	 * Register WordPress admin settings section.
	 *
	 * @since 1.0.9
	 */
	private function register_admin_settings(): void {
		add_settings_section(
			'admin_section',
			esc_html__( 'WordPress Admin Optimizations', 'optimizations-ace-mc' ),
			[ $this, 'section_callback' ],
			Optimizations_Ace_Mc_Settings::PAGE_SLUG
		);

		$this->add_checkbox_field( 'admin_user_registration_date_column', esc_html__( 'User Registration Date Column', 'optimizations-ace-mc' ), 'admin_section' );
	}

	/**
	 * Register a checkbox settings field.
	 *
	 * The field is registered without `label_for`, so WordPress prints its title as
	 * plain text rather than as a label. A click on the title, or a drag across it
	 * to select the text, then cannot toggle the setting; only the checkbox does.
	 *
	 * @since 1.0.9
	 * @since 1.8.2 The title is no longer a label of the checkbox.
	 * @param string $name Field name.
	 * @param string $title Field title.
	 * @param string $section Section ID.
	 */
	private function add_checkbox_field( string $name, string $title, string $section ): void {
		$this->add_field(
			$name,
			$title,
			$section,
			[ $this, 'checkbox_field_callback' ],
			[
				'option' => $name,
				'title'  => $title,
			]
		);
	}

	/**
	 * Register a settings field.
	 *
	 * @since 1.8.0
	 * @since 1.8.2 Added the `$args` parameter.
	 * @param string                $name     Field name.
	 * @param string                $title    Field title.
	 * @param string                $section  Section ID.
	 * @param callable              $callback Callback that prints the field.
	 * @param array<string, string> $args     Arguments of the callback.
	 */
	private function add_field( string $name, string $title, string $section, callable $callback, array $args ): void {
		add_settings_field(
			$name,
			$title,
			$callback,
			Optimizations_Ace_Mc_Settings::PAGE_SLUG,
			$section,
			$args
		);
	}

	/**
	 * Say above a section's settings when the plugin they are for is not active.
	 *
	 * WordPress passes the section's arguments, which name the section. WooCommerce
	 * needs no such text, because WordPress keeps it active for this plugin.
	 *
	 * @since 1.8.0
	 * @since 1.8.1 Prints a text only for a plugin that is not active, in place of an introduction.
	 * @param array{id?:string} $section Section arguments.
	 * @psalm-api
	 */
	public function section_callback( array $section ): void {
		[ $post_type, $hint ] = match ( $section['id'] ?? '' ) {
			'wpsl_section' => [ 'wpsl_stores', __( 'WP Store Locator is not active. These settings have no effect until it is.', 'optimizations-ace-mc' ) ],
			'tec_section' => [ 'tribe_events', __( 'The Events Calendar is not active. The key is used only for geocoding requests that other plugins send from this server.', 'optimizations-ace-mc' ) ],
			default => [ '', '' ],
		};

		// A plugin that is active has registered its post type by the time a page prints.
		if ( '' !== $hint && ! post_type_exists( $post_type ) ) {
			echo '<p>' . esc_html( $hint ) . '</p>';
		}
	}

	/**
	 * Checkbox field callback.
	 *
	 * The label is for screen readers only: it names the checkbox by the title,
	 * and nobody can click it by accident. The description is linked with
	 * `aria-describedby`.
	 *
	 * @since 1.0.9
	 * @since 1.8.2 Prints the label itself, for screen readers only.
	 * @param array{option?:string, title?:string} $args Field arguments.
	 * @psalm-api
	 */
	public function checkbox_field_callback( array $args ): void {
		$name = $args['option'] ?? '';
		if ( '' === $name || ! $this->settings->is_checkbox( $name ) ) {
			return;
		}

		$description = $this->settings->get_field_description( $name );
		$checked     = $this->settings->is_enabled( $name );

		printf(
			'<label for="%1$s" class="screen-reader-text">%5$s</label>
			<input type="checkbox" id="%1$s" name="%2$s[%1$s]" value="1" aria-describedby="%1$s-description" %3$s />
			<p class="description" id="%1$s-description">%4$s</p>',
			esc_attr( $name ),
			esc_attr( Optimizations_Ace_Mc_Settings::OPTION_NAME ),
			checked( $checked, true, false ),
			esc_html( $description ),
			esc_html( $args['title'] ?? '' )
		);
	}

	/**
	 * Text field callback.
	 *
	 * Core labels the field with its title (via `label_for`): a click on the title
	 * only puts the cursor in the field. The field holds an API key, so the browser
	 * is asked not to fill, check, or remember it.
	 *
	 * @since 1.8.0
	 * @param array{label_for?:string} $args Field arguments.
	 * @psalm-api
	 */
	public function text_field_callback( array $args ): void {
		$name = $args['label_for'] ?? '';
		if ( '' === $name || ! $this->settings->is_text( $name ) ) {
			return;
		}

		printf(
			'<input type="text" id="%1$s" name="%2$s[%1$s]" value="%3$s" class="regular-text code" autocomplete="off" spellcheck="false" aria-describedby="%1$s-description" />
			<p class="description" id="%1$s-description">%4$s</p>',
			esc_attr( $name ),
			esc_attr( Optimizations_Ace_Mc_Settings::OPTION_NAME ),
			esc_attr( $this->settings->text( $name ) ),
			esc_html( $this->settings->get_field_description( $name ) )
		);
	}

	/**
	 * Render the settings page.
	 *
	 * @since 1.0.9
	 */
	public function render(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'optimizations-ace-mc' ) );
		}

		?>
		<div class="wrap optimizations-ace-mc-wrap">
			<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>

			<?php // Core prints settings notices for pages under Settings (options-head.php). ?>
			<?php $this->display_plugin_info(); ?>

			<form method="post" action="options.php">
				<?php
				settings_fields( Optimizations_Ace_Mc_Settings::OPTION_GROUP );
				do_settings_sections( Optimizations_Ace_Mc_Settings::PAGE_SLUG );
				submit_button();
				?>
			</form>

			<?php $this->display_support_info(); ?>
		</div>
		<?php
	}

	/**
	 * Display plugin information.
	 *
	 * @since 1.0.9
	 */
	private function display_plugin_info(): void {
		?>
		<?php // "inline" keeps core's common.js from moving this box to the top of the page like an admin notice. ?>
		<div class="notice notice-info inline">
			<p>
				<strong><?php esc_html_e( 'Plugin Information:', 'optimizations-ace-mc' ); ?></strong>
				<?php esc_html_e( 'This plugin provides configurable optimizations for WooCommerce, WP Store Locator, The Events Calendar, and WordPress admin interfaces.', 'optimizations-ace-mc' ); ?>
			</p>
			<p>
				<strong><?php esc_html_e( 'Version:', 'optimizations-ace-mc' ); ?></strong> <?php echo esc_html( OPTIMIZATIONS_ACE_MC_VERSION ); ?>
			</p>
		</div>
		<?php
	}

	/**
	 * Display support information.
	 *
	 * @since 1.0.9
	 */
	private function display_support_info(): void {
		?>
		<div class="optimizations-ace-mc-card">
			<h2><?php esc_html_e( 'Support & Documentation', 'optimizations-ace-mc' ); ?></h2>
			<p>
				<?php esc_html_e( 'For support, bug reports, or feature requests:', 'optimizations-ace-mc' ); ?>
				<a href="https://github.com/EngineScript/optimizations-ace-mc" target="_blank" rel="noopener noreferrer">
					<?php esc_html_e( 'Visit the GitHub repository', 'optimizations-ace-mc' ); ?>
					<span class="screen-reader-text"><?php esc_html_e( '(opens in a new tab)', 'optimizations-ace-mc' ); ?></span>
				</a>
			</p>
		</div>
		<?php
	}
}
