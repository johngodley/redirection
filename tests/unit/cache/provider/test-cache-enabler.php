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
	public function testMissingPluginIsInactiveAndFails() {
		$provider = new CacheEnabler();

		$this->assertFalse( $provider->is_active() );
		$this->assertFalse( $provider->purge_all() );
		$this->assertFalse( $provider->purge_urls( [ 'https://example.com/a' ] ) );
	}

	public function testPurgesTheCurrentSite() {
		add_action( 'cache_enabler_clear_site_cache', '__return_true' );
		Actions\expectDone( 'cache_enabler_clear_site_cache' )->once();

		$this->assertTrue( ( new CacheEnabler() )->purge_all() );
	}

	public function testPurgesEachUrl() {
		add_action( 'cache_enabler_clear_page_cache_by_url', '__return_true' );
		Actions\expectDone( 'cache_enabler_clear_page_cache_by_url' )->once()->with( 'https://example.com/a' );

		$this->assertTrue( ( new CacheEnabler() )->purge_urls( [ 'https://example.com/a' ] ) );
	}
}
