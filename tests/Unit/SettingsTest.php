<?php

declare(strict_types=1);

namespace Matchday_Blocks\Tests\Unit;

use Brain\Monkey\Functions;
use Matchday_Blocks\Admin\Settings;

/**
 * Tests for the settings sanitizers.
 */
class SettingsTest extends TestCase {

	/** @var array<int, array> Arguments of add_settings_error() calls. */
	private $settings_errors = array();

	protected function setUp(): void {
		parent::setUp();
		$this->settings_errors = array();
		$this->options['matchday_blocks_tournament_id'] = '1gf2qmrm0u';
	}

	private function record_settings_errors(): void {
		Functions\when( 'add_settings_error' )->alias(
			function ( ...$args ) {
				$this->settings_errors[] = $args;
			}
		);
	}

	/**
	 * @dataProvider valid_ids
	 */
	public function test_valid_tournament_ids_are_kept( string $input, string $expected ): void {
		$this->record_settings_errors();

		$this->assertSame( $expected, Settings::get_instance()->sanitize_tournament_id( $input ) );
		$this->assertSame( array(), $this->settings_errors );
	}

	public function valid_ids(): array {
		return array(
			'letters and digits'     => array( 'wnzp5jwsg8', 'wnzp5jwsg8' ),
			'older numeric ID'       => array( '1760346940', '1760346940' ),
			'surrounding whitespace' => array( '  1gf2qmrm0u ', '1gf2qmrm0u' ),
			'empty (clears the ID)'  => array( '', '' ),
		);
	}

	/**
	 * @dataProvider invalid_ids
	 */
	public function test_invalid_tournament_ids_keep_the_previous_value( string $input ): void {
		$this->record_settings_errors();

		$this->assertSame( '1gf2qmrm0u', Settings::get_instance()->sanitize_tournament_id( $input ) );
		$this->assertCount( 1, $this->settings_errors );
		$this->assertSame( 'error', $this->settings_errors[0][3] );
	}

	public function invalid_ids(): array {
		return array(
			'tournament page URL' => array( 'https://www.meinturnierplan.de/c/9dg23yo7/sommerturnier/' ),
			'query injection'     => array( 'abc&lang=de' ),
			'space inside'        => array( 'abc def' ),
		);
	}

	/**
	 * Outside admin screens (for example WP-CLI) add_settings_error() does not exist.
	 *
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function test_invalid_id_outside_admin_does_not_fail(): void {
		$this->assertFalse( function_exists( 'add_settings_error' ) );
		$this->assertSame( '1gf2qmrm0u', Settings::get_instance()->sanitize_tournament_id( 'not valid!' ) );
	}

	/**
	 * @dataProvider cache_times
	 */
	public function test_cache_time_is_clamped_to_one_hour_to_one_week( $input, int $expected ): void {
		$this->assertSame( $expected, Settings::get_instance()->sanitize_cache_time( $input ) );
	}

	public function cache_times(): array {
		return array(
			'zero'         => array( 0, 1 ),
			'in range'     => array( '5', 5 ),
			'above a week' => array( 500, 168 ),
			'not a number' => array( 'abc', 1 ),
		);
	}
}
