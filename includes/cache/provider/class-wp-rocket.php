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

		// Cleaning the home page as a file would delete the whole cache directory
		if ( function_exists( 'rocket_clean_home' ) ) {
			$home = untrailingslashit( (string) wp_parse_url( home_url(), PHP_URL_PATH ) );
			$others = array_values(
				array_filter( $urls, fn( $url ) => untrailingslashit( (string) wp_parse_url( $url, PHP_URL_PATH ) ) !== $home )
			);

			if ( count( $others ) !== count( $urls ) ) {
				rocket_clean_home();
				$urls = $others;
			}
		}

		if ( count( $urls ) > 0 ) {
			rocket_clean_files( $urls );
		}
	}
}
