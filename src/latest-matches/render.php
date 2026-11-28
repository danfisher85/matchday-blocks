<?php
/**
 * Latest Matches Block Render Template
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

	$tournament_name = isset( $tournament_data['name'] ) ? $tournament_data['name'] : '';

	$finished_matches = array();
	foreach ( $tournament_data['groupMatches'] as $match ) {
		$score1     = isset( $match['score1'] ) ? $match['score1'] : '';
		$score2     = isset( $match['score2'] ) ? $match['score2'] : '';
		$has_result = ! empty( $score1 ) || ! empty( $score2 ) || '0' === $score1 || '0' === $score2;

		if ( $has_result ) {
			$finished_matches[] = $match;
		}
	}

	usort(
		$finished_matches,
		function ( $a, $b ) {
			return strcmp( $b['dateAndTime'], $a['dateAndTime'] );
		}
	);

	$finished_matches = array_slice( $finished_matches, 0, $limit );

	echo '<div ' . wp_kses_data( get_block_wrapper_attributes( array( 'class' => 'matchday-latest-matches' ) ) ) . '>';

	foreach ( $finished_matches as $match ) {
		if ( ! isset( $match['homeParticipant'] ) || ! isset( $match['awayParticipant'] ) ) {
			continue;
		}

		$team1_id = $match['homeParticipant'];
		$team2_id = $match['awayParticipant'];
		$score1   = isset( $match['score1'] ) ? $match['score1'] : '0';
		$score2   = isset( $match['score2'] ) ? $match['score2'] : '0';
		$time     = substr( $match['dateAndTime'], 11, 5 );

		$team1 = isset( $teams[ $team1_id ] ) ? $teams[ $team1_id ] : null;
		$team2 = isset( $teams[ $team2_id ] ) ? $teams[ $team2_id ] : null;

		if ( ! $team1 || ! $team2 ) {
			continue;
		}

		$team1_name = ! empty( $team1['name'] ) ? $team1['name'] : '–';
		$team2_name = ! empty( $team2['name'] ) ? $team2['name'] : '–';
		$team1_logo = isset( $team1['logo']['lx95w'] ) ? $team1['logo']['lx95w'] : '';
		$team2_logo = isset( $team2['logo']['lx95w'] ) ? $team2['logo']['lx95w'] : '';

		echo '<div class="matchday-match-card">';
		echo '<div class="matchday-match-card__content">';
		echo '<div class="matchday-match-card__team matchday-match-card__team--1">';
		echo '<div class="matchday-match-card__team-info">';
		if ( ! empty( $team1_logo ) ) {
			echo '<img src="' . esc_url( $team1_logo ) . '" alt="' . esc_attr( $team1_name ) . '" class="matchday-match-card__logo" />';
		}
		echo '<div class="matchday-match-card__team-name">' . esc_html( $team1_name ) . '</div>';
		echo '</div>';
		echo '<div class="matchday-match-card__score">' . esc_html( $score1 ) . '</div>';
		echo '</div>';
		echo '<div class="matchday-match-card__vs">' . esc_html__( 'VS', 'matchday-blocks' ) . '</div>';
		echo '<div class="matchday-match-card__team matchday-match-card__team--2">';
		echo '<div class="matchday-match-card__team-info">';
		if ( ! empty( $team2_logo ) ) {
			echo '<img src="' . esc_url( $team2_logo ) . '" alt="' . esc_attr( $team2_name ) . '" class="matchday-match-card__logo" />';
		}
		echo '<div class="matchday-match-card__team-name">' . esc_html( $team2_name ) . '</div>';
		echo '</div>';
		echo '<div class="matchday-match-card__score">' . esc_html( $score2 ) . '</div>';
		echo '</div>';
		echo '</div>';
		echo '<div class="matchday-match-card__footer">';
		echo '<div class="matchday-match-card__tournament">' . esc_html( $tournament_name ) . '</div>';
		echo '<div class="matchday-match-card__time">' . esc_html( $time ) . '</div>';
		echo '</div>';
		echo '</div>';
	}

	echo '</div>';
} )( $attributes, $content, $block );
