<?php
/**
 * @package JsonFieldForAcf
 */

namespace JsonFieldForAcf\Tests\Integration;

use WP_REST_Request;
use WP_UnitTestCase;

class FieldTest extends WP_UnitTestCase {

	private const TRICKY = '{"text":"line\nbreak","path":"C:\\\\dir","quote":"\"","html":"<b>&quot;&amp;</b>","cz":"žluťoučký","list":[],"map":{}}';

	/**
	 * @var int
	 */
	private $post_id;

	public function set_up() {
		parent::set_up();
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$this->post_id = self::factory()->post->create();
	}

	private function submit( array $values ): void {
		acf_save_post( $this->post_id, wp_slash( $values ) );
	}

	private function errors( string $key, string $value ): array {
		acf_reset_validation_errors();
		acf_validate_values( wp_slash( array( $key => $value ) ), 'acf' );
		$errors = acf_get_validation_errors();
		acf_reset_validation_errors();
		return $errors ? wp_list_pluck( $errors, 'message' ) : array();
	}

	private function rest( string $method, array $acf = array() ) {
		$request = new WP_REST_Request( $method, '/wp/v2/posts/' . $this->post_id );
		if ( $acf ) {
			$request->set_header( 'content-type', 'application/json' );
			$request->set_body( wp_json_encode( array( 'acf' => $acf ) ) );
		}
		return rest_do_request( $request );
	}

	public function test_form_value_is_stored_unchanged(): void {
		$this->submit( array( 'field_json_plain' => self::TRICKY ) );
		$this->assertSame( self::TRICKY, get_post_meta( $this->post_id, 'json_plain', true ) );
		$this->assertSame( self::TRICKY, get_field( 'json_plain', $this->post_id ) );
	}

	public function test_update_field_accepts_json_and_php_values(): void {
		update_field( 'field_json_plain', self::TRICKY, $this->post_id );
		$this->assertSame( self::TRICKY, get_field( 'json_plain', $this->post_id ) );

		update_field( 'field_json_plain', wp_slash( self::TRICKY ), $this->post_id );
		$this->assertSame( self::TRICKY, get_field( 'json_plain', $this->post_id ) );

		update_field( 'field_json_plain', array( 'a' => "x\ny" ), $this->post_id );
		$this->assertSame( '{"a":"x\ny"}', get_field( 'json_plain', $this->post_id ) );
	}

	public function test_group_and_repeater_values(): void {
		$this->submit( array( 'field_json_group' => array( 'field_json_in_group' => self::TRICKY ) ) );
		$this->assertSame( self::TRICKY, get_field( 'json_group', $this->post_id )['inner'] );

		if ( ! acf_get_field_type( 'repeater' ) ) {
			$this->markTestSkipped( 'Repeater is not part of free ACF.' );
		}
		$this->submit(
			array(
				'field_json_rows' => array(
					'row-0' => array( 'field_json_in_row' => self::TRICKY ),
					'row-1' => array( 'field_json_in_row' => '{"b":2}' ),
				),
			)
		);
		$this->assertSame( array( self::TRICKY, '{"b":2}' ), wp_list_pluck( get_field( 'json_rows', $this->post_id ), 'row' ) );
	}

	public function test_flexible_content_value(): void {
		if ( ! acf_get_field_type( 'flexible_content' ) ) {
			$this->markTestSkipped( 'Flexible content is not part of free ACF.' );
		}
		$this->submit(
			array(
				'field_json_flexible' => array(
					'row-0' => array(
						'acf_fc_layout'        => 'data',
						'field_json_in_layout' => self::TRICKY,
					),
				),
			)
		);
		$this->assertSame( self::TRICKY, get_field( 'json_flexible', $this->post_id )[0]['inner'] );
	}

	public function test_default_value(): void {
		$this->assertSame( '{"color":"blue"}', get_field( 'field_json_default', $this->post_id ) );
		$this->submit( array( 'field_json_default' => '{"color":"red"}' ) );
		$this->assertSame( '{"color":"red"}', get_field( 'json_default', $this->post_id ) );
	}

	public function test_return_formats(): void {
		$this->submit( array( 'field_json_array' => '{"a":{"b":1}}' ) );
		$this->assertSame( array( 'a' => array( 'b' => 1 ) ), get_field( 'json_array', $this->post_id ) );

		$type = acf_get_field_type( 'json' );
		$this->assertSame( 1, $type->format_value( '{"a":{"b":1}}', 1, array( 'return_format' => 'object' ) )->a->b );
		$this->assertSame( '{"a":1}', $type->format_value( '{"a":1}', 1, array() ), 'fields saved by 0.x have no return format' );
		$this->assertSame( '', $type->format_value( '', 1, array( 'return_format' => 'array' ) ) );
	}

	public function test_ajax_validation_gets_unslashed_values(): void {
		acf_reset_validation_errors();
		acf_validate_values( array( 'field_json_plain' => self::TRICKY ), 'acf' );
		$this->assertEmpty( acf_get_validation_errors() );
	}

