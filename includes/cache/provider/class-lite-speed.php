<?php

namespace Redirection\Cache\Provider;

use Redirection\Cache\Provider;

/**
 * LiteSpeed Cache.
 */
class LiteSpeed extends Provider {
	public function get_id(): string {
		return 'litespeed';
	}

	public function get_name(): string {
		return 'LiteSpeed Cache';
	}

	public function is_active(): bool {
		return defined( 'LSCWP_V' );
	}

	public function purge_all(): void {
		if ( class_exists( '\LiteSpeed\Purge' ) && is_callable( [ '\LiteSpeed\Purge', 'purge_all_lscache' ] ) ) {
			\LiteSpeed\Purge::purge_all_lscache();

			return;
		}

		do_action( 'litespeed_purge_all' );
	}

	public function purge_urls( array $urls ): void {
		if ( ! class_exists( '\LiteSpeed\Purge' ) || ! is_callable( [ '\LiteSpeed\Purge', 'cls' ] ) ) {
			$this->purge_all();

			return;
		}

		$purge = \LiteSpeed\Purge::cls();

		if ( ! is_object( $purge ) || ! is_callable( [ $purge, 'purge_url' ] ) ) {
			$this->purge_all();

			return;
		}

		foreach ( $urls as $url ) {
			$purge->purge_url( $url, false, true );
		}
	}
}
