<?php

namespace LiteSpeed;

class Purge {
	public static $urls = [];

	public static function cls() {
		return new self();
	}

	public function purge_url( $url, $purge2 = false, $quiet = false ) {
		self::$urls[] = [ $url, $purge2, $quiet ];
	}
}
