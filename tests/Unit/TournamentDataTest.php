<?php

declare(strict_types=1);

namespace Matchday_Blocks\Tests\Unit;

use Brain\Monkey\Functions;
use Matchday_Blocks\API\Tournament_Data;
use ReflectionMethod;

/**
 * Tests for fetching, caching, the outage fallback and the local logo cache,
 * with a stubbed HTTP layer and an in-memory filesystem.
 */
class TournamentDataTest extends TestCase {

	private const LOGOS_DIR = '/uploads/matchday-blocks/logos/';
	private const LOGOS_URL = 'https://example.test/uploads/matchday-blocks/logos/';

	/** 1×1 transparent PNG. */
	private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

	/** @var string[] URLs requested through wp_safe_remote_get. */
	private $requests = array();

	/** @var array<string, array{0:int, 1:string}|\WP_Error> URL => [status, body] or error. */
	private $responses = array();

	/** @var \Matchday_Blocks_Fake_Filesystem */
	private $filesystem;

	protected function setUp(): void {
		parent::setUp();
		$this->requests   = array();
		$this->responses  = array();
		$this->filesystem = new \Matchday_Blocks_Fake_Filesystem();

		$GLOBALS['wp_filesystem']                         = $this->filesystem;
		$this->options['matchday_blocks_tournament_id'] = 'testcup001';
		$this->options['matchday_blocks_cache_time']    = 1;

		Functions\when( 'add_query_arg' )->alias(
			static function ( $key, $value, $url ) {
				return $url . '?' . $key . '=' . $value;
			}
		);
		Functions\when( 'wp_safe_remote_get' )->alias(
			function ( $url ) {
				$this->requests[] = $url;
				if ( ! isset( $this->responses[ $url ] ) ) {
					return new \WP_Error( 'http_request_failed', 'No route for ' . $url );
				}
				$response = $this->responses[ $url ];
				if ( $response instanceof \WP_Error ) {
					return $response;
				}
				return array(
					'response' => array( 'code' => $response[0] ),
					'body'     => $response[1],
				);
			}
		);
		Functions\when( 'wp_remote_retrieve_response_code' )->alias(
			static function ( $response ) {
				return is_array( $response ) ? $response['response']['code'] : '';
			}
		);
		Functions\when( 'wp_remote_retrieve_body' )->alias(
			static function ( $response ) {
				return is_array( $response ) ? $response['body'] : '';
			}
		);
		Functions\when( 'wp_upload_dir' )->justReturn(
			array(
				'basedir' => '/uploads',
				'baseurl' => 'https://example.test/uploads',
			)
		);
		Functions\when( 'wp_mkdir_p' )->justReturn( true );
	}

	private function api_url(): string {
		return Tournament_Data::API_BASE_URL . '?id=testcup001';
	}

	/**
	 * Serve the fixture from the API and a PNG for every image URL in it.
	 */
	private function api_works(): void {
		$fixture                             = $this->fixture();
		$this->responses[ $this->api_url() ] = array( 200, (string) json_encode( $fixture ) );
		$png                                 = (string) base64_decode( self::PNG );
		array_walk_recursive(
			$fixture,
			function ( $value ) use ( $png ) {
				if ( is_string( $value ) && 0 === strpos( $value, 'https://img.example/' ) ) {
					$this->responses[ $value ] = array( 200, $png );
				}
			}
		);
	}

	private function api_fails(): void {
		$this->responses[ $this->api_url() ] = new \WP_Error( 'http_request_failed', 'Connection timed out' );
	}

	private function api_calls(): int {
		return count( array_keys( $this->requests, $this->api_url(), true ) );
	}

	/**
	 * Start a new page request: forget data remembered by the singleton.
	 */
	private function next_request(): Tournament_Data {
		$this->reset_singletons();
		return Tournament_Data::get_instance();
	}

	public function test_missing_tournament_id_is_an_error(): void {
		$this->options['matchday_blocks_tournament_id'] = '';

		$result = Tournament_Data::get_instance()->get_tournament_data();

		$this->assertInstanceOf( \WP_Error::class, $result );
		$this->assertSame( 'no_tournament_id', $result->get_error_code() );
		$this->assertSame( array(), $this->requests );
	}

