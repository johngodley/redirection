<?php

namespace Redirection\Cache;

/**
 * Describe the caches on this site and what happened to them.
 */
class Report {
	const OPTION = 'redirection_cache_last';

	/**
	 * Purge anything queued, record the outcome, and describe it.
	 *
	 * @return array<string, mixed>|null
	 */
	public static function dispatch(): ?array {
		$invalidator = Invalidator::init();
		$results = $invalidator->flush();
		$dispatched = $invalidator->get_dispatched();

		if ( $dispatched === null ) {
			return null;
		}

		$summary = [];
		$cleared = [];

		foreach ( $results as $result ) {
			$json = $result->to_json();
			$summary[] = [
				'id' => $json['id'],
				'name' => $json['name'],
				'status' => $json['status'],
			];

			if ( $result->get_status() !== Result::FAILED ) {
				$cleared[] = $result->get_id();
			}
		}

		update_option(
			self::OPTION,
			[
				'time' => time(),
				'full' => $dispatched['full'],
				'urls' => count( $dispatched['urls'] ),
				'results' => $summary,
			],
			false
		);

		return [
			'results' => $summary,
			'layers' => Edge::get_uncovered( $cleared ),
			'urls' => $dispatched['urls'],
			'full' => $dispatched['full'],
		];
	}

	/**
	 * @return array{detected: list<array{id: string, name: string}>, layers: list<array{id: string, name: string, advice: string}>}
	 */
	public static function get_environment(): array {
		$detected = [];

		foreach ( Registry::get_active() as $provider ) {
			$detected[] = [
				'id' => $provider->get_id(),
				'name' => $provider->get_name(),
			];
		}

		return [
			'detected' => $detected,
			'layers' => Edge::get_uncovered( array_column( $detected, 'id' ) ),
		];
	}

	/**
	 * @return array<string, mixed>|null
	 */
	public static function get_last(): ?array {
		$last = get_option( self::OPTION );

		return is_array( $last ) ? $last : null;
	}
}
