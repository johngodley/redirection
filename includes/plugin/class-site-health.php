<?php

namespace Redirection\Plugin;

use Redirection\Cache\Report;
use Redirection\Settings\Settings;

/**
 * Report cache state in Site Health.
 */
class SiteHealth {
	public static function init(): void {
		$health = new SiteHealth();

		add_filter( 'site_status_tests', [ $health, 'register_test' ] );
		add_filter( 'debug_information', [ $health, 'debug_information' ] );
	}

	/**
	 * @param array<string, array<string, mixed>> $tests Registered tests.
	 * @return array<string, array<string, mixed>>
	 */
	public function register_test( array $tests ): array {
		$tests['direct']['redirection_caches'] = [
			'label' => __( 'Redirection caches', 'redirection' ),
			'test' => [ $this, 'test_caches' ],
		];

		return $tests;
	}

	/**
	 * @return array<string, mixed>
	 */
	public function test_caches(): array {
		$environment = Report::get_environment();
		$settings = Settings::get();
		$text = [];

		if ( ! $settings['cache_purge'] && count( $environment['detected'] ) > 0 ) {
			$text[] = __( 'Clearing third-party caches is turned off in Redirection’s options.', 'redirection' );
		}

		foreach ( $environment['disabled'] as $name ) {
			/* translators: %s: cache name */
			$text[] = sprintf( __( 'Cache purging is turned off for %s, so Redirection will not clear it.', 'redirection' ), $name );
		}

		// Shown for information. The site owner can't make these go away, so they aren't a problem to fix
		foreach ( $environment['layers'] as $layer ) {
			$text[] = $layer['name'] . ': ' . $layer['advice'];
		}

		if ( count( $text ) > 0 ) {
			$label = __( 'Some caches may need to be cleared by hand', 'redirection' );
		} else {
			$label = __( 'Redirect changes reach your caches', 'redirection' );
			$text[] = __( 'Redirection found no cache that it cannot clear.', 'redirection' );
		}

		return [
			'label' => $label,
			// Clearing is off by default while in beta, so having it off isn't something to fix
			'status' => 'good',
			'badge' => [
				'label' => __( 'Performance', 'redirection' ),
				'color' => 'blue',
			],
			'description' => implode( '', array_map( fn( $line ) => '<p>' . esc_html( $line ) . '</p>', $text ) ),
			'test' => 'redirection_caches',
		];
	}

	/**
	 * Debug details are pasted into support requests, so they are not translated and contain no URLs.
	 *
	 * @param array<string, mixed> $info Debug sections.
	 * @return array<string, mixed>
	 */
	public function debug_information( array $info ): array {
		$environment = Report::get_environment();
		$settings = Settings::get();
		$fields = [
			'cache_purge' => [ 'Clear third-party caches', $settings['cache_purge'] ? 'On' : 'Off' ],
			'detected' => [ 'Detected caches', implode( ', ', array_column( $environment['detected'], 'name' ) ) ],
			'disabled' => [ 'Caches with purging off', implode( ', ', $environment['disabled'] ) ],
			'layers' => [ 'Uncleared layers', implode( ', ', array_column( $environment['layers'], 'name' ) ) ],
			'redirect_cache' => [ 'HTTP cache header (hours)', (string) $settings['redirect_cache'] ],
			'object_cache' => [ 'Redirect object cache', ( $settings['cache_key'] > 0 ? 'On' : 'Off' ) . ( wp_using_ext_object_cache() ? ', persistent' : ', not persistent' ) ],
			'wp_cron' => [ 'WP-Cron', defined( 'DISABLE_WP_CRON' ) && DISABLE_WP_CRON ? 'Disabled' : 'Enabled' ],
		];

		$info['redirection-cache'] = [
			'label' => 'Redirection caches',
			'fields' => array_map(
				fn( $field ) => [
					'label' => $field[0],
					'value' => $field[1],
				],
				$fields
			),
		];

		return $info;
	}
}
