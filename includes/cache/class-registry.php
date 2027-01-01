<?php

namespace Redirection\Cache;

/**
 * Manage cache providers.
 */
class Registry {
	/**
	 * @var Provider[]|null
	 */
	private static $providers = null;

	/**
	 * Get all providers.
	 *
	 * @return Provider[]
	 */
	public static function get_all(): array {
		if ( self::$providers === null ) {
			$providers = apply_filters( 'redirection_cache_providers', self::get_default() );

			self::$providers = is_array( $providers )
				? array_values(
					array_filter(
						$providers,
						function ( $provider ) {
							return $provider instanceof Provider;
						}
					)
				)
				: [];
		}

		return self::$providers;
	}

	/**
	 * Get the built-in providers.
	 *
	 * @return Provider[]
	 */
	private static function get_default(): array {
		return [
			new Provider\WpRocket(),
			new Provider\LiteSpeed(),
			new Provider\W3TotalCache(),
			new Provider\WpSuperCache(),
			new Provider\WpFastestCache(),
			new Provider\SgOptimizer(),
			new Provider\CacheEnabler(),
			new Provider\Breeze(),
			new Provider\NginxHelper(),
			new Provider\WpEngine(),
			new Provider\Kinsta(),
		];
	}

	/**
	 * Get active providers.
	 *
	 * @return Provider[]
	 */
	public static function get_active(): array {
		$active = [];

		foreach ( self::get_all() as $provider ) {
			try {
				if ( $provider->is_active() ) {
					$active[] = $provider;
				}
			} catch ( \Throwable $e ) {
				unset( $e );
			}
		}

		return $active;
	}

	/**
	 * Set resolved providers.
	 *
	 * @param Provider[]|null $providers Providers.
	 */
	public static function set_providers( ?array $providers ): void {
		self::$providers = $providers;
	}
}