	public function test_fetches_once_and_serves_later_requests_from_cache(): void {
		$this->api_works();

		$first = Tournament_Data::get_instance()->get_tournament_data();
		Tournament_Data::get_instance()->get_tournament_data();
		$later = $this->next_request()->get_tournament_data();

		$this->assertSame( 'Test Cup', $first['name'] );
		$this->assertSame( $first, $later );
		$this->assertSame( 1, $this->api_calls(), 'Blocks on the same page and later pages share one API request' );
		$this->assertSame( $first, $this->transients['matchday_blocks_tournament_data'] );
		$this->assertSame(
			array(
				'tournament_id' => 'testcup001',
				'data'          => $first,
			),
			$this->options['matchday_blocks_last_good_data']
		);
	}

	public function test_serves_last_good_data_while_the_api_is_down(): void {
		$this->api_works();
		$good = Tournament_Data::get_instance()->get_tournament_data();

		unset( $this->transients['matchday_blocks_tournament_data'] );
		$this->api_fails();
		$during_outage = $this->next_request()->get_tournament_data();
		$this->next_request()->get_tournament_data();

		$this->assertSame( $good, $during_outage );
		$this->assertSame( 2, $this->api_calls(), 'One successful call, then one failed call; the failure is remembered' );
		$this->assertStringContainsString( 'Connection timed out', (string) Tournament_Data::get_instance()->get_last_error() );
	}

	public function test_forced_refresh_retries_despite_a_remembered_error(): void {
		$this->api_fails();
		Tournament_Data::get_instance()->get_tournament_data();

		$this->api_works();
		$result = $this->next_request()->get_tournament_data( true );

		$this->assertSame( 'Test Cup', $result['name'] );
		$this->assertFalse( Tournament_Data::get_instance()->get_last_error(), 'A successful fetch clears the error' );
	}

	public function test_saved_data_of_another_tournament_is_not_used(): void {
		$this->options['matchday_blocks_last_good_data'] = array(
			'tournament_id' => 'othercup',
			'data'          => $this->fixture(),
		);
		$this->api_fails();

		$this->assertInstanceOf( \WP_Error::class, Tournament_Data::get_instance()->get_tournament_data() );
	}

	/**
	 * @dataProvider bad_responses
	 */
	public function test_bad_responses_are_errors_and_not_cached( int $status, string $body ): void {
		$this->responses[ $this->api_url() ] = array( $status, $body );

		$result = Tournament_Data::get_instance()->get_tournament_data();

		$this->assertInstanceOf( \WP_Error::class, $result );
		$this->assertArrayNotHasKey( 'matchday_blocks_tournament_data', $this->transients );
		$this->assertArrayNotHasKey( 'matchday_blocks_last_good_data', $this->options );
	}

	public function bad_responses(): array {
		return array(
			'unknown tournament (HTTP 500)' => array( 500, '{"error": "Tournament not found for slug testcup001"}' ),
			'invalid JSON'                  => array( 200, '<html>Maintenance</html>' ),
			'JSON that is not an object'    => array( 200, 'null' ),
		);
	}

	public function test_logos_are_stored_locally_in_the_used_sizes_only(): void {
		$this->api_works();

		$data = Tournament_Data::get_instance()->get_tournament_data();

		$this->assertSame(
			array(
				'lx95w' => self::LOGOS_URL . 'team-1-lx95w.png',
				'lx160' => self::LOGOS_URL . 'team-1-lx160.png',
			),
			$data['participants'][11]['logo']
		);
		$this->assertSame( array( 'lx95' => self::LOGOS_URL . 'group-a-lx95.png' ), $data['groups'][0]['logo'] );
		$this->assertSame(
			array( 'group-a-lx95.png', 'team-1-lx160.png', 'team-1-lx95w.png', 'team-2-lx160.png', 'team-2-lx95w.png' ),
			$this->filesystem->names()
		);
		$this->assertNotContains( 'https://img.example/lx32/alpha.png', $this->requests, 'Unused sizes are not downloaded' );
	}

