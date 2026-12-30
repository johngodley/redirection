<?php

namespace Redirection\Cache\Provider;

use Redirection\Cache\Provider;

/**
 * Nginx Helper.
 */
class NginxHelper extends Provider {
	public function get_id(): string {
		return 'nginx-helper';
	}

	public function get_name(): string {
		return 'Nginx Helper';
	}

	public function is_active(): bool {
		global $nginx_helper_admin, $nginx_purger;

		return is_object( $nginx_purger ) && ! empty( $nginx_helper_admin->options['enable_purge'] );
	}

	public function purge_all(): void {
		do_action( 'rt_nginx_helper_purge_all' );
	}

	public function purge_urls( array $urls ): void {
		global $nginx_purger;

		if ( ! is_object( $nginx_purger ) || ! method_exists( $nginx_purger, 'purge_url' ) ) {
			$this->purge_all();

			return;
		}

		// Some of its purge methods drop the query string
		foreach ( $urls as $url ) {
			if ( strpos( $url, '?' ) !== false ) {
				$this->purge_all();

				return;
			}
		}

		foreach ( $urls as $url ) {
			$nginx_purger->purge_url( $url, false );
		}
	}
}
