<?php
/**
 * @package JsonFieldForAcf
 */

namespace JsonFieldForAcf\Tests\Unit;

use JsonFieldForAcf\Schema;
use PHPUnit\Framework\TestCase;

class SchemaTest extends TestCase {

	public function test_only_json_objects_are_schemas(): void {
		foreach ( array( '', '{', '[]', '"x"', 'true' ) as $text ) {
			$this->assertNull( Schema::from_json( $text ), $text );
		}
		$this->assertInstanceOf( Schema::class, Schema::from_json( '{}' ) );
	}

	public function test_unsupported_keywords_are_found_at_any_depth_once(): void {
		$schema = Schema::from_json(
			'{"$schema":"x","title":"t","properties":{"if":{"$ref":"#/a"},"b":{"items":{"allOf":[],"$ref":"#/b"}}},"anyOf":[{"not":{}}]}'
		);
		$this->assertEqualsCanonicalizing( array( '$ref', 'allOf', 'not' ), $schema->unsupported_keywords() );
	}

	public function test_supported_schema_has_no_warnings(): void {
		$schema = Schema::from_json( '{"type":"object","properties":{"a":{"const":1}},"additionalProperties":false}' );
		$this->assertSame( array(), $schema->unsupported_keywords() );
	}
}
