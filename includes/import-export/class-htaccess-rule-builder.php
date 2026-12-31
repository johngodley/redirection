<?php

namespace Redirection\ImportExport;

/**
 * Build .htaccess rule lines for redirects.
 */
class HtaccessRuleBuilder {
	/**
	 * @var HtaccessEncoder
	 */
	private $encoder;

	/**
	 * @var HtaccessTargetBuilder
	 */
	private $target_builder;

	/**
	 * @param HtaccessEncoder|null $encoder
	 * @param HtaccessTargetBuilder|null $target_builder
	 */
	public function __construct( ?HtaccessEncoder $encoder = null, ?HtaccessTargetBuilder $target_builder = null ) {
		$this->encoder = $encoder ? $encoder : new HtaccessEncoder();
		$this->target_builder = $target_builder ? $target_builder : new HtaccessTargetBuilder( $this->encoder );
	}

	/**
	 * @param mixed $item Redirect item.
	 * @return array<string>
	 */
	public function build_for_item( $item ) {
		if ( ! $item->is_enabled() ) {
			return [];
		}

		switch ( $item->get_match_type() ) {
			case 'url':
				return $this->add_url( $item, $item->match->url );

			case 'referrer':
				return $this->add_referrer( $item, $item->match );

			case 'agent':
				return $this->add_agent( $item, $item->match );

			case 'server':
				return $this->add_server( $item, $item->match );
		}

		return [];
	}

	/**
	 * @param mixed $item Redirect item.
	 * @param mixed $match_object Redirect match.
	 * @return array<string>
	 */
	private function add_referrer( $item, $match_object ) {
		list( $from, $conditions ) = $this->get_source( $item );

		if ( ( $match_object->url_from === '' && $match_object->url_notfrom === '' ) || $match_object->referrer === '' ) {
			return [];
		}

		$referrer = $match_object->regex ? $this->encoder->encode_regex( $match_object->referrer ) : $this->encoder->encode_from( $match_object->referrer, false );
		$to = $this->get_target_from_match( $item, $match_object->url_from, $match_object->url_notfrom );
		if ( $to === '' ) {
			return [];
		}

		$conditions[] = sprintf( 'RewriteCond %%{HTTP_REFERER} %s [NC]', $referrer );

		return $this->get_rules( $item, $from, $to, $conditions );
	}

	/**
	 * @param mixed $item Redirect item.
	 * @param mixed $match_object Redirect match.
	 * @return array<string>
	 */
	private function add_agent( $item, $match_object ) {
		list( $from, $conditions ) = $this->get_source( $item );

		if ( ( $match_object->url_from === '' && $match_object->url_notfrom === '' ) || $match_object->agent === '' ) {
			return [];
		}

		$agent = $match_object->regex ? $this->encoder->encode_regex( $match_object->agent ) : $this->encoder->encode_target( $match_object->agent );
		$to = $this->get_target_from_match( $item, $match_object->url_from, $match_object->url_notfrom );
		if ( $to === '' ) {
			return [];
		}

		$conditions[] = sprintf( 'RewriteCond %%{HTTP_USER_AGENT} %s [NC]', $agent );

		return $this->get_rules( $item, $from, $to, $conditions );
	}

	/**
	 * @param mixed $item Redirect item.
	 * @param mixed $match_object Redirect match.
	 * @return array<string>
	 */
	private function add_server( $item, $match_object ) {
		$conditions = [];
		$host = wp_parse_url( $match_object->server, PHP_URL_HOST );
		if ( is_string( $host ) ) {
			// A literal space would split the pattern into two arguments
			$conditions[] = sprintf( 'RewriteCond %%{HTTP_HOST} ^%s$ [NC]', str_replace( ' ', '\\s', preg_quote( $host, '/' ) ) );
		}

		return $this->add_url( $item, $match_object->url_from, $conditions );
	}

	/**
	 * @param mixed $item Redirect item.
	 * @param string $target_url Target URL.
	 * @param array<string> $conditions Conditions for the rule.
	 * @return array<string>
	 */
	private function add_url( $item, $target_url, array $conditions = [] ) {
		list( $from, $query_conditions ) = $this->get_source( $item );
		$to = '';
		$match_data = $item->get_match_data();
		if ( $match_data !== null && $target_url !== '' ) {
			$to = $this->target_builder->build( $item->get_action_type(), $target_url, $item->get_action_code(), $match_data );
		}

		// A condition without a rule would apply to the next redirect's rule
		if ( $to === '' ) {
			return [];
		}

		return $this->get_rules( $item, trim( $from ), trim( $to ), array_merge( $conditions, $query_conditions ) );
	}

	/**
	 * Turn a query string into a pattern. Apache matches it as sent by the browser, which is still encoded, and clients
	 * differ in which characters they encode.
	 *
	 * @param string $query Decoded query string.
	 * @return string
	 */
	private function encode_query( $query ) {
		// Each token is an existing encoding or a single byte
		return (string) preg_replace_callback(
			'/%[0-9A-Fa-f]{2}|./s',
			function ( $matches ) {
				return $this->encode_query_token( $matches[0] );
			},
			$query
		);
	}

