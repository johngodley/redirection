<?php

use Redirection\ImportExport\Format\Nginx;

class NginxTest extends WP_UnitTestCase {
	public function setUp(): void {
		parent::setUp();

		// Ensure options database value exists with defaults
		delete_option( Red_Options::OPTION_KEY );
		Red_Options::save( [ 'flag_case' => false, 'flag_trailing' => false ] );
	}

	public function testEmpty() {
		$nginx = new Nginx();
		$file = $nginx->get_data( [], [] );

		$lines = explode( "\n", $file );

		$this->assertEquals( 'server {', trim( $lines[4] ) );
		$this->assertEquals( '}', trim( $lines[5] ) );
	}

	public function testNew() {
		$nginx = new Nginx();
		$redirects = [ new Red_Item( (object) [ 'match_type' => 'url', 'id' => 1, 'action_type' => 'url', 'status' => 'enabled' ] ) ];

		$file = $nginx->get_data( $redirects, [] );
		$lines = explode( "\n", $file );

		$this->assertEquals( count( $lines ), 10 );
		$this->assertEquals( '# Created by Redirection', trim( $lines[0] ) );
		$this->assertEquals( 'server {', trim( $lines[4] ) );
		$this->assertEquals( 'rewrite ^$  permanent;', trim( $lines[5] ) );
		$this->assertEquals( '}', trim( $lines[ count( $lines ) - 4 ] ) );
		$this->assertEquals( '# End of Redirection', trim( $lines[ count( $lines ) - 2 ] ) );
	}

	public function testInvalidRegex() {
		$regex = "something\nwith newline";
		$nginx = new Nginx();
		$redirects = [ new Red_Item( (object) [ 'match_type' => 'url', 'id' => 1, 'regex' => true, 'action_type' => 'url', 'url' => $regex, 'action_data' => $regex, 'action_code' => 301 ] ) ];

		$file = $nginx->get_data( $redirects, [] );
		$lines = explode( "\n", $file );

		$this->assertEquals( count( $lines ), 10 );
		$this->assertEquals( 'rewrite ^something$ something permanent;', trim( $lines[5] ) );
	}

	public function testRegexStartEnd() {
		$nginx = new Nginx();
		$redirects = [ new Red_Item( (object) [ 'match_type' => 'url', 'id' => 1, 'action_type' => 'url', 'url' => '^/test$', 'action_data' => '/target', 'action_code' => 301 ] ) ];

		$file = $nginx->get_data( $redirects, [] );
		$lines = explode( "\n", $file );

		$this->assertEquals( 'rewrite ^/test$ /target permanent;', trim( $lines[5] ) );
	}

	public function testCaseInsensitive() {
		$match_data = json_encode( [ 'source' => [ 'flag_case' => true ] ] );
		$nginx = new Nginx();
		$redirects = [ new Red_Item( (object) [ 'match_type' => 'url', 'id' => 1, 'action_type' => 'url', 'url' => '/test', 'action_data' => '/target', 'action_code' => 301, 'match_data' => $match_data ] ) ];

		$file = $nginx->get_data( $redirects, [] );
		$lines = explode( "\n", $file );

		$this->assertEquals( 'rewrite (?i)^/test$ /target permanent;', trim( $lines[5] ) );
	}

	public function testErrorCodeUsesExactLocation() {
		$nginx = new Nginx();
		$redirects = [ new Red_Item( (object) [ 'match_type' => 'url', 'id' => 1, 'action_type' => 'error', 'url' => '/gone', 'action_code' => 410 ] ) ];

		$file = $nginx->get_data( $redirects, [] );
		$lines = explode( "\n", $file );

		$this->assertEquals( 'location = /gone {', trim( $lines[5] ) );
		$this->assertEquals( 'return 410;', trim( $lines[6] ) );
		$this->assertEquals( '}', trim( $lines[7] ) );
	}

	public function testErrorCodeUsesEncodedExactLocation() {
		$nginx = new Nginx();
		$redirects = [ new Red_Item( (object) [ 'match_type' => 'url', 'id' => 1, 'action_type' => 'error', 'url' => '/my page', 'action_code' => 410 ] ) ];

		$file = $nginx->get_data( $redirects, [] );
		$lines = explode( "\n", $file );

		$this->assertEquals( 'location = /my%20page {', trim( $lines[5] ) );
		$this->assertEquals( 'return 410;', trim( $lines[6] ) );
		$this->assertEquals( '}', trim( $lines[7] ) );
	}

