<?php

require_once PLUGIN_PATH . '/includes/cache/class-provider.php';
require_once PLUGIN_PATH . '/includes/cache/provider/class-wp-engine.php';

use Redirection\Cache\Provider\WpEngine;

/**
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
class CacheProviderWpEngineTest extends TestCase {
	public function testMissingPluginIsInactiveAndFails() {
		$provider = new WpEngine();

		$this->assertFalse( $provider->is_active() );
		$this->assertFalse( $provider->purge_all() );
	}

	public function testPurgesVarnish() {
		require __DIR__ . '/stub-wp-engine.php';

		$provider = new WpEngine();

		$this->assertFalse( $provider->supports_url_purge() );
		$this->assertTrue( $provider->purge_all() );
		$this->assertSame( 1, WpeCommon::$purges );
	}
}
