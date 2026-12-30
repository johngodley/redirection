<?php

namespace Redirection\Plugin;

use Redirection\Cache\Report;
use Redirection\Cache\Result;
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
		$last = Report::get_last();
		$settings = Settings::get();
		$problems = [];

		if ( ! $settings['cache_purge'] && count( $environment['detected'] ) > 0 ) {
			$problems[] = __( 'Clearing third-party caches is turned off in Redirection’s options.', 'redirection' );
		}

		foreach ( $last['results'] ?? [] as $result ) {
			if ( $result['status'] === Result::FAILED ) {
				/* translators: %s: cache name */
				$problems[] = sprintf( __( 'The last attempt to clear %s failed.', 'redirection' ), $result['name'] );
			}
		}

		foreach ( $environment['layers'] as $layer ) {
			$problems[] = $layer['name'] . ': ' . $layer['advice'];
		}

		$healthy = count( $problems ) === 0;
		$text = $healthy ? [ __( 'Redirection found no cache that it cannot clear.', 'redirection' ) ] : $problems;

		return [
			'label' => $healthy ? __( 'Redirect changes reach your caches', 'redirection' ) : __( 'Some caches may show old redirects', 'redirection' ),
			'status' => $healthy ? 'good' : 'recommended',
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
		$last = Report::get_last();
		$settings = Settings::get();
		$history = 'Never';

		if ( $last !== null ) {
			$results = array_map( fn( $result ) => $result['name'] . '=' . $result['status'], $last['results'] );
			$history = gmdate( 'c', $last['time'] ) . ' ' . ( $last['full'] ? 'full' : $last['urls'] . ' URLs' ) . ' ' . implode( ', ', $results );
		}

		$fields = [
			'cache_purge' => [ 'Clear third-party caches', $settings['cache_purge'] ? 'On' : 'Off' ],
			'detected' => [ 'Detected caches', implode( ', ', array_column( $environment['detected'], 'name' ) ) ],
			'layers' => [ 'Uncleared layers', implode( ', ', array_column( $environment['layers'], 'name' ) ) ],
			'redirect_cache' => [ 'HTTP cache header (hours)', (string) $settings['redirect_cache'] ],
			'object_cache' => [ 'Redirect object cache', ( $settings['cache_key'] > 0 ? 'On' : 'Off' ) . ( wp_using_ext_object_cache() ? ', persistent' : ', not persistent' ) ],
			'last' => [ 'Last purge', $history ],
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
