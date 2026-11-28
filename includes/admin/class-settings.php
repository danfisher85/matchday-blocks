<?php
/**
 * Settings Admin Page
 *
 * Handles the MeinTurnierplan settings page in the WordPress admin.
 *
 * @package   Matchday_Blocks
 * @since     1.0.0
 * @version   1.1.4
 */

namespace Matchday_Blocks\Admin;

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
		exit;
}

/**
 * Settings class
 *
 * Manages the plugin settings page and options registration.
 *
 * @since 1.0.0
 */
class Settings {

	/**
	 * Plugin option key for tournament ID
	 *
	 * @since 1.0.0
	 * @var string
	 */
	const OPTION_TOURNAMENT_ID = 'matchday_blocks_tournament_id';

	/**
	 * Plugin option key for cache time
	 *
	 * @since 1.0.0
	 * @var string
	 */
	const OPTION_CACHE_TIME = 'matchday_blocks_cache_time';

	/**
	 * Settings page slug
	 *
	 * @since 1.0.0
	 * @var string
	 */
	const PAGE_SLUG = 'matchday-blocks-settings';

	/**
	 * Settings group name
	 *
	 * @since 1.0.0
	 * @var string
	 */
	const SETTINGS_GROUP = 'matchday_blocks_settings';

	/**
	 * Settings section ID
	 *
	 * @since 1.0.0
	 * @var string
	 */
	const SECTION_ID = 'matchday_blocks_tournament_section';

	/**
	 * Transient key for tournament data cache
	 *
	 * @since 1.0.0
	 * @var string
	 */
	const TRANSIENT_KEY = 'matchday_blocks_tournament_data';

	/**
	 * Instance of this class
	 *
	 * @since 1.0.0
	 * @var Settings|null
	 */
	private static $instance = null;

	/**
	 * Get singleton instance
	 *
	 * @since 1.0.0
	 * @return Settings
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor
	 *
	 * Hooks into WordPress to register settings and admin page.
	 *
	 * @since 1.0.0
	 */
	private function __construct() {
		$this->init_hooks();
	}

	/**
	 * Initialize WordPress hooks
	 *
	 * @since 1.0.0
	 * @return void
	 */
	private function init_hooks() {
		add_action( 'admin_menu', array( $this, 'register_admin_page' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_styles' ) );
		add_action( 'wp_ajax_matchday_blocks_clear_cache', array( $this, 'ajax_clear_cache' ) );
	}

	/**
	 * Enqueue admin styles
	 *
	 * @since 1.0.0
	 * @param string $hook_suffix The current admin page.
	 * @return void
	 */
	public function enqueue_admin_styles( $hook_suffix ) {
		// Only load on our settings page.
		if ( 'toplevel_page_' . self::PAGE_SLUG !== $hook_suffix ) {
			return;
		}

		wp_enqueue_style(
			'matchday-blocks-admin',
			MATCHDAY_BLOCKS_PLUGIN_URL . 'assets/css/admin.css',
			array(),
			MATCHDAY_BLOCKS_VERSION
		);

		// Enqueue admin script for AJAX.
		wp_enqueue_script(
			'matchday-blocks-admin',
			MATCHDAY_BLOCKS_PLUGIN_URL . 'assets/js/admin.js',
			array( 'jquery' ),
			MATCHDAY_BLOCKS_VERSION,
			true
		);

		// Localize script with AJAX data.
		wp_localize_script(
			'matchday-blocks-admin',
			'matchdayBlocks',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'matchday_blocks_clear_cache' ),
				'i18n'    => array(
					'clearing'     => __( 'Clearing cache...', 'matchday-blocks' ),
					'cleared'      => __( 'Cache cleared successfully!', 'matchday-blocks' ),
					'error'        => __( 'Error clearing cache. Please try again.', 'matchday-blocks' ),
					'confirmClear' => __( 'Are you sure you want to clear the cache?', 'matchday-blocks' ),
				),
			)
		);
	}

