<?php
/**
 * Demo field group: the JSON field on its own, in a group and in a repeater.
 *
 * Loaded as a must-use plugin by the local test environment.
 *
 * @package JsonFieldForAcf
 */

// Posts use the block editor, pages the classic one, so both can be tested.
add_filter(
	'use_block_editor_for_post_type',
	static function ( $enabled, $post_type ) {
		return 'page' === $post_type ? false : $enabled;
	},
	10,
	2
);

add_action(
	'acf/init',
	static function () {
		$json = static function ( $key, $name, $label, $extra = array() ) {
			return array_merge(
				array(
					'key'   => $key,
					'name'  => $name,
					'label' => $label,
					'type'  => 'json',
				),
				$extra
			);
		};

		$schema = '{"type":"object","properties":{"title":{"type":"string"},"count":{"type":"integer","minimum":1}},"required":["title"]}';

		acf_add_local_field_group(
			array(
				'key'                => 'group_json_demo',
				'title'              => 'JSON demo',
				'show_in_rest'       => 1,
				'show_in_graphql'    => 1,
				'graphql_field_name' => 'jsonDemo',
				'location'           => array(
					array(
						array(
							'param'    => 'post_type',
							'operator' => '==',
							'value'    => 'post',
						),
					),
					array(
						array(
							'param'    => 'post_type',
							'operator' => '==',
							'value'    => 'page',
						),
					),
				),
				'fields'             => array(
					$json( 'field_json_plain', 'json_plain', 'Plain' ),
					$json( 'field_json_default', 'json_default', 'With default', array( 'default_value' => '{"color":"blue"}' ) ),
					$json( 'field_json_array', 'json_array', 'Returns array', array( 'return_format' => 'array' ) ),
					$json(
						'field_json_schema',
						'json_schema',
						'With schema',
						array(
							'default_value' => '{"title":"Hello"}',
							'json_schema'   => $schema,
						)
					),
					array(
						'key'        => 'field_json_group',
						'name'       => 'json_group',
						'label'      => 'Group',
						'type'       => 'group',
						'sub_fields' => array( $json( 'field_json_in_group', 'inner', 'In group' ) ),
					),
					array(
						'key'          => 'field_json_rows',
						'name'         => 'json_rows',
						'label'        => 'Repeater',
						'type'         => 'repeater',
						'layout'       => 'block',
						'button_label' => 'Add row',
						'sub_fields'   => array( $json( 'field_json_in_row', 'row', 'In row' ) ),
					),
					array(
						'key'          => 'field_json_flexible',
						'name'         => 'json_flexible',
						'label'        => 'Flexible content',
						'type'         => 'flexible_content',
						'button_label' => 'Add layout',
						'layouts'      => array(
							'layout_json' => array(
								'key'        => 'layout_json',
								'name'       => 'data',
								'label'      => 'Data',
								'display'    => 'block',
								'sub_fields' => array( $json( 'field_json_in_layout', 'inner', 'In layout' ) ),
							),
						),
					),
				),
			)
		);
	}
);
