<?php

class WpeCommon {
	public static $purges = 0;

	public static $calls = [];

	public static function purge_varnish_cache( $post_id = null, $force = false ) {
		self::$purges++;
		self::$calls[] = [ 'varnish', $post_id, $force ];
	}

	public static function clear_cdn_cache() {
		self::$calls[] = [ 'cdn' ];
	}
}
