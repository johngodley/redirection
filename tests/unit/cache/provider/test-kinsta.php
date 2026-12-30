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
	private function install( $response_code ) {
		$purge = new class() {
			public $kinsta_cache;
			public $requests = [];
			public $full = 0;
			public $response_code;

			public function purge_complete_caches() {
				$this->full++;
			}

			public function send_cache_purge_request( $endpoint, $body ) {
				$this->requests[] = [ $endpoint, $body ];

				return [
					'error_code' => 0,
					'response_code' => $this->response_code,
				];
			}
		};
		$purge->response_code = $response_code;
		$purge->kinsta_cache = (object) [ 'config' => [ 'immediate_path' => 'https://localhost/immediate' ] ];
		$GLOBALS['kinsta_muplugin'] = (object) [ 'kinsta_cache_purge' => $purge ];

		return $purge;
	}

	public function testMissingPluginIsInactiveAndFails() {
		$provider = new Kinsta();

		$this->assertFalse( $provider->is_active() );
		$this->assertFalse( $provider->purge_all() );
		$this->assertFalse( $provider->purge_urls( [ 'https://example.com/a' ] ) );
	}

	public function testDisabledAutopurgeIsInactive() {
		$this->install( 200 );
		Functions\when( 'Kinsta\KMP\is_autopurge_enabled' )->justReturn( false );

		$this->assertFalse( ( new Kinsta() )->is_active() );
	}

	public function testPurgesAll() {
		$purge = $this->install( 200 );

		$this->assertTrue( ( new Kinsta() )->purge_all() );
		$this->assertSame( 1, $purge->full );
	}

	public function testSendsUrlsWithoutScheme() {
		$purge = $this->install( 200 );

		$this->assertTrue( ( new Kinsta() )->purge_urls( [ 'https://example.com/a' ] ) );
		$this->assertSame( [ [ 'https://localhost/immediate', [ 'single|redirection-0' => 'example.com/a' ] ] ], $purge->requests );
	}

	public function testRejectedRequestIsAFailure() {
		$this->install( 500 );

		$this->assertFalse( ( new Kinsta() )->purge_urls( [ 'https://example.com/a' ] ) );
	}
}
