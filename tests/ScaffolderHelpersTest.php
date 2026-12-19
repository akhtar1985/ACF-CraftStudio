<?php
/**
 * Tests for ACFCS_Scaffolder slug/PHP-string helpers.
 *
 * @package ACF_CraftStudio
 */

use PHPUnit\Framework\TestCase;

final class ScaffolderHelpersTest extends TestCase {

	private ACFCS_Scaffolder $scaffolder;

	protected function setUp(): void {
		parent::setUp();
		$this->scaffolder = new ACFCS_Scaffolder();
	}

	public function test_normalize_slug_lowercases_and_hyphenates(): void {
		$this->assertSame( 'hello-world', $this->scaffolder->normalize_slug( 'Hello World!' ) );
		$this->assertSame( 'my-theme', $this->scaffolder->normalize_slug( 'My Theme' ) );
		$this->assertSame( 'mytheme', $this->scaffolder->normalize_slug( 'My_Theme' ) );
	}

	public function test_normalize_slug_rejects_empty(): void {
		$result = $this->scaffolder->normalize_slug( '!!!' );
		$this->assertInstanceOf( WP_Error::class, $result );
	}

	public function test_normalize_slug_rejects_over_40_chars(): void {
		$result = $this->scaffolder->normalize_slug( str_repeat( 'a', 41 ) );
		$this->assertInstanceOf( WP_Error::class, $result );
	}

	public function test_php_slug_prefixes_and_sanitizes(): void {
		$this->assertSame( 'acfcs_my_block', $this->scaffolder->php_slug( 'My Block!' ) );
		$this->assertSame( 'acfcs_hero', $this->scaffolder->php_slug( '--Hero--' ) );
	}

	public function test_php_string_escapes_single_quotes_and_backslashes(): void {
		$this->assertSame( "don\\'t", $this->scaffolder->php_string( "don't" ) );
		$this->assertSame( 'C:\\\\path', $this->scaffolder->php_string( 'C:\\path' ) );
		$this->assertSame( 'plain', $this->scaffolder->php_string( 'plain' ) );
	}
}
