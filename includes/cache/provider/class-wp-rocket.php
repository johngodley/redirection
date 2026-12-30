<?php

namespace Redirection\Cache\Provider;

use Redirection\Cache\Provider;

/**
 * WP Rocket.
 */
class WpRocket extends Provider {
	public function get_id(): string {
		return 'wp-rocket';
	}

	public function get_name(): string {
		return 'WP Rocket';
	}

	public function is_active(): bool {
		return function_exists( 'rocket_clean_domain' );
	}

	public function purge_all(): void {
		if ( ! function_exists( 'rocket_clean_domain' ) ) {
			return;
		}

		rocket_clean_domain();
	}

	public function purge_urls( array $urls ): void {
		if ( ! function_exists( 'rocket_clean_files' ) ) {
			$this->purge_all();

			return;
		}

		rocket_clean_files( $urls );
	}
}
