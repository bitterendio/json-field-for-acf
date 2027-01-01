import { expect, test } from '@playwright/test';

const field = ( page, key ) => page.locator( `.acf-field[data-key="${ key }"]:not(.acf-clone *)` );
const stored = ( scope ) => scope.locator( '.acf-input input[type="hidden"][name^="acf["]' ).first();

async function newPage( page, title ) {
	await page.goto( '/wp-admin/post-new.php?post_type=page', { waitUntil: 'domcontentloaded' } );
	// Leaving the title of a new post starts an autosave, which blocks the Publish button for a moment.
	const autosaved = page.waitForResponse( ( response ) => response.url().includes( 'admin-ajax.php' ) && /wp_autosave/.test( decodeURIComponent( response.request().postData() ?? '' ) ) );
	await page.locator( '#title' ).fill( title );
	await page.locator( '#title' ).blur();
	await autosaved;
}

async function publish( page ) {
	const saved = page.waitForEvent( 'framenavigated', {
		predicate: ( frame ) => /post\.php\?post=\d+.*message=/.test( frame.url() ),
		timeout: 20_000,
	} );
	await page.locator( '#publish' ).click();
	await saved;
	await page.waitForLoadState( 'domcontentloaded' );
}

/** Replaces the whole document in the plain text mode, as a user would. */
async function write( scope, text ) {
	await scope.locator( '.jsoneditor-modes > button' ).click();
	await scope.locator( '.jsoneditor-type-modes', { hasText: /^Text$/ } ).or(
		scope.page().locator( '.jsoneditor-contextmenu button', { hasText: /^Text$/ } )
	).first().click();
	await scope.locator( 'textarea.jsoneditor-text' ).fill( text );
}

let errors;
test.beforeEach( ( { page } ) => {
	errors = [];
	page.on( 'pageerror', ( error ) => errors.push( error.message ) );
	page.on( 'dialog', ( dialog ) => dialog.accept() );
} );
test.afterEach( () => expect( errors ).toEqual( [] ) );

const value = '{"text":"a \\"b\\"\\nc","path":"C:\\\\x","html":"&quot;<i>","n":[1,{}]}';

for ( const [ name, key ] of [ [ 'plain field', 'field_json_plain' ], [ 'group', 'field_json_in_group' ] ] ) {
	test( `saves and reloads: ${ name }`, async ( { page } ) => {
		await newPage( page, name );
		await write( field( page, key ), value );
		await publish( page );
		await expect( stored( field( page, key ) ) ).toHaveValue( value );
		await expect( field( page, key ).locator( '.jsoneditor-tree' ).first() ).toBeVisible();
	} );
}

test( 'saves and reloads: repeater rows, including a duplicated one', async ( { page } ) => {
	await newPage( page, 'repeater' );
	const repeater = page.locator( '.acf-field[data-key="field_json_rows"]' );
	test.skip( ( await repeater.locator( '.acf-repeater' ).count() ) === 0, 'Repeater is not part of free ACF' );
	const add = repeater.locator( '.acf-actions [data-event="add-row"]' );
	const rows = repeater.locator( '.acf-row:not(.acf-clone)' );

	await add.click();
	await write( rows.nth( 0 ), '{"row":1}' );
	await add.click();
	await write( rows.nth( 1 ), '{"row":2}' );
	// The icon only shows while hovering the row edge.
	await rows.nth( 1 ).locator( '[data-event="duplicate-row"]' ).first().dispatchEvent( 'click' );
	await expect( rows ).toHaveCount( 3 );
	await expect( rows.nth( 2 ).locator( '.jsoneditor' ) ).toHaveCount( 1 );
	await write( rows.nth( 2 ), '{"row":3}' );

	await publish( page );
	for ( const index of [ 0, 1, 2 ] ) {
		await expect( stored( rows.nth( index ) ) ).toHaveValue( `{"row":${ index + 1 }}` );
	}
} );

