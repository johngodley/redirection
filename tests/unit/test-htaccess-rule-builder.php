<?php

require_once PLUGIN_PATH . '/includes/import-export/sanitizer/class-htaccess-sanitizer.php';
require_once PLUGIN_PATH . '/includes/import-export/class-htaccess-encoder.php';
require_once PLUGIN_PATH . '/includes/import-export/class-htaccess-target-builder.php';
require_once PLUGIN_PATH . '/includes/core/class-target-host.php';
require_once PLUGIN_PATH . '/includes/import-export/class-host-boundary.php';
require_once PLUGIN_PATH . '/includes/import-export/class-htaccess-rule-builder.php';
require_once PLUGIN_PATH . '/tests/unit/stubs/class-url-match.php';

use Redirection\ImportExport\HtaccessEncoder;
use Redirection\ImportExport\HtaccessRuleBuilder;
use Redirection\ImportExport\HtaccessTargetBuilder;

class HtaccessRuleBuilderTest extends TestCase {
	private function get_item( array $args, $match ) {
		return new class( $args, $match ) {
			public $match;
			public $source_flags;
			private $args;

			public function __construct( array $args, $match ) {
				$this->args = $args;
				$this->match = $match;
				$this->source_flags = $args['source_flags'] ?? null;
			}

			public function get_match_type() {
				return $this->args['match_type'];
			}

			public function is_enabled() {
				return $this->args['enabled'] ?? true;
			}

			public function get_url() {
				return $this->args['url'];
			}

			public function is_regex() {
				return $this->args['regex'] ?? false;
			}

			public function get_match_data() {
				return $this->args['match_data'] ?? [ 'source' => [] ];
			}

			public function get_action_type() {
				return $this->args['action_type'] ?? 'url';
			}

			public function get_action_code() {
				return $this->args['action_code'] ?? 301;
			}
		};
	}

	private function build( array $args, array $match = [] ) {
		$builder = new HtaccessRuleBuilder( new HtaccessEncoder(), new HtaccessTargetBuilder() );
		$match = (object) array_merge( [ 'url' => '/target' ], $match );

		return $builder->build_for_item( $this->get_item( array_merge( [ 'match_type' => 'url' ], $args ), $match ) );
	}

	public function testQueryConditionIsEscapedAndEncoded() {
		$lines = $this->build( [ 'url' => '/a?q=hello world&x=(&y=é"<>&z=50%' ] );

		$this->assertSame( 'RewriteCond %{QUERY_STRING} ^q=hello(?:%20|\+)world&x=\(&y=%C3%A9%22%3C%3E&z=50%25$', $lines[0] );
	}

	public function testServerHostSpaceDoesNotSplitThePattern() {
		$lines = $this->build(
			[
				'match_type' => 'server',
				'url' => '/a',
			],
			[
				'server' => 'http://bad host',
				'url_from' => '/target',
			]
		);

		$this->assertSame( 'RewriteCond %{HTTP_HOST} ^bad\shost$ [NC]', $lines[0] );
	}

	public function testRedirectWithInvalidPatternIsLeftOut() {
		// Doesn't compile
		$this->assertSame(
			[],
			$this->build(
				[
					'url' => '/a(',
					'regex' => true,
				]
			)
		);
		// Only stops compiling once `>` is removed from the line
		$this->assertSame(
			[],
			$this->build(
				[
					'url' => '^/(?<name>a)',
					'regex' => true,
				]
			)
		);
		// Nothing left of the pattern
		$this->assertSame(
			[],
			$this->build(
				[
					'url' => '/',
					'regex' => true,
				]
			)
		);
		// Bad condition on a good source
		$this->assertSame(
			[],
			$this->build(
				[
					'match_type' => 'agent',
					'url' => '/a',
				],
				[
					'agent' => '!(',
					'regex' => true,
					'url_from' => '/target',
					'url_notfrom' => '',
				]
			)
		);
	}

	public function testLeadingQuoteInRegexIsEscaped() {
		$lines = $this->build(
			[
				'match_type' => 'agent',
				'url' => '/a',
			],
			[
				'agent' => '"bot',
				'regex' => true,
				'url_from' => '/target',
				'url_notfrom' => '',
			]
		);

		$this->assertSame( 'RewriteCond %{HTTP_USER_AGENT} \"bot [NC]', $lines[0] );
	}

	public function testAgentSourceIsAnchored() {
		$lines = $this->build(
			[
				'match_type' => 'agent',
				'url' => '/ag',
			],
			[
				'agent' => 'bot',
				'regex' => false,
				'url_from' => '/target',
				'url_notfrom' => '',
			]
		);

		$this->assertSame( 'RewriteRule ^ag$ /target [R=301,L]', $lines[1] );
	}

	public function testReferrerAndAgentQueryIsACondition() {
		foreach ( [ 'referrer', 'agent' ] as $type ) {
			$lines = $this->build(
				[
					'match_type' => $type,
					'url' => '/a?x=1',
				],
				[
					$type => 'bot',
					'regex' => false,
					'url_from' => '/target',
					'url_notfrom' => '',
				]
			);

			$this->assertCount( 3, $lines );
			$this->assertSame( 'RewriteCond %{QUERY_STRING} ^x=1$', $lines[0] );
			$this->assertSame( 'RewriteRule ^a$ /target [R=301,L]', $lines[2] );
		}
	}

