<?php

namespace Redirection\Cache\Provider;

use Redirection\Cache\Provider;

/**
 * Breeze.
 */
class Breeze extends Provider {
	public function get_id(): string {
		return 'breeze';
	}

	public function get_name(): string {
		return 'Breeze';
	}

	public function is_active(): bool {
		return class_exists( '\Breeze_PurgeCache' );
	}

	public function purge_all(): void {
		if ( ! class_exists( '\Breeze_PurgeCache' ) || ! is_callable( [ '\Breeze_PurgeCache', 'breeze_cache_flush' ] ) ) {
			return;
		}

		\Breeze_PurgeCache::breeze_cache_flush( false, false, true );

		if ( has_action( 'breeze_clear_varnish' ) ) {
			do_action( 'breeze_clear_varnish' );
		}

		if ( class_exists( '\Breeze_CloudFlare_Helper' ) && is_callable( [ '\Breeze_CloudFlare_Helper', 'reset_all_cache' ] ) ) {
			\Breeze_CloudFlare_Helper::reset_all_cache( [ home_url( '/' ) ] );
		}
	}

	public function purge_urls( array $urls ): void {
		if ( ! function_exists( 'breeze_varnish_purge_cache' ) ) {
			$this->purge_all();

			return;
		}

		foreach ( $urls as $url ) {
			breeze_varnish_purge_cache( $url );
		}

		if ( class_exists( '\Breeze_CloudFlare_Helper' ) && is_callable( [ '\Breeze_CloudFlare_Helper', 'purge_cloudflare_cache_urls' ] ) ) {
			\Breeze_CloudFlare_Helper::purge_cloudflare_cache_urls( $urls );
		}
	}
}
