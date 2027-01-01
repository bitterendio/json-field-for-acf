=== JSON Field for ACF ===
Contributors: rozklad
Donate link: https://buymeacoffee.com/rozklad
Tags: acf, scf, json, custom fields, json schema
Requires at least: 6.2
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv3 or later
License URI: https://www.gnu.org/licenses/gpl-3.0.html

Adds a JSON field type with a visual editor to Advanced Custom Fields and Secure Custom Fields.

== Description ==

Store structured data in a custom field and edit it comfortably as a tree, a form, highlighted code or plain text.

* Works on its own and inside groups, repeaters and flexible content.
* Invalid JSON is refused with a message next to the field. Your edit is not lost.
* Default value for new posts.
* `get_field()` returns a JSON string, a PHP array or a PHP object.
* Optional validation with JSON Schema, in the editor and on the server.
* Readable and writable through the WordPress REST API.
* Available in WPGraphQL through WPGraphQL for ACF.

The plugin needs Advanced Custom Fields (free or PRO) or Secure Custom Fields. It does not connect to any external service.

= Usage =

With the default return format:

`$data = json_decode( get_field( 'my_json' ), true );`

With the return format set to PHP array:

`$data = get_field( 'my_json' );`

Pass the value to JavaScript:

`wp_add_inline_script( 'my-script', 'const myData = ' . wp_json_encode( json_decode( get_field( 'my_json' ) ), JSON_HEX_TAG ) . ';', 'before' );`

= Source code =

Development happens on [GitHub](https://github.com/bitterendio/json-field-for-acf). The bundled editor is [jsoneditor](https://github.com/josdejong/jsoneditor) 10.4.3 by Jos de Jong, licensed under Apache 2.0. Its readable source is at [github.com/josdejong/jsoneditor/tree/v10.4.3](https://github.com/josdejong/jsoneditor/tree/v10.4.3).

JSON Field for ACF is an independent plugin. It is not affiliated with or endorsed by the makers of Advanced Custom Fields or Secure Custom Fields.

== Installation ==

1. Install and activate Advanced Custom Fields or Secure Custom Fields.
2. Install and activate JSON Field for ACF.
3. Add a field to a field group and choose the type JSON.

= Upgrading from "Advanced Custom Fields: JSON" (0.x from GitHub) =

WordPress cannot update the old plugin by itself, because this one has a new name.

1. Back up your database.
2. Deactivate the old plugin.
3. Install and activate JSON Field for ACF.
4. Check a post with a JSON field, then delete the old plugin.

Field groups, saved values and the result of `get_field()` stay the same.

== Frequently Asked Questions ==

= Which JSON Schema keywords are supported? =

The editor checks JSON Schema draft-07. The server uses the validator built into WordPress, which knows these keywords: type, enum, const, format, properties, patternProperties, additionalProperties, required, minProperties, maxProperties, items, minItems, maxItems, uniqueItems, minLength, maxLength, pattern, minimum, maximum, exclusiveMinimum, exclusiveMaximum, multipleOf, anyOf and oneOf.

Other keywords, such as $ref or allOf, are checked only in the editor. The field settings tell you when your schema contains them. The server is also more tolerant about types, for example it accepts "5" as an integer.

= Is there a size limit? =

Not in the plugin. Values over 500,000 characters open as plain text, because the tree view would be slow. Your server may limit the size of a submitted form.

= Are very large numbers safe? =

The editor works with JavaScript numbers, so integers above 9007199254740991 lose precision when you edit the value. Store them as strings.

= What does the REST API return? =

The same as `get_field()`: a JSON string by default, plain JSON when the return format is an array or object. Enable "Show in REST API" in the field group. When writing, you can send either form. Invalid values are refused, except inside groups, repeaters and flexible content, where the REST API does not check them.

= Where do I report a problem? =

On [GitHub](https://github.com/bitterendio/json-field-for-acf/issues) or in the support forum. This is a free time project, so please be patient.

== Screenshots ==

1. Editing a value as a tree.
2. Validation with JSON Schema.
3. Field settings.

== Changelog ==

= 1.0.0 =
* New name: JSON Field for ACF.
* New: default value, return format, JSON Schema, REST API and WPGraphQL support.
* New: support for Secure Custom Fields.
* Fixed: values inside groups, repeaters and flexible content were not saved.
* Fixed: an invalid edit was silently dropped.
* Fixed: fatal error when installed without Composer.
* Fixed: backslashes were lost when saving through the REST API.
* Updated jsoneditor to 10.4.3.
* Removed support for ACF 4. WordPress 6.2 and PHP 7.4 are now required.

= 0.4.0 =
* Testing environment.

= 0.3.1 =
* Fixed label placement.

= 0.1.0 =
* First version.
