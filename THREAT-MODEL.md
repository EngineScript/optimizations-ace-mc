# Threat model: Optimizations ACE MC
<!-- threat-model-format: 1 -->

## System

A WordPress plugin that adds optional changes to WooCommerce, WP Store Locator, The Events Calendar,
and the WordPress admin. It runs inside WordPress, in the same PHP process as core, the theme, and every
other plugin. A site administrator installs it and turns each option on in Settings > ACE MC Optimizations.
Every option is off by default. Only `optimizations-ace-mc.php`, `includes/`, `assets/`, `languages/`,
`readme.txt`, and `LICENSE` ship. Tests, stubs, tool configuration, and `.github/` do not ship.
Sites are single-site installs with a public front end (assumed). Multisite network behaviour is not
designed or tested (assumed).

## Principals

- P1 Site visitor: anyone on the internet, signed in or not. Controls: requests to the front end, the
  store locator search, and the REST API. Trusted for: nothing.
- P2 Signed-in user with a content role (customer, author, editor, shop manager, store locator editor).
  Controls: the content that their role may edit, such as store category names, store posts, and
  event venues, and the admin pages that their role may open. Trusted for: their own role's capabilities only.
- P3 Administrator (`manage_options`). Controls: the plugin's settings, including the geocoding API key.
  Trusted for: everything on the site, including running code.
- P4 Other plugins and the theme. Controls: the values of the filters and actions that this plugin
  shares (`wpsl_store_meta`, `wpsl_info_window_template`, `manage_users_columns`,
  `optimizations_ace_mc_store_category_label`, and others). Trusted for: everything; they run in the same process.
- P5 Google Maps Geocoding API: the remote service that receives server-side geocoding requests.
  Trusted for: receiving the server geocoding key.

## Assets

- A1 The server-side Google Maps geocoding API key: whoever has it can spend the owner's Google quota,
  within its IP restriction.
- A2 The front end that visitors see, in particular the store locator info window: a script that runs
  there runs in every visitor's browser, including administrators'.
- A3 The users list data that the plugin adds (order count, registration date): only users who may
  list users should see it.
- A4 The plugin's settings: a change turns features on or off and replaces the geocoding key.

## Wanted

- W1 A store category name, store field, or label that a P1 or P2 principal controls reaches the
  WP Store Locator info window template without escaping, so that a script runs in a visitor's browser. Where: S2.
  Why: A2, stored script execution that reaches administrators (assumed).
- W2 The geocoding key (A1) goes to any host other than Google's geocoding endpoint, or appears in page
  output, a REST response, a log, or an error that a non-administrator can read. Where: S1, S3. Why: A1 (assumed).
- W3 A principal below P3 changes the plugin's settings or reads the saved key. Where: S1. Why: A1, A4 (assumed).
- W4 The users list columns show order counts or registration dates to a user who may not list users,
  or print a value unescaped. Where: S4. Why: A3 (assumed).
- W5 The WP Store Locator "Disable REST API" option is on and the store post type is still reachable
  through the REST API. Where: S2. Why: a stated feature that visitors would otherwise bypass (assumed).

## Not wanted

## Validation

- V1 A finding names the principal, the request or hook that carries its input, and each function on the
  path from that input to the sink, with file and line.
- V2 A finding that depends on a capability check names the check that is missing, or the role that
  passes it and should not.
- V3 Behaviour can be checked with `composer test` (unit suite, WordPress stand-ins) and with the
  third-party suite in `tests/third-party/`, which the `wp-compatibility-test.yml` workflow runs against
  real WooCommerce, WP Store Locator, and The Events Calendar.

## Surfaces

### S1 Settings page and stored settings

- paths: `includes/class-optimizations-ace-mc-admin-page.php`, `includes/class-optimizations-ace-mc-settings.php`, `assets/css/*.css`
- reached by: P3; P2 by trying the page URL or `options.php`
- input: the submitted settings form (`optimizations_ace_mc_settings[...]`), and the stored option that
  `get_option` returns
- invariants:
  - I1 The settings page is added with `manage_options`, and `render` checks `manage_options` again before
    printing. Enforced: `includes/class-optimizations-ace-mc-admin-page.php` `add_admin_menu`, `render`.
  - I2 The form posts through the Settings API (`settings_fields` for the option group), so core's nonce and
    `options.php` capability check apply. Enforced: `includes/class-optimizations-ace-mc-admin-page.php` `render`.
  - I3 Every saved or loaded value is normalized: unknown keys are dropped, checkboxes become booleans,
    and the API key is trimmed and kept only when it matches `API_KEY_PATTERN`.
    Enforced: `includes/class-optimizations-ace-mc-settings.php` `sanitize_settings`, `normalize`, `api_key`.
  - I4 Field output is escaped: names and values with `esc_attr`, descriptions with `esc_html`.
    Enforced: `includes/class-optimizations-ace-mc-admin-page.php` `checkbox_field_callback`, `text_field_callback`.
  - I5 The admin stylesheet loads only on the plugin's own settings page.
    Enforced: `includes/class-optimizations-ace-mc-admin-page.php` `enqueue_admin_styles`.
