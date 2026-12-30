<?php

namespace Redirection\ImportExport\Format;

use Redirection\Compare\Agent;
use Redirection\Compare\Referrer;
use Redirection\ImportExport\FormatHandler;
use Redirection\ImportExport\HostBoundary;
use Redirection\ImportExport\ImportRedirect;

/**
 * @phpstan-import-type GroupExport from \Red_Group
 * @phpstan-import-type ImportResult from \Redirection\ImportExport\FormatHandler
 * @phpstan-import-type RedirectMatchData from \Red_Item
 *
 * @phpstan-type SourceMatchOptions array{
 *   flag_query?: 'ignore'|'exact'|'pass'|'exactorder',
 *   flag_case?: bool,
 *   flag_trailing?: bool,
 *   flag_regex?: bool
 * }
 */
class Nginx extends FormatHandler {
	public function force_download() {
		parent::force_download();

		header( 'Content-Type: application/octet-stream' );
		header( 'Content-Disposition: attachment; filename="' . $this->export_filename( 'nginx' ) . '"' );
	}

	/**
	 * @param array<\Red_Item> $items
	 * @param array<GroupExport> $groups
	 * @return string
	 */
	public function get_data( array $items, array $groups ) {
		$lines = [];
		$details = $this->get_export_details();

		$lines[] = '# Created by Redirection';
		$lines[] = '# ' . $details['date'];
		$lines[] = '# Redirection ' . $details['version'] . ' - https://redirection.me';
		$lines[] = '';
		$lines[] = 'server {';

		$parts = [];
		foreach ( $items as $item ) {
			if ( $item->is_enabled() ) {
				$parts[] = $this->get_nginx_item( $item );
			}
		}

		$lines = array_merge(
			$lines,
			array_filter(
				$parts,
				static function ( $part ) {
					return is_string( $part ) && $part !== '';
				}
			)
		);

		$lines[] = '}';
		$lines[] = '';
		$lines[] = '# End of Redirection';

		return implode( PHP_EOL, $lines ) . PHP_EOL;
	}

	/**
	 * @param \Red_Item $item
	 * @return 'permanent'|'redirect'
	 */
	private function get_redirect_code( $item ) {
		if ( $item->get_action_code() === 301 ) {
			return 'permanent';
		}

		return 'redirect';
	}

	/**
	 * @param mixed $group Group resolver.
	 * @param ImportRedirect $redirect Redirect saver.
	 * @param string $filename Path to the file to import.
	 * @param bool $is_dry_run Whether this is a dry run.
	 * @return ImportResult
	 */
	public function load( $group, $redirect, $filename, $is_dry_run, array $options = [] ) {
		unset( $options );
		return $this->get_import_result( $group, $redirect );
	}

	/**
	 * @param \Red_Item $item
	 * @return string|false
	 */
	private function get_nginx_item( $item ) {
		$match_data = $item->get_match_data();
		$match_data = is_array( $match_data ) ? $match_data : [];
		$line = false;

		switch ( $item->get_match_type() ) {
			case 'url':
				$line = $this->add_url( $item, $match_data );
				break;

			case 'agent':
				$line = $this->add_agent( $item, $match_data );
				break;

			case 'referrer':
				$line = $this->add_referrer( $item, $match_data );
				break;
		}

		if ( is_string( $line ) && $line !== '' ) {
			return '    ' . $line;
		}

		return false;
	}

	/**
	 * @param \Red_Item $item
	 * @param RedirectMatchData $match_data
	 * @return string
	 */
	private function add_url( $item, array $match_data ) {
		/** @var SourceMatchOptions|null $source */
		$source = isset( $match_data['source'] ) && is_array( $match_data['source'] ) ? $match_data['source'] : null;
		$regex = $item->source_flags !== null && $item->source_flags->is_regex();

		if ( $item->get_action_type() === 'error' ) {
			return $this->get_error_location( $item->get_url(), $item->get_action_code(), $source, $regex );
		}

		return implode( "\n    ", $this->get_redirect( $item->get_url(), $item->get_action_data(), $this->get_redirect_code( $item ), $source, $regex ) );
	}

