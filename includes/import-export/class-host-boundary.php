<?php

namespace Redirection\ImportExport;

use Redirection\Core\TargetHost;

/**
 * Stop a capture in a server rewrite rule changing the host of its target.
 *
 * A rule with a target such as `https://example.com$1` is run by the server, so a captured value of `@other.example` would
 * make `other.example` the host. Such a rule becomes two rules, to be used in order:
 *
 * - the target as written, for when the captured value is a path or is empty
 * - the target with a `/` after the host, for anything else
 *
 * A target that starts with a capture, such as `$1`, is split in the same way for servers that redirect to it as it is.
 */
class HostBoundary {
	/**
	 * Get the rules needed for a source pattern and target.
	 *
	 * @param string $from Regex source, as written to the server config.
	 * @param string $to Target, as written to the server config. This may be followed by flags, separated with a space.
	 * @return array<array{0: string, 1: string}> Rules of source and target.
	 */
	public static function get_rules( $from, $to ) {
		$end = TargetHost::find_end( $to );

		// Only a capture, or a `$`, straight after the host needs protecting
		if ( $end === null || substr( $to, $end, 1 ) !== '$' ) {
			return [ [ $from, $to ] ];
		}

		$rules = [];

		if ( preg_match( '@\G\$([1-9])@', $to, $matches, 0, $end ) === 1 ) {
			$path_only = self::require_path( $from, (int) $matches[1], (string) substr( $to, $end + 2 ) );

			if ( $path_only !== null ) {
				$rules[] = [ $path_only, $to ];
			}
		}

		$rules[] = [ $from, substr_replace( $to, '/', $end, 0 ) ];

		return $rules;
	}

	/**
	 * Get the rules needed for a target that starts with a capture, or a `/` and a capture, for a server that redirects
	 * to the target as it is. The capture must not be able to give it a scheme or host.
	 *
	 * A target of `/$1` is prefixed with `/.`, which is always a path on this site. A target of `$1` is treated the same
	 * way if the captured value starts with a `/`. Anything else is made a relative path with `./`, which resolves to the
	 * same place as the value on its own, but can't be read as a scheme.
	 *
	 * @param string $from Regex source, as written to the server config.
	 * @param string $to Target, as written to the server config.
	 * @return array<array{0: string, 1: string}> Rules of source and target.
	 */
	public static function get_leading_capture_rules( $from, $to ) {
		if ( preg_match( '@^(/?)\$([1-9])@', $to, $matches ) !== 1 ) {
			return [ [ $from, $to ] ];
		}

		if ( $matches[1] === '/' ) {
			return [ [ $from, '/.' . $to ] ];
		}

		$rules = [];
		$path_only = self::require_path( $from, (int) $matches[2], (string) substr( $to, 2 ) );

		if ( $path_only !== null ) {
			$rules[] = [ $path_only, '/.' . $to ];
		}

		$rules[] = [ $from, './' . $to ];

		return $rules;
	}

	/**
	 * Change a pattern so that it only matches if a captured value is a path.
	 *
	 * The pattern is matched as it is inside a lookahead, so the captures are the same and have the same numbers, and the
	 * value is then checked. `(*COMMIT)` stops the pattern looking for another match if the check fails.
	 *
	 * An empty or unused capture is also allowed if only a path, query, or fragment can follow it in the target.
	 *
	 * @param string $pattern Regex pattern.
	 * @param int $number Capture group number.
	 * @param string $rest Target after the reference.
	 * @return string|null Changed pattern, or `null` if the pattern can't be changed.
	 */
	private static function require_path( $pattern, $number, $rest ) {
		$group = '\\' . $number;
		$is_path = '(?s:.*?)(?=/)' . $group;

		if ( preg_match( '@^(?:$|[/?#\s])@', $rest ) === 1 ) {
			$check = '(?(' . $number . ')(?:(?=(?s:.*)\z' . $group . ')|' . $is_path . '))';
		} else {
			$check = '(?=(?s:.*)\z(?!' . $group . '))' . $is_path;
		}

		$changed = '(?=' . $pattern . ')(*COMMIT)' . $check;

		// Verbs can't be used inside a lookahead, and a group that doesn't exist won't compile
		if ( strpos( $pattern, '(*' ) !== false || @preg_match( "\x01" . $changed . "\x01", '' ) === false ) {
			return null;
		}

		return $changed;
	}
}
