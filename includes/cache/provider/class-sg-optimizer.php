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
		return function_exists( 'sg_cachepress_purge_cache' );
	}

	public function supports_url_purge(): bool {
		return true;
	}

	public function purge_all(): bool {
		if ( ! function_exists( 'sg_cachepress_purge_cache' ) ) {
			return false;
		}

		sg_cachepress_purge_cache();

		return true;
	}

	public function purge_urls( array $urls ): bool {
		if ( ! function_exists( 'sg_cachepress_purge_cache' ) ) {
			return false;
		}

		foreach ( $urls as $url ) {
			sg_cachepress_purge_cache( $url );
		}

		return true;
	}
}
