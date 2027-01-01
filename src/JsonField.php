<?php
/**
 * JSON field type.
 *
 * @package JsonFieldForAcf
 */

namespace JsonFieldForAcf;

defined( 'ABSPATH' ) || exit;

/**
 * ACF field type "json". The value is stored as a JSON string.
 */
class JsonField extends \acf_field {

	/**
	 * Shown and saved when a field has no value and no default of its own.
	 */
	private const EMPTY_VALUE = '{}';

	/**
	 * Plugin URL with a trailing slash.
	 *
	 * @var string
	 */
	private $url;

	/**
	 * Constructor.
	 *
	 * @param string $url Plugin URL with a trailing slash.
	 */
	public function __construct( string $url ) {
		$this->url = $url;
		parent::__construct();
	}

	/**
	 * Sets up the field type.
	 *
	 * @return void
	 */
	public function initialize() {
		$this->name        = 'json';
		$this->label       = __( 'JSON', 'json-field-for-acf' );
		$this->description = __( 'Structured data edited as a tree, form or code.', 'json-field-for-acf' );
		$this->category    = 'content';
		$this->defaults    = array(
			'default_value' => '',
			'return_format' => 'string',
			'json_schema'   => '',
		);
	}

	/**
	 * Renders the field settings in the field group editor.
	 *
	 * @param array $field Field settings.
	 * @return void
	 */
	public function render_field_settings( $field ) {
		acf_render_field_setting(
			$field,
			array(
				'label'        => __( 'Default Value', 'json-field-for-acf' ),
				'instructions' => $this->with_warning(
					__( 'JSON used when creating a new post.', 'json-field-for-acf' ),
					$this->default_value_problem( Json::to_string( $field['default_value'] ) )
				),
				'type'         => 'textarea',
				'name'         => 'default_value',
				'rows'         => 4,
			)
		);

		acf_render_field_setting(
			$field,
			array(
				'label'        => __( 'Return Format', 'json-field-for-acf' ),
				'instructions' => __( 'The value returned by get_field().', 'json-field-for-acf' ),
				'type'         => 'radio',
				'name'         => 'return_format',
				'layout'       => 'horizontal',
				'choices'      => array(
					'string' => __( 'JSON string', 'json-field-for-acf' ),
					'array'  => __( 'PHP array', 'json-field-for-acf' ),
					'object' => __( 'PHP object', 'json-field-for-acf' ),
				),
			)
		);

		acf_render_field_setting(
			$field,
			array(
				'label'        => __( 'JSON Schema', 'json-field-for-acf' ),
				'instructions' => $this->with_warning(
					__( 'Optional. Values that do not match the schema cannot be saved.', 'json-field-for-acf' ),
					$this->schema_problem( Json::to_string( $field['json_schema'] ) )
				),
				'type'         => 'textarea',
				'name'         => 'json_schema',
				'rows'         => 8,
			)
		);
	}

	/**
	 * Renders the editor.
	 *
	 * @param array $field Field settings and value.
	 * @return void
	 */
	public function render_field( $field ) {
		$value    = $this->is_empty( $field['value'] ) ? self::EMPTY_VALUE : Json::to_string( $field['value'] );
		$schema   = Schema::from_json( Json::to_string( $field['json_schema'] ) ) ? Json::to_string( $field['json_schema'] ) : '';
		$disabled = ! empty( $field['disabled'] ) || ! empty( $field['readonly'] );

		// esc_textarea() on purpose: esc_attr() does not encode existing entities again,
		// so a value containing "&quot;" would reach the editor as broken JSON.
		printf(
			'<div class="json-field-for-acf" data-schema="%1$s"><input type="hidden" name="%2$s" value="%3$s"%4$s><div class="json-field-for-acf__editor"></div></div>',
			esc_textarea( $schema ),
			esc_attr( $field['name'] ),
			esc_textarea( $value ),
			$disabled ? ' disabled' : ''
		);
	}

	/**
	 * Loads the editor.
	 *
	 * @return void
	 */
	public function input_admin_enqueue_scripts() {
		$vendor = $this->url . 'assets/vendor/jsoneditor/';

		wp_enqueue_style( 'json-field-for-acf-editor', $vendor . 'jsoneditor.min.css', array(), '10.4.3' );
		wp_enqueue_style( 'json-field-for-acf', $this->url . 'assets/css/field.css', array( 'json-field-for-acf-editor' ), Plugin::VERSION );

		wp_enqueue_script( 'json-field-for-acf-editor', $vendor . 'jsoneditor.min.js', array(), '10.4.3', true );
		wp_enqueue_script( 'json-field-for-acf', $this->url . 'assets/js/field.js', array( 'acf-input', 'json-field-for-acf-editor' ), Plugin::VERSION, true );
	}

	/**
	 * Validates a submitted value.
	 *
	 * @param bool|string $valid Current result, or an error message.
	 * @param mixed       $value Form input, slashed or not.
	 * @param array       $field Field settings.
	 * @param string      $input Input name.
	 * @return bool|string
	 */
	public function validate_value( $valid, $value, $field, $input ) {
		if ( true !== $valid || $this->is_empty( $value ) ) {
			return $valid;
		}
		$error = $this->find_error( is_string( $value ) ? Json::to_unslashed( $value ) : $value, $field );
		return null === $error ? $valid : $error;
	}

