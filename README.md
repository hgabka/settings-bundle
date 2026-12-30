# hgabka/settings-bundle

Adatbázisban tárolt, az adminból szerkeszthető alkalmazás-beállítások (kulcs → érték), típusos értékekkel, nyelvfüggő változatokkal és kategóriákkal; fájl-cache-ből gyorsan olvashatók. Mellette egy szerkeszthető URL-átirányítás (redirect) kezelő is van.

## Telepítés

```bash
composer require hgabka/settings-bundle
```

```php
// config/bundles.php
Hgabka\SettingsBundle\HgabkaSettingsBundle::class => ['all' => true],
```

Függőségek: `hgabka/utils-bundle`, `a2lix/translation-form-bundle`, `stof/doctrine-extensions-bundle`, Sonata Admin. Táblák: `hg_settings_settings`, `hg_settings_setting_category` (+ fordítás táblák), `hg_settings_redirect`.

### Repók

A hgabka csomagok nem szerepelnek a Packagiten, ezért a projekt `composer.json`-jában fel kell venni a repóikat (a függőségek saját `repositories` mezőjét a Composer nem olvassa). A repók nyilvánosak, az `https` url-ekhez nem kell SSH kulcs. Aki GitHub SSH kulccsal dolgozik, használhatja a `git@github.com:hgabka/<név>.git` url-eket is. Kulcs nélkül az anonim GitHub API kérés-limit (60/óra) miatt a Composer előbb-utóbb tokent kérhet.

```json
"repositories": [
    {"type": "vcs", "url": "https://github.com/hgabka/utils-bundle.git"},
    {"type": "vcs", "url": "https://github.com/hgabka/doctrine-translatable.git"},
    {"type": "vcs", "url": "https://github.com/hgabka/doctrine-translatable-bundle.git"},
    {"type": "vcs", "url": "https://github.com/hgabka/acl-bundle.git"},
    {"type": "vcs", "url": "https://github.com/hgabka/security-acl.git"},
    {"type": "vcs", "url": "https://github.com/hgabka/settings-bundle.git"}
]
```

## Konfiguráció

```yaml
# config/packages/hgabka_settings.yaml
hgabka_settings:
    editor_role: ROLE_SETTING_ADMIN    # beállítások értékének szerkesztése
    creator_role: ROLE_SUPER_ADMIN     # új beállítás létrehozása / szerkezetének módosítása
    show_search: false                 # kereső a beállítások listája fölött
    cache:
        pool: ~                        # a cache pool service id-ja; null: fájlcache a kernel cache mappájában (mint eddig)
        ttl: ~                         # másodperc; null: törlésig
```

### Cache

A beállítások egyetlen cache elemben vannak (`systemsettings` kulcs), mentéskor, törléskor és az admin „cache ürítése” műveletével frissül. Alapból egy fájlalapú cache a kernel cache mappájában (`cache:clear` ezt is törli). Más tárolóra (pl. Redis) kódmódosítás nélkül, csak egy pool megadásával lehet átállni:

```yaml
framework:
    cache:
        pools:
            cache.hgabka_settings:
                adapter: cache.adapter.redis
                provider: '%env(REDIS_DSN)%'

hgabka_settings:
    cache:
        pool: cache.hgabka_settings
```

- A bundle csak a saját kulcsát törli a pool-ból, így megosztott pool (pl. `cache.app`) is használható.
- Redisnél a cache a telepítések között is megmarad, és több szerveren közös: egy szerkesztés mindenhol azonnal látszik. Ha a cache szerkezete egy frissítésnél változik, a telepítéskor ürítsd az admin gombjával vagy `cache:pool:clear cache.hgabka_settings`-szel.

## Használat

### Beállítás felvétele

A Sonata adminban (`SettingAdmin`, `creator_role` jogosultsággal) létrehozható egy `Setting`:

| Mező | Jelentés |
|---|---|
| `name` | a lekérdezéshez használt kulcs (snake_case, pl. `contact_email`) |
| `type` | az érték típusa (lásd lent) |
| `category` | opcionális csoportosítás (`SettingCategory`, fordítható névvel, sorrendezhető) |
| `culture_aware` | nyelvenként külön érték (különben egy közös `general_value`) |
| `required`, `editable`, `visible` | kötelező / szerkeszthető / látható-e az adminban |

