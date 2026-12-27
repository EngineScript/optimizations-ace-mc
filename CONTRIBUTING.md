# Contributing to Optimizations ACE MC

Thank you for considering a contribution to Optimizations ACE MC. This guide keeps development, code quality, and review expectations aligned with this plugin.

## Code of Conduct

This project follows the [WordPress Community Code of Conduct](https://make.wordpress.org/handbook/community-code-of-conduct/). By participating, you are expected to uphold this code.

## Development Environment

### Requirements

- **PHP**: 8.3 or higher
- **WordPress**: 7.0 or higher
- **WooCommerce**: Required for WooCommerce-specific optimization behavior
- **WP Store Locator**: Optional; only needed for store locator optimization behavior
- **Composer**: For dependency management and quality tools
- **Node.js**: 22.22.2 or higher, for the JavaScript tests only
- **Git**: For version control

### Setup

1. Fork the repository on GitHub.
2. Clone your fork locally:

   ```bash
   git clone https://github.com/YOUR-USERNAME/optimizations-ace-mc.git
   cd optimizations-ace-mc
   ```

3. Install dependencies:

   ```bash
   composer install
   npm install
   ```

4. Create a feature branch:

   ```bash
   git checkout -b feature/your-feature-name
   ```

## Coding Standards

This project follows [WordPress Coding Standards](https://developer.wordpress.org/coding-standards/) for PHP, JavaScript, CSS, HTML, and accessibility.

Project-owned JavaScript should use modern ES2025+ syntax for the WordPress 7.0+ browser support baseline. Prefer native DOM APIs, `const`/`let`, arrow functions, optional chaining, nullish coalescing, template literals, and modules where appropriate. Use legacy JavaScript patterns only when a WordPress or WP Store Locator integration requires them.

### Key Principles

1. **Security First**: Validate and sanitize input, escape output, protect forms with nonces, and check capabilities before privileged actions.
2. **Performance**: Use WordPress caching mechanisms, avoid unnecessary database work, and enqueue assets only where needed.
3. **Internationalization**: Mark user-facing strings with WordPress i18n functions and use the `optimizations-ace-mc` text domain.
4. **Accessibility**: Use semantic markup and preserve keyboard and screen reader behavior in admin UI changes.

## Code Quality Tools

Run the main checks before submitting a pull request:

```bash
composer run phpcs
composer run phpstan
composer run phpmd
composer run psalm
composer test
npm test
```

`composer run check-all` runs the PHP checks in one go.

### Test Layers

- **Unit tests** (`tests/unit`, run by `composer test`): PHPUnit tests that run without WordPress. `tests/bootstrap.php` defines stand-ins for the WordPress, WooCommerce, and WP Store Locator functions the plugin calls.
- **WordPress integration tests**: the compatibility workflow writes this suite into `tests/integration` on the runner and runs it against real WordPress versions. It is not kept in the repository.
- **Third-party plugin tests** (`tests/third-party`): each option tested against the plugin it changes, at that plugin's current WordPress.org release: WooCommerce, WP Store Locator, and The Events Calendar. The compatibility workflow runs this suite in the same job, after the integration tests, on WordPress latest and nightly; current WooCommerce requires a newer WordPress than 7.0. It needs WordPress's test library, a database, and PHPUnit 9.6, so it does not run with `composer test`. When an option starts to depend on another plugin, add its tests here.
- **JavaScript tests** (`tests/js`, run by `npm test`): Node.js test runner tests for the piece the plugin adds to WP Store Locator's info window template. `tests/js/render-info-window.php` builds the template and the store data with the plugin's own filters; the tests compile the template with Underscore and read the result with jsdom. PHP must be on the `PATH`.
- **Mutation tests**: Infection changes the shipped PHP one piece at a time and runs the unit tests: a change that no test notices marks a gap. `composer mutation:changed` covers the lines your branch changes; `composer mutation` covers everything and takes about 1 minute. Run `composer mutation:changed` before you open a pull request that changes the plugin's PHP, and add a test for each gap it shows, or say in the pull request why it is harmless. They run locally only, not in CI, and the PHP ones need Docker: they run in a container on a copy of the repository, because changed code can write or delete at a wrong path.

## File Structure

```text
optimizations-ace-mc/
|-- optimizations-ace-mc.php            # Main plugin file
|-- includes/                           # Plugin PHP classes
|   |-- class-optimizations-ace-mc.php
|   |-- class-optimizations-ace-mc-admin-page.php
|   |-- class-optimizations-ace-mc-settings.php
|   |-- class-optimizations-ace-mc-admin-optimizations.php
|   |-- class-optimizations-ace-mc-woocommerce-optimizations.php
|   `-- class-optimizations-ace-mc-wpsl-optimizations.php
|-- assets/                             # Admin CSS
|-- languages/                          # Translation template
|   `-- optimizations-ace-mc.pot
|-- tests/
|   |-- bootstrap.php                   # WordPress stand-ins for the unit tests
|   |-- OamTestCase.php                 # Base class of the unit tests
|   |-- PluginFileLoadExtension.php     # PHPUnit extension for PluginFileLoadTest
|   |-- unit/                           # PHPUnit unit tests
|   |-- third-party/                    # Tests against WooCommerce, WP Store Locator, and The Events Calendar
|   `-- js/                             # JavaScript tests
|-- stubs/                              # Static-analysis stubs
|-- README.md                           # Project documentation
|-- readme.txt                          # Plugin readme; the only readme in the release package
|-- CHANGELOG.md                        # Version history
|-- CONTRIBUTING.md                     # This file
|-- SECURITY.md                         # Security policy
|-- LICENSE                             # GPL license
|-- composer.json                       # PHP dependencies and check scripts
|-- package.json                        # JavaScript test dependencies
|-- phpcs-wordpress.xml                 # PHPCS configuration (composer phpcs, CI)
|-- phpcs.xml                           # The part Codacy can run, generated from phpcs-wordpress.xml
|-- phpstan.neon                        # PHPStan configuration
|-- phpmd.xml                           # PHPMD configuration
|-- biome.json                          # Biome lint rules (npm run lint:biome, CI, Codacy)
|-- .pylintrc                           # Pylint checks for .github/scripts (CI, Codacy)
|-- bandit.yml                          # Bandit settings for .github/scripts (CI, Codacy)
|-- eslint.wordpress.config.mjs         # ESLint configuration (npm run lint:js, CI)
|-- eslint.config.mjs                   # Its settings without the WordPress standards, for Codacy
|-- stylelint-wordpress.json            # Stylelint configuration (npm run lint:css, CI)
|-- .stylelintrc.json                   # Its plain Stylelint rules, generated for Codacy
|-- psalm.xml                           # Psalm configuration
|-- phpunit.xml                         # PHPUnit configuration
|-- .distignore                         # Files left out of the release package
`-- .github/                            # GitHub workflows and templates
```

The release package holds the main plugin file, `readme.txt`, `LICENSE`, `includes/`, `assets/`, and `languages/`. When you add a top-level file or directory, add it to `.distignore` and `.gitattributes` unless it must ship; `.github/scripts/check-plugin-package.py` fails when the package lists disagree.

Codacy reads `phpcs.xml`, `phpmd.xml`, `eslint.config.mjs`, and `.stylelintrc.json`, but it installs no WordPress coding standards, no PHPCSExtra, no WordPress ESLint or Stylelint packages, and only PHPMD 2. Keep those files to what Codacy installs; the full configurations add the rest. After changing `phpcs-wordpress.xml` or `stylelint-wordpress.json`, or updating their packages, regenerate the Codacy copies with `python .github/scripts/codacy-configs.py phpcs` and `python .github/scripts/codacy-configs.py stylelint`. CI fails when they are out of date. Codacy also reads `biome.json`, `.pylintrc`, and `bandit.yml`, and CI runs Biome (`npm run lint:biome`), Pylint, and Bandit with the same files, so a pull request gets every check Codacy runs before Codacy does.

## Making Changes

### Before You Start

1. Check existing [issues](https://github.com/EngineScript/optimizations-ace-mc/issues) and [pull requests](https://github.com/EngineScript/optimizations-ace-mc/pulls).
2. Create an issue for significant behavior changes.
3. Follow the existing code patterns in the relevant `includes/` class.

### Code Requirements

- **Input validation**: Validate all user input before use.
- **Output escaping**: Use `esc_html()`, `esc_attr()`, `esc_url()`, or another context-appropriate escaping function.
- **Sanitization**: Use WordPress sanitizers such as `sanitize_text_field()`, `sanitize_textarea_field()`, and `absint()`.
- **Nonce verification**: Use WordPress nonces for forms and state-changing requests.
- **Capability checks**: Verify permissions with `current_user_can()`.
- **PHPDoc**: Add `@param`, `@return`, and `@since` tags for new public functions and methods.

### Example Function

```php
/**
 * Example function with proper documentation.
 *
 * @since 1.0.9
 * @param string $input User input to process.
 * @return string Sanitized output.
 */
function optimizations_ace_mc_example_function( string $input ): string {
    if ( ! current_user_can( 'manage_options' ) ) {
        return '';
    }

    $sanitized = sanitize_text_field( $input );

    return esc_html( $sanitized );
}
```

### Testing

1. **Manual testing**:

   - Test with WordPress 7.0 or higher.
   - Test with PHP 8.3 or higher.
   - Verify the settings screen at **Settings > ACE MC Optimizations**.
   - Verify WooCommerce user order count behavior when enabled.
   - Verify WP Store Locator category display and REST API behavior when enabled.
   - Verify the WordPress user registration date column when enabled.

2. **Automated testing**:

   - Run PHPCS for coding standards.
   - Run PHPStan and Psalm for static analysis.
   - Run PHPMD for code quality checks.
   - Run the PHPUnit unit tests with `composer test`.
   - Run the JavaScript tests with `npm test`.
   - Run the JavaScript, Markdown and CSS linters with `npm run lint:js`, `npm run lint:md` and `npm run lint:css`.
   - The lint job also runs yamllint, actionlint, zizmor, Ruff and mypy on the workflows and the scripts in `.github`; `tools/lint-requirements.txt` pins their versions and checksums.
   - The compatibility workflow on GitHub runs all of these, and the WordPress integration tests, on every push and pull request.

## Submitting Changes

### Pull Request Process

1. Create a feature branch:

   ```bash
   git checkout -b feature/description-of-change
   ```

2. Make your changes:

   - Follow WordPress coding standards.
   - Add or update tests where useful.
   - Update documentation when behavior changes.

3. Run checks:

   ```bash
   composer run check-all
   ```

4. Commit your changes:

   ```bash
   git add .
   git commit -m "fix: update optimization behavior"
   ```

5. Push and open a pull request:

   ```bash
   git push origin feature/description-of-change
   ```

### Commit Message Format

Use [Conventional Commits](https://conventionalcommits.org/):

- `feat:` New features
- `fix:` Bug fixes
- `docs:` Documentation changes
- `style:` Code style changes
- `refactor:` Code refactoring
- `test:` Test additions or changes
- `chore:` Maintenance tasks

## Pull Request Checklist

- [ ] Code follows WordPress coding standards
- [ ] Public functions and methods have useful PHPDoc
- [ ] Security best practices are implemented
- [ ] PHPCS, PHPStan, PHPMD, Psalm, PHPUnit, and JavaScript test checks pass
- [ ] Manual testing is complete
- [ ] Documentation is updated if needed
- [ ] CHANGELOG.md and readme.txt are updated if behavior changes

## Version Management

When releasing new versions, update these files:

- `optimizations-ace-mc.php` plugin header and the `OPTIMIZATIONS_ACE_MC_VERSION` constant
- `includes/` version-dependent UI copy if needed
- `README.md`, including the version badge
- `readme.txt` stable tag and changelog
- `CHANGELOG.md`
- `languages/optimizations-ace-mc.pot`

This project follows [Semantic Versioning](https://semver.org/):

- **MAJOR**: Breaking changes
- **MINOR**: New features
- **PATCH**: Bug fixes

## Translation Template

Use the literal `optimizations-ace-mc` text domain for user-facing strings. Add translator comments for placeholders, use numbered placeholders when there is more than one, and escape translated text for its output context.

The translation template, `languages/optimizations-ace-mc.pot`, is generated locally and committed; no workflow regenerates it. Before committing a change to a shipped PHP or JavaScript file, run this from the repository root with WP-CLI's `i18n` command available:

```bash
composer make-pot
```

The script scans the shipped PHP and JavaScript files and names the GitHub issue tracker as the template's bug report address. When only the creation date would change, it puts the committed template back, so it is safe to run every time. Review message text, source references, translator notes, and plural forms in the generated diff, and commit the template with the change. A POT is a translation template; it does not provide a translated interface.

## Support Channels

- **Issues**: [GitHub Issues](https://github.com/EngineScript/optimizations-ace-mc/issues)
- **Security**: Report security issues privately through the [vulnerability report form](https://github.com/EngineScript/optimizations-ace-mc/security/advisories/new); see [SECURITY.md](SECURITY.md)

## Resources

- [WordPress Plugin Handbook](https://developer.wordpress.org/plugins/)
- [WordPress Coding Standards](https://developer.wordpress.org/coding-standards/)
- [WordPress Security Guidelines](https://developer.wordpress.org/plugins/security/)
- [OWASP Top 10](https://owasp.org/www-project-top-ten/)
- [PHP_CodeSniffer](https://github.com/squizlabs/PHP_CodeSniffer)
- [PHPStan](https://phpstan.org/)
- [WordPress Plugin Check](https://wordpress.org/plugins/plugin-check/)

## License

By contributing to Optimizations ACE MC, you agree that your contributions will be licensed under [GPL-3.0-or-later](LICENSE).
