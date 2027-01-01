<?php

require_once PLUGIN_PATH . '/includes/cache/class-provider.php';

use Redirection\Cache\Provider;

/**
 * Cache provider test double.
 */
class Redirection_Cache_Fake_Provider extends Provider {
	/** @var string[]|null */
	public $purged_urls = null;

	/** @var bool */
	public $purged_all = false;

	private $id;
	private $active;
	private $url_purge;
	private $throws;

	public function __construct( string $id, bool $active = true, bool $url_purge = true, bool $throws = false ) {
		$this->id = $id;
		$this->active = $active;
		$this->url_purge = $url_purge;
		$this->throws = $throws;
	}

	public function get_id(): string {
		return $this->id;
	}

	public function get_name(): string {
		return 'Fake ' . $this->id;
	}

	public function is_active(): bool {
		return $this->active;
	}

	public function purge_urls( array $urls ): void {
		if ( ! $this->url_purge ) {
			parent::purge_urls( $urls );

			return;
		}

		if ( $this->throws ) {
			throw new \RuntimeException( 'boom' );
		}

		$this->purged_urls = $urls;
	}

	public function purge_all(): void {
		if ( $this->throws ) {
			throw new \RuntimeException( 'boom' );
		}

		$this->purged_all = true;
	}
}
