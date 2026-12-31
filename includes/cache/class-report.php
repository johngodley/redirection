<?php

namespace Redirection\Cache;

/**
 * Describe the caches on this site.
 */
class Report {
	/**
	 * Schedule a purge of anything queued, and describe it.
	 *
	 * @return array<string, mixed>|null
	 */
	public static function dispatch(): ?array {
		$scheduled = Invalidator::init()->dispatch();

		if ( $scheduled === null ) {
			return null;
		}

		$environment = self::get_environment();

		return [
			'caches' => $environment['detected'],
			'layers' => $environment['layers'],
			'urls' => $scheduled['urls'],
			'full' => $scheduled['full'],
		];
	}

	/**
	 * Get the names of caches that are present, but have been told not to purge.
	 *
	 * @return list<string>
	 */
	public static function get_disabled(): array {
		$disabled = [];

		try {
			foreach ( Registry::get_all() as $provider ) {
				if ( $provider->is_purge_disabled() ) {
					$disabled[] = $provider->get_name();
				}
			}
		} catch ( \Throwable $e ) {
			unset( $e );
		}

		return $disabled;
	}

	/**
	 * @return array{detected: list<array{id: string, name: string}>, layers: list<array{id: string, name: string, advice: string}>}
	 */
	public static function get_environment(): array {
		$detected = [];
		$layers = [];

		// Third-party providers must not break saving a redirect
		try {
			foreach ( Registry::get_active() as $provider ) {
				$detected[] = [
					'id' => $provider->get_id(),
					'name' => $provider->get_name(),
				];
			}

			$layers = Edge::get_uncovered( array_column( $detected, 'id' ) );
		} catch ( \Throwable $e ) {
			unset( $e );
		}

		return [
			'detected' => $detected,
			'layers' => $layers,
		];
	}
}
