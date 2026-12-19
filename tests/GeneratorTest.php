<?php
/**
 * Tests for ACFCS_ACF_Generator option normalization and HTML mapping.
 *
 * @package ACF_CraftStudio
 */

use PHPUnit\Framework\TestCase;

final class GeneratorTest extends TestCase {

	private ACFCS_ACF_Generator $generator;

	protected function setUp(): void {
		parent::setUp();
		$this->generator = new ACFCS_ACF_Generator();
	}

	public function test_normalize_options_defaults(): void {
		$opts = $this->generator->normalize_options( array() );

		$this->assertSame( 'array', $opts['image_return'] );
		$this->assertSame( 'standard', $opts['strictness'] );
		$this->assertSame( 'single', $opts['loop_type'] );
		$this->assertSame( 6, $opts['posts_per_page'] );
		$this->assertFalse( $opts['include_escaping'] );
	}

	public function test_normalize_options_whitelists_and_sanitizes(): void {
		$opts = $this->generator->normalize_options(
			array(
				'image_return'     => 'bogus',
				'strictness'       => 'HARDENED!!',
				'posts_per_page'   => '-5',
				'post_type'        => 'Product Type',
				'q_orderby'        => 'title',
				'include_escaping' => '1',
			)
		);

		$this->assertSame( 'bogus', $opts['image_return'] ); // sanitize_key only; whitelist happens at use site
		$this->assertSame( 'hardened', $opts['strictness'] );
		$this->assertSame( 5, $opts['posts_per_page'] );
		$this->assertSame( 'producttype', $opts['post_type'] );
		$this->assertSame( 'title', $opts['orderby'] );
		$this->assertTrue( $opts['include_escaping'] );
	}

	public function test_map_html_explicit_placeholders(): void {
		$result = $this->generator->map_html( '<h1>{text:title}</h1><p>{image:hero_img} {link:cta}</p>' );

		$names = array_column( $result['fields'], 'name' );
		$this->assertContains( 'title', $names );
		$this->assertContains( 'hero_img', $names );
		$this->assertContains( 'cta', $names );

		$types = array_column( $result['fields'], 'type', 'name' );
		$this->assertSame( 'text', $types['title'] );
		$this->assertSame( 'image', $types['hero_img'] );
		$this->assertSame( 'link', $types['cta'] );
	}

	public function test_map_html_detects_repeater_list(): void {
		$html = '<ul><li>One</li><li>Two</li><li>Three</li></ul>';
		$result = $this->generator->map_html( $html );

		$names = array_column( $result['fields'], 'name' );
		$this->assertContains( 'list_items', $names );

		$repeater = null;
		foreach ( $result['fields'] as $f ) {
			if ( 'list_items' === $f['name'] ) {
				$repeater = $f;
			}
		}
		$this->assertNotNull( $repeater );
		$this->assertSame( 'repeater', $repeater['type'] );
		$this->assertNotEmpty( $repeater['sub_fields'] );
	}

	public function test_map_html_returns_snippet_and_suggestions(): void {
		$result = $this->generator->map_html( '<p>Hello world</p>' );

		$this->assertArrayHasKey( 'fields', $result );
		$this->assertArrayHasKey( 'suggestions', $result );
		$this->assertArrayHasKey( 'snippet', $result );
		$this->assertIsString( $result['snippet'] );
	}
}
