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
		if ( $this->get_purge() === null ) {
			return false;
		}

		return ! function_exists( 'Kinsta\KMP\is_autopurge_enabled' ) || \Kinsta\KMP\is_autopurge_enabled();
	}

	public function supports_url_purge(): bool {
		return true;
	}

	public function purge_all(): bool {
		$purge = $this->get_purge();

		if ( $purge === null || ! method_exists( $purge, 'purge_complete_caches' ) ) {
			return false;
		}

		$purge->purge_complete_caches();

		return true;
	}

	public function purge_urls( array $urls ): bool {
		$purge = $this->get_purge();

		if ( $purge === null || ! method_exists( $purge, 'send_cache_purge_request' ) || empty( $purge->kinsta_cache->config['immediate_path'] ) ) {
			return false;
		}

		$body = [];

		foreach ( array_values( $urls ) as $index => $url ) {
			$body[ 'single|redirection-' . $index ] = (string) preg_replace( '@^https?://@i', '', $url );
		}

		$response = $purge->send_cache_purge_request( $purge->kinsta_cache->config['immediate_path'], $body );

		return $response['error_code'] === 0 && $response['response_code'] >= 200 && $response['response_code'] < 300;
	}

	/**
	 * @return object|null
	 */
	private function get_purge() {
		global $kinsta_muplugin;

		return is_object( $kinsta_muplugin->kinsta_cache_purge ?? null ) ? $kinsta_muplugin->kinsta_cache_purge : null;
	}
}