	public function testErrorCodeUsesRegexLocationWhenCaseInsensitive() {
		$match_data = json_encode( [ 'source' => [ 'flag_case' => true ] ] );
		$nginx = new Nginx();
		$redirects = [ new Red_Item( (object) [ 'match_type' => 'url', 'id' => 1, 'action_type' => 'error', 'url' => '/test', 'action_code' => 451, 'match_data' => $match_data ] ) ];

		$file = $nginx->get_data( $redirects, [] );
		$lines = explode( "\n", $file );

		$this->assertEquals( 'location ~* ^/test$ {', trim( $lines[5] ) );
		$this->assertEquals( 'return 451;', trim( $lines[6] ) );
		$this->assertEquals( '}', trim( $lines[7] ) );
	}

	public function testErrorCodeUsesRegexLocationWhenCaseInsensitiveWithAnchors() {
		$match_data = json_encode( [ 'source' => [ 'flag_case' => true ] ] );
		$nginx = new Nginx();
		$redirects = [ new Red_Item( (object) [ 'match_type' => 'url', 'id' => 1, 'action_type' => 'error', 'url' => '^/test$', 'action_code' => 451, 'match_data' => $match_data ] ) ];

		$file = $nginx->get_data( $redirects, [] );
		$lines = explode( "\n", $file );

		$this->assertEquals( 'location ~* ^/test$ {', trim( $lines[5] ) );
		$this->assertEquals( 'return 451;', trim( $lines[6] ) );
		$this->assertEquals( '}', trim( $lines[7] ) );
	}

	/**
	 * @return array<string, array{0: string, 1: bool, 2: string}>
	 */
	public function regexSourceProvider() {
		return [
			'negative lookahead, case insensitive' => [ '^/community/(?!index\.(?:html?|php)$).+$', true, '(?i)^/community/(?!index\.(?:html?|php)$).+$' ],
			'keeps leading slash' => [ '^/test/(.*)$', false, '^/test/(.*)$' ],
			'unanchored' => [ '/test/.*', false, '^/test/.*$' ],
			'escaped dot' => [ '/file\.php', false, '^/file\.php$' ],
			'lookbehind' => [ '/foo/(?<!x)bar', false, '^/foo/(?<!x)bar$' ],
			'named group' => [ '/(?<slug>[a-z]+)', false, '^/(?<slug>[a-z]+)$' ],
			'special characters' => [ '/a#b&c,d=e:f@g%20h~i', false, '^/a#b&c,d=e:f@g%20h~i$' ],
			'quantifier braces are quoted' => [ '/[0-9]{4}/', false, '"^/[0-9]{4}/$"' ],
			'semicolon is quoted' => [ '/a;b', false, '"^/a;b$"' ],
			'space is quoted' => [ '/a b', false, '"^/a b$"' ],
			'double quote is escaped' => [ '/a"b', false, '"^/a\"b$"' ],
			'literal backslash is escaped' => [ '/a\\\\b', false, '^/a\\\\\\b$' ],
			'escaped dollar keeps end anchor' => [ '/price\$', false, '^/price\$$' ],
			'escaped dollar with end anchor' => [ '^/price\$$', false, '^/price\$$' ],
			'end anchor after literal backslash' => [ '^/a\\\\$', false, '^/a\\\\\\$' ],
			'literal backslash before n' => [ '/x\\\\new', false, '^/x\\\\\\\\new$' ],
			'tab escape' => [ '/x\\tb', false, '^/x\\\\tb$' ],
		];
	}

	public function testCaptureAfterHostCannotChangeHost() {
		$match_data = wp_json_encode( [ 'source' => [ 'flag_regex' => true ] ] );
		$nginx = new Nginx();
		$redirects = [ new Red_Item( (object) [ 'match_type' => 'url', 'id' => 1, 'regex' => true, 'action_type' => 'url', 'url' => '^/old(.*)$', 'action_data' => 'https://example.test$1', 'action_code' => 301, 'match_data' => $match_data ] ) ];

		$file = $nginx->get_data( $redirects, [] );
		$lines = explode( "\n", $file );

		$this->assertEquals( 'rewrite (?=^/old(.*)$)(*COMMIT)(?(1)(?:(?=(?s:.*)\z\1)|(?s:.*?)(?=/)\1)) https://example.test$1 permanent;', trim( $lines[5] ) );
		$this->assertEquals( 'rewrite ^/old(.*)$ https://example.test/$1 permanent;', trim( $lines[6] ) );
	}

	public function testLeadingCaptureCannotGiveScheme() {
		$match_data = wp_json_encode( [ 'source' => [ 'flag_regex' => true ] ] );
		$nginx = new Nginx();
		$redirects = [ new Red_Item( (object) [ 'match_type' => 'url', 'id' => 1, 'regex' => true, 'action_type' => 'url', 'url' => '^/out/(.*)$', 'action_data' => '$1', 'action_code' => 301, 'match_data' => $match_data ] ) ];

		$file = $nginx->get_data( $redirects, [] );
		$lines = explode( "\n", $file );

		$this->assertEquals( 'rewrite (?=^/out/(.*)$)(*COMMIT)(?(1)(?:(?=(?s:.*)\z\1)|(?s:.*?)(?=/)\1)) /.$1 permanent;', trim( $lines[5] ) );
		$this->assertEquals( 'rewrite ^/out/(.*)$ ./$1 permanent;', trim( $lines[6] ) );
	}

