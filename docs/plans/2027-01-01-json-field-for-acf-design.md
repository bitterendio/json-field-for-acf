# JSON Field for ACF na wp.org, potom přepis MapMore

## Context

Dva staré ACF doplňky (`bitterendio/acf-field-type-json`, 53 hvězd; `bitterendio/acf-field-type-mapmore`, 21 hvězd) mají dostat testovací prostředí, kontroly kvality, grafiku, vydání ve wp.org katalogu a odkaz na donaty.

**Je to dobrý nápad?** Ano, pokud je cílem reputace, ne příjem.
- JSON: přímou konkurenci jsem ve wp.org hledání nenašel, oprava je malá až střední.
- MapMore: kreslení stojí na Google Drawing Library, nedostupné od května 2026. Nutný přepis. Polygony, trasy a kruhy jsou odlišení od ACF OpenStreetMap Field (9k+ instalací, popisuje jen markery).

Nálezy pocházejí ze čtení kódu, pluginy jsem nespouštěl. Chyby níže se nejdřív potvrdí testem.

## Rozhodnutí

| Téma | Volba |
|---|---|
| Pořadí | JSON, po schválení MapMore (wp.org obvykle 1 plugin v review) |
| Cíl | reputace; donaty jsou bonus; podpora podle času |
| Název | JSON Field for ACF, slug `json-field-for-acf` |
| Verze | WP 6.2+, PHP 7.4+, ACF i SCF; kód pro ACF 4 pryč |
| Funkce 1.0.0 | default value, návratový typ, REST + WPGraphQL, JSON Schema |
| Mapy | Terra Draw + Leaflet/OSM, Google volitelně s vlastním klíčem |
| Repozitář | stejný, přejmenovat, návod na ruční výměnu |
| Donaty | Buy Me a Coffee |
| Grafika | pixel art, společný styl obou pluginů |
| Účet wp.org | osobní (rozklad) |

Zpětná kompatibilita je závazná: typ pole zůstává `json`, uložená data se nemění, `get_field()` standardně vrací řetězec, výchozí hodnota bez nastavení zůstává `{}`.

## Fáze 1: JSON Field for ACF

