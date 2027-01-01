<?php
/**
 * Plugin bootstrap.
 *
 * @package JsonFieldForAcf
 */

namespace JsonFieldForAcf;

defined( 'ABSPATH' ) || exit;

/**
 * Connects the field type to ACF, WPGraphQL and the admin.
 */
final class Plugin {

	public const VERSION = '1.0.0';

	private const DONATE_URL = 'https://buymeacoffee.com/rozklad';

	/**
	 * Main plugin file.
	 *
	 * @var string
	 */
	private $file;

	/**
	 * Registered field type, null when ACF is missing or the old version is active.
	 *
	 * @var JsonField|null
	 */
	private $field;

	/**
	 * Constructor.
	 *
	 * @param string $file Main plugin file.
	 */
	public function __construct( string $file ) {
		$this->file = $file;
	}

	/**
	 * Registers all WordPress hooks.
	 */
	public function register_hooks(): void {
		add_action( 'acf/include_field_types', array( $this, 'register_field_type' ) );
		add_action( 'wpgraphql/acf/register_field_types', array( $this, 'register_graphql_type' ) );
		add_filter( 'rest_dispatch_request', array( $this, 'validate_rest_request' ), 10, 2 );
		add_action( 'admin_notices', array( $this, 'render_notices' ) );
		add_filter( 'plugin_row_meta', array( $this, 'add_row_meta' ), 10, 2 );
	}

	/**
	 * Registers the field type, unless the old version of this plugin already does.
	 */
	public function register_field_type(): void {
		if ( self::is_legacy_active() ) {
			return;
		}
		$this->field = new JsonField( plugin_dir_url( $this->file ) );
		acf_register_field_type( $this->field );
	}

	/**
	 * Exposes the field in WPGraphQL as a JSON string.
	 *
	 * @param object $registry WPGraphQL for ACF field type registry.
	 */
	public function register_graphql_type( $registry ): void {
		$registry->register_field_type(
			'json',
			array(
				'graphql_type' => 'String',
				'resolve'      => static function ( $root, $args, $context, $info, $field_type, $field_config ) {
					$value = $field_config->resolve_field( $root, $args, $context, $info );
					// Inside a repeater the value may already be formatted to an array or object.
					return null === $value || '' === $value ? null : Json::to_string( $value );
				},
			)
		);
	}

	/**
	 * Refuses invalid JSON fields in REST requests, after the permission check.
	 *
	 * ACF offers the acf/validate_rest_value filter for this, but free ACF never runs it.
	 *
	 * @param mixed            $result  Response when another filter handled the request, otherwise null.
	 * @param \WP_REST_Request $request Request.
	 * @return mixed
	 */
	public function validate_rest_request( $result, $request ) {
		$values = 'GET' === $request->get_method() || null !== $result ? null : $request->get_param( 'acf' );
		if ( ! is_array( $values ) || null === $this->field ) {
			return $result;
		}

		foreach ( $values as $name => $value ) {
			$field = acf_get_field( $name );
			$valid = $field && 'json' === $field['type'] ? $this->field->validate_rest_value( true, $value, $field ) : true;
			if ( is_wp_error( $valid ) ) {
				return $valid;
			}
		}
		return $result;
	}

	/**
	 * Explains on the Plugins screen why the field type is not available.
	 */
	public function render_notices(): void {
		$screen = get_current_screen();
		if ( ! $screen || 'plugins' !== $screen->id || ! current_user_can( 'activate_plugins' ) ) {
			return;
		}

		if ( self::is_legacy_active() ) {
			$message = __( 'JSON Field for ACF is paused because its old version, "Advanced Custom Fields: JSON", is still active. Deactivate the old version. Your fields and data stay as they are.', 'json-field-for-acf' );
		} elseif ( ! class_exists( 'ACF' ) ) {
			$message = __( 'JSON Field for ACF needs Advanced Custom Fields or Secure Custom Fields to be active.', 'json-field-for-acf' );
		} else {
			return;
		}

		printf( '<div class="notice notice-warning is-dismissible"><p>%s</p></div>', esc_html( $message ) );
	}

	/**
	 * Adds the donation link to the plugin row.
	 *
	 * @param string[] $links Row links.
	 * @param string   $file  Plugin the row belongs to.
	 * @return string[]
	 */
	public function add_row_meta( $links, $file ) {
		if ( plugin_basename( $this->file ) === $file ) {
			$links[] = sprintf(
				'<a href="%s" target="_blank" rel="noopener">%s</a>',
				esc_url( self::DONATE_URL ),
				esc_html__( 'Buy me a coffee', 'json-field-for-acf' )
			);
		}
		return $links;
	}

	/**
	 * Whether the pre-1.0 plugin (acf-field-type-json) is loaded.
	 */
	private static function is_legacy_active(): bool {
		return function_exists( 'acf_field_type_json' );
	}
}
