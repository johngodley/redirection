<?php

require_once PLUGIN_PATH . '/includes/url/class-query.php';
require_once PLUGIN_PATH . '/includes/url/class-source-flags.php';
require_once PLUGIN_PATH . '/includes/url/class-path.php';

use Redirection\Url\Query;
use Redirection\Url\SourceFlags;

class UrlQueryTest extends TestCase {
	public function testQueryMatchEmpty() {
		$url = new Query( '/test', new SourceFlags() );
		$this->assertTrue( $url->is_match( '', new SourceFlags() ) );
	}

	public function testQueryNotMatch() {
		$url = new Query( '/test', new SourceFlags() );
		$this->assertFalse( $url->is_match( '/test?a', new SourceFlags() ) );
	}

	public function testQueryNotMatchDiffValue() {
		$url = new Query( '/test?a=1', new SourceFlags() );
		$this->assertFalse( $url->is_match( '/test?a=2', new SourceFlags() ) );
	}

	public function testQueryNotMatchDiffKeys() {
		$url = new Query( '/test?a=1', new SourceFlags() );
		$this->assertFalse( $url->is_match( '/test?b=1', new SourceFlags() ) );
	}

	public function testQueryMatchDiffOrder() {
		$url = new Query( '/this?a=1&b=2', new SourceFlags() );
		$this->assertTrue( $url->is_match( '/this?b=2&a=1', new SourceFlags() ) );
	}

	public function testQueryMatchInvalidParams() {
		$url = new Query( '/this?=2', new SourceFlags() );
		$this->assertTrue( $url->is_match( '/this?=2', new SourceFlags() ) );
	}

	public function testQueryNotMatchInvalidParams() {
		$url = new Query( '/this?=2', new SourceFlags() );
		$this->assertFalse( $url->is_match( '/this?=1', new SourceFlags() ) );
	}

	public function testQueryMatchZeroParam() {
		$url = new Query( '/this?cat=0', new SourceFlags() );
		$this->assertTrue( $url->is_match( '/this?cat=0', new SourceFlags() ) );
	}

	public function testQueryMatchIgnoreCase() {
		$url = new Query( '/this?cats=2', new SourceFlags() );
		$this->assertTrue( $url->is_match( '/this?CATS=2', new SourceFlags( [ 'flag_case' => true ] ) ) );
	}

	public function testQueryMatchIgnore() {
		$url = new Query( '', new SourceFlags() );
		$this->assertTrue( $url->is_match( '/this?b=2&a=1', new SourceFlags( [ 'flag_query' => 'ignore' ] ) ) );
	}

	public function testQueryMatchIgnoreDefault() {
		$url = new Query( '/?a=1', new SourceFlags() );
		$this->assertTrue( $url->is_match( '/this?b=2&a=1', new SourceFlags( [ 'flag_query' => 'ignore' ] ) ) );
	}

	public function testQueryMatchIgnorePass() {
		$url = new Query( '/?a=1', new SourceFlags() );
		$this->assertTrue( $url->is_match( '/this?b=2&a=1', new SourceFlags( [ 'flag_query' => 'pass' ] ) ) );
	}

	public function testQueryMatchArray() {
		$url = new Query( '/?arrs1[]=1&arrs1[]=2&arrs1[]=3&arrs2[]=1&arrs2[]=2&arrs2[]=3', new SourceFlags() );
		$this->assertTrue( $url->is_match( '/this?arrs2[]=1&arrs2[]=2&arrs2[]=3&arrs1[]=1&arrs1[]=2&arrs1[]=3', new SourceFlags( [ 'flag_query' => 'pass' ] ) ) );
	}

	public function testQueryNotMatchArray() {
		$url = new Query( '/?arrs1[]=1&arrs1[]=2&arrs1[]=3&arrs2[]=1&arrs2[]=2&arrs2[]=5', new SourceFlags() );
		$this->assertFalse( $url->is_match( '/this?arrs2[]=1&arrs2[]=2&arrs2[]=3&arrs1[]=1&arrs1[]=2&arrs1[]=3', new SourceFlags( [ 'flag_query' => 'pass' ] ) ) );
	}

