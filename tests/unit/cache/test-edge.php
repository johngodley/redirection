<?php

require_once PLUGIN_PATH . '/includes/cache/class-edge.php';

use Redirection\Cache\Edge;

class CacheEdgeTest extends TestCase {
	private $server;

	protected function setUp(): void {
		parent::setUp();

		$this->server = $_SERVER;

		\Brain\Monkey\Functions\stubTranslationFunctions();
	}

	protected function tearDown(): void {
		$_SERVER = $this->server;

		parent::tearDown();
	}

	private function uncovered_ids( array $covered = [] ) {
		return array_column( Edge::get_uncovered( $covered ), 'id' );
	}

	public function testNothingDetected() {
		$this->assertSame( [], $this->uncovered_ids() );
	}

	/**
	 * @dataProvider headers
	 */
	public function testDetectsHeader( $header, $id ) {
		$_SERVER[ $header ] = 'x';

		$this->assertSame( [ $id ], $this->uncovered_ids() );
	}

	public function headers() {
		return [
			[ 'HTTP_CF_RAY', 'cloudflare' ],
			[ 'HTTP_X_VARNISH', 'varnish' ],
			[ 'HTTP_FASTLY_CLIENT_IP', 'fastly' ],
			[ 'HTTP_X_AMZ_CF_ID', 'cloudfront' ],
			[ 'HTTP_X_SUCURI_CLIENTIP', 'sucuri' ],
			[ 'X-LSCACHE', 'litespeed-server' ],
			[ 'HTTP_X_LSCACHE', 'litespeed-server' ],
		];
	}

	/**
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function testBreezeCoversCloudflareOnlyWhenItClearsIt() {
		require __DIR__ . '/provider/stub-breeze.php';
		$_SERVER['HTTP_CF_RAY'] = 'x';

		$this->assertSame( [ 'cloudflare' ], $this->uncovered_ids( [ 'breeze' ] ) );

		Breeze_CloudFlare_Helper::$enabled = true;

		$this->assertSame( [], $this->uncovered_ids( [ 'breeze' ] ) );
		$this->assertSame( [ 'cloudflare' ], $this->uncovered_ids() );
	}

	public function testAdapterCoversLayer() {
		$_SERVER['HTTP_CF_RAY'] = 'x';
		$_SERVER['HTTP_X_VARNISH'] = 'x';

		$this->assertSame( [ 'varnish' ], $this->uncovered_ids( [ 'kinsta' ] ) );
		$this->assertSame( [ 'cloudflare' ], $this->uncovered_ids( [ 'breeze' ] ) );
	}
}
