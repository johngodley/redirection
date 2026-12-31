<?php

namespace Redirection\ImportExport\Sanitizer;

/**
 * Sanitize data for .htaccess rules.
 */
class HtaccessSanitizer {
	/**
	 * @param string $url URL.
	 * @return string
	 */
	public function sanitize_regex( $url ) {
		// Apache treats a vertical tab or form feed as an argument separator
		$url = str_replace( [ "\v", "\f" ], '', $url );
		$url = (string) preg_replace( "/[\r\n\t].*?$/s", '', $url );
		$url = (string) preg_replace( '/[^\PC\s]/u', '', $url );
		// Removed from every line later, so remove now to check what the pattern really starts with
		$url = $this->remove_tags( $url );
		$url = str_replace( ' ', '\\s', $url );
		$url = str_replace( '%24', '$', $url );
		$url = ltrim( $url, '/' );
		$url = (string) preg_replace( '@^\^/@', '^', $url );
		// Apache reads a leading quote as the start of a quoted argument, which may never end
		$url = (string) preg_replace( '@^(!?)(["\'])@', '$1\\\\$2', $url );

		// Apache reads a final `\\` and the space after it as an escaped space, joining the next argument to the pattern
		$url = (string) preg_replace_callback(
			'@\\\\+$@',
			static function ( $matches ) {
				$length = strlen( $matches[0] );

				return $length % 2 === 0 ? str_repeat( '\\x5C', intdiv( $length, 2 ) ) : $matches[0];
			},
			$url
		);

		return $url;
	}

	/**
	 * @param string $text Text.
	 * @return string
	 */
	public function sanitize_redirect( $text ) {
		$text = str_replace( [ "\r", "\n", "\t", "\v", "\f" ], '', $text );
		$text = (string) preg_replace( '/[^\PC\s]/u', '', $text );

		return $this->remove_tags( $text );
	}

	/**
	 * @param string $text Text.
	 * @return string
	 */
	private function remove_tags( $text ) {
		// Repeat, as removing one sequence can join the characters around it into another
		$count = 0;

		do {
			$text = str_replace( [ '<?', '>' ], '', $text, $count );
		} while ( $count > 0 );

		return $text;
	}
}