	public function testQueryNotMatchArrayExact() {
		$url = new Query( '/?arrs1[]=1&arrs1[]=2&arrs1[]=3', new SourceFlags() );
		$this->assertFalse( $url->is_match( '/this?arrs2[]=1&arrs2[]=2&arrs2[]=3&arrs1[]=1&arrs1[]=2&arrs1[]=3', new SourceFlags() ) );

		$url = new Query( '/?arrs1[]=1&arrs1[]=2&arrs1[]=3&arrs2=5', new SourceFlags() );
		$this->assertFalse( $url->is_match( '/this?arrs2[]=1&arrs2[]=2&arrs2[]=3&arrs1[]=1&arrs1[]=2&arrs1[]=3', new SourceFlags( [ 'flag_query' => 'pass' ] ) ) );
	}

	public function testQueryArrayCase() {
		$url = new Query( '/?hasCase[something]=test', new SourceFlags() );

		$this->assertTrue( $url->is_match( '/?hasCase[something]=test', new SourceFlags() ) );
		$this->assertFalse( $url->is_match( '/?hascase[something]=test', new SourceFlags() ) );
	}

	public function testQueryArrayCaseInsensitive() {
		$url = new Query( '/?hasCase[something]=test', new SourceFlags( [ 'flag_case' => true ] ) );

		$this->assertTrue( $url->is_match( '/?hasCase[something]=test', new SourceFlags( [ 'flag_case' => true ] ) ) );
		$this->assertTrue( $url->is_match( '/?hascase[something]=test', new SourceFlags( [ 'flag_case' => true ] ) ) );
	}

	public function testQueryMatchPlus() {
		$url = new Query( '/?a+1', new SourceFlags() );
		$this->assertTrue( $url->is_match( '/?a+1', new SourceFlags( [] ) ) );
	}

	public function testQueryMatchPlusExtra() {
		$url = new Query( '/?a+1', new SourceFlags() );
		$this->assertTrue( $url->is_match( '/?a+1&test=3', new SourceFlags( [ 'flag_query' => 'pass' ] ) ) );
	}

	public function testQueryPassNoParams() {
		$this->assertEquals( '/cats', Query::add_to_target( '/cats', '/target', new SourceFlags( [ 'flag_query' => 'pass' ] ) ) );
	}

	public function testQueryPassParams() {
		$this->assertEquals( '/cats?hey=there', Query::add_to_target( '/cats', '/target?hey=there', new SourceFlags( [ 'flag_query' => 'pass' ] ) ) );
	}

	public function testQueryPassParamsInt() {
		$this->assertEquals( '/cats?1=there', Query::add_to_target( '/cats', '/target?1=there', new SourceFlags( [ 'flag_query' => 'pass' ] ) ) );
	}

	public function testQueryPassParamsEncoding() {
		$this->assertEquals( '/cats?this=a+cat', Query::add_to_target( '/cats', '/target?this=a%20cat', new SourceFlags( [ 'flag_query' => 'pass' ] ) ) );
		$this->assertEquals( '/cats?this=a+cat', Query::add_to_target( '/cats', '/target?this=a+cat', new SourceFlags( [ 'flag_query' => 'pass' ] ) ) );
	}

	public function testQueryPassParamsWithDefaults() {
		$this->assertEquals( '/cats?cat=a&thing=cat', Query::add_to_target( '/cats?cat=a', '/target?thing=cat', new SourceFlags( [ 'flag_query' => 'pass' ] ) ) );
	}

	public function testQueryPassParamsNoOverride() {
		$this->assertEquals( '/cats?cat=a', Query::add_to_target( '/cats?cat=a', '/target?cat=b', new SourceFlags( [ 'flag_query' => 'pass' ] ) ) );
	}

	public function testQueryPassArray() {
		$this->assertEquals( '/?arrs1[]=1&arrs1[]=2&arrs1[]=3&arrs2[]=1&arrs2[]=2&arrs2[]=3', Query::add_to_target( '/', '/?arrs1[]=1&arrs1[]=2&arrs1[]=3&arrs2[]=1&arrs2[]=2&arrs2[]=3', new SourceFlags( [ 'flag_query' => 'pass' ] ) ) );
	}

	public function testQueryPassCase() {
		$this->assertEquals( '/?this=THAt', Query::add_to_target( '/', '/?this=THAt', new SourceFlags( [ 'flag_query' => 'pass', 'flag_case' => true ] ) ) );
	}

	public function testQueryPassNoValue() {
		$this->assertEquals( '/?this', Query::add_to_target( '/', '/?this', new SourceFlags( [ 'flag_query' => 'pass', 'flag_case' => true ] ) ) );
	}

	public function testQueryPassNoValuePlus() {
		$this->assertEquals( '/?this+that', Query::add_to_target( '/', '/?this+that', new SourceFlags( [ 'flag_query' => 'pass', 'flag_case' => true ] ) ) );
	}

