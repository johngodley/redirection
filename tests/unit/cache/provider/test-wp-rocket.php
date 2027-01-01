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
	public function testMissingPluginIsInactive() {
		$this->assertFalse( ( new WpRocket() )->is_active() );
	}

	public function testPurgesAll() {
		Functions\expect( 'rocket_clean_domain' )->once();

		$provider = new WpRocket();

		$this->assertTrue( $provider->is_active() );
		$provider->purge_all();
	}

	public function testPurgesUrlsTogether() {
		Functions\when( 'home_url' )->justReturn( 'https://example.com' );
		Functions\when( 'untrailingslashit' )->alias( fn( $value ) => rtrim( $value, '/' ) );
		Functions\expect( 'rocket_clean_files' )->once()->with( [ 'https://example.com/a', 'https://example.com/b' ] );

		( new WpRocket() )->purge_urls( [ 'https://example.com/a', 'https://example.com/b' ] );
	}

	public function testHomePageIsNotPurgedAsAFile() {
		Functions\when( 'home_url' )->justReturn( 'https://example.com' );
		Functions\when( 'untrailingslashit' )->alias( fn( $value ) => rtrim( $value, '/' ) );
		Functions\expect( 'rocket_clean_home' )->once();
		Functions\expect( 'rocket_clean_files' )->once()->with( [ 'https://example.com/a' ] );

		( new WpRocket() )->purge_urls( [ 'https://example.com/', 'https://example.com', 'https://example.com/a' ] );
	}
}
