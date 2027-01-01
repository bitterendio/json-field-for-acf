<?php
/**
 * Integration tests run in the WordPress test suite provided by wp-env.
 *
 * @package JsonFieldForAcf
 */

$json_field_for_acf_root  = dirname( __DIR__ );
$json_field_for_acf_suite = getenv( 'WP_TESTS_DIR' );

require $json_field_for_acf_root . '/vendor/autoload.php';
define( 'WP_TESTS_CONFIG_FILE_PATH', __DIR__ . '/wp-tests-config.php' );
define( 'WP_TESTS_PHPUNIT_POLYFILLS_PATH', $json_field_for_acf_root . '/vendor/yoast/phpunit-polyfills' );
require $json_field_for_acf_suite . '/includes/functions.php';

tests_add_filter(
	'muplugins_loaded',
	static function () use ( $json_field_for_acf_root ) {
		foreach ( array( 'secure-custom-fields/secure-custom-fields.php', 'advanced-custom-fields/acf.php', 'advanced-custom-fields-pro/acf.php', 'wp-graphql/wp-graphql.php', 'wpgraphql-acf/wpgraphql-acf.php' ) as $plugin ) {
			if ( file_exists( WP_PLUGIN_DIR . '/' . $plugin ) ) {
				require_once WP_PLUGIN_DIR . '/' . $plugin;
			}
		}
		require_once $json_field_for_acf_root . '/json-field-for-acf.php';
		require_once $json_field_for_acf_root . '/tests/fixtures/mu-plugins/demo-fields.php';
	}
);

require $json_field_for_acf_suite . '/includes/bootstrap.php';
