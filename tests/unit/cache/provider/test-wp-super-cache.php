<?php

require_once PLUGIN_PATH . '/includes/cache/class-provider.php';
require_once PLUGIN_PATH . '/includes/cache/provider/class-wp-super-cache.php';

use Redirection\Cache\Provider\WpSuperCache;
use Brain\Monkey\Functions;

/**
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
class CacheProviderWpSuperCacheTest extends TestCase {
	public function testMissingPluginIsInactiveAndFails() {
		$provider = new WpSuperCache();

		$this->assertFalse( $provider->is_active() );
		$this->assertFalse( $provider->purge_all() );
		$this->assertFalse( $provider->purge_urls( [ 'https://example.com/a' ] ) );
	}

	public function testMultisitePurgesOnlyTheCurrentSite() {
		Functions\when( 'is_multisite' )->justReturn( true );
		Functions\when( 'get_current_blog_id' )->justReturn( 3 );
		Functions\expect( 'wp_cache_clear_cache' )->once()->with( 3 );

		$this->assertTrue( ( new WpSuperCache() )->purge_all() );
	}

	public function testSlashedAndUnslashedUrlsArePurgedOnce() {
		Functions\expect( 'wpsc_delete_url_cache' )->once()->with( 'https://example.com/a/' )->andReturn( true );

		$this->assertTrue( ( new WpSuperCache() )->purge_urls( [ 'https://example.com/a', 'https://example.com/a/' ] ) );
	}

	public function testQueryStringPurgesEverything() {
		Functions\when( 'is_multisite' )->justReturn( false );
		Functions\expect( 'wpsc_delete_url_cache' )->never();
		Functions\expect( 'wp_cache_clear_cache' )->once()->with( 0 );

		$this->assertTrue( ( new WpSuperCache() )->purge_urls( [ 'https://example.com/a?b=1' ] ) );
	}
}
