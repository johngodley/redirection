<?php

namespace Redirection\Cache\Provider;

use Redirection\Cache\Provider;

/**
 * W3 Total Cache.
 */
class W3TotalCache extends Provider {
	public function get_id(): string {
		return 'w3-total-cache';
	}

	public function get_name(): string {
		return 'W3 Total Cache';
	}

	public function is_active(): bool {
		return function_exists( 'w3tc_flush_posts' );
	}

	public function supports_url_purge(): bool {
		return true;
	}

	public function purge_all(): bool {
		if ( ! function_exists( 'w3tc_flush_posts' ) ) {
			return false;
		}

		w3tc_flush_posts();

		return true;
	}

	public function purge_urls( array $urls ): bool {
		if ( ! function_exists( 'w3tc_flush_url' ) ) {
			return false;
		}

		foreach ( $urls as $url ) {
			w3tc_flush_url( $url );
		}

		return true;
	}
}