- sinks: `update_option` through the Settings API; the settings form HTML.

### S2 WP Store Locator integration

- paths: `includes/class-optimizations-ace-mc-wpsl-optimizations.php`
- reached by: P1 (views the store locator), P2 (edits store category names), P4 (filters)
- input: store category term names; the info window template and store meta from WP Store Locator and other plugins;
  the category label filter
- invariants:
  - I6 Each category name is escaped with `esc_html` before it is joined into the `terms` store meta, because
    the template prints `terms` with the raw `<%= %>` tag.
    Enforced: `includes/class-optimizations-ace-mc-wpsl-optimizations.php` `add_store_categories_to_meta`.
  - I7 The category label is escaped with `esc_html` where it is put into the template.
    Enforced: `includes/class-optimizations-ace-mc-wpsl-optimizations.php` `customize_info_window_template`.
  - I8 With "Disable REST API" on, the store post type is registered with `show_in_rest` false.
    Enforced: `includes/class-optimizations-ace-mc-wpsl-optimizations.php` `disable_store_locator_rest_api`.
  - I9 WP Store Locator's store cache is flushed only from an admin request, and only when the category
    setting changes or is first saved. Enforced: `includes/class-optimizations-ace-mc-wpsl-optimizations.php`
    `register_hooks`, `flush_store_cache_on_change`, `flush_store_cache_on_first_save`.
- sinks: the Underscore.js info window template that every visitor's browser runs; the store post type's REST registration.

### S3 Server-side geocoding requests

- paths: `includes/class-optimizations-ace-mc-events-calendar-optimizations.php`
- reached by: P3 (saves the key); any code in the process that sends an HTTP request through the WordPress
  HTTP API, including requests that P1 or P2 can cause (assumed)
- input: the URL of every outgoing request made through the Requests library
- invariants:
  - I10 The key is added only to a URL that starts with `https://maps.googleapis.com/maps/api/geocode/`.
    Enforced: `includes/class-optimizations-ace-mc-events-calendar-optimizations.php` `use_server_geocoding_key`.
  - I11 The hook is added only when a key is saved.
    Enforced: `includes/class-optimizations-ace-mc-events-calendar-optimizations.php` `register_hooks`.
  - I17 The key is added only to a request that WordPress sends with `reject_unsafe_urls` false, and only once:
    a request for an untrusted URL (`wp_safe_remote_get()`, as for a pingback source) and a redirect go out without it.
    Enforced: `includes/class-optimizations-ace-mc-events-calendar-optimizations.php` `note_request_args`,
    `use_server_geocoding_key`.
- sinks: the URL of an outgoing HTTPS request.

### S4 Users list columns

- paths: `includes/class-optimizations-ace-mc-admin-optimizations.php`, `includes/class-optimizations-ace-mc-woocommerce-optimizations.php`
- reached by: users who can open `wp-admin/users.php` (core requires `list_users`; assumed, not enforced here);
  P4 through the shared column filters
- input: the user ID and column name from core's list table; the stored registration date; the site's date format
- invariants:
  - I12 Column values are escaped with `esc_html` before they are returned.
    Enforced: `includes/class-optimizations-ace-mc-admin-optimizations.php` `display_user_registration_date_column`;
    `includes/class-optimizations-ace-mc-woocommerce-optimizations.php` `display_user_order_count_column`.
  - I13 A column callback returns the earlier output unchanged for any column it does not own.
    Enforced: the same two methods.
- sinks: the users list table HTML.

### S5 Plugin loading and removal

- paths: `optimizations-ace-mc.php`, `includes/class-optimizations-ace-mc.php`
- reached by: WordPress core (load, uninstall); P3 (activates, deletes)
- input: none from users
- invariants:
  - I14 Each PHP file exits when loaded outside WordPress (`WPINC` not defined).
    Enforced: the guard at the top of `optimizations-ace-mc.php` and of each file in `includes/`.
  - I15 Deleting the plugin deletes its option. Enforced: `includes/class-optimizations-ace-mc-settings.php` `uninstall`.
  - I16 The coordinator cannot be cloned or unserialized. Enforced: `includes/class-optimizations-ace-mc.php`
    `__clone`, `__unserialize`.
- sinks: hook registration.

## Global invariants

- G1 The plugin reads no request data itself (`$_GET`, `$_POST`, `$_REQUEST`, `$_COOKIE`, `$_SERVER`).
  User input reaches it only through WordPress hooks and the Settings API. Enforced: no such read in `includes/` or
  `optimizations-ace-mc.php`.
- G2 Every option is off, and the key is empty, until an administrator saves the settings.
  Enforced: `includes/class-optimizations-ace-mc-settings.php` `DEFAULT_SETTINGS`.
