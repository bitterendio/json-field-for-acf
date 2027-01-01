<?php
/**
 * @package JsonFieldForAcf
 */

namespace JsonFieldForAcf\Tests\Unit;

use Brain\Monkey;
use Brain\Monkey\Functions;
use JsonFieldForAcf\Json;
use PHPUnit\Framework\TestCase;

class JsonTest extends TestCase {

	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();
		Functions\when( 'wp_slash' )->alias( 'addslashes' );
		Functions\when( 'wp_unslash' )->alias( 'stripslashes' );
		Functions\when( 'wp_json_encode' )->alias( 'json_encode' );
	}

	protected function tearDown(): void {
		Monkey\tearDown();
		parent::tearDown();
	}

	/**
	 * @dataProvider documents
	 */
	public function test_saved_text_is_the_same_for_slashed_and_unslashed_input( string $json ): void {
		$this->assertSame( $json, stripslashes( Json::to_slashed( $json ) ), 'unslashed input' );
		$this->assertSame( $json, stripslashes( Json::to_slashed( addslashes( $json ) ) ), 'slashed input' );
	}

	/**
	 * @dataProvider documents
	 */
	public function test_validated_text_is_the_same_for_slashed_and_unslashed_input( string $json ): void {
		$this->assertSame( $json, Json::to_unslashed( $json ), 'AJAX validation' );
		$this->assertSame( $json, Json::to_unslashed( addslashes( $json ) ), 'form submit' );
	}

	public function documents(): array {
		return array(
			'plain'        => array( '{"a":1}' ),
			'new line'     => array( '{"a":"x\ny"}' ),
			'quotes'       => array( '{"a":"say \"hi\""}' ),
			'windows path' => array( '{"a":"C:\\\\dir\\\\file"}' ),
			'unicode'      => array( '{"a":"\u010d \ud83d\ude00","b":"žluť"}' ),
			'slash'        => array( '{"a":"http:\/\/example.com"}' ),
			'string root'  => array( '"a\tb"' ),
			'number root'  => array( '12' ),
		);
	}

	public function test_php_values_are_encoded(): void {
		$this->assertSame( '{"url":"https://a.cz/č"}', Json::to_string( array( 'url' => 'https://a.cz/č' ) ) );
		$this->assertSame( '{}', Json::to_string( new \stdClass() ) );
		$this->assertSame( '{"a":"x\ny"}', stripslashes( Json::to_slashed( array( 'a' => "x\ny" ) ) ) );
	}

	public function test_null_stays_null_so_acf_can_delete_the_value(): void {
		$this->assertNull( Json::to_slashed( null ) );
	}

	public function test_invalid_text_is_left_alone(): void {
		$this->assertSame( '{"a":', Json::to_slashed( '{"a":' ) );
		$this->assertFalse( Json::is_valid( '{"a":' ) );
		$this->assertFalse( Json::is_valid( '' ) );
	}
}
