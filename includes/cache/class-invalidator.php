<?php

namespace Redirection\Cache;

use Redirection\Settings\Settings;

/**
 * Queue cache invalidations, and purge them in the background through WP-Cron.
 */
class Invalidator {
	/**
	 * Cron hook that runs a purge.
	 */
	const HOOK = 'redirection_cache_purge';

	/**
	 * Maximum URLs before a full purge.
	 */
	const MAX_URLS = 20;

	/**
	 * @var Invalidator|null
	 */
	private static $instance = null;

	/**
	 * @var string[]
	 */
	private $urls = [];

	/**
	 * @var boolean
	 */
	private $full = false;

	/**
	 * @var boolean
	 */
	private $queued = false;

	/**
	 * @var boolean|null
	 */
	private $enabled = null;

	public static function init(): Invalidator {
		if ( self::$instance === null ) {
			self::$instance = new Invalidator();
		}

		return self::$instance;
	}

	public static function reset(): void {
		self::$instance = null;
	}

	/**
	 * @param boolean|null $enabled Override, or null to read the setting.
	 */
	public function set_enabled( $enabled ): void {
		$this->enabled = $enabled;
	}

	public function queue_url( string $source ): void {
		$this->queued = true;

		if ( $this->full ) {
			return;
		}

		$variants = $this->get_url_variants( $source );

		if ( count( $variants ) === 0 ) {
			$this->full = true;

			return;
		}

		foreach ( $variants as $url ) {
			$this->urls[ $url ] = $url;
		}

		if ( count( $this->urls ) > self::MAX_URLS ) {
			$this->full = true;
		}
	}

	public function queue_full(): void {
		$this->queued = true;
		$this->full = true;
	}

	/**
	 * Get the absolute URLs a source could be cached under: with and without a trailing slash, and with either case of percent-encoding.
	 *
	 * @return string[]
	 */
	private function get_url_variants( string $source ): array {
		if ( trim( $source ) === '' ) {
			return [];
		}

		// Only a scheme makes a source absolute. A source such as `//page` is a path
		if ( preg_match( '@^(https?://[^/?#]+)(.*)$@is', $source, $matches ) === 1 ) {
			$origin = $matches[1];
			$source = $matches[2];
		} else {
			$origin = $this->get_home_origin();
		}

		if ( substr( $source, 0, 1 ) !== '/' ) {
			$source = '/' . $source;
		}

		$parts = explode( '?', $this->encode( $source ), 2 );
		$path = $parts[0];
		$query = isset( $parts[1] ) ? '?' . $parts[1] : '';
		$paths = [ $path ];

		if ( strpos( $source, '#' ) === false ) {
			$paths[] = substr( $path, -1 ) === '/' ? substr( $path, 0, -1 ) : $path . '/';
		}

		$urls = [];

		foreach ( $paths as $path ) {
			$urls[] = $origin . $path . $query;

			// WordPress permalinks use lowercase encoding, while browsers use uppercase
			$urls[] = $origin . $this->lowercase_encoding( $path . $query );
		}

		return array_values( array_unique( $urls ) );
	}

	/**
	 * Percent-encode anything not valid in a URL. Sources are stored decoded, but are requested, and so cached, encoded.
	 */
	private function encode( string $url ): string {
		return (string) preg_replace_callback(
			'/%(?![0-9a-f]{2})|[^a-z0-9\-._~!$&\'()*+,;=:@\/?#%]/i',
			static function ( $matches ) {
				return rawurlencode( $matches[0] );
			},
			$url
		);
	}

	private function lowercase_encoding( string $url ): string {
		return (string) preg_replace_callback(
			'/%[0-9a-f]{2}/i',
			static function ( $matches ) {
				return strtolower( $matches[0] );
			},
			$url
		);
	}

	/**
	 * Get the home URL without a path. A redirect source is relative to the domain, and already includes any subdirectory.
	 */
	private function get_home_origin(): string {
		return (string) preg_replace( '@^(https?://[^/?#]+).*$@i', '$1', home_url() );
	}

	private function is_enabled(): bool {
		if ( $this->enabled !== null ) {
			return $this->enabled;
		}

		$settings = Settings::get();

		return ! empty( $settings['cache_purge'] );
	}

	/**
	 * Schedule a purge of anything queued. Nothing waits for it, unless it can't be scheduled, when it happens now.
	 *
	 * @return array{urls: string[], full: bool}|null What was scheduled, or null if nothing was.
	 */
	public function dispatch(): ?array {
		if ( ! $this->queued ) {
			return null;
		}

		$urls = array_values( $this->urls );
		$full = $this->full || count( $urls ) === 0 || count( $urls ) > self::MAX_URLS;

		$this->urls = [];
		$this->full = false;
		$this->queued = false;

		if ( ! $this->is_enabled() ) {
			return null;
		}

		if ( $full ) {
			$urls = [];
		}

		try {
			$scheduled = wp_schedule_single_event( time(), self::HOOK, [ $urls ], true );

			// An identical pending event is refused, and will do the same work
			$accepted = $scheduled === true || ( $scheduled instanceof \WP_Error && $scheduled->get_error_code() === 'duplicate_event' );
		} catch ( \Throwable $e ) {
			$accepted = false;
		}

		// Purge now rather than lose the change
		if ( ! $accepted ) {
			self::run( $urls );

			return null;
		}

		try {
			$this->start_cron();
		} catch ( \Throwable $e ) {
			// The event is scheduled, and will run with the next cron
			unset( $e );
		}

		return [
			'urls' => $urls,
			'full' => $full,
		];
	}

	/**
	 * Start WP-Cron now, rather than waiting for the next visitor. This doesn't wait for a response.
	 */
	private function start_cron(): void {
		// The site runs cron itself, or cron is started by redirecting the current page
		if ( ( defined( 'DISABLE_WP_CRON' ) && DISABLE_WP_CRON ) || ( defined( 'ALTERNATE_WP_CRON' ) && ALTERNATE_WP_CRON ) ) {
			return;
		}

		spawn_cron();
	}

	/**
	 * Purge the caches. Runs in the background.
	 *
	 * @param string[] $urls URLs to purge, or empty to purge everything.
	 */
	public static function run( array $urls = [] ): void {
		$full = count( $urls ) === 0;

		// The provider list is filtered by third parties, and failing to build it must not stop the generic flush
		try {
			foreach ( Registry::get_active() as $provider ) {
				try {
					if ( $full ) {
						$provider->purge_all();
					} else {
						$provider->purge_urls( $urls );
					}
				} catch ( \Throwable $e ) {
					// One cache failing must not stop the others
					unset( $e );
				}
			}
		} catch ( \Throwable $e ) {
			unset( $e );
		}

		try {
			( new Generic() )->flush( $urls, $full );
		} catch ( \Throwable $e ) {
			unset( $e );
		}
	}
}