	/**
	 * Register the admin settings page
	 *
	 * @since   1.0.0
	 * @version 1.1.0
	 * @return void
	 */
	public function register_admin_page() {
		$icon = 'data:image/svg+xml;base64,' . base64_encode( '<svg viewBox="0 0 512 512" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M49 176.163V49.0026H462.997C462.997 70.2549 462.997 97.9596 462.997 119.209C462.997 132.918 455.506 139.543 438.468 139.543H388.226H331.329H305.081C295.529 139.543 292.39 139.268 284.113 144.048L147.294 223.041C128.526 223.041 109.756 223.041 90.9879 223.041C58.7608 223.041 49 201.038 49 176.163ZM462.997 226.479C462.997 249.01 462.997 266.615 462.997 289.146C462.997 298.967 457.576 306.541 444.42 306.541H309.011L237.127 265.038C228.78 260.217 229.732 251.232 237.232 246.902L309.011 205.462H331.329H388.226C406.517 205.462 420.493 205.462 438.782 205.462C455.679 205.462 462.997 208.996 462.997 226.479Z"/><path d="M462.997 386.128C462.997 392.699 462.997 399.272 462.997 405.844V463H49C49 418.907 49 374.815 49 330.725C49 325.997 49 325.269 49 320.542C49 303.197 63.176 288.962 85.1363 288.962H147.294C192.901 315.292 238.506 341.624 284.113 367.952C292.39 372.731 293.684 372.459 303.234 372.459C352.809 372.459 397.921 372.459 447.499 372.459C458.197 372.459 462.997 378.051 462.997 386.128Z"/></svg>' );

		add_menu_page(
			__( 'Matchday Settings', 'matchday-blocks' ),
			__( 'Matchday', 'matchday-blocks' ),
			'manage_options',
			self::PAGE_SLUG,
			array( $this, 'render_settings_page' ),
			$icon,
			65
		);
	}

	/**
	 * Register plugin settings and fields
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function register_settings() {
		// Register the tournament ID setting.
		register_setting(
			self::SETTINGS_GROUP,
			self::OPTION_TOURNAMENT_ID,
			array(
				'type'              => 'string',
				'sanitize_callback' => array( $this, 'sanitize_tournament_id' ),
				'default'           => '',
			)
		);

		// Register the cache time setting.
		register_setting(
			self::SETTINGS_GROUP,
			self::OPTION_CACHE_TIME,
			array(
				'type'              => 'integer',
				'sanitize_callback' => array( $this, 'sanitize_cache_time' ),
				'default'           => 1,
			)
		);

		// Add settings section.
		add_settings_section(
			self::SECTION_ID,
			__( 'Tournament Configuration', 'matchday-blocks' ),
			array( $this, 'render_section_description' ),
			self::PAGE_SLUG
		);

		// Add tournament ID field.
		add_settings_field(
			self::OPTION_TOURNAMENT_ID,
			__( 'Tournament ID', 'matchday-blocks' ),
			array( $this, 'render_tournament_id_field' ),
			self::PAGE_SLUG,
			self::SECTION_ID
		);

		// Add cache time field.
		add_settings_field(
			self::OPTION_CACHE_TIME,
			__( 'Cache Time', 'matchday-blocks' ),
			array( $this, 'render_cache_time_field' ),
			self::PAGE_SLUG,
			self::SECTION_ID
		);
	}

	/**
	 * Render the settings section description
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function render_section_description() {
		echo '<p>' . esc_html__(
			'Enter your MeinTurnierplan tournament ID to fetch and display tournament data on your site.',
			'matchday-blocks'
		) . '</p>';
	}

	/**
	 * Render the tournament ID input field
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function render_tournament_id_field() {
		$tournament_id = $this->get_tournament_id();
		?>
		<input
			type="text"
			name="<?php echo esc_attr( self::OPTION_TOURNAMENT_ID ); ?>"
			id="<?php echo esc_attr( self::OPTION_TOURNAMENT_ID ); ?>"
			value="<?php echo esc_attr( $tournament_id ); ?>"
			class="regular-text"
			placeholder="<?php esc_attr_e( 'Enter tournament ID', 'matchday-blocks' ); ?>"
		/>
		<p class="description">
			<?php esc_html_e( 'The tournament ID from MeinTurnierplan (e.g., 1gf2qmrm0u). Find it on your tournament page under "Share on…" → "Tournament ID – Copy ID".', 'matchday-blocks' ); ?>
		</p>
		<?php
	}

	/**
	 * Render the cache time input field
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function render_cache_time_field() {
		$cache_time = $this->get_cache_time();
		?>
		<input
			type="number"
			name="<?php echo esc_attr( self::OPTION_CACHE_TIME ); ?>"
			id="<?php echo esc_attr( self::OPTION_CACHE_TIME ); ?>"
			value="<?php echo esc_attr( $cache_time ); ?>"
			class="small-text"
			min="1"
			max="168"
			step="1"
		/>
		<span><?php esc_html_e( 'hour(s)', 'matchday-blocks' ); ?></span>
		<p class="description">
			<?php esc_html_e( 'How long to cache tournament data before fetching fresh data (1-168 hours)', 'matchday-blocks' ); ?>
		</p>
		<?php
	}

	/**
	 * Sanitize the tournament ID
	 *
	 * Tournament IDs contain letters and digits (e.g. "1gf2qmrm0u", or
	 * "1760346940" for older tournaments). Anything else, such as a pasted
	 * URL, is rejected and the previous value is kept. This also keeps the ID
	 * safe to put into the API URL unencoded.
	 *
	 * @since 1.1.4
	 * @param mixed $value Input value.
	 * @return string Sanitized tournament ID.
	 */
	public function sanitize_tournament_id( $value ) {
		$value = trim( sanitize_text_field( (string) $value ) );

		if ( '' === $value || preg_match( '/^[A-Za-z0-9_-]+$/', $value ) ) {
			return $value;
		}

		// Only available on admin screens (not, for example, in WP-CLI).
		if ( function_exists( 'add_settings_error' ) ) {
			add_settings_error(
				'matchday_blocks_messages',
				'matchday_blocks_invalid_tournament_id',
				__( 'The Tournament ID may only contain letters and digits, for example 1gf2qmrm0u. On MeinTurnierplan, open your tournament, click "Share on…" and use "Tournament ID – Copy ID". The previous value was kept.', 'matchday-blocks' ),
				'error'
			);
		}

		return (string) get_option( self::OPTION_TOURNAMENT_ID, '' );
	}

