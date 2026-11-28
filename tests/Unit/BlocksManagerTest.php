<?php

declare(strict_types=1);

namespace Matchday_Blocks\Tests\Unit;

use Matchday_Blocks\Blocks\Blocks_Manager;

/**
 * Tests for the helpers the block templates use.
 */
class BlocksManagerTest extends TestCase {

	private function manager(): Blocks_Manager {
		return Blocks_Manager::get_instance();
	}

	/**
	 * @dataProvider ordinals
	 */
	public function test_ordinal_suffix( int $number, string $expected ): void {
		$this->assertSame( $expected, $this->manager()->get_ordinal_suffix( $number ) );
	}

	public function ordinals(): array {
		return array(
			array( 1, '1st' ),
			array( 2, '2nd' ),
			array( 3, '3rd' ),
			array( 4, '4th' ),
			array( 11, '11th' ),
			array( 12, '12th' ),
			array( 13, '13th' ),
			array( 21, '21st' ),
			array( 111, '111th' ),
		);
	}

	/**
	 * @dataProvider final_match_titles
	 */
	public function test_final_match_title( array $mode_mapping, string $expected ): void {
		$this->assertSame( $expected, $this->manager()->get_final_match_title( $mode_mapping ) );
	}

	public function final_match_titles(): array {
		return array(
			'final'            => array( array( 'round' => 1, 'match' => 1 ), 'Final' ),
			'third place'      => array( array( 'round' => 1, 'match' => 2 ), 'Match for 3rd Place' ),
			'semifinal'        => array( array( 'round' => 2, 'match' => 2 ), '2nd Semifinal' ),
			'quarterfinal'     => array( array( 'round' => 3, 'match' => 4 ), '4th Quarterfinal' ),
			'round of 16'      => array( array( 'round' => 4, 'match' => 1 ), '' ),
			'missing mapping'  => array( array(), '' ),
		);
	}

	public function test_team_source_descriptions(): void {
		$groups = array( 0 => 'A', 1 => 'B' );

		$this->assertSame( '1st Group A', $this->manager()->get_team_source_description( array( 'type' => 'group', 'group' => 0, 'rank' => 1 ), $groups ) );
		$this->assertSame( '2nd Group 3', $this->manager()->get_team_source_description( array( 'type' => 'group', 'group' => 2, 'rank' => 2 ), $groups ), 'Unknown group falls back to its number' );
		$this->assertSame( 'Winner 1st Semifinal', $this->manager()->get_team_source_description( array( 'type' => 'knockout', 'round' => 2, 'match' => 1, 'rank' => 1 ), $groups ) );
		$this->assertSame( 'Loser 3rd Quarterfinal', $this->manager()->get_team_source_description( array( 'type' => 'knockout', 'round' => 3, 'match' => 3, 'rank' => 2 ), $groups ) );
		$this->assertSame( '', $this->manager()->get_team_source_description( array(), $groups ) );
	}

	public function test_format_date(): void {
		$this->assertSame( 'Saturday, June 6, 2026', $this->manager()->format_date( '2026-06-06', 'l, F j, Y' ) );
		$this->assertSame( 'TBD', $this->manager()->format_date( 'TBD', 'F j, Y' ), 'Unparseable dates pass through' );
	}

	public function test_error_messages_are_hidden_from_visitors(): void {
		ob_start();
		$this->manager()->render_message( 'API returned error code: 500' );
		$this->assertSame( '', ob_get_clean() );
	}

	public function test_error_messages_are_shown_to_editors(): void {
		$this->can_edit = true;

		ob_start();
		$this->manager()->render_message( 'API returned error code: 500' );

		$this->assertSame(
			'<div class="wp-block-matchday-test matchday-error"><p>API returned error code: 500</p></div>',
			ob_get_clean()
		);
	}

	public function test_public_messages_are_shown_to_everyone(): void {
		ob_start();
		$this->manager()->render_message( 'Standings are hidden for this tournament.', true );

		$this->assertStringContainsString( 'Standings are hidden', (string) ob_get_clean() );
	}
}
