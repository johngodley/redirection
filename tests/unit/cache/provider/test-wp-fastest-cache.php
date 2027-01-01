<?php

require_once PLUGIN_PATH . '/includes/cache/class-provider.php';
require_once PLUGIN_PATH . '/includes/cache/provider/class-wp-fastest-cache.php';

use Redirection\Cache\Provider\WpFastestCache;
use Brain\Monkey\Actions;
use Brain\Monkey\Functions;

/**
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
class CacheProviderWpFastestCacheTest extends TestCase {
	public function testMissingPluginIsInactive() {
		$this->assertFalse( ( new WpFastestCache() )->is_active() );
	}

	public function testPurgesAll() {
		Functions\expect( 'wpfc_clear_all_cache' )->once();

		$provider = new WpFastestCache();

		$this->assertTrue( $provider->is_active() );
		$provider->purge_all();
	}

	public function testPurgesEachUrl() {
		Functions\when( 'get_option' )->justReturn( false );
		Functions\expect( 'wpfc_clear_all_cache' )->never();
		add_action( 'wpfc_clear_cache_by_url', '__return_true' );
		Actions\expectDone( 'wpfc_clear_cache_by_url' )->once()->with( 'https://example.com/a' );
		Actions\expectDone( 'wpfc_clear_cache_by_url' )->once()->with( 'https://example.com/b' );

		( new WpFastestCache() )->purge_urls( [ 'https://example.com/a', 'https://example.com/b' ] );
	}

	public function testVersionWithoutUrlPurgeClearsEverything() {
		Functions\expect( 'wpfc_clear_all_cache' )->once();

		( new WpFastestCache() )->purge_urls( [ 'https://example.com/a' ] );
	}

	/**
	 * @dataProvider unsafeUrls
	 */
	public function testUrlThatCannotBePurgedClearsEverything( $url, $varnish ) {
		Functions\when( 'get_option' )->justReturn( $varnish );
		Functions\expect( 'wpfc_clear_all_cache' )->once();
		add_action( 'wpfc_clear_cache_by_url', '__return_true' );
		Actions\expectDone( 'wpfc_clear_cache_by_url' )->never();

		( new WpFastestCache() )->purge_urls( [ 'https://example.com/ok', $url ] );
	}

	public function unsafeUrls() {
		return [
			'query' => [ 'https://example.com/a?b=1', false ],
			'dots' => [ 'https://example.com/coming-soon...', false ],
			'encoded dots' => [ 'https://example.com/a%2E%2e', false ],
			'feed' => [ 'https://example.com/feed/', false ],
			'comment feed' => [ 'https://example.com/post/feed/atom', false ],
			'xml' => [ 'https://example.com/sitemap.xml', false ],
			'varnish' => [ 'https://example.com/a', [ 'server' => '127.0.0.1' ] ],
		];
	}
}
