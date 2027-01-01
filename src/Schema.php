<?php
/**
 * JSON Schema support.
 *
 * @package JsonFieldForAcf
 */

namespace JsonFieldForAcf;

defined( 'ABSPATH' ) || exit;

/**
 * Validates data with the JSON Schema subset built into the WordPress REST API.
 */
final class Schema {

	/**
	 * Keywords checked on the server.
	 */
	private const SUPPORTED = array(
		'type',
		'enum',
		'const',
		'format',
		'properties',
		'patternProperties',
		'additionalProperties',
		'required',
		'minProperties',
		'maxProperties',
		'items',
		'minItems',
		'maxItems',
		'uniqueItems',
		'minLength',
		'maxLength',
		'pattern',
		'minimum',
		'maximum',
		'exclusiveMinimum',
		'exclusiveMaximum',
		'multipleOf',
		'anyOf',
		'oneOf',
	);

	/**
	 * Keywords that only describe the data.
	 */
	private const ANNOTATIONS = array( '$schema', '$id', '$comment', 'title', 'description', 'default', 'examples' );

	/**
	 * All types, strictest first. WordPress takes the first match and its array check accepts any scalar.
	 */
	private const TYPES = array( 'string', 'integer', 'number', 'boolean', 'null', 'array', 'object' );

	/**
	 * Decoded schema.
	 *
	 * @var array<string, mixed>
	 */
	private $schema;

	/**
	 * Constructor.
	 *
	 * @param array<string, mixed> $schema Decoded schema.
	 */
	private function __construct( array $schema ) {
		$this->schema = $schema;
	}

	/**
	 * Creates a schema from its JSON text. Returns null when it is not a JSON object.
	 *
	 * @param string $json Schema text.
	 */
	public static function from_json( string $json ): ?self {
		if ( ! json_decode( $json ) instanceof \stdClass ) {
			return null;
		}
		return new self( json_decode( $json, true ) );
	}

	/**
	 * Lists keywords the server ignores.
	 *
	 * @return string[]
	 */
	public function unsupported_keywords(): array {
		$found = array();
		self::collect_unsupported( $this->schema, $found );
		return array_values( array_unique( $found ) );
	}

	/**
	 * Validates decoded data.
	 *
	 * @param mixed  $data  Data decoded with associative arrays.
	 * @param string $label Name used in error messages.
	 * @return true|\WP_Error
	 */
	public function validate( $data, string $label ) {
		return rest_validate_value_from_schema( $data, self::normalize( $this->schema ), $label );
	}

	/**
	 * Walks the schema and collects unsupported keywords.
	 *
	 * @param mixed    $schema Schema node.
	 * @param string[] $found  Collected keywords.
	 */
	private static function collect_unsupported( $schema, array &$found ): void {
		if ( ! is_array( $schema ) ) {
			return;
		}
		foreach ( $schema as $keyword => $value ) {
			$keyword = (string) $keyword;
			if ( ! in_array( $keyword, self::SUPPORTED, true ) && ! in_array( $keyword, self::ANNOTATIONS, true ) ) {
				$found[] = $keyword;
			}
		}
		foreach ( self::children( $schema ) as $child ) {
			self::collect_unsupported( $child, $found );
		}
	}

	/**
	 * Returns direct subschemas.
	 *
	 * @param array<string, mixed> $schema Schema node.
	 * @return array<int, mixed>
	 */
	private static function children( array $schema ): array {
		$children = array();
		foreach ( array( 'properties', 'patternProperties', 'anyOf', 'oneOf' ) as $keyword ) {
			if ( isset( $schema[ $keyword ] ) && is_array( $schema[ $keyword ] ) ) {
				$children = array_merge( $children, array_values( $schema[ $keyword ] ) );
			}
		}
		foreach ( array( 'items', 'additionalProperties' ) as $keyword ) {
			if ( isset( $schema[ $keyword ] ) ) {
				$children[] = $schema[ $keyword ];
			}
		}
		return $children;
	}

	/**
	 * Translates draft-07 notation to what the REST API understands.
	 *
	 * @param mixed $schema Schema node.
	 * @return mixed
	 */
	private static function normalize( $schema ) {
		if ( ! is_array( $schema ) ) {
			return $schema;
		}

		if ( array_key_exists( 'const', $schema ) ) {
			$schema['enum'] = array( $schema['const'] );
			unset( $schema['const'] );
		}

		// The REST API requires a type, in JSON Schema a missing type means any type.
		if ( ! isset( $schema['type'] ) && ! isset( $schema['anyOf'] ) && ! isset( $schema['oneOf'] ) ) {
			$schema['type'] = self::TYPES;
		} elseif ( isset( $schema['type'] ) && is_array( $schema['type'] ) ) {
			$schema['type'] = array_values( array_intersect( self::TYPES, $schema['type'] ) );
		}

		$bounds = array(
			'minimum' => 'exclusiveMinimum',
			'maximum' => 'exclusiveMaximum',
		);
		foreach ( $bounds as $inclusive => $exclusive ) {
			if ( ! isset( $schema[ $exclusive ] ) || ! is_numeric( $schema[ $exclusive ] ) ) {
				continue;
			}
			$limit = $schema[ $exclusive ];
			unset( $schema[ $exclusive ] );
			$is_looser = isset( $schema[ $inclusive ] )
				&& ( 'minimum' === $inclusive ? $schema[ $inclusive ] > $limit : $schema[ $inclusive ] < $limit );
			if ( ! $is_looser ) {
				$schema[ $inclusive ] = $limit;
				$schema[ $exclusive ] = true;
			}
		}

		foreach ( array( 'properties', 'patternProperties', 'anyOf', 'oneOf' ) as $keyword ) {
			if ( isset( $schema[ $keyword ] ) && is_array( $schema[ $keyword ] ) ) {
				$schema[ $keyword ] = array_map( array( self::class, 'normalize' ), $schema[ $keyword ] );
			}
		}
		foreach ( array( 'items', 'additionalProperties' ) as $keyword ) {
			if ( isset( $schema[ $keyword ] ) ) {
				$schema[ $keyword ] = self::normalize( $schema[ $keyword ] );
			}
		}

		return $schema;
	}
}
