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

	public function purge_all(): bool {
		if ( ! class_exists( '\WpeCommon' ) || ! is_callable( [ '\WpeCommon', 'purge_varnish_cache' ] ) ) {
			return false;
		}

		\WpeCommon::purge_varnish_cache();

		return true;
	}
}
