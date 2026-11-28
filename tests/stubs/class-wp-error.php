<?php
/**
 * Minimal WP_Error stand-in so the plugin can create and inspect errors
 * without WordPress.
 */
class WP_Error {

	/** @var string */
	private $code;

	/** @var string */
	private $message;

	public function __construct( $code = '', $message = '' ) {
		$this->code    = (string) $code;
		$this->message = (string) $message;
	}

	public function get_error_code() {
		return $this->code;
	}

	public function get_error_message() {
		return $this->message;
	}
}
