<?php

require_once PLUGIN_PATH . '/includes/url/class-query.php';
require_once PLUGIN_PATH . '/includes/url/class-source-flags.php';
require_once PLUGIN_PATH . '/includes/url/class-path.php';
require_once PLUGIN_PATH . '/includes/action/class-action.php';
require_once PLUGIN_PATH . '/includes/action/class-url.php';
require_once PLUGIN_PATH . '/includes/action/class-pass.php';

use Redirection\Action\Pass;
use Redirection\Url\Query;
use Redirection\Url\SourceFlags;

/**
 * A requested URL is decoded before it is matched, so `%00` becomes a null byte. PHP 8.6 throws an error if `parse_str`
 * is given one, while older versions ignored everything from the null byte onwards. All versions should do the latter.
 */
class NullByteTest extends TestCase {
	public function testParamsBeforeNullByteAreKept() {
		$query = new Query( "/test?a=1&b=x\0y&c=3", new SourceFlags() );

		$this->assertSame(
			[
				'a' => '1',
				'b' => 'x',
			],
			$query->get()
		);
	}

	public function testMatchingRequestWithNullByte() {
		$flags = new SourceFlags();
		$query = new Query( '/test?a=1', $flags );

		$this->assertTrue( $query->is_match( "/test?a=1\0", $flags ) );
		$this->assertFalse( $query->is_match( "/test?a=2\0", $flags ) );
		$this->assertFalse( $query->is_match( "/test?\0a=1", $flags ) );
	}

	public function testRequestThatIsOnlyNullByte() {
		$flags = new SourceFlags();

		$this->assertTrue( ( new Query( '/test', $flags ) )->is_match( "/test?\0", $flags ) );
	}

	public function testQueryOfZeroIsIgnored() {
		$flags = new SourceFlags();

		$this->assertSame( [], ( new Query( '/test?0', $flags ) )->get() );
		$this->assertTrue( ( new Query( '/test', $flags ) )->is_match( '/test?0', $flags ) );
	}

	public function testPassThroughToTargetWithNullByte() {
		$server = $_SERVER;
		$get = $_GET;

		( new Pass() )->process_internal( "/target?a=1&b=x\0y&c=3" );

		$this->assertSame(
			[
				'a' => '1',
				'b' => 'x',
			],
			$_GET
		);

		// WordPress parses these again, so they can't keep the null byte either
		$this->assertSame( '/target?a=1&b=x', $_SERVER['REQUEST_URI'] );
		$this->assertSame( '/target?a=1&b=x', $_SERVER['PATH_INFO'] );
		$this->assertSame( 'a=1&b=x', $_SERVER['QUERY_STRING'] );

		$_SERVER = $server;
		$_GET = $get;
	}
}
