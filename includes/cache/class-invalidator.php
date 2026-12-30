<?php

namespace Redirection\Cache;

use Redirection\Settings\Settings;

/**
 * Queue and dispatch cache invalidations.
 */
class Invalidator {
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

	/**
	 * @var array{urls: string[], full: bool}|null
	 */
	private $dispatched = null;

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
	 * What the last `flush()` sent to the caches, or null if it sent nothing.
	 *
	 * @return array{urls: string[], full: bool}|null
	 */
	public function get_dispatched(): ?array {
		return $this->dispatched;
	}

	/** @return Result[] */
	public function flush(): array {
		$this->dispatched = null;

		if ( ! $this->queued ) {
			return [];
		}

		$urls = array_values( $this->urls );
		$full = $this->full || count( $urls ) === 0 || count( $urls ) > self::MAX_URLS;

		$this->urls = [];
		$this->full = false;
		$this->queued = false;

		if ( ! $this->is_enabled() ) {
			return [];
		}

		$this->dispatched = [
			'urls' => $full ? [] : $urls,
			'full' => $full,
		];

		$results = [];

		try {
			foreach ( Registry::get_active() as $provider ) {
				$results[] = $this->purge( $provider, $urls, $full );
			}
		} catch ( \Throwable $e ) {
			unset( $e );
		}

		try {
			( new Generic() )->flush( $full ? [] : $urls, $full );
		} catch ( \Throwable $e ) {
			unset( $e );
		}

		return $results;
	}

	/**
	 * @param string[] $urls URLs to purge.
	 */
	private function purge( Provider $provider, array $urls, bool $full ): Result {
		try {
			if ( $full || ! $provider->supports_url_purge() ) {
				return new Result( $provider, $provider->purge_all() ? Result::PURGED_ALL : Result::FAILED );
			}

			return new Result(
				$provider,
				$provider->purge_urls( $urls ) ? Result::PURGED_URLS : Result::FAILED,
				$urls
			);
		} catch ( \Throwable $e ) {
			return new Result( $provider, Result::FAILED );
		}
	}
}