	/**
	 * Validates a value sent to the REST API.
	 *
	 * @param bool|\WP_Error $valid Current result.
	 * @param mixed          $value JSON string or decoded JSON.
	 * @param array          $field Field settings.
	 * @return bool|\WP_Error
	 */
	public function validate_rest_value( $valid, $value, $field ) {
		if ( true !== $valid || $this->is_empty( $value ) ) {
			return $valid;
		}
		$error = $this->find_error( $value, $field );
		return null === $error ? $valid : new \WP_Error(
			'rest_invalid_param',
			$error,
			array(
				'status' => 400,
				'param'  => $field['name'],
			)
		);
	}

	/**
	 * Converts the value to a JSON string before it is saved.
	 *
	 * @param mixed      $value   Value to save.
	 * @param int|string $post_id Post ID.
	 * @param array      $field   Field settings.
	 * @return string|null
	 */
	public function update_value( $value, $post_id, $field ) {
		return Json::to_slashed( $value );
	}

	/**
	 * Formats the value for templates.
	 *
	 * @param mixed      $value   Stored value.
	 * @param int|string $post_id Post ID.
	 * @param array      $field   Field settings.
	 * @return mixed
	 */
	public function format_value( $value, $post_id, $field ) {
		if ( $this->is_empty( $value ) ) {
			return $value;
		}
		$json   = Json::to_string( $value );
		$format = $field['return_format'] ?? 'string';
		if ( 'string' === $format ) {
			return $json;
		}
		return json_decode( $json, 'array' === $format );
	}

	/**
	 * Formats the value for the REST API in the same way as for templates.
	 *
	 * @param mixed      $value   Stored value.
	 * @param int|string $post_id Post ID.
	 * @param array      $field   Field settings.
	 * @return mixed
	 */
	public function format_value_for_rest( $value, $post_id, array $field ) {
		// Objects keep {} and [] apart, which associative arrays cannot.
		$format = 'array' === ( $field['return_format'] ?? 'string' ) ? array( 'return_format' => 'object' ) : array();
		return $this->format_value( $value, $post_id, $format + $field );
	}

	/**
	 * Describes the value in the REST API. Both JSON text and plain JSON are accepted.
	 *
	 * @param array $field Field settings.
	 * @return array
	 */
	public function get_rest_schema( array $field ) {
		return array(
			'type'     => array( 'string', 'object', 'array', 'number', 'boolean', 'null' ),
			'required' => ! empty( $field['required'] ),
		);
	}

	/**
	 * Returns an error message for an invalid value.
	 *
	 * @param mixed $value Unslashed JSON string or decoded JSON.
	 * @param array $field Field settings.
	 */
	private function find_error( $value, array $field ): ?string {
		$json = Json::to_string( $value );
		if ( ! Json::is_valid( $json ) ) {
			/* translators: %s: Parser error, e.g. "Syntax error". */
			return sprintf( __( 'This is not valid JSON: %s.', 'json-field-for-acf' ), json_last_error_msg() );
		}

		$schema = Schema::from_json( Json::to_string( $field['json_schema'] ?? '' ) );
		if ( null === $schema ) {
			return null;
		}
		$result = $schema->validate( json_decode( $json, true ), (string) $field['label'] );
		return is_wp_error( $result ) ? $result->get_error_message() : null;
	}

	/**
	 * Describes a problem with the configured default value.
	 *
	 * @param string $json Default value.
	 */
	private function default_value_problem( string $json ): string {
		return '' === $json || Json::is_valid( $json ) ? '' : __( 'The saved default is not valid JSON.', 'json-field-for-acf' );
	}

	/**
	 * Describes a problem with the configured schema.
	 *
	 * @param string $json Schema.
	 */
	private function schema_problem( string $json ): string {
		if ( '' === trim( $json ) ) {
			return '';
		}
		$schema = Schema::from_json( $json );
		if ( null === $schema ) {
			return __( 'The saved schema is not a valid JSON object, so values are not checked against it.', 'json-field-for-acf' );
		}
		$keywords = $schema->unsupported_keywords();
		if ( ! $keywords ) {
			return '';
		}
		/* translators: %s: Comma separated JSON Schema keywords. */
		return sprintf( __( 'These keywords are checked only in the editor, not when saving: %s.', 'json-field-for-acf' ), implode( ', ', $keywords ) );
	}

	/**
	 * Appends a warning to setting instructions.
	 *
	 * @param string $instructions Instructions.
	 * @param string $warning      Warning or an empty string.
	 */
	private function with_warning( string $instructions, string $warning ): string {
		if ( '' === $warning ) {
			return $instructions;
		}
		return $instructions . '<br><strong class="json-field-for-acf-warning">' . esc_html( $warning ) . '</strong>';
	}

	/**
	 * Whether there is no value at all. "0" and "false" are valid JSON.
	 *
	 * @param mixed $value Value.
	 */
	private function is_empty( $value ): bool {
		return null === $value || '' === $value || false === $value;
	}
}