	public function test_invalid_json_is_refused(): void {
		$this->assertSame( array(), $this->errors( 'field_json_plain', self::TRICKY ) );
		$this->assertSame( array(), $this->errors( 'field_json_plain', '' ) );
		$this->assertStringContainsString( 'not valid JSON', $this->errors( 'field_json_plain', '{"a":' )[0] );
	}

	/**
	 * @dataProvider schema_values
	 */
	public function test_schema( string $value, bool $is_valid ): void {
		$this->assertSame( $is_valid, array() === $this->errors( 'field_json_schema', $value ) );
	}

	public function schema_values(): array {
		return array(
			'valid'            => array( '{"title":"A","count":2}', true ),
			'missing required' => array( '{"count":2}', false ),
			'wrong type'       => array( '{"title":5}', false ),
			'below minimum'    => array( '{"title":"A","count":0}', false ),
			'wrong root'       => array( '"text"', false ),
		);
	}

	/**
	 * @dataProvider schema_notation
	 */
	public function test_draft_07_notation( string $schema, string $valid, string $invalid ): void {
		$schema = \JsonFieldForAcf\Schema::from_json( $schema );
		$this->assertTrue( $schema->validate( json_decode( $valid, true ), 'X' ), 'valid' );
		$this->assertWPError( $schema->validate( json_decode( $invalid, true ), 'X' ), 'invalid' );
	}

	public function schema_notation(): array {
		return array(
			'exclusive minimum'       => array( '{"type":"number","exclusiveMinimum":5}', '6', '5' ),
			'both bounds, loose excl' => array( '{"type":"number","minimum":5,"exclusiveMinimum":3}', '5', '4' ),
			'exclusive maximum'       => array( '{"type":"number","exclusiveMaximum":5}', '4', '5' ),
			'const'                   => array( '{"properties":{"a":{"const":"x"}}}', '{"a":"x"}', '{"a":"y"}' ),
			'no type'                 => array( '{"properties":{"a":{"type":"integer"}}}', '{"a":1}', '{"a":"b"}' ),
			'type list'               => array( '{"type":["array","string"],"enum":["a"]}', '"a"', '"b"' ),
			'nested'                  => array( '{"type":"array","items":{"type":"object","required":["id"]}}', '[{"id":1}]', '[{"x":1}]' ),
		);
	}

	public function test_render_keeps_entities_and_quotes(): void {
		$field          = acf_get_field( 'field_json_plain' );
		$field['value'] = self::TRICKY;
		ob_start();
		acf_get_field_type( 'json' )->render_field( $field );
		$dom = new \DOMDocument();
		$dom->loadHTML( '<?xml encoding="utf-8"?>' . ob_get_clean() );
		$this->assertSame( self::TRICKY, $dom->getElementsByTagName( 'input' )->item( 0 )->getAttribute( 'value' ) );
	}

	public function test_rest_round_trip(): void {
		$this->assertSame( 200, $this->rest( 'POST', array( 'json_plain' => self::TRICKY ) )->get_status() );
		$this->assertSame( self::TRICKY, get_post_meta( $this->post_id, 'json_plain', true ) );
		$this->assertSame( self::TRICKY, $this->rest( 'GET' )->get_data()['acf']['json_plain'] );
	}

	public function test_rest_accepts_plain_json_and_returns_it_when_configured(): void {
		$data = array(
			'a'    => array( 1, 2 ),
			'text' => "x\ny",
		);
		$this->assertSame( 200, $this->rest( 'POST', array( 'json_array' => $data ) )->get_status() );
		$this->assertSame( '{"a":[1,2],"text":"x\ny"}', get_post_meta( $this->post_id, 'json_array', true ) );
		$this->assertSame( '{"a":[1,2],"text":"x\ny"}', wp_json_encode( $this->rest( 'GET' )->get_data()['acf']['json_array'] ) );
	}

	public function test_rest_refuses_invalid_values(): void {
		$this->assertSame( 400, $this->rest( 'POST', array( 'json_plain' => '{"a":' ) )->get_status() );
		$this->assertSame( 400, $this->rest( 'POST', array( 'json_schema' => array( 'count' => 2 ) ) )->get_status() );
		$this->assertSame( '', get_post_meta( $this->post_id, 'json_plain', true ) );
	}

	public function test_graphql(): void {
		if ( ! function_exists( 'graphql' ) || ! function_exists( 'register_graphql_acf_field_type' ) ) {
			$this->markTestSkipped( 'WPGraphQL for ACF is not installed.' );
		}
		$this->submit(
			array(
				'field_json_plain' => self::TRICKY,
				'field_json_array' => '{"a":1}',
				'field_json_group' => array( 'field_json_in_group' => '{"g":1}' ),
			)
		);
		$result = graphql(
			array(
				'query' => '{ post(id: ' . $this->post_id . ', idType: DATABASE_ID) { jsonDemo { jsonPlain jsonArray jsonGroup { inner } } } }',
			)
		);
		$this->assertArrayNotHasKey( 'errors', $result, wp_json_encode( $result ) );
		$this->assertSame(
			array(
				'jsonPlain' => self::TRICKY,
				'jsonArray' => '{"a":1}',
				'jsonGroup' => array( 'inner' => '{"g":1}' ),
			),
			$result['data']['post']['jsonDemo']
		);
	}
}
