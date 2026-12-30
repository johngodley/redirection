<?php

require_once PLUGIN_PATH . '/includes/cache/class-provider.php';
require_once PLUGIN_PATH . '/includes/cache/provider/class-wp-rocket.php';

use Redirection\Cache\Provider\WpRocket;
use Brain\Monkey\Functions;

/**
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
class CacheProviderWpRocketTest extends TestCase {
	public function testMissingPluginIsInactiveAndFails() {
		$provider = new WpRocket();

		$this->assertFalse( $provider->is_active() );
		$this->assertFalse( $provider->purge_all() );
		$this->assertFalse( $provider->purge_urls( [ 'https://example.com/a' ] ) );
	}

	public function testPurgesAll() {
		Functions\expect( 'rocket_clean_domain' )->once()->withNoArgs();

		$this->assertTrue( ( new WpRocket() )->purge_all() );
	}

	public function testPurgesUrls() {
		$urls = [ 'https://example.com/a', 'https://example.com/a/' ];
		Functions\expect( 'rocket_clean_files' )->once()->with( $urls );

		$this->assertTrue( ( new WpRocket() )->purge_urls( $urls ) );
	}

	public function testFullPurgeDuringImportIsAFailure() {
		Functions\when( 'rocket_is_importing' )->justReturn( true );
		Functions\expect( 'rocket_clean_domain' )->never();

		$this->assertFalse( ( new WpRocket() )->purge_all() );
	}
}
