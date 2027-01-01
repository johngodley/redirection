<?php
/*
Plugin Name: Redirection
Plugin URI: https://redirection.me/
Description: Manage all your 301 redirects and monitor 404 errors
Version: 5.11.0
Author: John Godley
Text Domain: redirection
Requires PHP: 7.4
Requires at least: 6.8
============================================================================================================
For full license details see license.txt
============================================================================================================
*/

define( 'REDIRECTION_DB_VERSION', '4.2' );     // DB schema version. Only change if DB needs changing
define( 'REDIRECTION_FILE', __FILE__ );
define( 'REDIRECTION_VERSION', '5.11.0' );
define( 'REDIRECTION_MIN_WP', '6.8' );

if ( ! defined( 'REDIRECTION_FLYING_SOLO' ) ) {
	define( 'REDIRECTION_FLYING_SOLO', apply_filters( 'redirection_flying_solo', true ) );
}

// This file must support PHP < 7.4 so as not to crash
if ( version_compare( phpversion(), '7.4' ) < 0 ) {
	add_filter( 'plugin_action_links_' . basename( dirname( REDIRECTION_FILE ) ) . '/' . basename( REDIRECTION_FILE ), 'red_deprecated_php' );

	/**
	 * @param array<string> $links
	 * @return array<string>
	 */
	function red_deprecated_php( array $links ): array {
		/* translators: 1: server PHP version. 2: required PHP version. */
		array_unshift( $links, '<a href="https://redirection.me/support/problems/php-version/" style="color: red; text-decoration: underline">' . sprintf( __( 'Disabled! Detected PHP %1$s, need PHP %2$s+', 'redirection' ), phpversion(), '7.4' ) . '</a>' );
		return $links;
	}

	return;
}

/**
 * Autoload a namespaced class from a plugin directory.
 *
 * @param string $requested_class Requested class name.
 * @param string $prefix Namespace prefix.
 * @param string $base_dir Base directory.
 * @return void
 */
function redirection_autoload_namespace( $requested_class, $prefix, $base_dir ) {
	if ( strncmp( $prefix, $requested_class, strlen( $prefix ) ) !== 0 ) {
		return;
	}

	$relative_class = substr( $requested_class, strlen( $prefix ) );
	if ( $relative_class === '' ) {
		return;
	}

	$normalize = static function ( $value ) {
		$value = preg_replace( '/(?<!^)[A-Z]/', '-$0', $value );

		if ( ! is_string( $value ) ) {
			return '';
		}

		return str_replace( '_', '-', strtolower( $value ) );
	};

	$segments = explode( '\\', $relative_class );
	$class_name = array_pop( $segments );
	if ( ! is_string( $class_name ) || $class_name === '' ) {
		return;
	}

	if ( count( $segments ) > 0 ) {
		$base_dir .= implode( '/', array_map( $normalize, $segments ) ) . '/';
	}

	$path = $base_dir . 'class-' . $normalize( $class_name ) . '.php';

	if ( file_exists( $path ) ) {
		require_once $path;
	}
}

/**
 * Autoload namespaced Redirection classes from the includes directory.
 *
 * @param string $requested_class Requested class name.
 * @return void
 */
function redirection_autoload( $requested_class ) {
	redirection_autoload_namespace( $requested_class, 'Redirection\\', __DIR__ . '/includes/' );
}

spl_autoload_register( 'redirection_autoload' );

/**
 * Refactor mode - using autoloading for all classes under includes/ - is now the only supported
 * runtime mode. The REDIRECTION_REFACTOR constant is no longer read. The pre-refactor files
 * (models/, redirection-admin.php, redirection-front.php, redirection-cli.php,
 * redirection-settings.php) are left in place for reference but are no longer reachable.
 *
 * @return bool
 */
function red_is_refactor_enabled() {
	return true;
}

if ( red_is_refactor_enabled() ) {
	require_once __DIR__ . '/redirection-refactor.php';
} else {
	require_once __DIR__ . '/redirection-settings.php';
	require_once __DIR__ . '/models/options.php';
	require_once __DIR__ . '/models/redirect/redirect.php';
	require_once __DIR__ . '/models/url/url.php';
	require_once __DIR__ . '/models/regex.php';
	require_once __DIR__ . '/models/module.php';
	require_once __DIR__ . '/models/log/log.php';
	require_once __DIR__ . '/models/flusher.php';
	require_once __DIR__ . '/models/match.php';
	require_once __DIR__ . '/models/action.php';
	require_once __DIR__ . '/models/request.php';
	require_once __DIR__ . '/models/header.php';
	require_once __DIR__ . '/models/group.php';
}

