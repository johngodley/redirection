<?php

namespace Redirection\Cache\Provider;

use Redirection\Cache\Provider;

/**
 * Cache Enabler.
 */
class CacheEnabler extends Provider {
	public function get_id(): string {
		return 'cache-enabler';
	}

	public function get_name(): string {
		return 'Cache Enabler';
	}

	public function is_active(): bool {
		return (bool) has_action( 'cache_enabler_clear_site_cache' );
	}

	public function supports_url_purge(): bool {
		return true;
	}

	public function purge_all(): bool {
		if ( ! has_action( 'cache_enabler_clear_site_cache' ) ) {
			return false;
		}

		do_action( 'cache_enabler_clear_site_cache' );

		return true;
	}

	public function purge_urls( array $urls ): bool {
		if ( ! has_action( 'cache_enabler_clear_page_cache_by_url' ) ) {
			return false;
		}

		foreach ( $urls as $url ) {
			do_action( 'cache_enabler_clear_page_cache_by_url', $url );
		}

		return true;
	}
}