	/**
	 * @param \Red_Item $item
	 * @param RedirectMatchData $match_data
	 * @return string
	 */
	private function add_agent( $item, array $match_data ) {
		$lines = [];
		/** @var SourceMatchOptions|null $source */
		$source = isset( $match_data['source'] ) && is_array( $match_data['source'] ) ? $match_data['source'] : null;
		$regex = $item->source_flags !== null && $item->source_flags->is_regex();

		$match = $item->match;
		if ( ! ( $match instanceof Agent ) ) {
			return '';
		}

		if ( $match->url_from !== '' ) {
			$lines[] = 'if ( $http_user_agent ~* ' . $this->get_condition_pattern( $match->agent, $match->regex ) . ' ) {';
			$lines[] = '        ' . $this->get_conditional_action( $item, $item->get_url(), $match->url_from, $source, $regex );
			$lines[] = '    }';
		}

		if ( $match->url_notfrom !== '' ) {
			$lines[] = 'if ( $http_user_agent !~* ' . $this->get_condition_pattern( $match->agent, $match->regex ) . ' ) {';
			$lines[] = '        ' . $this->get_conditional_action( $item, $item->get_url(), $match->url_notfrom, $source, $regex );
			$lines[] = '    }';
		}

		return implode( "\n", $lines );
	}

	/**
	 * @param \Red_Item $item
	 * @param RedirectMatchData $match_data
	 * @return string
	 */
	private function add_referrer( $item, array $match_data ) {
		$lines = [];
		/** @var SourceMatchOptions|null $source */
		$source = isset( $match_data['source'] ) && is_array( $match_data['source'] ) ? $match_data['source'] : null;
		$regex = $item->source_flags !== null && $item->source_flags->is_regex();

		$match = $item->match;
		if ( ! ( $match instanceof Referrer ) ) {
			return '';
		}

		if ( $match->url_from !== '' ) {
			$lines[] = 'if ( $http_referer ~* ' . $this->get_condition_pattern( $match->referrer, $match->regex ) . ' ) {';
			$lines[] = '        ' . $this->get_conditional_action( $item, $item->get_url(), $match->url_from, $source, $regex );
			$lines[] = '    }';
		}

		if ( $match->url_notfrom !== '' ) {
			$lines[] = 'if ( $http_referer !~* ' . $this->get_condition_pattern( $match->referrer, $match->regex ) . ' ) {';
			$lines[] = '        ' . $this->get_conditional_action( $item, $item->get_url(), $match->url_notfrom, $source, $regex );
			$lines[] = '    }';
		}

		return implode( "\n", $lines );
	}

	/**
	 * @param string $line
	 * @param string $target
	 * @param 'permanent'|'redirect' $code
	 * @param SourceMatchOptions|null $source
	 * @param bool $regex
	 * @return array<string>
	 */
	private function get_redirect( $line, $target, $code, $source, $regex = false ) {
		$target_url = new \Red_Url_Encode( $target );
		$from = '^' . $this->get_source_pattern( $line, $regex ) . '$';

		if ( isset( $source['flag_case'] ) && $source['flag_case'] ) {
			$from = '(?i)' . $from;
		}

		$to = $target_url->get_as_target();
		$rules = [ [ $from, $to ] ];

		if ( $regex ) {
			// nginx redirects to the target as it is, so a capture at the start must not give it a scheme or host
			$rules = preg_match( '@^/?\$[1-9]@', $to ) === 1 ? HostBoundary::get_leading_capture_rules( $from, $to ) : HostBoundary::get_rules( $from, $to );
		}

		return array_map(
			fn( array $rule ): string => 'rewrite ' . $this->quote_pattern( $rule[0] ) . ' ' . $rule[1] . ' ' . $code . ';',
			$rules
		);
	}