	public function test_unchanged_logos_are_not_downloaded_again(): void {
		$this->api_works();
		Tournament_Data::get_instance()->get_tournament_data();
		$downloads = count( $this->requests ) - 1;

		$this->next_request()->get_tournament_data( true );

		$this->assertSame( 5, $downloads );
		$this->assertSame( 2 + $downloads, count( $this->requests ), 'Second fetch requests only the API' );
	}

	public function test_a_logo_that_is_not_an_image_is_dropped_not_hotlinked(): void {
		$this->api_works();
		$this->responses['https://img.example/lx95w/alpha.png'] = array( 200, '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>' );
		$this->responses['https://img.example/lx160/alpha.png'] = new \WP_Error( 'http_request_failed', 'timeout' );

		$data = Tournament_Data::get_instance()->get_tournament_data();

		$this->assertSame( array(), $data['participants'][11]['logo'] );
		$this->assertNotContains( 'team-1-lx95w.svg', $this->filesystem->names() );
	}

	public function test_a_failed_download_keeps_the_previous_local_copy(): void {
		$this->api_works();
		Tournament_Data::get_instance()->get_tournament_data();

		$changed = $this->fixture();

		$changed['participants'][11]['logo']['lx95w'] = 'https://img.example/lx95w/alpha-new.png';
		$this->responses[ $this->api_url() ]          = array( 200, (string) json_encode( $changed ) );

		$data = $this->next_request()->get_tournament_data( true );

		$this->assertSame( self::LOGOS_URL . 'team-1-lx95w.png', $data['participants'][11]['logo']['lx95w'] );
		$this->assertContains( 'https://img.example/lx95w/alpha-new.png', $this->requests, 'The new logo was tried' );
	}

	public function test_logo_files_that_are_no_longer_used_are_deleted(): void {
		$this->filesystem->files[ self::LOGOS_DIR . 'team-1-lx640.png' ] = 'old size';
		$this->filesystem->files[ self::LOGOS_DIR . 'team-9-lx95w.jpg' ] = 'removed team';
		$this->api_works();

		Tournament_Data::get_instance()->get_tournament_data();

		$this->assertNotContains( 'team-1-lx640.png', $this->filesystem->names() );
		$this->assertNotContains( 'team-9-lx95w.jpg', $this->filesystem->names() );
	}

	/**
	 * @dataProvider image_types
	 */
	public function test_image_type_is_detected_from_content( string $bytes, string $expected ): void {
		$method = new ReflectionMethod( Tournament_Data::class, 'get_image_extension' );
		if ( PHP_VERSION_ID < 80100 ) { // No-op since PHP 8.1, deprecated in PHP 8.5.
			$method->setAccessible( true );
		}

		$this->assertSame( $expected, $method->invoke( Tournament_Data::get_instance(), $bytes ) );
	}

	public function image_types(): array {
		$png = (string) base64_decode( self::PNG );
		return array(
			'PNG'                   => array( $png, 'png' ),
			'PNG with PHP appended' => array( $png . '<?php echo 1; ?>', 'png' ),
			'SVG'                   => array( '<svg xmlns="http://www.w3.org/2000/svg"></svg>', '' ),
			'PHP'                   => array( '<?php system($_GET["c"]); ?>', '' ),
			'fake JPEG header'      => array( "\xFF\xD8\xFF" . str_repeat( 'A', 50 ), '' ),
			'too short'             => array( 'GIF8', '' ),
		);
	}

	public function test_clear_cache_reports_success_when_only_an_error_was_stored(): void {
		$this->api_fails();
		Tournament_Data::get_instance()->get_tournament_data();

		$this->assertTrue( Tournament_Data::get_instance()->clear_cache() );
		$this->assertFalse( Tournament_Data::get_instance()->get_last_error() );
		$this->assertFalse( Tournament_Data::get_instance()->clear_cache(), 'Nothing left to clear' );
	}
}
