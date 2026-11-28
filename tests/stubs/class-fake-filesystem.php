<?php
/**
 * In-memory stand-in for WP_Filesystem_Base, covering the methods the
 * plugin's logo cache uses. Tests assign it to the $wp_filesystem global.
 */
class Matchday_Blocks_Fake_Filesystem {

	/** @var array<string, string> Absolute path => contents. */
	public $files = array();

	public function exists( $path ) {
		return isset( $this->files[ $path ] );
	}

	public function is_dir( $path ) {
		return true;
	}

	public function put_contents( $path, $contents, $mode = false ) {
		$this->files[ $path ] = $contents;
		return true;
	}

	public function delete( $path ) {
		unset( $this->files[ $path ] );
		return true;
	}

	public function dirlist( $dir ) {
		$list = array();
		foreach ( array_keys( $this->files ) as $path ) {
			if ( 0 === strpos( $path, $dir ) && false === strpos( substr( $path, strlen( $dir ) ), '/' ) ) {
				$list[ basename( $path ) ] = array( 'type' => 'f' );
			}
		}
		return $list;
	}

	/**
	 * File names (without directory) currently stored.
	 *
	 * @return string[]
	 */
	public function names() {
		$names = array_map( 'basename', array_keys( $this->files ) );
		sort( $names );
		return $names;
	}
}
