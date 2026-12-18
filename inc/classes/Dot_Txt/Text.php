<?php
/**
 * Helpers for cleaning and serving plain text files.
 *
 * @package rkv-core
 */

namespace RKV\Core\Dot_Txt;

/**
 * Text helpers.
 */
class Text {
	/**
	 * Clean text for storage without altering its meaning.
	 *
	 * Unlike sanitize_textarea_field(), this keeps characters that are
	 * meaningful in robots.txt and llms.txt (percent-encoding, angle
	 * brackets, etc.).
	 *
	 * @param mixed $value The raw value.
	 * @return string The cleaned value.
	 */
	public static function clean( $value ) {
		if ( ! is_string( $value ) ) {
			return '';
		}

		$value = wp_check_invalid_utf8( $value );
		$value = str_replace( [ "\r\n", "\r" ], "\n", $value );

		// Strip control characters, keeping tabs and newlines.
		$value = preg_replace( '/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $value );

		return trim( (string) $value );
	}

	/**
	 * Output text as a plain text file and stop.
	 *
	 * @param string $text The text to serve.
	 */
	public static function serve( $text ) {
		if ( headers_sent() ) {
			// Can't declare text/plain, so make the output inert.
			echo esc_html( $text );
			exit;
		}

		header( 'Content-Type: text/plain; charset=utf-8' );
		header( 'X-Content-Type-Options: nosniff' );
		echo $text; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Served as text/plain with nosniff.
		exit;
	}
}
