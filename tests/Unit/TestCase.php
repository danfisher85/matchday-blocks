<?php

declare(strict_types=1);

namespace Matchday_Blocks\Tests\Unit;

use Brain\Monkey;
use Brain\Monkey\Functions;
use Matchday_Blocks\Admin\Settings;
use Matchday_Blocks\API\Tournament_Data;
use Matchday_Blocks\Blocks\Blocks_Manager;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use PHPUnit\Framework\TestCase as PHPUnitTestCase;
use ReflectionProperty;

/**
 * Base test case: boots Brain Monkey, keeps options and transients in memory
 * and stubs the WordPress functions the plugin relies on.
 */
abstract class TestCase extends PHPUnitTestCase {

	use MockeryPHPUnitIntegration;

	/** @var array<string, mixed> Fake wp_options table. */
	protected $options = array();

	/** @var array<string, mixed> Fake transients. */
	protected $transients = array();

	/** @var bool What current_user_can() returns. */
	protected $can_edit = false;

	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();

		$this->options    = array();
		$this->transients = array();
		$this->can_edit   = false;
		$this->reset_singletons();

		Functions\stubTranslationFunctions();
		Functions\stubEscapeFunctions();
		Functions\when( 'wp_kses_data' )->returnArg();
		Functions\when( 'absint' )->alias(
			static function ( $value ) {
				return abs( (int) $value );
			}
		);
		Functions\when( 'sanitize_text_field' )->alias(
			static function ( $value ) {
				return trim( strip_tags( (string) $value ) );
			}
		);
		Functions\when( 'sanitize_key' )->alias(
			static function ( $key ) {
				return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $key ) );
			}
		);
		Functions\when( 'sanitize_file_name' )->returnArg();
		Functions\when( 'wp_list_pluck' )->alias(
			static function ( $list, $field ) {
				return array_column( $list, $field );
			}
		);
		Functions\when( 'is_wp_error' )->alias(
			static function ( $thing ) {
				return $thing instanceof \WP_Error;
			}
		);
		Functions\when( 'current_user_can' )->alias(
			function () {
				return $this->can_edit;
			}
		);
		Functions\when( 'get_block_wrapper_attributes' )->alias(
			static function ( $extra = array() ) {
				$class = 'wp-block-matchday-test' . ( isset( $extra['class'] ) ? ' ' . $extra['class'] : '' );
				return 'class="' . $class . '"';
			}
		);
		Functions\when( 'wp_timezone' )->alias(
			static function () {
				return new \DateTimeZone( 'UTC' );
			}
		);
		Functions\when( 'wp_date' )->alias(
			static function ( $format, $timestamp, $timezone ) {
				return ( new \DateTime( '@' . $timestamp ) )->setTimezone( $timezone )->format( $format );
			}
		);

		Functions\when( 'get_option' )->alias(
			function ( $key, $default = false ) {
				return array_key_exists( $key, $this->options ) ? $this->options[ $key ] : $default;
			}
		);
		Functions\when( 'update_option' )->alias(
			function ( $key, $value ) {
				$this->options[ $key ] = $value;
				return true;
			}
		);
		Functions\when( 'delete_option' )->alias(
			function ( $key ) {
				$existed = array_key_exists( $key, $this->options );
				unset( $this->options[ $key ] );
				return $existed;
			}
		);
		Functions\when( 'get_transient' )->alias(
			function ( $key ) {
				return array_key_exists( $key, $this->transients ) ? $this->transients[ $key ] : false;
			}
		);
		Functions\when( 'set_transient' )->alias(
			function ( $key, $value ) {
				$this->transients[ $key ] = $value;
				return true;
			}
		);
		Functions\when( 'delete_transient' )->alias(
			function ( $key ) {
				$existed = array_key_exists( $key, $this->transients );
				unset( $this->transients[ $key ] );
				return $existed;
			}
		);
	}

	protected function tearDown(): void {
		unset( $GLOBALS['wp_filesystem'] );
		Monkey\tearDown();
		parent::tearDown();
	}

	/**
	 * Forget the plugin's singleton instances, including data they cached.
	 */
	protected function reset_singletons(): void {
		foreach ( array( Settings::class, Tournament_Data::class, Blocks_Manager::class ) as $class ) {
			$property = new ReflectionProperty( $class, 'instance' );
			if ( PHP_VERSION_ID < 80100 ) { // No-op since PHP 8.1, deprecated in PHP 8.5.
				$property->setAccessible( true );
			}
			$property->setValue( null, null );
		}
	}

	/**
	 * The synthetic tournament in tests/fixtures/tournament.json, as the API returns it.
	 *
	 * @return array<string, mixed>
	 */
	protected function fixture(): array {
		return json_decode( (string) file_get_contents( dirname( __DIR__ ) . '/fixtures/tournament.json' ), true );
	}

	/**
	 * Render a block template from src/ with the given tournament data
	 * (an array, or a WP_Error) as if it came from the cache.
	 *
	 * @param string               $block      Block folder name, e.g. "standings".
	 * @param array<string, mixed> $attributes Block attributes.
	 * @param array|\WP_Error      $data       Tournament data.
	 */
	protected function render( string $block, array $attributes, $data ): string {
		$property = new ReflectionProperty( Tournament_Data::class, 'request_data' );
		if ( PHP_VERSION_ID < 80100 ) { // No-op since PHP 8.1, deprecated in PHP 8.5.
			$property->setAccessible( true );
		}
		$property->setValue( Tournament_Data::get_instance(), $data );

		$file = dirname( __DIR__, 2 ) . '/src/' . $block . '/render.php';

		ob_start();
		( static function ( $file, $attributes, $content, $block ) {
			include $file;
		} )( $file, $attributes, '', null );
		return (string) ob_get_clean();
	}
}