### 1. Základ
- Klon do `~/Works/json-field-for-acf`, práce ve větvi. Návrh uložit do `docs/plans/2027-01-01-json-field-for-acf-design.md`.
- Nový hlavní soubor `json-field-for-acf.php` místo `acf-json.php`; hlavičky `Requires at least`, `Requires PHP`, text domain `json-field-for-acf`.
- Hlavičku `Requires Plugins` nepoužít: vyžaduje konkrétní slug, tedy ACF nebo SCF, a rozbila by ACF PRO. Místo ní upozornění, když žádné ACF neběží.
- `src/Plugin.php` a `src/JsonField.php` nahradí `src/AcfPluginJson.php` a `fields/acf-json-v5.php`. `fields/acf-json-v4.php` a zakomentované šablony smazat.
- Jednoduchý vlastní autoloader, žádná runtime závislost na Composeru (issue #7).
- Ochrana proti souběhu se starou verzí: detekovat ji, neregistrovat pole podruhé, zobrazit upozornění.
- Licence sjednotit na GPLv3 or later: přibalený jsoneditor je Apache-2.0, kompatibilní s GPLv3, ne s čistou GPLv2. Dnes je `LICENSE` MIT a hlavička GPLv2+.

### 2. Opravy
- `assets/js/input.js`: skrytý input hledat uvnitř pole, ne přes `acf[key]`; jinak nejspíš nefunguje repeater, group a flexible content.
- Inicializace přes ACF JS API včetně nově přidaných řádků. Šablonový řádek repeateru neinicializovat.
- Neplatný uložený JSON zobrazit v textovém režimu a nikdy ho tiše nepřepsat.
- `alert()` a `console.log` pryč, chyby zobrazit u pole. Serverová kontrola v `validate_value()`.
- jsoneditor 5.18.0 (2018) na 10.4.x, skládat přes npm, distribuovat jen potřebné soubory. Dnes jsou v repu i několikamegabajtové mapy a duplicity. Odkaz na zdroj v readme.
- Velké JSONy (issue #5): vyzkoušet, při velké hodnotě otevřít textový režim.

### 3. Funkce
- `default_value` (issue #1).
- `return_format`: `string` (výchozí), `array`, `object`.
- REST: `get_rest_schema()` a `format_value_for_rest()`. WPGraphQL for ACF (issue #3): registrovat typ jen když je plugin aktivní; přesné API ověřit v aktuální dokumentaci.
- JSON Schema: nastavení pole se schématem. Prohlížeč kontroluje přes Ajv v jsoneditoru, server přes vestavěné `rest_validate_value_from_schema()`. To umí jen podmnožinu JSON Schema (např. ne `$ref`), v readme to popsat a nepodporovaná klíčová slova při uložení schématu ohlásit.

### 4. Testovací prostředí
- `wp-env`: skript zvolí verzi WP, PHP a ACF/SCF, např. `npm run env -- --wp=6.2 --php=7.4 --acf=scf`. Nahradí `.wp-env.json` a `docker-compose.yml`. Ukázkový field group: samostatné pole, repeater, group.
- Repeater je v ACF jen v PRO. Pro automatické testy ho pokrýt v SCF, ACF PRO testovat lokálně tvou licencí a klíč nikdy neukládat do repa.

### 5. Kvalita
- PHPStan s WordPress stubs, WPCS + PHPCompatibility, ESLint, Plugin Check.
- PHPUnit unit: validace, formátování, schéma. Integrační: round-trip se zpětnými lomítky, Unicode a uvozovkami, default, REST, WPGraphQL, neplatná data.
- Playwright: uložit a znovu načíst pole samostatně, v group a v repeateru; nový řádek; neplatný JSON.
- Dnešní `EnvironmentTest.php` ověřují jen prostředí, nahradit je.
- GitHub Actions, nezávislé joby paralelně: lint, PHPStan, unit, Plugin Check, integrace. Matice WP 6.2 / 6.8 / 7.1 / 7.2 x ACF / SCF s krajními PHP 7.4 a 8.5; navíc nightly WP jako nepovinný job. E2E na nejstarší a nejnovější kombinaci.

### 6. Grafika a donaty
- PixelLab: symbol `{ }`, společná paleta pro oba pluginy. Čte kredity, před generováním ukážu cenu a návrhy.
- `.wordpress-org/`: `icon-128x128.png`, `icon-256x256.png`, `banner-772x250.png`, `banner-1544x500.png`, 3-4 `screenshot-N.png`. Zvětšovat jen celočíselně bez vyhlazení. Bez loga ACF a WordPressu.
- Donate odkaz: hlavička `Donate link` v `readme.txt`, `.github/FUNDING.yml`, odkaz v řádku pluginu na stránce Pluginy. Žádné hlášky v administraci ani odkazy na webu.

### 7. Vydání
- `readme.txt` anglicky: popis, FAQ, screenshoty, changelog, max 5 tagů, `Stable tag: 1.0.0` (ne `trunk`), výměna staré verze krok za krokem.
- GitHub: přejmenovat repo, vydat 1.0.0, odpovědět na issues #1, #3, #5, #7. PR #4 a dependabot PR #8 projít a případně zavřít.
- ZIP odešle uživatel na wp.org. Slug zkontrolovat před odesláním, po schválení nejde změnit. První kontrola podle FAQ do 4 týdnů.
- Po schválení automatické nasazení do SVN z git tagu.

## Fáze 2: MapMore (samostatný detailní plán po schválení JSON)

- Převzít nástroje z fáze 1 kopií, ne společným balíčkem. Název a slug vybrat před začátkem (tvar "... for ACF").
- Přepsat `assets/js/input.js` a `fields/acf-mapmore-v5.php`: Terra Draw, adaptér Leaflet (výchozí) a Google. Zrušit inline `<script>` v `render_field()`.
- Zachovat čtení dnešního formátu (`marker`, `circle`, `polygon`, `polyline`, `rectangle`), nejdřív testy s reálnými starými daty. Kruh ukládat dál jako střed + poloměr.
- Opravit mazání hodnoty při opětovném uložení (#13): hidden input dnes hodnotu znovu kóduje. Pevná HTML id brání více mapám na stránce.
- Více tvarů v jedné mapě (#14) jako volba; výchozí návratová hodnota zůstává první tvar.
- Ikony z Noun Project nahradit vlastními pixel art ikonami, odpadne otázka licence a uvádění autora.
- V readme popsat externí služby (OSM dlaždice, Google Maps) a jejich podmínky. Ověřit pravidla OSM dlaždic, umožnit vlastní URL.
- Issue #15: napsat uživatelům stav už na začátku fáze 2.

## Rizika

- Název: kontrola Plugin Check blokuje začátek `advanced-custom-fields-`, samotné "acf" v ní není. Ruční review může přesto chtít jiný název.
- WPGraphQL a Schema zvětšují první verzi. Když se zdrží, přesunou se do 1.1.0; opravy, default a návratový typ v 1.0.0 zůstanou.
- Údržba: počítat s kontrolou při každé hlavní verzi WP a ACF.

## Ověření

1. Chyby z bodu 2 nejdřív reprodukovat testem na starém kódu, pak opravit.
2. Všechny CI joby zelené, Plugin Check bez chyb.
3. Instalace z hotového ZIPu (ne z repa) na čisté WP 6.2 a 7.2, s ACF i SCF: vytvořit pole, uložit, znovu načíst, vypsat na webu.
4. Upgrade: web se starou verzí 0.4.0 a daty, vyměnit plugin, porovnat hodnoty v DB a výstup `get_field()` před a po.
5. Obě verze aktivní najednou: bez fatal error, zobrazí se upozornění.
6. ZIP neobsahuje testy, `node_modules`, source mapy ani vývojové soubory.