	public function testBuildForUrlItemReturnsRuleAndQueryCondition() {
		$builder = new HtaccessRuleBuilder( new HtaccessEncoder(), new HtaccessTargetBuilder() );
		$item = $this->get_item(
			[
				'match_type' => 'url',
				'url' => '/my-test?query=1',
				'action_code' => 301,
				'match_data' => [ 'source' => [] ],
			],
			new URL_Match( '/target' )
		);

		$lines = $builder->build_for_item( $item );

		$this->assertEquals( 'RewriteCond %{QUERY_STRING} ^query=1$', $lines[0] );
		$this->assertEquals( 'RewriteRule ^my-test$ /target [R=301,L]', $lines[1] );
	}

	public function testBuildForReferrerItemReturnsConditionAndRule() {
		$builder = new HtaccessRuleBuilder( new HtaccessEncoder(), new HtaccessTargetBuilder() );
		$match = (object) [
			'url_from' => '/target',
			'url_notfrom' => '',
			'referrer' => '/from',
			'regex' => false,
		];
		$item = $this->get_item(
			[
				'match_type' => 'referrer',
				'url' => '/test',
				'action_code' => 301,
				'match_data' => [ 'source' => [] ],
			],
			$match
		);

		$lines = $builder->build_for_item( $item );

		$this->assertEquals( 'RewriteCond %{HTTP_REFERER} ^from$ [NC]', $lines[0] );
		$this->assertEquals( 'RewriteRule ^test$ /target [R=301,L]', $lines[1] );
	}

	public function testBuildForServerItemReturnsHostConditionAndRule() {
		$builder = new HtaccessRuleBuilder( new HtaccessEncoder(), new HtaccessTargetBuilder() );
		$match = (object) [
			'server' => 'https://otherdomain.com',
			'url_from' => '/target',
		];
		$item = $this->get_item(
			[
				'match_type' => 'server',
				'url' => '/test',
				'action_code' => 301,
				'match_data' => [ 'source' => [] ],
			],
			$match
		);

		$lines = $builder->build_for_item( $item );

		$this->assertEquals( 'RewriteCond %{HTTP_HOST} ^otherdomain\.com$ [NC]', $lines[0] );
		$this->assertEquals( 'RewriteRule ^test$ /target [R=301,L]', $lines[1] );
	}

	public function testRegexServerItemRepeatsConditionForEachRule() {
		$builder = new HtaccessRuleBuilder( new HtaccessEncoder(), new HtaccessTargetBuilder() );
		$match = (object) [
			'server' => 'https://otherdomain.com',
			'url_from' => 'https://example.test$1',
		];
		$item = $this->get_item(
			[
				'match_type' => 'server',
				'url' => '^/old(.*)$',
				'regex' => true,
				'action_code' => 301,
				'match_data' => [ 'source' => [] ],
			],
			$match
		);

		$this->assertSame(
			[
				'RewriteCond %{HTTP_HOST} ^otherdomain\.com$ [NC]',
				'RewriteRule (?=^old(.*)$)(*COMMIT)(?(1)(?:(?=(?s:.*)\z\1)|(?s:.*?)(?=/)\1)) https://example.test$1 [R=301,L]',
				'RewriteCond %{HTTP_HOST} ^otherdomain\.com$ [NC]',
				'RewriteRule ^old(.*)$ https://example.test/$1 [R=301,L]',
			],
			$builder->build_for_item( $item )
		);
	}

	public function testTargetPercentIsNotAConditionCapture() {
		$builder = new HtaccessRuleBuilder( new HtaccessEncoder(), new HtaccessTargetBuilder() );
		$item = $this->get_item(
			[
				'match_type' => 'url',
				'url' => '/test',
				'regex' => false,
				'action_code' => 301,
				'match_data' => [ 'source' => [] ],
			],
			new URL_Match( 'https://example.test%1/a b' )
		);

		$this->assertSame( [ 'RewriteRule ^test$ https://example.test\%1/a\%20b [R=301,L,NE]' ], $builder->build_for_item( $item ) );
	}

	public function testServerItemWithoutTargetReturnsNoLines() {
		$builder = new HtaccessRuleBuilder( new HtaccessEncoder(), new HtaccessTargetBuilder() );
		$item = $this->get_item(
			[
				'match_type' => 'server',
				'url' => '/test',
				'regex' => false,
				'action_code' => 301,
				'match_data' => [ 'source' => [] ],
			],
			(object) [
				'server' => 'https://otherdomain.com',
				'url_from' => '',
			]
		);

		$this->assertSame( [], $builder->build_for_item( $item ) );
	}

	public function testBuildForDisabledItemReturnsNoLines() {
		$builder = new HtaccessRuleBuilder( new HtaccessEncoder(), new HtaccessTargetBuilder() );
		$item = $this->get_item(
			[
				'match_type' => 'url',
				'url' => '/test',
				'enabled' => false,
			],
			new URL_Match( '/target' )
		);

		$this->assertSame( [], $builder->build_for_item( $item ) );
	}
}
