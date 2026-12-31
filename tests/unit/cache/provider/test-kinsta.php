<?php

require_once PLUGIN_PATH . '/includes/cache/class-provider.php';
require_once PLUGIN_PATH . '/includes/cache/provider/class-kinsta.php';

use Redirection\Cache\Provider\Kinsta;
use Brain\Monkey\Functions;

/**
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
class CacheProviderKinstaTest extends TestCase {
	private function install() {
		$purge = new class() {
			public $kinsta_cache;
			public $requests = [];
			public $full = 0;

			public function purge_complete_site_cache() {
				$this->full++;
			}

			public function send_cache_purge_request( $endpoint, $body ) {
				$this->requests[] = [ $endpoint, $body ];

			}
		};
		$purge->kinsta_cache = (object) [ 'config' => [ 'immediate_path' => 'https://localhost/immediate' ] ];
		$GLOBALS['kinsta_muplugin'] = (object) [ 'kinsta_cache_purge' => $purge ];

		return $purge;
	}

	public function testMissingPluginIsInactive() {
		$this->assertFalse( ( new Kinsta() )->is_active() );
	}

	public function testDisabledAutopurgeIsInactive() {
		$this->install();
		Functions\when( 'Kinsta\KMP\is_autopurge_enabled' )->justReturn( false );

		$this->assertFalse( ( new Kinsta() )->is_active() );
		$this->assertTrue( ( new Kinsta() )->is_purge_disabled() );
	}

	public function testPurgesOnlyThePageCache() {
		$purge = $this->install();
		$provider = new Kinsta();

		$this->assertTrue( $provider->is_active() );
		$provider->purge_all();
		$this->assertSame( 1, $purge->full );
	}

	public function testSendsUrlsWithoutScheme() {
		$purge = $this->install();

		( new Kinsta() )->purge_urls( [ 'https://example.com/a', 'https://example.com/b' ] );

		$this->assertSame( [ [ 'https://localhost/immediate', [
			'single|redirection-0' => 'example.com/a',
			'single|redirection-1' => 'example.com/b',
		] ] ], $purge->requests );
	}
}
