=== Optimizations ACE MC ===
Contributors: EngineScript
Tags: optimization, performance, wp-optimizer, speed, seo
Requires at least: 7.0
Tested up to: 7.2
Requires PHP: 8.3
Stable tag: 1.8.1
License: GPLv3 or later
License URI: https://www.gnu.org/licenses/gpl-3.0.html

A lightweight WordPress optimization plugin with configurable performance enhancements.

== Description ==

Optimizations ACE MC is a WordPress optimization plugin that provides configurable performance enhancements for WooCommerce, WP Store Locator, The Events Calendar, and WordPress admin interfaces.

= Features =

**WooCommerce Optimizations:**
* Show empty product categories in classic shop and category archives (configurable)
* Hide category product counts in classic shop and category archives (configurable)
* Add a user order count column (all order statuses) to the admin users table (configurable)

**WP Store Locator Optimizations:**
* Display store categories in store info windows (configurable)
* Disable the REST API for the store locator post type for enhanced security (configurable)

**The Events Calendar Optimizations:**
* Send server-side Google Maps geocoding requests, such as venue address lookups, with a second API key restricted to the server's IP address (configurable)

**WordPress Admin Optimizations:**
* Add a user registration date column to the admin users table with sorting (configurable)

**Settings Management:**
* Admin settings page for all optimizations
* Individual enable/disable controls for each feature
* User-friendly interface with clear descriptions

= Requirements =

* WordPress 7.0 or higher
* PHP 8.3 or higher
* WooCommerce (required - must be active)
* WP Store Locator (optional - only needed for the store locator options)
* The Events Calendar (optional - the server-side geocoding key is meant for its venue geocoding)

== Installation ==

1. Upload the plugin files to the `/wp-content/plugins/optimizations-ace-mc` directory, or install the plugin through the WordPress Plugins screen.
2. Activate the plugin through the "Plugins" screen in WordPress.
3. Navigate to **Settings > ACE MC Optimizations** to configure which optimization features you want to enable.
4. Enable or disable individual optimizations based on your site's needs and available plugins.

== Frequently Asked Questions ==

= Do I need to configure anything? =

All features are disabled by default. Navigate to **Settings > ACE MC Optimizations** to enable the optimizations you need. Each feature can be individually enabled or disabled.

= What happens if I don't have WooCommerce or WP Store Locator installed? =

WooCommerce is required. WordPress will not activate this plugin unless WooCommerce is installed and active, and while this plugin is active WordPress prevents deactivating WooCommerce from the Plugins screen. WP Store Locator is optional: without it, the two store locator options have no effect. The Events Calendar is optional too.

= Why would I need a second Google Maps API key for The Events Calendar? =

The Events Calendar uses the key under **Events > Settings > Integrations** both for the maps in visitors' browsers and for the geocoding requests that your server sends when it looks up venue addresses. A key restricted to your website's domain cannot be used from the server, and a key restricted to the server's IP address cannot be used in browsers. Create a second key, restricted to your server's IP address and to the Geocoding API, and enter it under **Settings > ACE MC Optimizations > The Events Calendar Optimizations**. The plugin puts it into every request to version 3 of the Geocoding API that the server sends, in place of the key that request carried. The first key stays in use for the maps.

= Does the server-side geocoding key affect other plugins? =

Yes, if they use version 3 of Google's Geocoding API, as Events Calendar Pro does. The key replaces the key in every such request that the site sends from the server through WordPress. WP Store Locator 3.0 and later uses version 4, so its requests are not changed. Enter a key for it under **Store Locator > Settings > API > Server key**; it can be the same key. Requests to other Google Maps APIs, and maps in the browser, are not changed.

The key is not added to a request for a URL that WordPress does not trust, such as the source address of a pingback, which any visitor can send. Those requests go out without it, so that visitors cannot spend the key's quota. If a security plugin marks every request as untrusted (with the `http_request_reject_unsafe_urls` filter), no request gets the key.

= Will this plugin slow down my site? =

No, this plugin is designed to improve performance by adding useful admin enhancements and optimizations. All features are optional and can be disabled if not needed.

= Is this plugin compatible with other optimization plugins? =

Yes, this plugin focuses on specific admin and functionality enhancements rather than general optimization, so it should work alongside other optimization plugins.

== Changelog ==

= Unreleased =
* Fixed: On the settings page, only the checkbox now turns a setting on or off. A click on the setting's title no longer changes it

