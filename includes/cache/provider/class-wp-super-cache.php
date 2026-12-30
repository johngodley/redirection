<?php

namespace Redirection\Cache\Provider;

use Redirection\Cache\Provider;

/**
 * WP Super Cache.
 */
class WpSuperCache extends Provider {
	public function get_id(): string {
		return 'wp-super-cache';
	}

	public function get_name(): string {
		return 'WP Super Cache';
	}

	public function is_active(): bool {
		return function_exists( 'wp_cache_clear_cache' );
	}

	public function supports_url_purge(): bool {
		return true;
	}

	public function purge_all(): bool {
		if ( ! function_exists( 'wp_cache_clear_cache' ) ) {
			return false;
		}

		wp_cache_clear_cache( is_multisite() ? get_current_blog_id() : 0 );

		return true;
	}

	public function purge_urls( array $urls ): bool {
		if ( ! function_exists( 'wpsc_delete_url_cache' ) ) {
			return false;
		}

		$slashed = [];

		foreach ( $urls as $url ) {
			// WP Super Cache cannot delete a single URL with a query string
			if ( strpos( $url, '?' ) !== false ) {
				return $this->purge_all();
			}

			$slashed[] = rtrim( $url, '/' ) . '/';
		}

		$result = true;

		foreach ( array_unique( $slashed ) as $url ) {
			$result = wpsc_delete_url_cache( $url ) && $result;
		}

		return $result;
	}
}
