/** Copies the needed jsoneditor files from node_modules. Run after changing its version. */
import { cpSync, mkdirSync, readFileSync, writeFileSync } from 'node:fs';
import { dirname, join, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';

const root = resolve( dirname( fileURLToPath( import.meta.url ) ), '..' );
const from = join( root, 'node_modules/jsoneditor' );
const to = join( root, 'assets/vendor/jsoneditor' );

mkdirSync( join( to, 'img' ), { recursive: true } );
for ( const [ source, target ] of [
	[ 'dist/jsoneditor.min.css', 'jsoneditor.min.css' ],
	[ 'dist/img/jsoneditor-icons.svg', 'img/jsoneditor-icons.svg' ],
	[ 'LICENSE', 'LICENSE.txt' ],
	[ 'NOTICE', 'NOTICE.txt' ],
] ) {
	cpSync( join( from, source ), join( to, target ) );
}
// The source map is not shipped, so its reference would only cause a 404.
const script = readFileSync( join( from, 'dist/jsoneditor.min.js' ), 'utf8' );
writeFileSync( join( to, 'jsoneditor.min.js' ), script.replace( /\n?\/\/# sourceMappingURL=.*\s*$/, '\n' ) );
