<?php

use Redirection\Cache\Registry;

class CacheProvidersTest extends WP_UnitTestCase {
	public function testBuiltInProvidersLoad() {
		Registry::set_providers( null );

		$ids = array_map(
			function ( $provider ) {
				return $provider->get_id();
			},
			Registry::get_all()
		);

		$this->assertSame(
			[ 'wp-rocket', 'litespeed', 'w3-total-cache', 'wp-super-cache', 'wp-fastest-cache', 'sg-optimizer', 'cache-enabler', 'breeze', 'nginx-helper', 'wp-engine', 'kinsta' ],
			$ids
		);
	}
}
