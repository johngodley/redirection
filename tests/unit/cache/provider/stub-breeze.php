<?php

// phpcs:disable Generic.Files.OneObjectStructurePerFile

class Breeze_PurgeCache {
	public static $flushes = [];

	public static function breeze_cache_flush( $flush_cache = true, $clear_ocp = true, $purge_all_html_folder = false ) {
		self::$flushes[] = [ $flush_cache, $clear_ocp, $purge_all_html_folder ];
	}
}

class Breeze_CloudFlare_Helper {
	public static $resets = [];
	public static $purges = [];
	public static $enabled = false;

	public static function is_cloudflare_enabled() {
		return self::$enabled;
	}

	public static function reset_all_cache( array $home_url = [] ) {
		self::$resets[] = $home_url;
	}

	public static function purge_cloudflare_cache_urls( array $specific_urls = [] ) {
		self::$purges[] = $specific_urls;
	}
}
