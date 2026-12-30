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

	public function supports_url_purge(): bool {
		return true;
	}

	public function purge_all(): bool {
		if ( ! function_exists( 'rocket_clean_domain' ) ) {
			return false;
		}

		// WP Rocket silently skips this during an import
		if ( function_exists( 'rocket_is_importing' ) && rocket_is_importing() ) {
			return false;
		}

		rocket_clean_domain();

		return true;
	}

	public function purge_urls( array $urls ): bool {
		if ( ! function_exists( 'rocket_clean_files' ) ) {
			return false;
		}

		rocket_clean_files( $urls );

		return true;
	}
}
