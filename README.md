# JSON Field for ACF

A JSON field type with a visual editor for Advanced Custom Fields and Secure Custom Fields.
User documentation and the changelog are in [readme.txt](readme.txt).

Until 1.0 this plugin was called *Advanced Custom Fields: JSON* (`acf-field-type-json`).
See [readme.txt](readme.txt) for how to upgrade.

## Development

Requires Docker, Node.js 22.13+, PHP 7.4+ and Composer.

```sh
composer install
npm ci
npm run env -- start --wp=7.2 --php=8.3 --acf=scf
```

Log in as `admin` / `password`. Posts use the block editor, pages the classic one, and both have a demo field group.

| Option | Values |
| --- | --- |
| `--wp` | `6.2`, `7.2`, `nightly`, … |
| `--php` | `7.4` – `8.5` |
| `--acf` | `scf`, `acf` or a path to an unzipped plugin such as ACF PRO |
| `--graphql` | also installs WPGraphQL and WPGraphQL for ACF |

Each combination is a separate site and they can run side by side.
Other commands take the same options: `url`, `stop`, `destroy`, `run … -- cli wp plugin list`.

### Checks

```sh
composer lint && composer analyse && composer test
npm run lint
npm run env -- run -- cli --env-cwd=wp-content/plugins/json-field-for-acf vendor/bin/phpunit -c phpunit-integration.xml
WP_URL=$(npm run -s env -- url) npm run test:e2e
```

### Release

`scripts/build.sh` creates `dist/json-field-for-acf.zip`.
To update the bundled editor, change the `jsoneditor` version in `package.json` and run `npm run vendor`.

## Support

The plugin is free. If it saved you some work, you can [buy me a coffee](https://buymeacoffee.com/rozklad).

## License

GPL-3.0-or-later. Versions before 1.0 were released under MIT.
The bundled [jsoneditor](https://github.com/josdejong/jsoneditor) is licensed under Apache-2.0.