### Felülírás a környezetből

Egy beállítás értékét a környezet is megadhatja: ez erősebb az adatbázisban tároltnál. Így egy éles adatbázis másolata nem hozza át a fejlesztői vagy staging gépre az éles e-mail-címeket, API-kulcsokat, webhook URL-eket.

```yaml
hgabka_settings:
    overrides:
        contact_email: '%env(default::CONTACT_EMAIL)%'        # a beállítás neve: érték
        debug_banner: '%env(default::bool:DEBUG_BANNER)%'
```

```dotenv
# .env.local a fejlesztői gépen; élesben nincs megadva
CONTACT_EMAIL=teszt@example.com
```

- A `null` érték nem ír felül: a `default::` előtaggal a hiányzó (vagy üres) env változó `null`, ilyenkor az adatbázis értéke él. A `false` és a `0` felülírás.
- A `get()`, `getValues()`, `replaceSettings()` és a Twig függvények a felülírt értéket adják; cache-t nem kell törölni.
- Az érték nem megy át a beállítás-típuson, ezért a típusát a konfig adja meg (`bool:`, `int:`, `float:`). Szöveges, szám és igen/nem beállításokhoz való, a dátum típusokhoz nem.
- Nyelvfüggő beállításnál minden nyelven ugyanaz az érték.
- Az adminban a mező zárolt, a felülírt értéket mutatja (titkokat ezért ne ide tegyél); a mentés a tárolt értéket nem bántja.
- A `Setting` entitásból közvetlenül olvasó kód a tárolt értéket látja.

### Beállítás-csoportok a kódban

A kódban használt beállításokat egy PHP osztály is deklarálhatja. Az osztály injektálható, a property-k típusosak, és a hiányzó beállítások egy paranccsal létrejönnek az adatbázisban.

```php
use Hgabka\SettingsBundle\Attribute\Setting;
use Hgabka\SettingsBundle\Attribute\SettingGroup;

#[SettingGroup('seo')]
final class SeoSettings
{
    #[Setting(description: 'Alapértelmezett oldalcím', cultureAware: true)]
    public string $defaultTitle = 'Címlap';     // seo_default_title

    #[Setting]
    public int $pageSize = 10;                  // seo_page_size

    #[Setting(type: 'email', name: 'contact_email')]
    public ?string $contact = null;             // contact_email
}
```

```php
public function __construct(private readonly SeoSettings $seo) {}

$this->seo->defaultTitle;                       // az aktuális nyelven
$groups->create(SeoSettings::class, 'en');      // SettingGroups: adott nyelven
```

```bash
bin/console hgabka:settings:sync [--dry-run]    # deploykor, a cache:clear után
```

- Az osztály a projekt szolgáltatásai között legyen (autoconfigure); a csoportot az attribútum jelöli ki.
- A csoport neve a beállításnevek előtagja (üresen nincs előtag).
- **Kategória (opcionális):** `#[SettingGroup('seo', category: 'SEO')]` (szöveg vagy fordítási kulcs). Az új beállítások ez alá kerülnek; nélküle kategória nélkül jönnek létre („Összes beállítás”). Csak létrehozáskor számít: az adminban átnevezhető a fül, átsorolható a beállítás. A szinkron először a csoport már meglévő beállításainak kategóriáját használja, ha nincs ilyen, az azonos nevűt, végül újat hoz létre.
- A szinkron csak a hiányzókat hozza létre: meglévő beállítás értékéhez, leírásához, típusához nem nyúl (az eltérő típust jelzi). A kódból törölt property beállítása megmarad.
- `#[Setting]` paraméterei: `type` (a típus id-ja vagy osztálya; `string`, `int`, `float`, `bool`, dátum property-nél elhagyható), `default` (vagy a property alapértéke), `description` (szöveg vagy fordítási kulcs), `name` (teljes név), `cultureAware`, `required` (alapból igaz, kivéve `bool` és nullázható property), `editable`, `visible`.
- A property az alapértéket adja, amíg a beállítás nem létezik. Ha létezik, de üres: nullázható property-nél `null`, egyébként az alapérték (`string` property-nél az üres szöveg megmarad).
- A szöveges `default` a tárolt alakban értendő (pl. dátumnál `'2026-01-31'`).
- A property nem lehet `static`, `readonly` vagy konstruktorban deklarált; az osztály konstruktora nem fut le.
- Az objektum az első property olvasásakor töltődik fel, kérésenként / Messenger üzenetenként újra. A környezeti felülírás (`overrides`) itt is érvényes.
- A `$settings->get('seo_default_title')` továbbra is működik.

