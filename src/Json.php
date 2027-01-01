<?php
/**
 * JSON helpers.
 *
 * @package JsonFieldForAcf
 */

namespace JsonFieldForAcf;

defined( 'ABSPATH' ) || exit;

/**
 * Small, side-effect free helpers around JSON strings.
 */
final class Json {

	/**
	 * Whether the string is a valid JSON document.
	 *
	 * @param string $json Text to check.
	 */
	public static function is_valid( string $json ): bool {
		json_decode( $json );
		return JSON_ERROR_NONE === json_last_error();
	}

	/**
	 * Returns JSON text. Strings are taken as JSON already, anything else is encoded.
	 *
	 * @param mixed $value JSON string or PHP value.
	 */
	public static function to_string( $value ): string {
		if ( is_string( $value ) ) {
			return $value;
		}
		return (string) wp_json_encode( $value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
	}

	/**
	 * Returns JSON text without slashes, whether or not the input has them.
	 *
	 * ACF validates slashed input on a normal form submit, but unslashed input in its AJAX check.
	 * See to_slashed() for why the two cannot be confused.
	 *
	 * @param string $value Slashed or unslashed JSON.
	 */
	public static function to_unslashed( string $value ): string {
		return self::is_valid( $value ) ? $value : wp_unslash( $value );
	}

	/**
	 * Prepares a value for the metadata API, which strips one level of slashes.
	 *
	 * ACF passes form input slashed, but REST requests and most update_field() calls unslashed.
	 * Slashed JSON with any string in it starts that string with \" and so is never valid JSON.
	 * Valid JSON with a backslash is therefore unslashed and would lose its escapes when saved.
	 *
	 * @param mixed $value Value to be saved.
	 * @return string|null
	 */
	public static function to_slashed( $value ): ?string {
		if ( null === $value ) {
			return null;
		}
		if ( ! is_string( $value ) ) {
			return wp_slash( self::to_string( $value ) );
		}
		if ( false !== strpos( $value, '\\' ) && self::is_valid( $value ) ) {
			return wp_slash( $value );
		}
		return $value;
	}
}
