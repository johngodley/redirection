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

	public function purge_all(): void {
		if ( ! function_exists( 'w3tc_flush_posts' ) ) {
			return;
		}

		w3tc_flush_posts();
	}

	public function purge_urls( array $urls ): void {
		if ( ! function_exists( 'w3tc_flush_url' ) ) {
			$this->purge_all();

			return;
		}

		foreach ( $urls as $url ) {
			w3tc_flush_url( $url );
		}
	}
}