/**
 * Clear PHP opcache when plugin is updated. This is to help with mid-update errors.
 *
 * @param object $upgrader The upgrader object.
 * @param array{action: string, type: string, plugin?: string, plugins?: string[]} $options The upgrade options.
 * @return void
 */
function redirection_clear_opcache_on_upgrade( $upgrader, $options ) {
	if ( $options['action'] !== 'update' || $options['type'] !== 'plugin' ) {
		return;
	}

	$plugin_basename = plugin_basename( REDIRECTION_FILE );
	$plugins = isset( $options['plugins'] ) && is_array( $options['plugins'] ) ? $options['plugins'] : [];

	if ( isset( $options['plugin'] ) && is_string( $options['plugin'] ) ) {
		$plugins[] = $options['plugin'];
	}

	if ( ! in_array( $plugin_basename, $plugins, true ) ) {
		return;
	}

	if ( function_exists( 'opcache_reset' ) ) {
		// Suppress warnings if opcache_reset is restricted by server configuration
		@opcache_reset(); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
	}
}

add_action( 'upgrader_process_complete', 'redirection_clear_opcache_on_upgrade', 10, 2 );

/**
 * @return bool
 */
function red_is_wpcli() {
	if ( defined( 'WP_CLI' ) && WP_CLI ) {
		return true;
	}

	return false;
}

/**
 * Detect a plain PHP CLI context (e.g., a cron script that loads wp-load.php
 * directly). Distinct from red_is_wpcli(), which is only true under WP-CLI.
 * Used to skip front-end redirect enforcement that would otherwise call die()
 * and silently terminate the CLI process.
 *
 * WordPress Playground also reports the `cli` SAPI for web requests, so those
 * are not treated as CLI.
 *
 * @return bool
 */
function red_is_cli() {
	$is_web_wasm = isset( $_SERVER['SERVER_SOFTWARE'], $_SERVER['REQUEST_METHOD'] ) && $_SERVER['SERVER_SOFTWARE'] === 'PHP.wasm';

	return PHP_SAPI === 'cli' && ! $is_web_wasm;
}

/**
 * @return bool
 */
function red_is_admin() {
	if ( is_admin() ) {
		return true;
	}

	return false;
}

/**
 * @return void
 */
function red_start_rest() {
	if ( red_is_refactor_enabled() ) {
		Redirection\Api\Api::init();
		Redirection\Plugin\Admin::init();
		remove_action( 'rest_api_init', 'red_start_rest' );
		return;
	}

	require_once __DIR__ . '/redirection-admin.php';
	Redirection\Api\Api::init();
	Redirection_Admin::init();

	remove_action( 'rest_api_init', 'red_start_rest' );
}

/**
 * @return void
 */
function redirection_locale() {
	load_plugin_textdomain( 'redirection', false, dirname( plugin_basename( REDIRECTION_FILE ) ) . '/locale/' );
}

if ( red_is_refactor_enabled() ) {
	if ( red_is_admin() || red_is_wpcli() ) {
		register_activation_hook( REDIRECTION_FILE, [ Redirection\Plugin\Admin::class, 'plugin_activated' ] );

		// @phpstan-ignore return.void
		add_action( 'init', [ Redirection\Plugin\Admin::class, 'init' ] );
	} else {
		// @phpstan-ignore return.void
		add_action( 'plugins_loaded', [ Redirection\Plugin\Front::class, 'init' ] );
	}

	if ( red_is_wpcli() ) {
		WP_CLI::add_command( 'redirection', Redirection\Plugin\Cli::class );

		add_action(
			Redirection\Plugin\Flusher::DELETE_HOOK,
			function () {
				$flusher = new Redirection\Plugin\Flusher();
				$flusher->flush();
			}
		);
	}
} elseif ( red_is_admin() || red_is_wpcli() ) {
	require_once __DIR__ . '/redirection-admin.php';
} else {
	require_once __DIR__ . '/redirection-front.php';
}

if ( ! red_is_refactor_enabled() && red_is_wpcli() ) {
	require_once __DIR__ . '/redirection-cli.php';
}

add_action( 'rest_api_init', 'red_start_rest' );
// These only run on WordPress 6.9+, and only when something uses abilities
add_action( 'wp_abilities_api_categories_init', [ Redirection\Ability\Registry::class, 'register_category' ] );
add_action( 'wp_abilities_api_init', [ Redirection\Ability\Registry::class, 'register' ] );
// Cron requests don't load the admin side, so this is registered for every request
add_action( Redirection\Cache\Invalidator::HOOK, [ Redirection\Cache\Invalidator::class, 'run' ] );
add_action( 'init', 'redirection_locale' );