### Keresés a listában

A `show_search: true` beállítással a lista fölött középen kereső jelenik meg (alapból nincs). A leírásokban keres (kis- és nagybetűtől, ékezettől függetlenül, több szónál mindegyiknek szerepelnie kell). Kategóriák esetén az összes kategóriában keres, a találatoknál jelzi a kategóriát; a mező törlése visszaadja az aktív fület. A listasablont felülíró projektben a `list.html.twig` / `list_row.html.twig` blokkjait ehhez igazítani kell.

### Olvasás PHP-ból

```php
use Hgabka\SettingsBundle\Helper\SettingsManager;

$email = $settings->get('contact_email');                    // aktuális nyelv
$email = $settings->get('contact_email', 'en', 'n/a');       // nyelv + alapérték
$email = $settings->getContactEmail();                       // __call: getXxx() -> xxx_yyy (tableize)
$all   = $settings->getValues('hu');                         // az összes beállítás egy tömbben
$text  = $settings->replaceSettings('Hívj: [phone]', '[', ']'); // [név] helyőrzők cseréje
```

Az értékek a beállított cache pool-ban vannak (alapból fájlcache, lásd a [Cache](#cache) szakaszt); mentéskor és törléskor a `SettingListener` frissíti őket (`addSettingToCache`, `removeFromCache`, `regenerateCache`, `clearCache`). Ezek a PSR-6 interfészt használják, ezért bármelyik pool-lal működnek.

### Olvasás Twigből

```twig
{{ get_setting('contact_email') }}
{{ get_setting('slogan', 'en') }}
{{ 'Üdv a(z) [site_name] oldalon'|replace_settings('[', ']') }}
```

`is_setting_visible(setting)` az admin felületi sablonokhoz van.

## Beállítás-típusok

| Típus (`getId()`) | Osztály |
|---|---|
| `string` | `StringSettingType` |
| `text` | `TextSettingType` |
| `wysiwyg` | `WysiwygSettingType` |
| `integer` | `IntegerSettingType` |
| `number` | `NumberSettingType` |
| `bool` | `BoolSettingType` |
| `email` | `EmailSettingType` |
| `date`, `datetime`, `daterange`, `datetimerange` | `DateSettingType`, `DateTimeSettingType`, `DateRangeSettingType`, `DatetimeRangeSettingType` |

Saját típus: valósítsd meg a `Model\SettingTypeInterface`-t (`getId`, `getName`, `getFormType`, `getFormTypeOptions`, `transformValue`, `reverseTransformValue`, `getHtml`, `isEditable`, `isVisible`, `getPriority`, `getFormTransformer`) – vagy származtass az `AbstractSettingType`, `AbstractChoiceSettingType`, `AbstractTranslatedEnumSettingType` ősből. Az interfészt megvalósító szolgáltatások autoconfigure-ral megkapják a `hg_setting.setting_type` taget és regisztrálódnak a `SettingsManager`-ben (`alias` attribútummal az azonosító felülírható). Az űrlap bővíthető a `Event\SettingFormTypeEvent`-tel.

## Átirányítások (Redirect)

A `Redirect` entitás (`domain`, `origin`, `target`, `permanent`) az adminból (`RedirectAdmin`) szerkeszthető. A `Router\RedirectRouter` (`router` tag, prioritás: 255, tehát elsőként fut) a beérkező útvonalat a rögzített átirányításokhoz illeszti (a kérés domainjéhez kötött megelőzi az általánost); a `/*`-ra végződő `origin` wildcardként működik (a `target` mögé másolja a maradék útvonalat). Az átirányítás a Symfony `RedirectController::urlRedirectAction`-jével történik (`permanent` → 301, különben 302).

### Import CSV-ből vagy XLSX-ből

A lista „Importálás” gombja (`ROLE_HG_SETTINGS_ADMIN_REDIRECT_CREATE`, felülíráshoz `..._EDIT` is):

- Az első sor az oszlopneveket tartalmazza. `origin` és `target` kötelező, `domain` és `permanent` elhagyható (`yes`/`no`, `1`/`0`, `igen`/`nem`; üresen `yes`), a többi oszlop kimarad. A lista exportja ilyen fájlt ad, így javítás után visszatölthető.
- CSV: vessző, pontosvessző vagy tabulátor; UTF-8 vagy Windows-1250. XLSX-hez `phpoffice/phpspreadsheet` kell. Legfeljebb 10 000 sor és 5 MB.
- Az azonos domainű és forrású átirányítás meglévőnek számít: alapból változatlan marad, a „felülírás” jelölővel a célja és a típusa frissül (és kézivé válik).
- A hibás sorokat sorszámmal listázza, a többit beolvassa. A beolvasott címek kikerülnek a 404-naplóból.

## Headless JSON API

Opt-in: az útvonalakat a kívánt prefixszel kell importálni.

```yaml
hgabka_settings_api:
    resource: '@HgabkaSettingsBundle/Resources/config/routing_api.yaml'
    prefix: /api/v1
```

| Végpont | Válasz |
| --- | --- |
| `GET /redirects` | minden átirányítás: `{origin, target, permanent, domain}`; a `/*`-ra végződő `origin` egy teljes mappa |
| `GET /redirects/resolve?path=/regi&host=` | `{path, target, permanent, status}`, a Symfony oldallal azonos szabályokkal; ha nincs, 404 |
| `GET /settings/{locale}` | `{locale, settings}`: csak a publikusnak felsorolt beállítások |

```yaml
hgabka_settings:
    api:
        public: ['contact_phone', 'facebook_url']   # alapból üres: semmi nem publikus
```

Ha a node-bundle (8.24) is telepítve van, a végpontok bekerülnek a `GET /openapi.json` leírásba, a hibák JSON-ok és a válaszok sütimentesek.

## Tesztek

A `require-dev` tartalmazza a szükséges csomagokat, a hgabka bundle-ök repóit a `composer.json` `repositories` szekciója adja, így a bundle önmagában is telepíthető és tesztelhető (a `git@github.com:...` url-ekhez SSH kulcs kell, kulcs nélkül cseréld őket `https://github.com/...`-ra):

```bash
composer install
vendor/bin/phpunit
```

## 8.1.0: PHP 8.4 és típusos property-k

- Minimum PHP 8.4.
- Az osztályok property-i natív típust kaptak (ahol a kód ezt megengedi), a konstruktorban csak értékül adott paraméterek konstruktor-promóciót.
- BC: ha egy osztály felülír egy ilyen property-t, a felülíró deklarációnak ugyanazt a típust kell viselnie (a PHP property-típusok invariánsak). Minimum `hgabka/utils-bundle` ^8.5.

## 8.2.0: natív típusok a visszatérési értékeken, paramétereken, property-ken

- Újabb natív visszatérési típusok (a kódból, PHPStan-nal levezetve), paramétertípusok (a nem felülírt metódusokon) és property-típusok.
- BC: ha egy osztály felülír egy ilyen metódust vagy property-t, a deklarációnak kompatibilisnek kell lennie (a property-típusok invariánsak). Minimum `hgabka/utils-bundle` ^8.6.

## 8.3.0: paramétertípusok az öröklési családokon

- A bundle-ek belső felülírási családjainak paraméterei egyszerre kaptak natív típust (a tagok docblockjából), néhány metódus visszatérési típusa is (`LayoutVarInterface::getValue(): ?string`, `getI18nPrefix(): string`).
- BC: a felülíró osztályok paraméterei nem lehetnek szűkebbek a szülőnél. Minimum `hgabka/utils-bundle` ^8.7.

## 8.4.0: típusos osztálykonstansok és további típusok

- Minden literális értékű osztálykonstans natív típust kapott (`public const string X = ...`, PHP 8.3+).
- További visszatérési, paraméter- és property-típusok (PHPStan-nal levezetve, a docblockokból és az alapértékekből).
- BC: ha egy osztály felülír egy típusos konstanst, a típusnak egyeznie vagy szűkebbnek kell lennie; a felülíró metódusok paramétere nem lehet szűkebb a szülőnél. Minimum `hgabka/utils-bundle` ^8.8.

## 8.5.0: további típusok, hibajavítások

- A halott `SettingCache` osztály törölve (nem volt betölthető: nem a bundle névterében volt, és a már nem telepített `doctrine/cache`-re épült); a `RedirectRouter` `str_ends_with`-t használ.
- BC: lásd a fentieket; a felülíró metódusok paramétere nem lehet szűkebb a szülőnél. Minimum `hgabka/utils-bundle` ^8.9.

## 8.5.1

- `SettingValidator`: `match` a `switch` helyett; az `EventListener` `readonly class`.

## 8.9.4

- Javítás: a `SettingsType` üres alűrlapot adott egy listener által elrejtett beállításhoz (az űrlap mentése törölte az elrejtett beállítás értékét); a `BaseSettingFormTypeSubscriber` segédfüggvényei nem létező változókat használtak és sosem futottak le.
- A `Setting` constraint opciói nevesített argumentumok (a Symfony 8 az opciók tömbjét figyelmen kívül hagyja), a validátor ellenőrzi a constraint típusát, a `SettingAdminController` nem hivatkozik hiányzó beállításra, a `SettingsManager` típusos (a `getType` nem ad `null`-t).
- A `RedirectRouter` a routing komponens `RedirectController`-ét használja (a framework bundle-é a symfony/routing 8.2 óta elavult).
- Minimum: `hgabka/utils-bundle` ^8.9.4.

## 8.10.0

- Kódkarbantartás: PHPStan 5-7. szint hibamentes; javítás: a típus-aliasok rendezése (`uasort`).

## 8.11.0

- Konfigurálható cache pool: `hgabka_settings.cache.pool` és `ttl` (Redisre átállás kódmódosítás nélkül, lásd a Cache szakaszt). Alapból marad a fájlcache a kernel cache mappájában.
- BC: a `SettingsManager` konstruktora a `cacheDir` string helyett egy PSR-6 cache pool-t és egy opcionális TTL-t kap; a `clearCache()` csak a saját `systemsettings` kulcsot törli a pool-ból (megosztott pool is használható).
- Új függőség: `symfony/cache`.

## 8.11.1

- Javítás: a beállítások lista oldalcíme (`navbar_title`) is megjelenik azokban a projektekben, ahol a lista sablon a címet a `navbar_title` blokkból veszi.

## 8.12.0

- Kereső a beállítások listájában: `hgabka_settings.show_search: true` (alapból nincs, a lista a korábbi). A leírásokban keres, minden kategóriában (lásd a „Keresés a listában” szakaszt).
- A lista sablonjai módosultak (`list.html.twig`, `list_row.html.twig`): a felülíró projektekben érdemes átnézni. Frissítés után `assets:install` szükséges a CSS miatt.

## 8.12.1

- A kereső mezőjében nagyító és törlőgomb („×”); a „Keresés az összes kategóriában” segédszöveg megszűnt. A CSS hivatkozása verziót kapott, a böngészőben nem ragad be a régi.

## 8.13.0

- A `Redirect` új `automatic` mezője: a rendszer által létrehozott átirányítások jelölése (lásd `hgabka/node-bundle` 8.12.0). Az adminban szerkesztett bejegyzés kézivé válik. **Migráció szükséges** (`hg_settings_redirect.automatic`).

## 8.14.0

- Az átirányítás router csak a kért címet kérdezi le (eddig minden kérésnél az összes átirányítást betöltötte). **Migráció szükséges** (index az `origin` oszlopon).
- A domainhez kötött átirányítás most működik (eddig soha nem lépett életbe), és megelőzi az általánost; a domain mező bekerült az admin űrlapra.
- A `/régi/*` joker csak a cím elejére illeszkedik (eddig a cím bármely részére), mélyebb mappa előnyt élvez.
- Az `origin`-ben a `{paraméter}` route minta már nem működik.

- Új: 404-napló. Bekapcsolás: `hgabka_settings.not_found_log.enabled: true`. A nem található címek az „Átirányítások” csoport „Hiányzó oldalak (404)” listájában jelennek meg, onnan egy gombbal átirányíthatók. Nem tárol IP-címet, legfeljebb `max_entries` (1000) bejegyzést tart meg. **Migráció szükséges** (`hg_settings_not_found`), és a jogosultságok: `ROLE_HG_SETTINGS_ADMIN_NOT_FOUND_LIST`, `..._DELETE`.
  A botzaj ellen: `ignored_user_agents` (alapból a szkennerek és szkriptek, a keresőrobotok nem; a böngészőazonosító nélküli kérés is kimarad), `only_with_referer: true` (csak amire valahonnan hivatkoztak), `ignore` (további útvonal minták) és `max_entries`.

## 8.14.1

- Hiányzó admin breadcrumb fordítások (`link_not_found_list`, németül az átirányításoké is).

## 8.15.0

- A fordítható entitások (`Setting`, `SettingCategory`) és fordításaik típusosak (`@implements TranslatableInterface<XTranslation>`, `TranslationInterface<X>`), a felesleges `@phpstan-ignore` megjegyzések kikerültek. A `Redirect::$permanent` `?bool` (az oszlop nullable), az `isPermanent()` a NULL értéket `true`-nak veszi. A `RedirectRepository::findWildcards()` `SortDirection`-t használ (Doctrine ORM deprecation). Követelmény: `hgabka/utils-bundle` ^8.12.0.

## 8.15.1

- Javítás: a fordítható entitások `$translations` és `$translatable` property-jei `protected` láthatóságúak (PHPStan 7-es szint).
- Új: GitHub Actions CI (tesztek és PHPStan 7-es szint), a fejlesztői függőségek között a vizsgált csomagokkal.

## 8.16.0

- Beállítások felülírása a környezetből: `hgabka_settings.overrides` (lásd a „Felülírás a környezetből” szakaszt). Alapból üres, a viselkedés nem változik.
- A lista sorának sablonja (`list_row.html.twig`) zár ikont kapott: a felülíró projektekben érdemes átvenni.

## 8.17.0

- Beállítás-csoportok a kódban: `#[SettingGroup]` / `#[Setting]` attribútumok, injektálható típusos objektum és `hgabka:settings:sync` parancs (lásd a „Beállítás-csoportok a kódban” szakaszt).
- A `SettingsManager` `kernel.reset`-kor és a cache ürítésekor eldobja a memóriában tartott értékeket (hosszan futó workerben eddig a régit adta).

## 8.18.0

- `#[SettingGroup(category: ...)]`: a szinkron az új beállításokat az admin kategóriája alá sorolja.

## 8.19.0

- Átirányítások importálása CSV-ből vagy XLSX-ből (lásd [Import](#import-csv-ből-vagy-xlsx-ből)); az átirányítások exportja rögzített oszlopnevekkel készül.

## 8.19.1

- Az import oldal javításai (kötelező mező jelölése, breadcrumb, a fájlválasztó gomb az admin nyelvén).

## 8.20.0

- Headless API: átirányítások és publikus beállítások (lásd [Headless JSON API](#headless-json-api)).

## 8.20.1

- Javítás: a `hgabka:settings:sync` parancs autokonfigurált.

## 8.21.0

- A dátum típusú beállítások és a 404-napló dátumai a `hgabka/utils-bundle` 8.21 közös formátumában (a nyelv hosszú dátuma) jelennek meg.

## Licenc

MIT, lásd: [LICENSE](LICENSE).
