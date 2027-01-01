/* global acf, JSONEditor */
( function () {
	'use strict';

	// The tree view gets slow with large documents, plain text does not.
	const LARGE_VALUE = 500000;
	const MODES = [ 'tree', 'form', 'code', 'text', 'view' ];

	function parse( text ) {
		try {
			return { ok: true, data: JSON.parse( text ) };
		} catch {
			return { ok: false };
		}
	}

	const JsonField = acf.Field.extend( {
		type: 'json',
		editor: null,

		$control() {
			return this.$( '.json-field-for-acf' );
		},

		$input() {
			return this.$( '.json-field-for-acf > input[type="hidden"]' );
		},

		initialize() {
			const container = this.$( '.json-field-for-acf__editor' ).get( 0 );
			// A duplicated row arrives with a copy of the original editor.
			container.replaceChildren();

			const text = this.$input().val();
			const value = parse( text );
			const schema = parse( this.$control().attr( 'data-schema' ) || '' );
			const disabled = this.$input().prop( 'disabled' );

			const options = {
				mode: value.ok && text.length <= LARGE_VALUE ? 'tree' : 'text',
				modes: MODES,
				onChangeText: ( changed ) => this.store( changed ),
				onError: ( error ) => this.showError( error.message || String( error ) ),
			};
			if ( disabled ) {
				options.mode = value.ok ? 'view' : 'preview';
				delete options.modes;
			}
			if ( schema.ok ) {
				options.schema = schema.data;
			}

			this.editor = new JSONEditor( container, options );
			if ( value.ok ) {
				this.editor.set( value.data );
			} else {
				this.editor.setText( text );
			}
		},

		// Invalid text is kept too, so the server can refuse it instead of losing the edit.
		store( text ) {
			const value = parse( text );
			acf.val( this.$input(), value.ok ? JSON.stringify( value.data ) : text.trim() );
		},

		onShow() {
			if ( this.editor && this.editor.aceEditor ) {
				this.editor.aceEditor.resize();
			}
		},

		onRemove() {
			if ( this.editor ) {
				this.editor.destroy();
				this.editor = null;
			}
		},
	} );

	acf.registerFieldType( JsonField );
} )();
