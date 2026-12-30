<?php

require_once PLUGIN_PATH . '/includes/cache/class-provider.php';
require_once PLUGIN_PATH . '/includes/cache/provider/class-cache-enabler.php';

use Redirection\Cache\Provider\CacheEnabler;
use Brain\Monkey\Actions;

/**
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
class CacheProviderCacheEnablerTest extends TestCase {
	public function testMissingPluginIsInactive() {
		$this->assertFalse( ( new CacheEnabler() )->is_active() );
	}

	public function testPurgesAll() {
		add_action( 'cache_enabler_clear_site_cache', '__return_true' );
		Actions\expectDone( 'cache_enabler_clear_site_cache' )->once();

		$provider = new CacheEnabler();

		$this->assertTrue( $provider->is_active() );
		$provider->purge_all();
	}

	public function testPurgesEachUrl() {
		add_action( 'cache_enabler_clear_page_cache_by_url', '__return_true' );
		Actions\expectDone( 'cache_enabler_clear_page_cache_by_url' )->once()->with( 'https://example.com/a' );
		Actions\expectDone( 'cache_enabler_clear_page_cache_by_url' )->once()->with( 'https://example.com/b' );

		( new CacheEnabler() )->purge_urls( [ 'https://example.com/a', 'https://example.com/b' ] );
	}
}
