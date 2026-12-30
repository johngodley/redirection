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
	public function testMissingPluginIsInactiveAndFails() {
		$provider = new W3TotalCache();

		$this->assertFalse( $provider->is_active() );
		$this->assertFalse( $provider->purge_all() );
		$this->assertFalse( $provider->purge_urls( [ 'https://example.com/a' ] ) );
	}

	public function testPurgesPageCacheOnly() {
		Functions\expect( 'w3tc_flush_posts' )->once();
		Functions\expect( 'w3tc_flush_all' )->never();

		$this->assertTrue( ( new W3TotalCache() )->purge_all() );
	}

	public function testPurgesEachUrl() {
		Functions\expect( 'w3tc_flush_url' )->twice();

		$this->assertTrue( ( new W3TotalCache() )->purge_urls( [ 'https://example.com/a', 'https://example.com/a/' ] ) );
	}
}
