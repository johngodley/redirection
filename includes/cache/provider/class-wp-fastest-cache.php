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

	public function purge_all(): void {
		if ( ! function_exists( 'wpfc_clear_all_cache' ) ) {
			return;
		}

		wpfc_clear_all_cache();
	}

	public function purge_urls( array $urls ): void {
		// Versions before 1.5.2 have no URL purge, and a URL purge leaves Varnish untouched
		if ( ! has_action( 'wpfc_clear_cache_by_url' ) || ! empty( get_option( 'WpFastestCacheVarnish' ) ) ) {
			$this->purge_all();

			return;
		}

		foreach ( $urls as $url ) {
			// Query strings are ignored, and it ends the request for anything that looks like directory traversal
			if ( strpos( $url, '?' ) !== false || strpos( rawurldecode( $url ), '..' ) !== false ) {
				$this->purge_all();

				return;
			}
		}

		foreach ( $urls as $url ) {
			do_action( 'wpfc_clear_cache_by_url', $url );
		}
	}
}
