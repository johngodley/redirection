<?php

namespace Redirection\Cache\Provider;

use Redirection\Cache\Provider;

/**
 * Kinsta.
 */
class Kinsta extends Provider {
	public function get_id(): string {
		return 'kinsta';
	}

	public function get_name(): string {
		return 'Kinsta';
	}

	public function is_active(): bool {
		return $this->get_purge() !== null && ! $this->is_purge_disabled();
	}

	public function is_purge_disabled(): bool {
		return $this->get_purge() !== null && function_exists( 'Kinsta\KMP\is_autopurge_enabled' ) && ! \Kinsta\KMP\is_autopurge_enabled();
	}

	public function purge_all(): void {
		$purge = $this->get_purge();

		// Only the page cache. `purge_complete_caches` also empties the object cache, and runs once per request
		if ( $purge !== null && method_exists( $purge, 'purge_complete_site_cache' ) ) {
			$purge->purge_complete_site_cache();
		}
	}

	public function purge_urls( array $urls ): void {
		$purge = $this->get_purge();

		if ( $purge === null || ! method_exists( $purge, 'send_cache_purge_request' ) || empty( $purge->kinsta_cache->config['immediate_path'] ) ) {
			$this->purge_all();

			return;
		}

		$body = [];

		foreach ( array_values( $urls ) as $index => $url ) {
			$body[ 'single|redirection-' . $index ] = (string) preg_replace( '@^https?://@i', '', $url );
		}

		$purge->send_cache_purge_request( $purge->kinsta_cache->config['immediate_path'], $body );
	}

	/**
	 * @return object|null
	 */
	private function get_purge() {
		global $kinsta_muplugin;

		return is_object( $kinsta_muplugin->kinsta_cache_purge ?? null ) ? $kinsta_muplugin->kinsta_cache_purge : null;
	}
}
