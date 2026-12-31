<?php

namespace Redirection\Cache;

/**
 * Cache provider interface.
 */
abstract class Provider {
	/**
	 * Get the provider ID.
	 */
	abstract public function get_id(): string;

	/**
	 * Get the display name.
	 */
	abstract public function get_name(): string;

	/**
	 * Check whether the provider is active.
	 */
	abstract public function is_active(): bool;

	/**
	 * Check whether the cache is present, but has been told not to purge.
	 */
	public function is_purge_disabled(): bool {
		return false;
	}

	/**
	 * Purge all cached content.
	 */
	abstract public function purge_all(): void;

	/**
	 * Purge specific URLs. Caches that can't do this purge everything.
	 *
	 * @param string[] $urls Absolute URLs.
	 */
	public function purge_urls( array $urls ): void {
		$this->purge_all();
	}
}
