<?php

namespace Redirection\Cache\Provider;

use Redirection\Cache\Provider;

/**
 * WP Engine.
 */
class WpEngine extends Provider {
	public function get_id(): string {
		return 'wp-engine';
	}

	public function get_name(): string {
		return 'WP Engine';
	}

	public function is_active(): bool {
		return class_exists( '\WpeCommon' ) && is_callable( [ '\WpeCommon', 'purge_varnish_cache' ] );
	}

	public function purge_all(): void {
		if ( ! class_exists( '\WpeCommon' ) || ! is_callable( [ '\WpeCommon', 'purge_varnish_cache' ] ) ) {
			return;
		}

		// Forced, as WP Engine otherwise ignores anything after the third purge in a request, and cron runs many events in one
		\WpeCommon::purge_varnish_cache( null, true );

		// The network cache, which can hold pages. Cleared after Varnish so it doesn't refill with an old page
		if ( is_callable( [ '\WpeCommon', 'clear_cdn_cache' ] ) ) {
			\WpeCommon::clear_cdn_cache();
		}
	}
}
