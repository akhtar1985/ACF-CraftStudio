<?php
/**
 * Tests for ACFCS_Code_Auditor::validate_slug().
 *
 * @package ACF_CraftStudio
 */

use PHPUnit\Framework\TestCase;

final class SlugValidationTest extends TestCase {

	private ACFCS_Code_Auditor $auditor;

	protected function setUp(): void {
		parent::setUp();
		$this->auditor = new ACFCS_Code_Auditor();
	}

	private function severities( array $result ): array {
		return array_column( $result['issues'], 'severity' );
	}

	private function messages( array $result ): string {
		return implode( ' | ', array_column( $result['issues'], 'message' ) );
	}

	public function test_clean_slug_has_no_issues(): void {
		$result = $this->auditor->validate_slug( 'team-member' );

		$this->assertTrue( $result['valid'] );
		$this->assertSame( array(), $result['issues'] );
	}

	public function test_empty_slug_is_critical(): void {
		$result = $this->auditor->validate_slug( '' );

		$this->assertFalse( $result['valid'] );
		$this->assertContains( 'critical', $this->severities( $result ) );
	}

	public function test_invalid_characters_are_critical(): void {
		$result = $this->auditor->validate_slug( 'My Slug!' );

		$this->assertFalse( $result['valid'] );
		$this->assertStringContainsString( 'Invalid characters', $this->messages( $result ) );
	}

	public function test_reserved_post_type_slug_is_critical(): void {
		$result = $this->auditor->validate_slug( 'post' );

		$this->assertFalse( $result['valid'] );
		$this->assertStringContainsString( 'reserved', $this->messages( $result ) );
	}

	public function test_reserved_taxonomy_slug(): void {
		$result = $this->auditor->validate_slug( 'category', 'taxonomy' );

		$this->assertFalse( $result['valid'] );
		$this->assertStringContainsString( 'reserved', $this->messages( $result ) );
	}

	public function test_wp_prefix_is_a_warning_not_critical(): void {
		$result = $this->auditor->validate_slug( 'wp_custom_type' );

		$this->assertTrue( $result['valid'] );
		$this->assertContains( 'warning', $this->severities( $result ) );
		$this->assertStringContainsString( 'wp_', $this->messages( $result ) );
	}

	public function test_long_post_type_slug_warns(): void {
		$result = $this->auditor->validate_slug( 'this-is-a-very-long-post-type-slug' );

		$this->assertTrue( $result['valid'] );
		$this->assertStringContainsString( 'truncated', $this->messages( $result ) );
	}

	public function test_numeric_start_is_a_warning(): void {
		$result = $this->auditor->validate_slug( '404' );

		$this->assertTrue( $result['valid'] );
		$this->assertStringContainsString( 'start with a letter', $this->messages( $result ) );
	}

	public function test_rewrite_slug_percent_gets_notice(): void {
		$result = $this->auditor->validate_slug( 'product/%product_cat%', 'rewrite' );

		// '%' is also an invalid character, so the slug is critical AND gets the notice.
		$this->assertFalse( $result['valid'] );
		$this->assertContains( 'critical', $this->severities( $result ) );
		$this->assertContains( 'notice', $this->severities( $result ) );
		$this->assertStringContainsString( '%-placeholder', $this->messages( $result ) );
	}

	public function test_result_echoes_slug_and_kind(): void {
		$result = $this->auditor->validate_slug( 'events', 'taxonomy' );

		$this->assertSame( 'events', $result['slug'] );
		$this->assertSame( 'taxonomy', $result['kind'] );
	}
}
