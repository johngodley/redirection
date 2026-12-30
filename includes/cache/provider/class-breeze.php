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

	public function supports_url_purge(): bool {
		return true;
	}

	public function purge_all(): bool {
		if ( ! class_exists( '\Breeze_PurgeCache' ) || ! is_callable( [ '\Breeze_PurgeCache', 'breeze_cache_flush' ] ) ) {
			return false;
		}

		\Breeze_PurgeCache::breeze_cache_flush( false, false, true );

		if ( has_action( 'breeze_clear_varnish' ) ) {
			do_action( 'breeze_clear_varnish' );
		}

		if ( class_exists( '\Breeze_CloudFlare_Helper' ) && is_callable( [ '\Breeze_CloudFlare_Helper', 'reset_all_cache' ] ) ) {
			\Breeze_CloudFlare_Helper::reset_all_cache( [ home_url( '/' ) ] );
		}

		return true;
	}

	public function purge_urls( array $urls ): bool {
		if ( ! function_exists( 'breeze_varnish_purge_cache' ) ) {
			return false;
		}

		foreach ( $urls as $url ) {
			breeze_varnish_purge_cache( $url );
		}

		if ( class_exists( '\Breeze_CloudFlare_Helper' ) && is_callable( [ '\Breeze_CloudFlare_Helper', 'purge_cloudflare_cache_urls' ] ) ) {
			\Breeze_CloudFlare_Helper::purge_cloudflare_cache_urls( $urls );
		}

		return true;
	}
}
