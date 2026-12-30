<?php

namespace LiteSpeed;

class Purge {
	public static $urls = [];
	public static $page_purges = 0;

	public static function cls() {
		return new self();
	}

	public function purge_url( $url, $purge2 = false, $quiet = false ) {
		self::$urls[] = [ $url, $purge2, $quiet ];
	}

	public static function purge_all_lscache() {
		self::$page_purges++;
	}
}