	public function testQueryPassNoValuePlusArray() {
		$this->assertEquals( '/?array[]=1&this+that', Query::add_to_target( '/', '/?array[]=1&this+that', new SourceFlags( [ 'flag_query' => 'pass', 'flag_case' => true ] ) ) );
	}

	public function testFragment() {
		$this->assertEquals( '/?arrs1[]=1&arrs1[]=2&stuff=1#fragment', Query::add_to_target( '/#fragment', '/?arrs1[]=1&arrs1[]=2&stuff=1', new SourceFlags( [ 'flag_query' => 'pass' ] ) ) );
	}

	public function testQueryDoubleSlash() {
		$url = new Query( '//?this=query&more', new SourceFlags() );
		$this->assertEquals( [
			'this' => 'query',
			'more' => '',
		], $url->get() );
	}

	public function testQueryUrl() {
		$url = new Query( '//page.html?page=http://domain.com:303/cats?this=query&more', new SourceFlags() );
		$this->assertEquals( [
			'page' => 'http://domain.com:303/cats?this=query',
			'more' => '',
		], $url->get() );
	}

	public function testEscapedQueryUrlBefore() {
		$url = new Query( '/page.html\\?page=http://domain.com:303/cats?this=query&more', new SourceFlags() );
		$this->assertEquals( [
			'page' => 'http://domain.com:303/cats?this=query',
			'more' => '',
		], $url->get() );
	}

	public function testEscapedQueryUrlAfter() {
		$url = new Query( '/page.html?page=http://domain.com:303/cats\\?this=query&more', new SourceFlags() );
		$this->assertEquals( [
			'page' => 'http://domain.com:303/cats\\?this=query',
			'more' => '',
		], $url->get() );
	}

	public function testQueryPhpArray() {
		$url = new Query( '/?thing=save&arrs1[]=1&arrs1[]=2&arrs1[]=3&arrs2[]=1&arrs2[]=2&arrs2[]=3', new SourceFlags() );
		$this->assertEquals( [
			'thing' => 'save',
			'arrs1' => [ 1, 2, 3 ],
			'arrs2' => [ 1, 2, 3 ],
		], $url->get() );
	}

	public function testArraySame() {
		$url = new Query( '', new SourceFlags() );
		$this->assertEquals( [], $url->get_query_same( [], [], false ) );
		$this->assertEquals( [ 'a' => 'a' ], $url->get_query_same( [ 'a' => 'a' ], [ 'a' => 'a' ], false ) );
		$this->assertEquals( [ 'a' => '' ], $url->get_query_same( [ 'a' => '' ], [ 'a' => '' ], false ) );
		$this->assertEquals( [ 'a' => 'a' ], $url->get_query_same( [ 'a' => 'a', 'b' => 'b' ], [ 'a' => 'a' ], false ) );
		$this->assertEquals( [ 'a' => 'a' ], $url->get_query_same( [ 'a' => 'a' ], [ 'a' => 'a', 'b' => 'b' ], false ) );

		// Test case insensitive
		$this->assertEquals( [ 'a' => 'A' ], $url->get_query_same( [ 'a' => 'A' ], [ 'a' => 'a' ], true ) );
		$this->assertEquals( [ 'A' => 'a' ], $url->get_query_same( [ 'A' => 'a' ], [ 'a' => 'a' ], true ) );
		$this->assertEquals( [ 'A' => 'A' ], $url->get_query_same( [ 'A' => 'A' ], [ 'a' => 'a' ], true ) );
		$this->assertEquals( [ 'a' => 'A' ], $url->get_query_same( [ 'a' => 'A' ], [ 'a' => 'A' ], true ) );
		$this->assertEquals( [ 'A' => 'a' ], $url->get_query_same( [ 'A' => 'a' ], [ 'A' => 'a' ], true ) );
		$this->assertEquals( [ 'A' => 'A' ], $url->get_query_same( [ 'A' => 'A' ], [ 'A' => 'A' ], true ) );
	}

	public function testArraySameDeep() {
		$url = new Query( '', new SourceFlags() );
		$this->assertEquals( [ 'a' => [ '1' => '1', '2' => '2' ] ], $url->get_query_same( [ 'a' => [ '1' => '1', '2' => '2' ] ], [ 'a' => [ '1' => '1', '2' => '2' ] ], false ) );
		$this->assertEquals( [], $url->get_query_same( [ 'a' => [ '1' => '1', '2' => '2' ] ], [ 'a' => [ '1' => '1' ] ], false ) );
	}