= 1.8.1 - 2026-12-29 =
* Changed: The settings page says when WP Store Locator or The Events Calendar is not active, in place of an introduction above each section
* Changed: The "Disable REST API" setting is now called "Disable Store Locator REST API", because it changes only the store locator. Its description says that the store categories stay in the REST API
* Fixed: Saving an API key that is not valid no longer erases the key that was stored before. To remove the key, empty the field

= 1.8.0 - 2026-12-27 =
* Added: A "Server-Side Geocoding API Key" option for The Events Calendar. The plugin sends server-side Google Maps geocoding requests, such as venue address lookups, with this second key, restricted to the server's IP address, in place of the key under Events > Settings > Integrations. Requests for a URL that WordPress does not trust, such as a pingback source, go out without it
* Added: A key that is not a valid Google API key is not saved, and the settings page says so

= 1.7.0 - 2026-11-26 =
* Changed: The minimum PHP version is now 8.3, which WooCommerce requires; PHP 8.2 reaches end of life on December 31, 2026
* Changed: "Tested up to" is declared only in `readme.txt`, not in the plugin header, as Plugin Check requires

= 1.6.1 - 2026-10-09 =
* Changed: Store categories are added to WP Store Locator's own info window template instead of replacing it, so the info window keeps everything WP Store Locator is set to show
* Changed: The release package no longer includes `README.md` and `CHANGELOG.md`
* Fixed: Store locator info windows no longer stop opening after "Show Store Categories" is enabled while WP Store Locator holds cached store data; that cache is cleared when the setting changes
* Fixed: The plugin no longer calls WP Store Locator template functions that are deprecated since WP Store Locator 3.0
* Fixed: Values of the wrong type from another plugin's filters are passed through or read as empty text instead of causing an error
* Fixed: A store category named "0" is no longer left out of the info window
* Fixed: The settings page stylesheet is no longer requested when WordPress could not add the settings menu entry

= 1.6.0 - 2026-10-01 =
* Added: `Requires Plugins: woocommerce` header so WordPress enforces the WooCommerce dependency; WP Store Locator is optional
* Added: The plugin's settings option is deleted when the plugin is deleted
* Changed: Raised minimum WordPress version to 7.0
* Changed: Registration dates in the users table follow the site's language
* Changed: Setting descriptions state that the category options apply to classic shop and category pages, and that the order count includes all order statuses
* Changed: Removed the hard-coded WordPress and PHP requirement text from the settings page
* Changed: The support link announces that it opens in a new tab to screen reader users
* Fixed: Saving the settings page with every checkbox cleared no longer causes a fatal error
* Fixed: The users table no longer fails when WooCommerce is inactive while the order count column is enabled
* Fixed: Users with an empty registration date show "Unknown"
* Fixed: Users-table and post-type callbacks pass through unexpected values from other plugins instead of causing a fatal error
* Fixed: The settings page shows "Settings saved." once instead of twice
* Fixed: Each settings checkbox has a single label, with the description linked as an accessible description
* Fixed: Settings menu, page, section, and field titles are escaped before output
* Fixed: The plugin information box stays in place on the settings page
* Fixed: On small screens the settings table stacks field titles full width
* Removed: The `load_plugin_textdomain()` call; WordPress loads translations automatically
* Removed: Unused `OPTIMIZATIONS_ACE_MC_PLUGIN_DIR` and `OPTIMIZATIONS_ACE_MC_PLUGIN_URL` constants and the unused settings accessor

= 1.5.0 - 2026-05-18 =
* Changed: Updated the WordPress compatibility workflow matrix to test PHP 8.2 through 8.5 only
* Changed: Removed workflow matrix jobs below the minimum supported PHP version
* Changed: Raised minimum PHP version to 8.2 and minimum WordPress version to 6.8
* Changed: Added typed properties, parameter types, and return types to all class members (PHP 8.2+)
* Changed: Split the plugin PHP into focused classes under `includes/`
* Changed: Updated release and compatibility workflows to package and test `includes/`
* Changed: Extracted inline admin CSS to enqueued assets/css/admin.css stylesheet
* Changed: Made the store category label filterable via `apply_filters( 'optimizations_ace_mc_store_category_label' )`
* Changed: Cached the `date_format` option to avoid per-row database lookups
* Changed: Simplified store categories meta logic by removing separate single-term and multi-term branches
* Changed: Replaced manual settings-updated notice handling with WordPress `settings_errors()`
* Changed: Replaced manual registration date timestamp formatting with WordPress `get_date_from_gmt()`
* Removed: `display_dependencies_info()` method and inline dependency checks (plugins guaranteed active)
* Removed: `output_admin_styles()` method; replaced by external CSS file
* Removed: Unused `OPTIMIZATIONS_ACE_MC_PLUGIN_BASENAME` constant
* Fixed: Added `@since` tags to all methods missing them
* Fixed: Updated PHP version requirement text to "8.2+" in plugin info display
* Fixed: `.github/labeler.yml` references to nonexistent paths

