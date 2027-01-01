<?php

require_once PLUGIN_PATH . '/includes/cache/class-provider.php';
require_once PLUGIN_PATH . '/includes/cache/provider/class-w3-total-cache.php';

use Redirection\Cache\Provider\W3TotalCache;
use Brain\Monkey\Functions;

/**
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
class CacheProviderW3TotalCacheTest extends TestCase {
	public function testMissingPluginIsInactive() {
		$this->assertFalse( ( new W3TotalCache() )->is_active() );
	}

	public function testPurgesAll() {
		Functions\expect( 'w3tc_flush_posts' )->once();

		$provider = new W3TotalCache();

		$this->assertTrue( $provider->is_active() );
		$provider->purge_all();
	}

	public function testPurgesEachUrl() {
		Functions\expect( 'w3tc_flush_url' )->once()->with( 'https://example.com/a' );
		Functions\expect( 'w3tc_flush_url' )->once()->with( 'https://example.com/b' );

		( new W3TotalCache() )->purge_urls( [ 'https://example.com/a', 'https://example.com/b' ] );
	}
}