	public function testArrayDiff() {
		$url = new Query( '', new SourceFlags() );
		$this->assertEquals( [], $url->get_query_diff( [], [] ) );
		$this->assertEquals( [], $url->get_query_diff( [ 'a' => 'a' ], [ 'a' => 'a' ] ) );
		$this->assertEquals( [ 'a' => 'a' ], $url->get_query_diff( [ 'a' => 'a' ], [] ) );
		$this->assertEquals( [ 'a' => 'a' ], $url->get_query_diff( [ 'a' => 'a' ], [ 'b' => 'b' ] ) );
	}

	public function testArrayDiffDeep() {
		$url = new Query( '', new SourceFlags() );
		$this->assertEquals( [ 'a' => [ 'a' => 'a' ] ], $url->get_query_diff( [ 'a' => [ 'a' => 'a' ] ], [] ) );
		$this->assertEquals( [], $url->get_query_diff( [ 'a' => [ 'a' => 'a' ] ], [ 'a' => [ 'a' => 'a' ] ] ) );
		$this->assertEquals( [ 'a' => [ 'a' => 'a' ] ], $url->get_query_diff( [ 'a' => [ 'a' => 'a' ] ], [ 'a' => [ 'a' => 'b' ] ] ) );
	}

	public function testQueryAfterNone() {
		$url = new Query( '', new SourceFlags() );
		$this->assertEquals( '', $url->get_query_after( '/no-query' ) );
	}

	public function testQueryAfterSingle() {
		$url = new Query( '', new SourceFlags() );
		$this->assertEquals( 'cat', $url->get_query_after( '/query?cat' ) );
	}

	public function testQueryAfterEscaped() {
		$url = new Query( '', new SourceFlags() );
		$this->assertEquals( 'cat', $url->get_query_after( '/query\\?cat' ) );
	}

	public function testQueryAfterBoth() {
		$url = new Query( '', new SourceFlags() );
		$this->assertEquals( 'dog\\?cat', $url->get_query_after( '/query?dog\\?cat' ) );

		$url = new Query( '', new SourceFlags() );
		$this->assertEquals( 'cat?cat', $url->get_query_after( '/query\\?cat?cat' ) );
	}

	/**
	 * @dataProvider passThroughProvider
	 */
	public function testQueryPassThrough( $target, $requested, $expected ) {
		$flags = new SourceFlags( [ 'flag_query' => 'pass' ] );

		$this->assertSame( $expected, Query::add_to_target( $target, $requested, $flags ) );
	}

