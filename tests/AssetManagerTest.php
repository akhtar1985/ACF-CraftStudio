<?php
/**
 * Tests for ACFCS_Asset_Manager snippet builders and scanners.
 *
 * @package ACF_CraftStudio
 */

use PHPUnit\Framework\TestCase;

final class AssetManagerTest extends TestCase {

	private ACFCS_Asset_Manager $assets;

	protected function setUp(): void {
		parent::setUp();
		$this->assets = new ACFCS_Asset_Manager();
	}

	public function test_extract_enqueues_finds_script_and_style(): void {
		$php = <<<'PHP'
<?php
wp_enqueue_script( 'main', '/js/main.js', array( 'jquery' ), '1.0', true );
wp_enqueue_style( 'theme', get_stylesheet_uri() );
// wp_enqueue_script( 'commented-out', '/x.js' );
PHP;

		$items = $this->assets->extract_enqueues( 'functions.php', $php );
		$handles = array_column( $items, 'handle' );

		$this->assertContains( 'main', $handles );
		$this->assertContains( 'theme', $handles );
		$this->assertNotContains( 'commented-out', $handles );
	}

	public function test_extract_enqueues_reports_line_numbers(): void {
		$php = "<?php\n\nwp_enqueue_script( 'late', '/late.js' );\n";
		$items = $this->assets->extract_enqueues( 'functions.php', $php );

		$this->assertCount( 1, $items );
		$this->assertSame( 3, $items[0]['line'] );
	}

	public function test_extract_enqueues_empty_source(): void {
		$this->assertSame( array(), $this->assets->extract_enqueues( 'x.php', '<?php // nothing' ) );
	}

	public function test_enqueue_snippet_default_script(): void {
		$snippet = $this->assets->build_enqueue_snippet( array() );

		$this->assertStringContainsString( 'wp_enqueue_script', $snippet );
		$this->assertStringContainsString( '/assets/js/main.js', $snippet );
		$this->assertStringContainsString( 'wp_enqueue_scripts', $snippet );
	}

	public function test_enqueue_snippet_rejects_traversal(): void {
		$snippet = $this->assets->build_enqueue_snippet(
			array(
				'type'     => 'script',
				'rel_path' => '../../etc/passwd',
			)
		);

		$this->assertStringContainsString( '/assets/js/main.js', $snippet );
		$this->assertStringNotContainsString( 'passwd', $snippet );
	}

	public function test_enqueue_snippet_keeps_safe_path_and_condition(): void {
		$snippet = $this->assets->build_enqueue_snippet(
			array(
				'type'            => 'style',
				'handle'          => 'landing',
				'rel_path'        => '/assets/css/landing.css',
				'condition'       => 'post_type',
				'condition_value' => 'product',
			)
		);

		$this->assertStringContainsString( 'wp_enqueue_style', $snippet );
		$this->assertStringContainsString( "'landing'", $snippet );
		$this->assertStringContainsString( 'is_singular', $snippet );
		$this->assertStringContainsString( 'product', $snippet );
	}

	public function test_enqueue_snippet_escapes_quotes_in_condition(): void {
		$snippet = $this->assets->build_enqueue_snippet(
			array(
				'condition'       => 'post_type',
				'condition_value' => "it's",
			)
		);

		// The generated PHP must contain a properly escaped literal, not a raw quote.
		$this->assertStringContainsString( "it\\'s", $snippet );
	}

	public function test_safe_js_wraps_and_indents(): void {
		$js = $this->assets->build_safe_js( 'my-widget', "console.log('hi');" );

		$this->assertStringContainsString( 'data-acfcs-component="my-widget"', $js );
		$this->assertStringContainsString( "console.log('hi');", $js );
	}

	public function test_safe_js_sanitizes_namespace_and_defaults_body(): void {
		$js = $this->assets->build_safe_js( 'Bad Name!!' );

		$this->assertStringContainsString( 'data-acfcs-component="badname"', $js );
		$this->assertStringContainsString( 'Initialise the component', $js );
	}

	public function test_human_size(): void {
		$this->assertSame( '—', $this->assets->human_size( 0 ) );
		$this->assertSame( '—', $this->assets->human_size( -5 ) );
		$this->assertStringContainsString( 'KB', $this->assets->human_size( 2048 ) );
		$this->assertStringContainsString( 'MB', $this->assets->human_size( 5 * 1024 * 1024 ) );
	}
}
