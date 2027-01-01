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
		} else {
			do_action( 'litespeed_purge_all' );
		}

		$this->deliver_queued_purge();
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

		$this->deliver_queued_purge();
	}

	/**
	 * A purge is a response header, which cron can't send. Before 7.9.5 it waits in a queue for the next request, so make one.
	 */
	private function deliver_queued_purge(): void {
		if ( ! wp_doing_cron() || ! defined( 'LSCWP_V' ) || version_compare( LSCWP_V, '7.9.5', '>=' ) ) {
			return;
		}

		wp_remote_post(
			admin_url( 'admin-ajax.php' ),
			[
				'blocking' => false,
				'timeout' => 0.01,
				'sslverify' => apply_filters( 'https_local_ssl_verify', false ),
			]
		);
	}
}