test( 'saves and reloads: flexible content', async ( { page } ) => {
	await newPage( page, 'flexible' );
	const flexible = page.locator( '.acf-field[data-key="field_json_flexible"]' );
	test.skip( ( await flexible.locator( '.acf-flexible-content' ).count() ) === 0, 'Flexible content is not part of free ACF' );
	await flexible.locator( '.acf-actions [data-name="add-layout"], .acf-actions [data-event="add-layout"]' ).last().click();
	// With a single layout some versions add it directly, others show a menu.
	const choice = page.locator( '.acf-fc-popup a[data-layout="data"]' );
	const layout = flexible.locator( '.values > .layout' );
	await choice.or( layout ).first().waitFor();
	if ( await choice.count() ) {
		await choice.click();
	}
	await write( layout, '{"layout":1}' );
	await publish( page );
	await expect( stored( layout.locator( '.acf-field[data-key="field_json_in_layout"]' ) ) ).toHaveValue( '{"layout":1}' );
} );

test( 'saving again without touching the field keeps its value', async ( { page } ) => {
	await newPage( page, 'resave' );
	await write( field( page, 'field_json_plain' ), value );
	await publish( page );
	await page.locator( '#title' ).fill( 'resave 2' );
	await publish( page );
	await page.reload( { waitUntil: 'domcontentloaded' } );
	await expect( stored( field( page, 'field_json_plain' ) ) ).toHaveValue( value );
} );

test( 'refuses invalid JSON and keeps the edit', async ( { page } ) => {
	await newPage( page, 'invalid' );
	const plain = field( page, 'field_json_plain' );
	await write( plain, '{"a":' );
	await page.locator( '#publish' ).click();
	await expect( plain.locator( '.acf-notice.-error' ).first() ).toContainText( 'not valid JSON' );
	await expect( plain.locator( 'textarea.jsoneditor-text' ) ).toHaveValue( '{"a":' );
	expect( page.url() ).toContain( 'post-new.php' );
} );

test( 'default value and schema', async ( { page } ) => {
	await newPage( page, 'schema' );
	await expect( stored( field( page, 'field_json_default' ) ) ).toHaveValue( '{"color":"blue"}' );
	const schema = field( page, 'field_json_schema' );
	await write( schema, '{"count":0}' );
	await expect( schema.locator( '.jsoneditor-validation-errors' ).first() ).toContainText( 'title' );
	await page.locator( '#publish' ).click();
	await expect( schema.locator( '.acf-notice.-error' ).first() ).toBeVisible();
	await write( schema, '{"title":"ok"}' );
	await publish( page );
	await expect( stored( schema ) ).toHaveValue( '{"title":"ok"}' );
} );

test( 'works in the block editor', async ( { page } ) => {
	await page.goto( '/wp-admin/post-new.php', { waitUntil: 'domcontentloaded' } );
	const close = page.getByRole( 'button', { name: 'Close', exact: true } );
	await page.addLocatorHandler( close, () => close.click() );
	const plain = field( page, 'field_json_plain' );
	await plain.locator( '.jsoneditor-tree' ).first().waitFor( { state: 'attached' } );
	// WordPress 7 keeps the meta box panel collapsed.
	const panel = page.getByRole( 'button', { name: 'Meta Boxes' } );
	if ( ( await panel.count() ) && ( await panel.getAttribute( 'aria-expanded' ) ) === 'false' ) {
		// The middle of the button is covered by a resize handle.
		await panel.click( { position: { x: 40, y: 12 } } );
	}
	await write( plain, '{"block":true}' );
	await expect( stored( plain ) ).toHaveValue( '{"block":true}' );
} );

test( 'large documents open as text', async ( { page } ) => {
	test.slow();
	await newPage( page, 'large' );
	const plain = field( page, 'field_json_plain' );
	const large = JSON.stringify( { items: Array.from( { length: 9000 }, ( _, id ) => ( { id, name: 'x'.repeat( 50 ) } ) ) } );
	expect( large.length ).toBeGreaterThan( 500000 );
	await write( plain, large );
	await publish( page );
	await expect( plain.locator( 'textarea.jsoneditor-text' ) ).toBeVisible( { timeout: 20_000 } );
	await expect( stored( plain ) ).toHaveValue( large );
} );