	/**
	 * @param string $token An existing encoding, such as `%20`, or a single byte.
	 * @return string
	 */
	private function encode_query_token( $token ) {
		$is_encoded = strlen( $token ) === 3;
		$char = $is_encoded ? chr( (int) hexdec( substr( $token, 1 ) ) ) : $token;

		// Match either case of the hex digits
		$encoded = (string) preg_replace_callback(
			'/[A-F]/',
			static function ( $matches ) {
				return '[' . $matches[0] . strtolower( $matches[0] ) . ']';
			},
			sprintf( '%%%02X', ord( $char ) )
		);

		if ( $char === ' ' ) {
			return '(?:%20|\\+)';
		}

		// A `+` in the source may mean a space, unless it was encoded
		if ( $char === '+' ) {
			return $is_encoded ? '(?:\\+|' . $encoded . ')' : '(?:\\+|%20|' . $encoded . ')';
		}

		// These separate parameters, unless encoded
		if ( $char === '&' || $char === '=' ) {
			return $is_encoded ? $encoded : $char;
		}

		if ( preg_match( '/^[A-Za-z0-9_~-]$/', $char ) === 1 ) {
			return $char;
		}

		// Always encoded by a browser
		if ( preg_match( '/^[^\x21-\x7E]|["#<>]$/', $char ) === 1 ) {
			return $encoded;
		}

		$literal = (string) preg_replace( '/[.\\\\+*?\[\]^$(){}|]/', '\\\\$0', $char );

		if ( $char === '.' ) {
			return $literal;
		}

		// A `%` on its own is always encoded
		return $char === '%' ? $encoded : '(?:' . $literal . '|' . $encoded . ')';
	}

	/**
	 * Is the pattern of a rule or condition one that Apache can use? A bad pattern stops the whole site working.
	 *
	 * @param string $line Rule or condition.
	 * @return bool
	 */
	private function is_valid_line( $line ) {
		// Check the line as it will be written to the file
		$line = $this->encoder->sanitize_redirect( $line );

		if ( preg_match( '@^Rewrite(?:Rule|Cond \S+) !?(\S+)(?: |$)@', $line, $matches ) !== 1 ) {
			return false;
		}

		return @preg_match( "\x01" . $matches[1] . "\x01", '' ) !== false;
	}

	/**
	 * Get the lines for a rule. A regex may need more than one rule, and each one needs the conditions.
	 *
	 * @param mixed $item Redirect item.
	 * @param string $from Source.
	 * @param string $to Target and flags.
	 * @param array<string> $conditions Conditions for the rule.
	 * @return array<string> Lines, or nothing if any of them would break the server.
	 */
	private function get_rules( $item, $from, $to, array $conditions ) {
		$rules = $item->is_regex() ? HostBoundary::get_rules( $from, $to ) : [ [ $from, $to ] ];
		$lines = [];

		foreach ( $rules as list( $rule_from, $rule_to ) ) {
			// Apache reads `%1` in a target as a capture from a condition, including the start of an encoding such as `%20`
			$rule_to = (string) preg_replace( '/%(?=[0-9])/', '\\\\%', $rule_to );
			$lines = array_merge( $lines, $conditions, [ sprintf( 'RewriteRule %s %s', $rule_from, $rule_to ) ] );
		}

		// Dropping only a condition would widen the rule, so drop the whole redirect
		foreach ( $lines as $line ) {
			if ( ! $this->is_valid_line( $line ) ) {
				return [];
			}
		}

		return $lines;
	}

	/**
	 * Get the source pattern of a redirect, and any conditions it needs. A rule can't match a query string, so a plain
	 * source with one has it checked by a condition.
	 *
	 * @param mixed $item Redirect item.
	 * @return array{string, array<string>}
	 */
	private function get_source( $item ) {
		$url = $item->get_url();

		if ( $item->is_regex() ) {
			return [ $this->encoder->encode_regex( $url ), [] ];
		}

		$conditions = [];

		// Not parsed as a URL, as a `#` here was decoded from the query and isn't a fragment
		if ( strpos( $url, '?' ) !== false ) {
			list( $url, $query ) = explode( '?', $url, 2 );
			$conditions[] = sprintf( 'RewriteCond %%{QUERY_STRING} ^%s$', $this->encode_query( $query ) );
		}

		return [ $this->encoder->encode_from( $url, $item->source_flags !== null && $item->source_flags->is_ignore_trailing() ), $conditions ];
	}

	/**
	 * @param mixed $item Redirect item.
	 * @param string $url_from
	 * @param string $url_notfrom
	 * @return string
	 */
	private function get_target_from_match( $item, $url_from, $url_notfrom ) {
		$match_data = $item->get_match_data();
		if ( $match_data === null ) {
			return '';
		}

		if ( $url_from !== '' ) {
			return $this->target_builder->build( $item->get_action_type(), $url_from, $item->get_action_code(), $match_data );
		}

		if ( $url_notfrom !== '' ) {
			return $this->target_builder->build( $item->get_action_type(), $url_notfrom, $item->get_action_code(), $match_data );
		}

		return '';
	}
}
