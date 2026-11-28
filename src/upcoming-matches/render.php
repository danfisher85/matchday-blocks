<?php
/**
 * Upcoming Matches Block Render Template
 *
 * @package Matchday_Blocks
 * @since   1.0.0
 * @version 1.1.4
 *
 * @var array $attributes Block attributes.
 * @var string $content Block content.
 * @var WP_Block $block Block instance.
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

( function ( $attributes, $content, $block ) {
	$limit = isset( $attributes['limit'] ) ? intval( $attributes['limit'] ) : 4;

	$tournament_data_handler = \Matchday_Blocks\API\Tournament_Data::get_instance();
	$tournament_data         = $tournament_data_handler->get_tournament_data();

	// Get manager instance for helper methods.
	$manager = \Matchday_Blocks\Blocks\Blocks_Manager::get_instance();

	if ( is_wp_error( $tournament_data ) ) {
		$manager->render_message( $tournament_data->get_error_message() );
		return;
	}

	if ( empty( $tournament_data['participants'] ) || empty( $tournament_data['groupMatches'] ) ) {
		$manager->render_message( __( 'Tournament data is incomplete or invalid.', 'matchday-blocks' ) );
		return;
	}

	$teams = $tournament_data['participants'];

	$groups = array();
	if ( ! empty( $tournament_data['groups'] ) ) {
		foreach ( $tournament_data['groups'] as $index => $group ) {
			$groups[ $index ] = $group['displayId'];
		}
	}

	$tournament_name = isset( $tournament_data['name'] ) ? $tournament_data['name'] : '';

	$future_matches = array();
	foreach ( $tournament_data['groupMatches'] as $match ) {
		$score1     = isset( $match['score1'] ) ? $match['score1'] : '';
		$score2     = isset( $match['score2'] ) ? $match['score2'] : '';
		$has_result = ! empty( $score1 ) || ! empty( $score2 ) || '0' === $score1 || '0' === $score2;

		if ( ! $has_result ) {
			$future_matches[] = $match;
		}
	}

	usort(
		$future_matches,
		function ( $a, $b ) {
			return strcmp( $a['dateAndTime'], $b['dateAndTime'] );
		}
	);

	$future_matches = array_slice( $future_matches, 0, $limit );

	echo '<div ' . wp_kses_data( get_block_wrapper_attributes( array( 'class' => 'matchday-future-matches' ) ) ) . '>';

	foreach ( $future_matches as $match ) {
		if ( ! isset( $match['homeParticipant'] ) || ! isset( $match['awayParticipant'] ) ) {
			continue;
		}

		$team1_id   = $match['homeParticipant'];
		$team2_id   = $match['awayParticipant'];
		$group_id   = isset( $match['groupId'] ) ? $match['groupId'] : null;
		$group_name = ( null !== $group_id && isset( $groups[ $group_id ] ) ) ? $groups[ $group_id ] : '';
		$date_time  = $match['dateAndTime'];
		$time       = substr( $date_time, 11, 5 );
		$date       = substr( $date_time, 0, 10 );

		$formatted_date = $manager->format_date(
			$date,
			/* translators: Upcoming Matches date format, see https://www.php.net/manual/datetime.format.php */
			_x( 'F j, Y', 'upcoming match date format', 'matchday-blocks' )
		);

		$team1 = isset( $teams[ $team1_id ] ) ? $teams[ $team1_id ] : null;
		$team2 = isset( $teams[ $team2_id ] ) ? $teams[ $team2_id ] : null;

		if ( ! $team1 || ! $team2 ) {
			continue;
		}

		$team1_name = ! empty( $team1['name'] ) ? $team1['name'] : '–';
		$team2_name = ! empty( $team2['name'] ) ? $team2['name'] : '–';
		$team1_logo = isset( $team1['logo']['lx160'] ) ? $team1['logo']['lx160'] : '';
		$team2_logo = isset( $team2['logo']['lx160'] ) ? $team2['logo']['lx160'] : '';

		echo '<div class="matchday-future-match-card">';
		echo '<div class="matchday-future-match-card__header">';
		echo '<div class="matchday-future-match-card__tournament">' . esc_html( $tournament_name ) . '</div>';
		if ( ! empty( $group_name ) ) {
			/* translators: %s: group name */
			echo '<div class="matchday-future-match-card__group">' . esc_html( sprintf( __( 'Group %s', 'matchday-blocks' ), $group_name ) ) . '</div>';
		}
		echo '</div>';
		echo '<div class="matchday-future-match-card__content">';
		echo '<div class="matchday-future-match-card__teams">';
		echo '<div class="matchday-future-match-card__team matchday-future-match-card__team--1">';
		if ( ! empty( $team1_logo ) ) {
			echo '<img src="' . esc_url( $team1_logo ) . '" alt="' . esc_attr( $team1_name ) . '" class="matchday-future-match-card__logo" />';
		}
		echo '<div class="matchday-future-match-card__team-name">' . esc_html( $team1_name ) . '</div>';
		echo '</div>';
		echo '<div class="matchday-future-match-card__vs">' . esc_html__( 'VS', 'matchday-blocks' ) . '</div>';
		echo '<div class="matchday-future-match-card__team matchday-future-match-card__team--2">';
		if ( ! empty( $team2_logo ) ) {
			echo '<img src="' . esc_url( $team2_logo ) . '" alt="' . esc_attr( $team2_name ) . '" class="matchday-future-match-card__logo" />';
		}
		echo '<div class="matchday-future-match-card__team-name">' . esc_html( $team2_name ) . '</div>';
		echo '</div>';
		echo '</div>';
		echo '</div>';
		echo '<div class="matchday-future-match-card__footer">';
		echo '<div class="matchday-future-match-card__date">' . esc_html( $formatted_date ) . '</div>';
		echo '<div class="matchday-future-match-card__time">' . esc_html( $time ) . '</div>';
		echo '</div>';
		echo '</div>';
	}

	echo '</div>';
} )( $attributes, $content, $block );
