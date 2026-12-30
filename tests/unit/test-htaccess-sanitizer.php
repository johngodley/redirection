<?php

require_once PLUGIN_PATH . '/includes/import-export/sanitizer/class-htaccess-sanitizer.php';

use Redirection\ImportExport\Sanitizer\HtaccessSanitizer;

class HtaccessSanitizerTest extends TestCase {
	private function get_sanitizer() {
		return new HtaccessSanitizer();
	}

	public function testSanitizeRegexPreservesOptionalRegexSuffix() {
		$this->assertEquals( '^contact-us(/.*)?$', $this->get_sanitizer()->sanitize_regex( '^/contact-us(/.*)?$' ) );
	}

	public function testSanitizeRegexStripsUnsafeCharacters() {
		$this->assertEquals( '^', $this->get_sanitizer()->sanitize_regex( "^\t/thing value\nignored" ) );
	}

	public function testSanitizeRemovesApacheArgumentSeparators() {
		$this->assertEquals( '^a.*http://example.com/[P]', $this->get_sanitizer()->sanitize_regex( "^a.*\fhttp://example.com/\v[P]" ) );
		$this->assertEquals( 'RewriteCond %{HTTP_REFERER} ab[NC]', $this->get_sanitizer()->sanitize_redirect( "RewriteCond %{HTTP_REFERER} a\fb\v[NC]" ) );
	}

	public function testSanitizeRedirectRemovesUnsafeSequences() {
		$this->assertEquals( 'RewriteRuletestalert(1)', $this->get_sanitizer()->sanitize_redirect( "RewriteRule\ttest\t<?alert(1)>" ) );
	}
}
