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
	public function testMissingPluginIsInactiveAndFails() {
		$provider = new WpFastestCache();

		$this->assertFalse( $provider->is_active() );
		$this->assertFalse( $provider->purge_all() );
		$this->assertFalse( $provider->purge_urls( [ 'https://example.com/a' ] ) );
	}

	public function testPurgesAll() {
		Functions\expect( 'wpfc_clear_all_cache' )->once()->andReturn( null );

		$this->assertTrue( ( new WpFastestCache() )->purge_all() );
	}

	public function testDisabledClearingIsAFailure() {
		Functions\when( 'wpfc_clear_all_cache' )->justReturn( [ 'success' => false ] );

		$this->assertFalse( ( new WpFastestCache() )->purge_all() );
	}

	public function testPurgesEachUrl() {
		add_action( 'wpfc_clear_cache_by_url', '__return_true' );
		Actions\expectDone( 'wpfc_clear_cache_by_url' )->once()->with( 'https://example.com/a' );

		$this->assertTrue( ( new WpFastestCache() )->purge_urls( [ 'https://example.com/a' ] ) );
	}
}