	/**
	 * Convert a source URL into an nginx regex pattern, without the ^ and $ anchors.
	 *
	 * A regex source is already a PCRE pattern that matches against the path, as nginx does, so it is used as-is. URL encoding
	 * it would break the regex (`\.` becomes `%5C.`, `(?!` becomes `(?%21`) and remove the leading slash.
	 *
	 * @param string $line Source URL.
	 * @param bool $regex Is the source a regex?
	 * @return string
	 */
	private function get_source_pattern( $line, $regex ) {
		$line = ltrim( $line, '^' );

		if ( $regex ) {
			// Remove the end anchor, but keep an escaped (literal) dollar
			$line = (string) preg_replace( '/(?<!\\\\)((?:\\\\\\\\)*)\$+\z/', '$1', $line );
			// Remove anything after a newline, and any control characters
			$line = (string) preg_replace( "/[\r\n\t].*?$/s", '', $line );
			return (string) preg_replace( '/[^\PC\s]/u', '', $line );
		}

		$source_url = new \Red_Url_Encode( rtrim( $line, '$' ) );
		return $source_url->get_as_source();
	}

	/**
	 * Convert an agent or referrer value into an nginx regex pattern.
	 *
	 * A regex is unanchored, as it is when matched by the plugin. Anything else must match the whole value literally.
	 *
	 * @param string $value Agent or referrer.
	 * @param bool $regex Is the value a regex?
	 * @return string
	 */
	private function get_condition_pattern( $value, $regex ) {
		return $this->quote_pattern( $regex ? $value : '^' . preg_quote( $value ) . '$' );
	}

	/**
	 * Make a regex pattern safe to use as an nginx config token.
	 *
	 * nginx's config parser treats `\\`, `\"`, `\'`, `\t`, `\r`, and `\n` as escapes in any token, so a backslash before one
	 * of those is doubled, as is a trailing backslash, which would otherwise escape the end of the token. A pattern that is
	 * empty, starts with `#`, or contains whitespace, `;`, `{`, `}`, or a quote must be quoted.
	 *
	 * @param string $pattern Regex pattern.
	 * @return string
	 */
	private function quote_pattern( $pattern ) {
		$pattern = (string) preg_replace( '/\\\\(?=[\\\\"\'trn]|\z)/', '\\\\\\\\', $pattern );

		if ( preg_match( '/^#|^\z|[\s;{}"\']/', $pattern ) === 1 ) {
			return '"' . str_replace( '"', '\\"', $pattern ) . '"';
		}

		return $pattern;
	}

	/**
	 * @param \Red_Item $item
	 * @param string $line
	 * @param string $target
	 * @param SourceMatchOptions|null $source
	 * @param bool $regex
	 * @return string
	 */
	private function get_conditional_action( $item, $line, $target, $source, $regex ) {
		if ( $item->get_action_type() === 'error' ) {
			return $this->get_error_return( $item->get_action_code() );
		}

		return implode( "\n        ", $this->get_redirect( $line, $target, $this->get_redirect_code( $item ), $source, $regex ) );
	}

	/**
	 * @param string $line
	 * @param int $code
	 * @param SourceMatchOptions|null $source
	 * @param bool $regex
	 * @return string
	 */
	private function get_error_location( $line, $code, $source, $regex = false ) {
		return implode(
			"\n",
			[
				$this->get_location_line( $line, $source, $regex ) . ' {',
				'        ' . $this->get_error_return( $code ),
				'    }',
			]
		);
	}

	/**
	 * @param string $line
	 * @param SourceMatchOptions|null $source
	 * @param bool $regex
	 * @return string
	 */
	private function get_location_line( $line, $source, $regex = false ) {
		$is_case = isset( $source['flag_case'] ) && $source['flag_case'];

		if ( $regex || $is_case ) {
			$from = '^' . $this->get_source_pattern( $line, $regex ) . '$';

			return 'location ' . ( $is_case ? '~* ' : '~ ' ) . $this->quote_pattern( $from );
		}

		$source_url = new \Red_Url_Encode( $line );

		return 'location = ' . $source_url->get_as_target();
	}

	/**
	 * @param int $code
	 * @return string
	 */
	private function get_error_return( $code ) {
		return 'return ' . intval( $code, 10 ) . ';';
	}
}
