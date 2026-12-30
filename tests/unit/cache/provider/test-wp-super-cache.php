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
	public function testMissingPluginIsInactive() {
		$this->assertFalse( ( new WpSuperCache() )->is_active() );
	}

	public function testMultisitePurgesOnlyTheCurrentSite() {
		Functions\when( 'is_multisite' )->justReturn( true );
		Functions\when( 'get_current_blog_id' )->justReturn( 3 );
		Functions\expect( 'wp_cache_clear_cache' )->once()->with( 3 );

		$provider = new WpSuperCache();

		$this->assertTrue( $provider->is_active() );
		$provider->purge_all();
	}

	public function testUrlsArePurgedOnceWithTheHomeScheme() {
		Functions\when( 'get_option' )->justReturn( 'http://example.com' );
		Functions\when( 'set_url_scheme' )->alias(
			function ( $url, $scheme ) {
				return preg_replace( '@^https?@', $scheme, $url );
			}
		);
		Functions\expect( 'wpsc_delete_url_cache' )->once()->with( 'http://example.com/a/' );

		( new WpSuperCache() )->purge_urls( [ 'https://example.com/a', 'https://example.com/a/' ] );
	}

	public function testQueryStringPurgesEverything() {
		Functions\when( 'get_option' )->justReturn( 'https://example.com' );
		Functions\when( 'is_multisite' )->justReturn( false );
		Functions\expect( 'wpsc_delete_url_cache' )->never();
		Functions\expect( 'wp_cache_clear_cache' )->once()->with( 0 );

		( new WpSuperCache() )->purge_urls( [ 'https://example.com/a?b=1' ] );
	}
}
