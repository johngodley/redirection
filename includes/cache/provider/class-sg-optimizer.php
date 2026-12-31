<?php

namespace Redirection\Cache\Provider;

use Redirection\Cache\Provider;

/**
 * SiteGround Speed Optimizer.
 */
class SgOptimizer extends Provider {
	public function get_id(): string {
		return 'sg-optimizer';
	}

	public function get_name(): string {
		return 'SiteGround Speed Optimizer';
	}

	public function is_active(): bool {
		// Both of its page caches can be off, such as when it's only used to optimise images
		return function_exists( 'sg_cachepress_purge_cache' )
			&& ( ! empty( get_option( 'siteground_optimizer_enable_cache' ) ) || ! empty( get_option( 'siteground_optimizer_file_caching' ) ) );
	}

	public function purge_all(): void {
		if ( ! function_exists( 'sg_cachepress_purge_cache' ) ) {
			return;
		}

		// Without a URL it purges the main site's, which on a subdirectory multisite is every site
		sg_cachepress_purge_cache( home_url( '/' ) );
	}

	public function purge_urls( array $urls ): void {
		// It refuses to purge a URL from its file cache during cron, which is when this runs
		if ( ! empty( get_option( 'siteground_optimizer_file_caching' ) ) ) {
			$this->purge_all();

			return;
		}

		$home_path = wp_parse_url( home_url( '/' ), PHP_URL_PATH );

		foreach ( $urls as $url ) {
			$parts = wp_parse_url( $url );

			// SiteGround ignores a query string on the home page
			if ( isset( $parts['query'] ) && ( $parts['path'] ?? '/' ) === $home_path ) {
				$this->purge_all();

				return;
			}
		}

		if ( ! function_exists( 'sg_cachepress_purge_cache' ) ) {
			return;
		}

		foreach ( $urls as $url ) {
			sg_cachepress_purge_cache( $url );
		}
	}
}