	/**
	 * Sanitize cache time value
	 *
	 * @since 1.0.0
	 * @param mixed $value Input value.
	 * @return int Sanitized cache time.
	 */
	public function sanitize_cache_time( $value ) {
		$cache_time = absint( $value );

		// Ensure value is between 1 and 168 hours (1 week).
		if ( $cache_time < 1 ) {
			$cache_time = 1;
		} elseif ( $cache_time > 168 ) {
			$cache_time = 168;
		}

		return $cache_time;
	}

	/**
	 * Render the settings page
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function render_settings_page() {
		// Check user capabilities.
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		// Handle settings update.
		$this->maybe_handle_settings_update();

		// Show admin notices.
		settings_errors( 'matchday_blocks_messages' );
		?>
		<div class="wrap">
			<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>
			<?php $this->render_privacy_notice(); ?>
			<div class="matchday-blocks-settings-layout">
				<div class="matchday-blocks-column-main">
					<form action="options.php" method="post">
						<?php
						settings_fields( self::SETTINGS_GROUP );
						do_settings_sections( self::PAGE_SLUG );
						submit_button( __( 'Save Settings', 'matchday-blocks' ) );
						?>
					</form>
				</div>
				<div class="matchday-blocks-column-sidebar">
					<?php $this->render_status_card(); ?>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Show a confirmation after the settings were saved
	 *
	 * The cache is not cleared here: this runs on every load of the
	 * `settings-updated` URL, including page refreshes. Changing the
	 * tournament ID clears the cache through its `update_option_` hook.
	 *
	 * @since   1.0.0
	 * @version 1.1.4
	 * @return void
	 */
	private function maybe_handle_settings_update() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( ! isset( $_GET['settings-updated'] ) ) {
			return;
		}

		// Don't report success when a value was rejected.
		if ( get_settings_errors( 'matchday_blocks_messages' ) ) {
			return;
		}