	public function testConditionalRedirectHasBothRules() {
		$match_data = wp_json_encode( [ 'source' => [ 'flag_regex' => true ] ] );
		$nginx = new Nginx();

		foreach ( [ 'agent', 'referrer' ] as $type ) {
			$action_data = serialize( [ $type => 'test', 'regex' => false, 'url_from' => 'https://example.test$1', 'url_notfrom' => '' ] );
			$redirects = [ new Red_Item( (object) [ 'match_type' => $type, 'id' => 1, 'regex' => true, 'action_type' => 'url', 'url' => '^/old(.*)$', 'action_data' => $action_data, 'action_code' => 301, 'match_data' => $match_data ] ) ];

			$lines = explode( "\n", $nginx->get_data( $redirects, [] ) );

			$this->assertEquals( 'rewrite (?=^/old(.*)$)(*COMMIT)(?(1)(?:(?=(?s:.*)\z\1)|(?s:.*?)(?=/)\1)) https://example.test$1 permanent;', trim( $lines[6] ), $type );
			$this->assertEquals( 'rewrite ^/old(.*)$ https://example.test/$1 permanent;', trim( $lines[7] ), $type );
			$this->assertEquals( '}', trim( $lines[8] ), $type );
		}
	}

	/**
	 * @dataProvider regexSourceProvider
	 */
	public function testRegexSourceIsNotEncoded( $url, $case, $expected ) {
		$match_data = json_encode( [ 'source' => [ 'flag_case' => $case, 'flag_regex' => true ] ] );
		$nginx = new Nginx();
		$redirects = [ new Red_Item( (object) [ 'match_type' => 'url', 'id' => 1, 'regex' => true, 'action_type' => 'url', 'url' => $url, 'action_data' => '/target/', 'action_code' => 301, 'match_data' => $match_data ] ) ];

		$file = $nginx->get_data( $redirects, [] );
		$lines = explode( "\n", $file );

		$this->assertEquals( 'rewrite ' . $expected . ' /target/ permanent;', trim( $lines[5] ) );
	}

	/**
	 * @return array<string, array{0: string, 1: string, 2: string}>
	 */
	public function conditionalMatchProvider() {
		return [
			'agent' => [ 'agent', 'agent', '$http_user_agent' ],
			'referrer' => [ 'referrer', 'referrer', '$http_referer' ],
		];
	}

	/**
	 * @dataProvider conditionalMatchProvider
	 */
	public function testConditionalRegexSourceIsNotEncoded( $match_type, $field, $variable ) {
		$match_data = json_encode( [ 'source' => [ 'flag_case' => true, 'flag_regex' => true ] ] );
		$action_data = serialize( [ $field => 'thing', 'regex' => false, 'url_from' => '/from/', 'url_notfrom' => '/notfrom/' ] );
		$nginx = new Nginx();
		$redirects = [ new Red_Item( (object) [ 'match_type' => $match_type, 'id' => 1, 'regex' => true, 'action_type' => 'url', 'url' => '^/a/(?!x\.php)[0-9]{4}$', 'action_data' => $action_data, 'action_code' => 301, 'match_data' => $match_data ] ) ];

		$file = $nginx->get_data( $redirects, [] );
		$lines = explode( "\n", $file );

		$this->assertEquals( 'if ( ' . $variable . ' ~* ^thing$ ) {', trim( $lines[5] ) );
		$this->assertEquals( 'rewrite "(?i)^/a/(?!x\.php)[0-9]{4}$" /from/ permanent;', trim( $lines[6] ) );
		$this->assertEquals( 'if ( ' . $variable . ' !~* ^thing$ ) {', trim( $lines[8] ) );
		$this->assertEquals( 'rewrite "(?i)^/a/(?!x\.php)[0-9]{4}$" /notfrom/ permanent;', trim( $lines[9] ) );
	}

	/**
	 * @dataProvider conditionalMatchProvider
	 */
	public function testConditionalPlainSourceIsEncoded( $match_type, $field, $variable ) {
		$action_data = serialize( [ $field => 'thing', 'regex' => false, 'url_from' => '/from/', 'url_notfrom' => '' ] );
		$nginx = new Nginx();
		$redirects = [ new Red_Item( (object) [ 'match_type' => $match_type, 'id' => 1, 'action_type' => 'url', 'url' => '/a(b).php', 'action_data' => $action_data, 'action_code' => 301 ] ) ];

		$file = $nginx->get_data( $redirects, [] );
		$lines = explode( "\n", $file );

		$this->assertEquals( 'if ( ' . $variable . ' ~* ^thing$ ) {', trim( $lines[5] ) );
		$this->assertEquals( 'rewrite ^/a%28b%29\.php$ /from/ permanent;', trim( $lines[6] ) );
	}