	public function passThroughProvider() {
		return [
			// Parameter names and array keys are passed on as they were requested
			'explicit index' => [ '/t/', '/s/?category[0]=6', '/t/?category[0]=6' ],
			'encoded brackets' => [ '/t/', '/s/?category%5B0%5D=6', '/t/?category[0]=6' ],
			'lowercase encoded brackets' => [ '/t/', '/s/?category%5b0%5d=6', '/t/?category[0]=6' ],
			'gaps in indexes' => [ '/t/', '/s/?c[0]=6&c[2]=7', '/t/?c[0]=6&c[2]=7' ],
			'named keys' => [ '/t/', '/s/?f[name]=x&f[age]=1', '/t/?f%5Bname%5D=x&f%5Bage%5D=1' ],
			'nested arrays' => [ '/t/', '/s/?a[0][id]=1&a[0][n]=x', '/t/?a[0]%5Bid%5D=1&a[0]%5Bn%5D=x' ],
			'empty brackets' => [ '/t/', '/s/?c[]=1&c[]=2', '/t/?c[]=1&c[]=2' ],
			'dot in array name' => [ '/t/', '/s/?a.b[0]=1', '/t/?a.b[0]=1' ],
			'space in array name' => [ '/t/', '/s/?a+b[0]=1', '/t/?a+b[0]=1' ],
			'unclosed bracket' => [ '/t/', '/s/?a[b=1', '/t/?a%5Bb=1' ],
			'order is kept' => [ '/t/', '/s/?z=1&a[x]=2&m=3', '/t/?z=1&a%5Bx%5D=2&m=3' ],
			'repeated name' => [ '/t/', '/s/?a=1&a=2', '/t/?a=1&a=2' ],

			// Values and encoding
			'no value' => [ '/t/', '/s/?flag', '/t/?flag' ],
			'empty value' => [ '/t/', '/s/?flag=', '/t/?flag=' ],
			'zero value' => [ '/t/', '/s/?page=0', '/t/?page=0' ],
			'value containing equals' => [ '/t/', '/s/?q=a=b', '/t/?q=a%3Db' ],
			'encoded space' => [ '/t/', '/s/?q=a%20b', '/t/?q=a+b' ],
			'encoded plus' => [ '/t/', '/s/?q=a%2Bb', '/t/?q=a%2Bb' ],
			'encoded ampersand' => [ '/t/', '/s/?q=a%26b', '/t/?q=a%26b' ],
			'encoded hash' => [ '/t/', '/s/?q=a%23b', '/t/?q=a%23b' ],
			'unicode' => [ '/t/', '/s/?q=caf%C3%A9', '/t/?q=caf%C3%A9' ],
			'new line stays encoded' => [ '/t/', '/s/?q=a%0D%0Ab', '/t/?q=a%0D%0Ab' ],
			'markup is encoded' => [ '/t/', '/s/?q=<b>', '/t/?q=%3Cb%3E' ],
			'empty parts are dropped' => [ '/t/', '/s/?&a=1&&=2&', '/t/?a=1' ],

			// The target's own parameters win
			'appended to target' => [ '/t/?x=1', '/s/?y=2', '/t/?x=1&y=2' ],
			'target value wins' => [ '/t/?x=1', '/s/?x=2&y=3', '/t/?x=1&y=3' ],
			'target without value wins' => [ '/t/?x', '/s/?x=2', '/t/?x' ],
			'target array wins' => [ '/t/?c[]=1', '/s/?c[]=2&c[5]=3&d=4', '/t/?c[]=1&d=4' ],
			'target key wins over whole array' => [ '/t/?f[a]=1', '/s/?f[b]=2', '/t/?f[a]=1' ],
			'similar name is not the same' => [ '/t/?c0=1', '/s/?c[0]=2', '/t/?c0=1&c[0]=2' ],
			'case sensitive names' => [ '/t/?x=1', '/s/?X=2', '/t/?x=1&X=2' ],

			// Targets
			'no request query' => [ '/t/', '/s/', '/t/' ],
			'nothing left to add' => [ '/t/?x=1', '/s/?x=2', '/t/?x=1' ],
			'fragment moves to end' => [ '/t/#top', '/s/?y=2', '/t/?y=2#top' ],
			'query and fragment' => [ '/t/?x=1#top', '/s/?y=2', '/t/?x=1&y=2#top' ],
			'unclosed bracket in target' => [ '/t/?a[x=1', '/s/?a=2', '/t/?a[x=1&a=2' ],
			'unclosed bracket in request' => [ '/t/?a=1', '/s/?a[x=2', '/t/?a=1&a%5Bx=2' ],

			// Requested names can't be used as shortcodes
			'shortcode as array key' => [ '/t/', '/s/?x[unixtime]=1', '/t/?x%5Bunixtime%5D=1' ],
			'shortcode as name' => [ '/t/', '/s/?[userid]=1', '/t/?%5Buserid%5D=1' ],
			'shortcode pair' => [ '/t/', '/s/?[md5]=1&[/md5]', '/t/?%5Bmd5%5D=1&%5B%2Fmd5%5D' ],
			'shortcode in value' => [ '/t/', '/s/?q=[userlogin]', '/t/?q=%5Buserlogin%5D' ],
			// Names that PHP reads as the same can't override the target
			'dot and underscore' => [ '/t/?a.b=1', '/s/?a_b=2&c=3', '/t/?a.b=1&c=3' ],
			'underscore and space' => [ '/t/?a_b=1', '/s/?a+b=2', '/t/?a_b=1' ],
			'unclosed bracket and underscore' => [ '/t/?a_b=1', '/s/?a[b=2', '/t/?a_b=1' ],
			'leading space' => [ '/t/?a=1', '/s/?%20a=2', '/t/?a=1' ],
			'no value beside a name ending the same' => [ '/t/', '/s/?1&x_1=', '/t/?1&x_1=' ],
			'absolute target' => [ 'https://example.com', '/s/?c[0]=1', 'https://example.com?c[0]=1' ],
			'empty target' => [ '', '/s/?y=2', '' ],
		];
	}

	public function testQueryNotPassedWithoutPassFlag() {
		foreach ( [ 'exact', 'ignore', 'exactorder' ] as $type ) {
			$flags = new SourceFlags( [ 'flag_query' => $type ] );

			$this->assertSame( '/t/', Query::add_to_target( '/t/', '/s/?c[0]=1', $flags ) );
		}
	}
}
