<?php
/**
 * Tests for ACFCS_Plugin settings handling.
 *
 * @package ACF_CraftStudio
 */

use PHPUnit\Framework\TestCase;

final class SettingsTest extends TestCase {

	private ACFCS_Plugin $plugin;

	protected function setUp(): void {
		parent::setUp();
		$this->plugin = ACFCS_Plugin::instance();
	}

	protected function tearDown(): void {
		delete_option( ACFCS_OPTION );
		parent::tearDown();
	}

	public function test_empty_input_zeroes_checkboxes_but_keeps_numeric_defaults(): void {
		// sanitize_settings is a form sanitizer: absent checkboxes mean "off".
		// Defaults for missing keys are applied later by get_settings() merge.
		$clean = $this->plugin->sanitize_settings( array() );

		foreach ( array( 'enable_dev_bar', 'dev_bar_queries', 'dev_bar_hide_mobile', 'json_sync', 'enable_zidan' ) as $key ) {
			$this->assertSame( 0, $clean[ $key ], "{$key} should be 0 for empty input" );
		}
		$this->assertSame( 500, $clean['scan_file_limit'] );
		$this->assertSame( 100, $clean['asset_size_budget_kb'] );
		$this->assertSame( 'bottom-left', $clean['dev_bar_position'] );
	}

	public function test_non_array_input_is_safe(): void {
		$clean = $this->plugin->sanitize_settings( 'garbage' );
		$this->assertSame( 0, $clean['enable_dev_bar'] );
		$this->assertSame( 500, $clean['scan_file_limit'] );
	}

	public function test_checkboxes_coerce_to_zero_or_one(): void {
		$clean = $this->plugin->sanitize_settings(
			array(
				'enable_dev_bar'      => '1',
				'dev_bar_queries'     => '',
				'json_sync'           => 'yes',
				'enable_zidan'        => 0,
				'dev_bar_hide_mobile' => 'on',
			)
		);

		$this->assertSame( 1, $clean['enable_dev_bar'] );
		$this->assertSame( 0, $clean['dev_bar_queries'] );
		$this->assertSame( 1, $clean['json_sync'] );
		$this->assertSame( 0, $clean['enable_zidan'] );
		$this->assertSame( 1, $clean['dev_bar_hide_mobile'] );
	}

	public function test_position_whitelist(): void {
		foreach ( array( 'bottom-left', 'bottom-right', 'top-right' ) as $pos ) {
			$clean = $this->plugin->sanitize_settings( array( 'dev_bar_position' => $pos ) );
			$this->assertSame( $pos, $clean['dev_bar_position'] );
		}

		$clean = $this->plugin->sanitize_settings( array( 'dev_bar_position' => 'middle-center' ) );
		$this->assertSame( 'bottom-left', $clean['dev_bar_position'] );
	}

	public function test_numeric_clamps(): void {
		$clean = $this->plugin->sanitize_settings(
			array(
				'scan_file_limit'      => 1,
				'asset_size_budget_kb' => 99999,
			)
		);
		$this->assertSame( 50, $clean['scan_file_limit'] );
		$this->assertSame( 2000, $clean['asset_size_budget_kb'] );

		$clean = $this->plugin->sanitize_settings(
			array(
				'scan_file_limit'      => 99999,
				'asset_size_budget_kb' => 1,
			)
		);
		$this->assertSame( 2000, $clean['scan_file_limit'] );
		$this->assertSame( 10, $clean['asset_size_budget_kb'] );
	}

	public function test_get_settings_merges_stored_with_defaults(): void {
		update_option( ACFCS_OPTION, array( 'enable_zidan' => 0, 'scan_file_limit' => 750 ) );

		$settings = $this->plugin->get_settings();

		$this->assertSame( 0, $settings['enable_zidan'] );
		$this->assertSame( 750, $settings['scan_file_limit'] );
		$this->assertSame( ACFCS_Plugin::default_settings()['enable_dev_bar'], $settings['enable_dev_bar'] );
		$this->assertCount( 11, $settings );
	}

	public function test_get_settings_handles_corrupt_option(): void {
		update_option( ACFCS_OPTION, 'not-an-array' );
		$this->assertSame( ACFCS_Plugin::default_settings(), $this->plugin->get_settings() );
	}
}