	/**
	 * @return array<string, array{0: string, 1: bool, 2: string}>
	 */
	public function conditionValueProvider() {
		return [
			'literal user agent' => [ 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)', false, '"^Mozilla/5\.0 \(Windows NT 10\.0; Win64; x64\)$"' ],
			'literal url' => [ 'https://example.com/?a=b', false, '^https\://example\.com/\?a\=b$' ],
			'literal cannot add directives' => [ 'x$ ) { return 403; } if ( $http_user_agent ~* ^y', false, '"^x\$ \) \{ return 403; \} if \( \$http_user_agent ~\* \^y$"' ],
			'literal quote' => [ 'a"b', false, '"^a\"b$"' ],
			'regex is unanchored' => [ 'Googlebot', true, 'Googlebot' ],
			'regex keeps its anchors' => [ '^Google.*$', true, '^Google.*$' ],
			'regex with space' => [ 'iPad|Opera Mini|Windows CE', true, '"iPad|Opera Mini|Windows CE"' ],
			'regex with semicolon and braces' => [ 'a{2};b', true, '"a{2};b"' ],
			'regex cannot close quote' => [ 'x" ) { return 403; }', true, '"x\" ) { return 403; }"' ],
			'regex starting with comment' => [ '#bot', true, '"#bot"' ],
			'regex ending in literal backslash' => [ 'a b\\\\', true, '"a b\\\\\\\\"' ],
			'empty regex' => [ '', true, '""' ],
		];
	}

	/**
	 * @dataProvider conditionValueProvider
	 */
	public function testConditionValueIsSafe( $value, $regex, $expected ) {
		foreach ( $this->conditionalMatchProvider() as list( $match_type, $field, $variable ) ) {
			$action_data = serialize( [ $field => $value, 'regex' => $regex, 'url_from' => '/from/', 'url_notfrom' => '/notfrom/' ] );
			$nginx = new Nginx();
			$redirects = [ new Red_Item( (object) [ 'match_type' => $match_type, 'id' => 1, 'action_type' => 'url', 'url' => '/source', 'action_data' => $action_data, 'action_code' => 301 ] ) ];

			$file = $nginx->get_data( $redirects, [] );
			$lines = explode( "\n", $file );

			$this->assertEquals( 'if ( ' . $variable . ' ~* ' . $expected . ' ) {', trim( $lines[5] ) );
			$this->assertEquals( 'if ( ' . $variable . ' !~* ' . $expected . ' ) {', trim( $lines[8] ) );
		}
	}

	public function testErrorCodeRegexLocationIsNotEncoded() {
		$match_data = json_encode( [ 'source' => [ 'flag_case' => true, 'flag_regex' => true ] ] );
		$nginx = new Nginx();
		$redirects = [ new Red_Item( (object) [ 'match_type' => 'url', 'id' => 1, 'regex' => true, 'action_type' => 'error', 'url' => '^/community/(?!index\.(?:html?|php)$).+$', 'action_code' => 410, 'match_data' => $match_data ] ) ];

		$file = $nginx->get_data( $redirects, [] );
		$lines = explode( "\n", $file );

		$this->assertEquals( 'location ~* ^/community/(?!index\.(?:html?|php)$).+$ {', trim( $lines[5] ) );
	}

	public function testErrorCodeRegexLocationIsQuoted() {
		$nginx = new Nginx();
		$redirects = [ new Red_Item( (object) [ 'match_type' => 'url', 'id' => 1, 'regex' => true, 'action_type' => 'error', 'url' => '^/[0-9]{4}/$', 'action_code' => 410 ] ) ];

		$file = $nginx->get_data( $redirects, [] );
		$lines = explode( "\n", $file );

		$this->assertEquals( 'location ~ "^/[0-9]{4}/$" {', trim( $lines[5] ) );
	}

	public function testErrorCodeUsesRegexLocationWhenRegex() {
		$nginx = new Nginx();
		$redirects = [ new Red_Item( (object) [ 'match_type' => 'url', 'id' => 1, 'regex' => true, 'action_type' => 'error', 'url' => '^/test.*$', 'action_code' => 410 ] ) ];

		$file = $nginx->get_data( $redirects, [] );
		$lines = explode( "\n", $file );

		$this->assertEquals( 'location ~ ^/test.*$ {', trim( $lines[5] ) );
		$this->assertEquals( 'return 410;', trim( $lines[6] ) );
		$this->assertEquals( '}', trim( $lines[7] ) );
	}
}
