<?php

declare(strict_types=1);

namespace Matchday_Blocks\Tests\Unit;

/**
 * Renders each block template (src/{block}/render.php) with the synthetic
 * tournament in tests/fixtures/tournament.json and checks the output.
 *
 * PHPUnit turns PHP notices and warnings into failures, so these tests also
 * catch undefined-index bugs on optional API fields.
 */
class BlockRenderTest extends TestCase {

	/**
	 * Text content of the HTML, with tags replaced by single spaces.
	 */
	private function text( string $html ): string {
		return trim( (string) preg_replace( '/\s+/', ' ', strip_tags( str_replace( '<', ' <', $html ) ) ) );
	}

	/**
	 * @dataProvider blocks
	 */
	public function test_block_wrapper_attributes_are_on_the_outer_element( string $block, string $class ): void {
		$html = $this->render( $block, array(), $this->fixture() );

		$this->assertStringStartsWith( '<div class="wp-block-matchday-test ' . $class . '">', $html );
	}

	/**
	 * @dataProvider blocks
	 */
	public function test_api_errors_are_hidden_from_visitors_and_shown_to_editors( string $block ): void {
		$error = new \WP_Error( 'api_error', 'API returned error code: 500' );

		$this->assertSame( '', $this->render( $block, array(), $error ) );

		$this->can_edit = true;
		$this->assertStringContainsString( 'API returned error code: 500', $this->render( $block, array(), $error ) );
	}

	public function blocks(): array {
		return array(
			'standings'        => array( 'standings', 'matchday-standings' ),
			'match schedule'   => array( 'match-schedule', 'matchday-match-schedule' ),
			'latest matches'   => array( 'latest-matches', 'matchday-latest-matches' ),
			'upcoming matches' => array( 'upcoming-matches', 'matchday-future-matches' ),
		);
	}

	public function test_standings_show_every_group_and_the_final_standings(): void {
		$html = $this->render( 'standings', array(), $this->fixture() );
		$text = $this->text( $html );

		$this->assertStringContainsString( 'Group A', $text );
		$this->assertStringContainsString( 'Group B', $text );
		$this->assertStringContainsString( '1st Alpha FC 1 2:0 +2 3', $text );
		$this->assertStringContainsString( '2nd Beta United 1 0:2 -2 0', $text );
		$this->assertStringContainsString( '– – – –:– – –', $text, 'Unnamed team without stats shows placeholders' );
		$this->assertStringContainsString( 'src="' . 'https://img.example/lx95/group-a.png' . '"', $html );
		$this->assertStringContainsString( '<h3 class="matchday-standings__group-title">Final Standings</h3>', $html );
		$this->assertStringContainsString( 'Final Standings Pl Participants 1st Alpha FC 2nd –', $text );
	}

	public function test_standings_can_show_a_single_group_without_final_standings(): void {
		$text = $this->text(
			$this->render(
				'standings',
				array(
					'group'              => 'b',
					'showFinalStandings' => false,
				),
				$this->fixture()
			)
		);

		$this->assertStringContainsString( 'Group B', $text );
		$this->assertStringNotContainsString( 'Group A', $text );
		$this->assertStringNotContainsString( 'Final Standings', $text );
	}

	public function test_hidden_standings_show_a_notice_to_everyone(): void {
		$data              = $this->fixture();
		$data['hideRanks'] = 'all';

		$this->assertStringContainsString( 'Standings are hidden for this tournament.', $this->render( 'standings', array(), $data ) );
	}

	public function test_match_schedule_groups_matches_by_stage_and_date(): void {
		$html = $this->render( 'match-schedule', array(), $this->fixture() );
		$text = $this->text( $html );

		$this->assertStringContainsString( 'Preliminary Round Saturday, June 6, 2026', $text );
		$this->assertStringContainsString( 'Sunday, June 7, 2026', $text );
		$this->assertStringContainsString( '1 10:00 A Alpha FC : Beta United 2:0', $text );
		$this->assertStringContainsString( '3 09:00 A Beta United : Alpha FC -:-', $text );
		$this->assertStringContainsString( 'Final Round Sunday, June 7, 2026 № Start Match Result 1st Semifinal', $text );
		$this->assertStringContainsString( 'Alpha FC 1st Group A : – 2nd Group B 1:0', $text );
		$this->assertStringNotContainsString( '>6<', $html, 'Final without both teams assigned is not listed yet' );
	}

	public function test_match_schedule_date_filter(): void {
		$text = $this->text( $this->render( 'match-schedule', array( 'date' => '2026-06-06' ), $this->fixture() ) );

		$this->assertStringContainsString( 'Saturday, June 6, 2026', $text );
		$this->assertStringNotContainsString( 'June 7', $text );
	}

	public function test_latest_matches_lists_played_matches_newest_first(): void {
		$text = $this->text( $this->render( 'latest-matches', array( 'limit' => 4 ), $this->fixture() ) );

		$this->assertSame( 'Gamma SC 0 VS – 0 Test Cup 10:20 Alpha FC 2 VS Beta United 0 Test Cup 10:00', $text );
	}

	public function test_latest_matches_respects_the_limit(): void {
		$text = $this->text( $this->render( 'latest-matches', array( 'limit' => 1 ), $this->fixture() ) );

		$this->assertStringNotContainsString( 'Alpha FC', $text );
	}

	public function test_upcoming_matches_lists_unplayed_matches_oldest_first(): void {
		$html = $this->render( 'upcoming-matches', array( 'limit' => 4 ), $this->fixture() );

		$this->assertSame(
			'Test Cup Group A Beta United VS Alpha FC June 7, 2026 09:00 Test Cup Group B – VS Gamma SC June 7, 2026 09:20',
			$this->text( $html )
		);
		$this->assertStringContainsString( 'src="https://img.example/lx160/beta.png"', $html );
	}
}
