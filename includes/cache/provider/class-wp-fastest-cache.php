<?php

namespace Redirection\Cache\Provider;

use Redirection\Cache\Provider;

/**
 * WP Fastest Cache.
 */
class WpFastestCache extends Provider {
	public function get_id(): string {
		return 'wp-fastest-cache';
	}

	public function get_name(): string {
		return 'WP Fastest Cache';
	}

	public function is_active(): bool {
		return function_exists( 'wpfc_clear_all_cache' );
	}

	public function supports_url_purge(): bool {
		return true;
	}

	public function purge_all(): bool {
		if ( ! function_exists( 'wpfc_clear_all_cache' ) ) {
			return false;
		}

		// An array is only returned when clearing has been disabled
		return ! is_array( wpfc_clear_all_cache() );
	}

	public function purge_urls( array $urls ): bool {
		if ( ! has_action( 'wpfc_clear_cache_by_url' ) ) {
			return false;
		}

		foreach ( $urls as $url ) {
			do_action( 'wpfc_clear_cache_by_url', $url );
		}

		return true;
	}
}
