<?php

require_once PLUGIN_PATH . '/includes/import-export/class-format-handler.php';
require_once PLUGIN_PATH . '/includes/import-export/class-export-details.php';
require_once PLUGIN_PATH . '/includes/import-export/class-file-reader.php';
require_once PLUGIN_PATH . '/includes/import-export/sanitizer/class-htaccess-sanitizer.php';
require_once PLUGIN_PATH . '/includes/import-export/class-htaccess-encoder.php';
require_once PLUGIN_PATH . '/includes/import-export/class-htaccess-target-builder.php';
require_once PLUGIN_PATH . '/includes/import-export/class-htaccess-rule-builder.php';
require_once PLUGIN_PATH . '/includes/import-export/class-htaccess.php';
require_once PLUGIN_PATH . '/includes/import-export/format/class-apache.php';
require_once PLUGIN_PATH . '/includes/core/class-target-host.php';
require_once PLUGIN_PATH . '/includes/import-export/class-import-group.php';
require_once PLUGIN_PATH . '/includes/import-export/class-import-redirect.php';

use Redirection\ImportExport\Format\Apache;
use Redirection\ImportExport\ImportGroup;
use Redirection\ImportExport\ImportRedirect;

class ApacheFormatTest extends TestCase {
	public function testRewriteRuleParsesStandardRule() {
		$apache = new Apache();
		$item = $apache->get_as_item( 'RewriteRule /thing /newthing [301,L]' );

		$this->assertEquals( '/thing', $item['url'] );
		$this->assertEquals( [ 'url' => '/newthing' ], $item['action_data'] );
		$this->assertEquals( 301, $item['action_code'] );
	}

	public function testRedirectPermanentParsesQuotedSource() {
		$apache = new Apache();
		$item = $apache->get_as_item( 'Redirect permanent "/products/space thing/again thing.html" /products/again-thing/' );

		$this->assertEquals( '/products/space thing/again thing.html', $item['url'] );
		$this->assertEquals( [ 'url' => '/products/again-thing/' ], $item['action_data'] );
		$this->assertEquals( 301, $item['action_code'] );
	}

	public function testRedirectWithoutCodeDefaultsTo302() {
		$apache = new Apache();
		$item = $apache->get_as_item( 'Redirect /thing /newthing' );

		$this->assertEquals( '/thing', $item['url'] );
		$this->assertEquals( [ 'url' => '/newthing' ], $item['action_data'] );
		$this->assertEquals( 302, $item['action_code'] );
	}

	public function testRedirectMatchParsesAsRegex() {
		$apache = new Apache();
		$item = $apache->get_as_item( 'RedirectMatch permanent /thing /newthing' );

		$this->assertEquals( '/thing', $item['url'] );
		$this->assertEquals( [ 'url' => '/newthing' ], $item['action_data'] );
		$this->assertEquals( 301, $item['action_code'] );
		$this->assertTrue( $item['regex'] );
	}

	public function testRewriteRuleUnescapesTargetPercent() {
		$apache = new Apache();
		$item = $apache->get_as_item( 'RewriteRule ^test$ /a\%20b [R=301,L]' );

		$this->assertEquals( '/a b', $item['action_data']['url'] );
	}

	/**
	 * The source and target of each redirect saved by an import.
	 */
	private function import( array $lines ) {
		$saved = [];
		$redirect = $this->getMockBuilder( ImportRedirect::class )->disableOriginalConstructor()->getMock();
		$redirect->method( 'save' )->willReturnCallback(
			static function ( $item ) use ( &$saved ) {
				$saved[] = [ $item['url'], $item['action_data']['url'] ];
				return true;
			}
		);
		$group = $this->getMockBuilder( ImportGroup::class )->disableOriginalConstructor()->getMock();

		( new Apache() )->load_from_string( $group, $redirect, implode( "\n", $lines ), false );

		return $saved;
	}

	private const PATH_RULE = 'RewriteRule (?=^old(.*)$)(*COMMIT)(?(1)(?:(?=(?s:.*)\z\1)|(?s:.*?)(?=/)\1)) https://example.test$1 [R=301,L]';

	public function testSplitRuleImportsAsOneRedirect() {
		$condition = 'RewriteCond %{HTTP_HOST} ^example\.test$ [NC]';

		$this->assertSame(
			[ [ '^/old(.*)$', 'https://example.test$1' ] ],
			$this->import( [ $condition, self::PATH_RULE, $condition, 'RewriteRule ^old(.*)$ https://example.test/$1 [R=301,L]' ] )
		);
	}

