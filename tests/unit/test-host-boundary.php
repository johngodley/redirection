<?php

require_once PLUGIN_PATH . '/includes/core/class-target-host.php';
require_once PLUGIN_PATH . '/includes/import-export/class-host-boundary.php';

use Redirection\ImportExport\HostBoundary;

class HostBoundaryTest extends TestCase {
	public function testCaptureAfterHostGivesTwoRules() {
		$this->assertEquals(
			[
				[ '(?=^old(.*)$)(*COMMIT)(?(1)(?:(?=(?s:.*)\z\1)|(?s:.*?)(?=/)\1))', 'https://example.test$1 [R=301,L]' ],
				[ '^old(.*)$', 'https://example.test/$1 [R=301,L]' ],
			],
			HostBoundary::get_rules( '^old(.*)$', 'https://example.test$1 [R=301,L]' )
		);
	}

	public function testOtherTargetsAreUnchanged() {
		$targets = [ 'https://example.test', 'https://example.test/$1', 'https://example.test?q=$1', '/$1', '$1', 'https://$1.example.test', 'https://shop-$1.example.test/$2', 'https://www.$1.test/' ];

		foreach ( $targets as $target ) {
			$this->assertEquals( [ [ '^old(.*)$', $target ] ], HostBoundary::get_rules( '^old(.*)$', $target ), $target );
		}
	}

	public function testCaptureAfterHostContainingCapture() {
		$this->assertEquals(
			[
				[ '(?=^/([a-z]+)/old(.*)$)(*COMMIT)(?(2)(?:(?=(?s:.*)\z\2)|(?s:.*?)(?=/)\2))', 'https://$1.example.test$2' ],
				[ '^/([a-z]+)/old(.*)$', 'https://$1.example.test/$2' ],
			],
			HostBoundary::get_rules( '^/([a-z]+)/old(.*)$', 'https://$1.example.test$2' )
		);
	}

	public function testLiteralDollarAfterHost() {
		$this->assertEquals(
			[ [ '^/x(.*)$', 'https://example.test/$$1' ] ],
			HostBoundary::get_rules( '^/x(.*)$', 'https://example.test$$1' )
		);
	}

	/**
	 * The location a server would redirect to, using the first rule that matches.
	 */
	private function redirect( array $rules, $request ) {
		foreach ( $rules as list( $from, $to ) ) {
			if ( preg_match( '@' . $from . '@', $request, $matches ) === 1 ) {
				return (string) preg_replace_callback(
					'@\$([1-9])@',
					static function ( $reference ) use ( $matches ) {
						return isset( $matches[ $reference[1] ] ) ? $matches[ $reference[1] ] : '';
					},
					$to
				);
			}
		}

		return null;
	}

	public function testExportedRules() {
		$cases = [
			// source, target, request, location
			[ '^/blog(/.*)\.php$', 'https://h.test$1.html', '/blog/a.php', 'https://h.test/a.html' ],
			[ '^(/[^/]+)(/.*)$', 'https://h.test$1$2', '/a/b', 'https://h.test/a/b' ],
			[ '^/b([a-z]*)/(.*)$', 'https://h.test$1$2', '/b/@evil.test', 'https://h.test/@evil.test' ],
			[ '^/a(/b)?$', 'https://h.test$1.html', '/a', 'https://h.test/.html' ],
			[ '^/shop(/[a-z]{2})?/cart$', 'https://h.test$1/basket', '/shop/cart', 'https://h.test/basket' ],
			[ '^/.*(/[^/]+)$', 'https://h.test$1', '/a/b/c', 'https://h.test/c' ],
			[ '^/[a-z-]+?(-old.*)?$', 'https://h.test$1', '/shop-old', 'https://h.test/-old' ],
			[ '(?m)^/ml([^x]*)$', 'https://h.test$1', "/ml\n@evil.test", "https://h.test/\n@evil.test" ],
		];

		foreach ( $cases as list( $from, $to, $request, $location ) ) {
			$this->assertSame( $location, $this->redirect( HostBoundary::get_rules( $from, $to ), $request ), $from . ' ' . $request );
		}
	}

	public function testExportedLeadingCaptureRules() {
		$cases = [
			// source, target, request, location
			[ '^/shop(/[a-z]{2})?/cart$', '$1/basket', '/shop/cart', '/./basket' ],
			[ '^/.*(/[^/]+)$', '$1', '/a/b/c', '/./c' ],
			[ '^/old(/.*)/(\d+)$', '$1/new/$2', '/old/a/5', '/./a/new/5' ],
			[ '^/out/(.*)$', '$1', '/out/evil.test', './evil.test' ],
		];

		foreach ( $cases as list( $from, $to, $request, $location ) ) {
			$this->assertSame( $location, $this->redirect( HostBoundary::get_leading_capture_rules( $from, $to ), $request ), $from . ' ' . $request );
		}
	}

	public function testOnlySafeRuleWhenPatternCannotBeChanged() {
		foreach ( [ '^old.*$', '^(*UTF8)(.*)$', '(?x)^(.*) # comment' ] as $pattern ) {
			$this->assertEquals( [ [ $pattern, 'https://example.test/$1' ] ], HostBoundary::get_rules( $pattern, 'https://example.test$1' ), $pattern );
		}
	}

	public function testSlashAndCaptureCannotGiveHost() {
		$this->assertEquals( [ [ '^/old(.*)$', '/./$1' ] ], HostBoundary::get_leading_capture_rules( '^/old(.*)$', '/$1' ) );
	}

	public function testLeadingCaptureValuesCannotGiveHost() {
		$values = [ '//evil.test', '/\evil.test', '\evil.test', 'evil.test' ];

		foreach ( [ '$1', '/$1', '$1$2' ] as $target ) {
			foreach ( $values as $value ) {
				foreach ( HostBoundary::get_leading_capture_rules( '^/b(.*?)(x?)$', $target ) as list( $from, $to ) ) {
					if ( preg_match( '@' . $from . '@', '/b' . $value, $matches ) !== 1 ) {
						continue;
					}

					$location = strtr( $to, [ '$1' => $matches[1], '$2' => $matches[2] ] );

					// A browser reads two slashes or backslashes at the start as a host
					$this->assertSame( 0, preg_match( '@^[/\\\\]{2}@', $location ), $target . ' ' . $value );
					break;
				}
			}
		}
	}
}
