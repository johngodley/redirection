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

	public function supports_url_purge(): bool {
		return true;
	}

	public function purge_all(): bool {
		if ( class_exists( '\LiteSpeed\Purge' ) && is_callable( [ '\LiteSpeed\Purge', 'purge_all_lscache' ] ) ) {
			\LiteSpeed\Purge::purge_all_lscache();

			return true;
		}

		if ( ! has_action( 'litespeed_purge_all' ) ) {
			return false;
		}

		do_action( 'litespeed_purge_all' );

		return true;
	}

	public function purge_urls( array $urls ): bool {
		if ( ! class_exists( '\LiteSpeed\Purge' ) || ! is_callable( [ '\LiteSpeed\Purge', 'cls' ] ) ) {
			return false;
		}

		$purge = \LiteSpeed\Purge::cls();

		if ( ! is_object( $purge ) || ! is_callable( [ $purge, 'purge_url' ] ) ) {
			return false;
		}

		foreach ( $urls as $url ) {
			$purge->purge_url( $url, false, true );
		}

		return true;
	}
}