	public function testOtherRuleWithSameSourceIsImported() {
		$rules = [
			'another target' => [ 'RewriteRule ^old(.*)$ /other [R=301,L]' ],
			'other flags' => [ 'RewriteRule ^old(.*)$ https://example.test/$1 [R=302,L]' ],
			'not the next rule' => [ 'RewriteRule ^new$ /new [R=301,L]', 'RewriteRule ^old(.*)$ https://example.test/$1 [R=301,L]' ],
		];

		foreach ( $rules as $name => $following ) {
			$this->assertCount( count( $following ) + 1, $this->import( array_merge( [ self::PATH_RULE ], $following ) ), $name );
		}
	}

	public function testRewriteRuleWithoutExplicitCodeDefaultsTo302() {
		$apache = new Apache();
		$item = $apache->get_as_item( 'RewriteRule ^products/reporting$ /products/ [R,L]' );

		$this->assertEquals( '/products/reporting', $item['url'] );
		$this->assertEquals( [ 'url' => '/products/' ], $item['action_data'] );
		$this->assertEquals( 302, $item['action_code'] );
	}

	public function testRewriteRulePreservesRegexSuffix() {
		$apache = new Apache();
		$item = $apache->get_as_item( 'RewriteRule ^/contact-us(/.*)?$ /contact/ [R=301,L]' );

		$this->assertEquals( '^/contact-us(/.*)?$', $item['url'] );
		$this->assertTrue( $item['regex'] );
		$this->assertEquals( [ 'url' => '/contact/' ], $item['action_data'] );
		$this->assertEquals( 301, $item['action_code'] );
	}

	public function testRewriteRulePreservesEscapedDollar() {
		$apache = new Apache();
		$item = $apache->get_as_item( 'RewriteRule ^prices\\$$ /prices/ [R=301,L]' );

		$this->assertEquals( '^/prices\\$$', $item['url'] );
		$this->assertTrue( $item['regex'] );
		$this->assertEquals( [ 'url' => '/prices/' ], $item['action_data'] );
		$this->assertEquals( 301, $item['action_code'] );
	}

	public function testRewriteRuleUnescapesLiteralDots() {
		$apache = new Apache();
		$item = $apache->get_as_item( 'RewriteRule ^wp-admin/tools\.php/?$ /xfds [R=301,L,NC,QSA]' );

		$this->assertEquals( '/wp-admin/tools.php', $item['url'] );
		$this->assertFalse( $item['regex'] );
		$this->assertEquals( [ 'url' => '/xfds' ], $item['action_data'] );
		$this->assertEquals( 301, $item['action_code'] );
		$this->assertEquals(
			[
				'source' => [
					'flag_case' => true,
					'flag_query' => 'pass',
					'flag_trailing' => true,
				],
			],
			$item['match_data']
		);
	}

	public function testRewriteRuleWithOptionalTrailingSlashImportsAsStandardRedirect() {
		$apache = new Apache();
		$item = $apache->get_as_item( 'RewriteRule ^uncategorized/hello-world/?$ http://latest.local/uncategorized/hello-world2/ [R=301,L,NC,QSA]' );

		$this->assertEquals( '/uncategorized/hello-world', $item['url'] );
		$this->assertFalse( $item['regex'] );
		$this->assertEquals( [ 'url' => 'http://latest.local/uncategorized/hello-world2/' ], $item['action_data'] );
		$this->assertEquals( 301, $item['action_code'] );
		$this->assertEquals(
			[
				'source' => [
					'flag_case' => true,
					'flag_query' => 'pass',
					'flag_trailing' => true,
				],
			],
			$item['match_data']
		);
	}

	public function testRewriteRulePreservesEscapedLiteralDotsForRegexPatterns() {
		$apache = new Apache();
		$item = $apache->get_as_item( 'RewriteRule ^foo\.bar$ /target [R=301,L]' );

		$this->assertEquals( '^/foo\.bar$', $item['url'] );
		$this->assertTrue( $item['regex'] );
		$this->assertEquals( [ 'url' => '/target' ], $item['action_data'] );
		$this->assertEquals( 301, $item['action_code'] );
	}
}
