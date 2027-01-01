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

	public function purge_all(): void {
		do_action( 'cache_enabler_clear_site_cache' );
	}

	public function purge_urls( array $urls ): void {
		if ( ! has_action( 'cache_enabler_clear_page_cache_by_url' ) ) {
			$this->purge_all();

			return;
		}

		foreach ( $urls as $url ) {
			do_action( 'cache_enabler_clear_page_cache_by_url', $url );
		}
	}
}
