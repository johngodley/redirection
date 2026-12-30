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

	public function supports_url_purge(): bool {
		return true;
	}

	public function purge_all(): bool {
		if ( ! has_action( 'rt_nginx_helper_purge_all' ) ) {
			return false;
		}

		do_action( 'rt_nginx_helper_purge_all' );

		return true;
	}

	public function purge_urls( array $urls ): bool {
		global $nginx_purger;

		if ( ! is_object( $nginx_purger ) || ! method_exists( $nginx_purger, 'purge_url' ) ) {
			return false;
		}

		foreach ( $urls as $url ) {
			$nginx_purger->purge_url( $url, false );
		}

		return true;
	}
}
