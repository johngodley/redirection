<?php

namespace Redirection\Core;

/**
 * Find the host in a configured target URL, so that text from a request or a capture can be kept out of it.
 */
class TargetHost {
	/**
	 * A shortcode tag. Names are those WordPress allows. This doesn't match an IPv6 host, such as `[::1]`, or a tag
	 * containing a regex reference.
	 */
	public const SHORTCODE_TAG = '\[/?(?![0-9a-f]*:[0-9a-f:.]*(?:%[^\]]*)?\])[^<>&/\[\]\x00-\x20=$\\\\]+(?:\s[^\[\]$\\\\]*)?/?\]';

	/**
	 * The start of a URL with a host. A browser finds the host of these schemes even without the `//`, such as in
	 * `https:example.com`, and treats a backslash as a slash. Any other scheme has a host only after a `//`.
	 */
	private const ORIGIN = '(?:(?:file|ftp|https?|wss?):[/\\\\]*+|(?:[a-z][a-z0-9+.-]*:)?[/\\\\]{2,}+)';

	/**
	 * A regex reference, such as `$1`, `${1}`, or `\1`.
	 */
	private const REFERENCE = '(?:\$\{[0-9]{1,2}\}|\$[0-9]{1,2}|\\\\[0-9]{1,2})';

	/**
	 * Remove any shortcode tags.
	 *
	 * @param string $url Target URL.
	 * @return string
	 */
	public static function strip_tags( $url ) {
		return (string) preg_replace( '@' . self::SHORTCODE_TAG . '@i', '', $url );
	}

	/**
	 * Find where the host written in a target ends.
	 *
	 * A reference that follows a complete host, such as in `https://example.com$1`, ends it. A reference at the start of
	 * the host, or after a `-`, `.`, `_`, or `@`, is part of it, such as in `https://$1.example.com`.
	 *
	 * The tags of a wrapping shortcode, such as `[lower]` and `[/lower]`, are ignored, so that they can't hide the start or
	 * end of the host. A shortcode on its own, such as `[siteurl]`, is replaced by its output, so is part of the host.
	 *
	 * @param string $url Configured target URL.
	 * @return int|null Offset in the target, or `null` if it doesn't have a host.
	 */
	public static function find_end( $url ) {
		// A shortcode on its own is masked with text of the same length, which keeps the offsets
		$masked = (string) preg_replace_callback(
			'@' . self::SHORTCODE_TAG . '@i',
			static function ( $matches ) use ( $url ) {
				$name = substr( $matches[0], 1, strcspn( $matches[0], " \t\r\n/]", 1 ) );

				if ( $name === '' || stripos( $url, '[/' . $name . ']' ) !== false ) {
					return $matches[0];
				}

				return str_repeat( 'x', strlen( $matches[0] ) );
			},
			$url
		);
		$parts = preg_split( '@' . self::SHORTCODE_TAG . '@i', $masked, -1, PREG_SPLIT_OFFSET_CAPTURE );

		if ( $parts === false ) {
			return null;
		}

		$stripped = implode( '', array_column( $parts, 0 ) );

		if ( preg_match( '@^' . self::ORIGIN . '@i', $stripped, $matches ) !== 1 ) {
			return null;
		}

		$end = strlen( $matches[0] );
		$incomplete = true;

		while ( preg_match( '@\G(?:(' . self::REFERENCE . ')|[^/\\\\?#])@', $stripped, $token, 0, $end ) === 1 ) {
			$is_reference = isset( $token[1] );

			if ( ! $incomplete && ( $is_reference || $token[0] === '$' ) ) {
				break;
			}

			if ( ! $is_reference ) {
				$incomplete = strpos( '-._@', $token[0] ) !== false;
			}

			$end += strlen( $token[0] );
		}

		foreach ( $parts as list( $text, $offset ) ) {
			if ( $end < strlen( $text ) ) {
				return $offset + $end;
			}

			$end -= strlen( $text );
		}

		return strlen( $url );
	}

	/**
	 * Is the whole host of the URL made of references, such as in `//$1`?
	 *
	 * @param string $url URL without shortcodes.
	 * @return bool
	 */
	public static function is_captured_host( $url ) {
		return preg_match( '@^' . self::ORIGIN . '(?=' . self::REFERENCE . '*+(?:[/\\\\?#]|$))@i', $url ) === 1;
	}
}
