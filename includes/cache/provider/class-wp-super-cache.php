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

	public function purge_all(): void {
		if ( ! function_exists( 'wp_cache_clear_cache' ) ) {
			return;
		}

		wp_cache_clear_cache( is_multisite() ? get_current_blog_id() : 0 );
	}

	public function purge_urls( array $urls ): void {
		if ( ! function_exists( 'wpsc_delete_url_cache' ) ) {
			$this->purge_all();

			return;
		}

		// WP Super Cache finds the files by removing the home URL, so the scheme must match
		$scheme = wp_parse_url( get_option( 'home' ), PHP_URL_SCHEME );
		$scheme = is_string( $scheme ) ? $scheme : null;
		$slashed = [];

		foreach ( $urls as $url ) {
			// WP Super Cache cannot delete a single URL with a query string
			if ( strpos( $url, '?' ) !== false ) {
				$this->purge_all();

				return;
			}

			$slashed[] = rtrim( set_url_scheme( $url, $scheme ), '/' ) . '/';
		}

		foreach ( array_unique( $slashed ) as $url ) {
			wpsc_delete_url_cache( $url );
		}
	}
}