		add_settings_error(
			'matchday_blocks_messages',
			'matchday_blocks_message',
			__( 'Settings saved.', 'matchday-blocks' ),
			'success'
		);
	}

	/**
	 * Render the tournament status card
	 *
	 * Shows tournament ID and cache status.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	private function render_status_card() {
		$tournament_id = $this->get_tournament_id();

		if ( empty( $tournament_id ) ) {
			return;
		}
		?>
		<div class="card matchday-blocks-status-card">
			<h2><?php esc_html_e( 'Tournament Data Status', 'matchday-blocks' ); ?></h2>

			<p>
				<strong><?php esc_html_e( 'Tournament ID:', 'matchday-blocks' ); ?></strong>
				<?php echo esc_html( $tournament_id ); ?>
			</p>

			<p>
				<strong><?php esc_html_e( 'API URL:', 'matchday-blocks' ); ?></strong>
				<code><?php echo esc_url( $this->get_api_url( $tournament_id ) ); ?></code>
			</p>

			<?php $this->render_cache_status(); ?>
		</div>
		<?php
	}

	/**
	 * Render cache status message
	 *
	 * @since   1.0.0
	 * @version 1.1.4
	 * @return void
	 */
	private function render_cache_status() {
		$cached_data = get_transient( self::TRANSIENT_KEY );
		$last_error  = \Matchday_Blocks\API\Tournament_Data::get_instance()->get_last_error();

		if ( false !== $last_error ) {
			echo '<p class="matchday-blocks-status-error">' . esc_html(
				sprintf(
					/* translators: %s: Error message */
					__( 'The last attempt to fetch tournament data failed: %s', 'matchday-blocks' ),
					$last_error
				)
			) . '</p>';
		}

		if ( $cached_data ) {
			echo '<p class="matchday-blocks-status-success">✓ ' . esc_html__(
				'Tournament data is cached and ready to use.',
				'matchday-blocks'
			) . '</p>';
		} else {
			echo '<p class="matchday-blocks-status-warning">⚠ ' . esc_html__(
				'Tournament data is not cached. It will be fetched on the first request.',
				'matchday-blocks'
			) . '</p>';
		}

		// Also offer the button after a failed fetch, so the admin can retry
		// without waiting for the remembered error to expire.
		if ( $cached_data || false !== $last_error ) {
			echo '<p>';
			?>
			<button type="button" id="matchday-clear-cache-btn" class="button button-secondary">
				<?php esc_html_e( 'Clear Cache Now', 'matchday-blocks' ); ?>
			</button>
			<span id="matchday-cache-message"></span>
			<?php
			echo '</p>';
		}
	}

	/**
	 * Render the privacy / external services notice
	 *
	 * Informs site admins that tournament data (including team logos) is
	 * fetched from MeinTurnierplan and that logos are stored locally to
	 * protect visitor privacy.
	 *
	 * @since 1.0.0
	 * @return void
	 */
	private function render_privacy_notice(): void {
		?>
		<div class="notice notice-info is-dismissible">
			<p>
				<?php
				printf(
					/* translators: 1: Link to MeinTurnierplan, 2: Link to their privacy policy */
					esc_html__( 'This plugin fetches tournament data (match results, standings, team names and logos) from %1$s. To protect your visitors\' privacy, team logos are downloaded and served locally — visitor browsers will never contact MeinTurnierplan\'s servers directly. Please review their %2$s.', 'matchday-blocks' ),
					'<a href="https://www.meinturnierplan.de" target="_blank" rel="noopener noreferrer">MeinTurnierplan</a>',
					'<a href="https://www.meinturnierplan.de/legal.php?t=privacy&v=2019-04-20&l=en" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Privacy Policy', 'matchday-blocks' ) . '</a>'
				);
				?>
			</p>
		</div>
		<?php
	}

	/**
	 * Get the tournament ID from options
	 *
	 * @since 1.0.0
	 * @return string
	 */
	public function get_tournament_id() {
		return get_option( self::OPTION_TOURNAMENT_ID, '' );
	}

	/**
	 * Get the API URL for a tournament ID
	 *
	 * @since 1.0.0
	 * @param string $tournament_id Tournament ID.
	 * @return string
	 */
	private function get_api_url( $tournament_id ) {
		return 'https://www.meinturnierplan.de/json/json.php?id=' . $tournament_id;
	}

	/**
	 * Get cache time setting
	 *
	 * @since 1.0.0
	 * @return int Cache time in hours.
	 */
	public function get_cache_time() {
		return get_option( self::OPTION_CACHE_TIME, 1 );
	}

	/**
	 * AJAX handler for clearing cache
	 *
	 * @since 1.0.0
	 * @return void
	 */
	public function ajax_clear_cache() {
		// Verify nonce.
		check_ajax_referer( 'matchday_blocks_clear_cache', 'nonce' );

		// Check user capabilities.
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error(
				array(
					'message' => __( 'You do not have permission to perform this action.', 'matchday-blocks' ),
				)
			);
		}

		// Clear cached tournament data and locally stored logo files.
		$cleared = \Matchday_Blocks\API\Tournament_Data::get_instance()->clear_cache();

		if ( $cleared ) {
			wp_send_json_success(
				array(
					'message' => __( 'Cache cleared successfully!', 'matchday-blocks' ),
				)
			);
		} else {
			wp_send_json_error(
				array(
					'message' => __( 'Cache was already empty or could not be cleared.', 'matchday-blocks' ),
				)
			);
		}
	}
}