= 1.0.8 - 2026-02-28 =
* Security: Hardened singleton pattern with private constructor and clone/wakeup prevention
* Security: Fixed missing input sanitization in settings update notification check
* Security: Added a `function_exists()` guard for `wc_get_customer_order_count()` to prevent fatal errors
* Fixed: Replaced incorrect sanitize_text_field() with proper esc_html() for store category output
* Fixed: Removed broken order count column sorting that had no query handler
* Fixed: Removed redundant capability checks in column render callbacks
* Fixed: Scoped admin CSS classes to prevent collisions with WordPress core and other plugins
* Fixed: FAQ now accurately states all features are disabled by default

= 1.0.7 - 2025-09-15 =
* Added: AI-powered code analysis workflow using Google Gemini for automated security scanning
* Added: Comprehensive WordPress coding standards compliance checking in CI/CD
* Added: Performance analysis for database queries and resource optimization
* Added: Pull request and push event analysis with detailed security feedback
* Enhanced: Dynamic workflow handling for both PR and push events with unified output
* Enhanced: Real-time code diff analysis with focus on security implications
* Security: Environment variable protection against command injection vulnerabilities
* Security: Secure API key management through GitHub repository secrets
* Fixed: Resolved 404 errors when posting PR comments on push events
* Fixed: JavaScript syntax errors and YAML parsing issues in workflow scripts
* Fixed: Improved workflow reliability and comprehensive error handling

= 1.0.6 - 2025-08-22 =
* Added: Comprehensive admin settings page for managing all plugin optimizations
* Added: User-configurable options for WooCommerce, WP Store Locator, and WordPress admin features
* Added: Individual enable/disable controls for each optimization feature
* Added: Plugin dependency status indicators with visual feedback
* Security: Fixed improper nonce verification in settings page form submission
* Security: Enhanced CSRF protection using proper WordPress Settings API handling
* Changed: All optimization features are now optional and user-configurable
* Changed: Features load conditionally based on user settings
* Fixed: Array alignment issues to meet WordPress coding standards
* Fixed: Removed unused variables and refactored long methods for better code quality
* Fixed: Converted entire codebase to WordPress-standard tab indentation
* Fixed: Updated PHPCS configuration to properly allow tabs for indentation per WordPress standards

= 1.0.5 - 2025-08-11 =
* Security: Fixed critical code injection vulnerabilities in GitHub Actions workflows
* Security: Implemented secure environment variable usage pattern for AI workflows
* Added: Comprehensive AI-powered workflow suite with Gemini integration
* Added: Automated code review and security scanning with AI assistance
* Added: Interactive Gemini assistant for code help and issue management
* Fixed: YAML corruption issues and duplicate environment variable definitions

= 1.0.4 - 2025-08-02 =
* Removed: All fallback methods and plugin availability checks for single-site deployment
* Removed: WooCommerce and WP Store Locator activation checks since plugins are guaranteed to be active
* Simplified: Direct function calls without existence validation for better performance
* Optimized: Code structure for dedicated single-site environment

= 1.0.3 - 2025-07-25 =
* Fixed: Code standards compliance - string concatenation issues
* Fixed: Variable alignment to follow WordPress coding standards
* Fixed: Line ending characters from CRLF to LF for consistency
* Fixed: PHPStan errors by updating function return types and class references
* Changed: Moved main class to proper WordPress naming convention file structure
* Added: Enhanced PHPStan configuration and development tools

= 1.0.2 - 2025-07-16 =
* Enhanced WordPress compatibility testing
* Improved automated code quality checks
* Added comprehensive CI/CD workflow
* Updated documentation and security guidelines

= 1.0.1 =
* Fixed PHPStan compatibility issues with WP Store Locator functions
* Improved PHPMD configuration for WordPress coding standards
* Enhanced error handling for missing plugin dependencies
* Updated singleton pattern to avoid static analysis warnings
* Fixed WP_Term property access validation

= 1.0.0 =
* Initial release
* Core optimization functions
* WordPress performance enhancements
* Language support
