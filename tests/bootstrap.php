<?php
/**
 * PHPUnit bootstrap.
 *
 * The unit tests stub WordPress functions with Brain Monkey, so no WordPress
 * install or database is needed. Only the plugin classes under test are loaded.
 */

declare(strict_types=1);

require_once dirname( __DIR__ ) . '/vendor/autoload.php';

$matchday_blocks_constants = array(
	'ABSPATH'                    => dirname( __DIR__ ) . '/',
	'MINUTE_IN_SECONDS'          => 60,
	'HOUR_IN_SECONDS'            => 3600,
	'MB_IN_BYTES'                => 1024 * 1024,
	'FS_CHMOD_FILE'              => 0644,
	'MATCHDAY_BLOCKS_VERSION'    => 'test',
	'MATCHDAY_BLOCKS_PLUGIN_DIR' => dirname( __DIR__ ) . '/',
	'MATCHDAY_BLOCKS_PLUGIN_URL' => 'https://example.test/wp-content/plugins/matchday-blocks/',
);
foreach ( $matchday_blocks_constants as $matchday_blocks_name => $matchday_blocks_value ) {
	if ( ! defined( $matchday_blocks_name ) ) {
		define( $matchday_blocks_name, $matchday_blocks_value );
	}
}

// Stand-ins for WordPress classes the plugin uses.
require_once __DIR__ . '/stubs/class-wp-error.php';
require_once __DIR__ . '/stubs/class-fake-filesystem.php';

require_once MATCHDAY_BLOCKS_PLUGIN_DIR . 'includes/admin/class-settings.php';
require_once MATCHDAY_BLOCKS_PLUGIN_DIR . 'includes/api/class-tournament-data.php';
require_once MATCHDAY_BLOCKS_PLUGIN_DIR . 'includes/blocks/class-blocks-manager.php';
