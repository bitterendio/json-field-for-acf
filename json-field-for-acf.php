<?php
/**
 * Plugin Name:       JSON Field for ACF
 * Plugin URI:        https://github.com/bitterendio/json-field-for-acf
 * Description:       Adds a JSON field type with a visual editor to Advanced Custom Fields and Secure Custom Fields.
 * Version:           1.0.0
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            rozklad
 * Author URI:        https://rozklad.dev
 * License:           GPLv3 or later
 * License URI:       https://www.gnu.org/licenses/gpl-3.0.html
 * Text Domain:       json-field-for-acf
 *
 * @package JsonFieldForAcf
 */

defined( 'ABSPATH' ) || exit;

spl_autoload_register(
	static function ( $class_name ) {
		$prefix = 'JsonFieldForAcf\\';
		if ( 0 !== strpos( $class_name, $prefix ) ) {
			return;
		}
		$file = __DIR__ . '/src/' . str_replace( '\\', '/', substr( $class_name, strlen( $prefix ) ) ) . '.php';
		if ( is_readable( $file ) ) {
			require $file;
		}
	}
);

( new JsonFieldForAcf\Plugin( __FILE__ ) )->register_hooks();
