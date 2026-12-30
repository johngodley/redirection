<?php

class WpeCommon {
	public static $purges = 0;

	public static function purge_varnish_cache() {
		self::$purges++;
	}
}
