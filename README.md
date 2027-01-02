# hgabka/utils-bundle

Általános segédeszköz-gyűjtemény Symfony (7/8) projektekhez: Doctrine kiegészítések, Sonata admin bővítések, AdminList keretrendszer, export, menü/breadcrumb, ACL-es jogosultságkezelés, űrlaptípusok, Twig bővítések és egyéb helperek. A többi `hgabka/*` bundle (`node-bundle`, `pagepart-bundle`, `media-bundle`, `simple-content-bundle`, stb.) erre épít.

## Telepítés

```bash
composer require hgabka/utils-bundle
```

```php
// config/bundles.php
Hgabka\UtilsBundle\HgabkaUtilsBundle::class => ['all' => true],
```

Főbb függőségek: `hgabka/doctrine-translatable-bundle`, `liip/imagine-bundle`, `pagerfanta`, `google/apiclient`; az XLSX exporthoz külön kell a `phpoffice/phpspreadsheet`. A bundle a konténerben elvárja a `requiredlocales` (`hu|en` formátumú) és a `defaultlocale` paramétereket, ezekből képzi a `hgabka_utils.available_locales`, `hgabka_utils.admin_locales` és `hgabka_utils.default_admin_locale` paramétereket. A `framework.enabled_locales` is ebből jön, ha a projekt nem adja meg: a Symfony ekkor csak ezeknek a nyelveknek (és a fallbackeknek) a fordításait tölti be, és a `{_locale}` útvonal-paraméter is ezekre korlátozódik.

### Repók

A hgabka csomagok nem szerepelnek a Packagiten, ezért a projekt `composer.json`-jában fel kell venni a repóikat (a függőségek saját `repositories` mezőjét a Composer nem olvassa). A repók nyilvánosak, az `https` url-ekhez nem kell SSH kulcs. Aki GitHub SSH kulccsal dolgozik, használhatja a `git@github.com:hgabka/<név>.git` url-eket is. Kulcs nélkül az anonim GitHub API kérés-limit (60/óra) miatt a Composer előbb-utóbb tokent kérhet.

```json
"repositories": [
    {"type": "vcs", "url": "https://github.com/hgabka/utils-bundle.git"},
    {"type": "vcs", "url": "https://github.com/hgabka/doctrine-translatable.git"},
    {"type": "vcs", "url": "https://github.com/hgabka/doctrine-translatable-bundle.git"},
    {"type": "vcs", "url": "https://github.com/hgabka/acl-bundle.git"},
    {"type": "vcs", "url": "https://github.com/hgabka/security-acl.git"}
]
```

## Konfiguráció

```yaml
# config/packages/hgabka_utils.yaml
hgabka_utils:
    recaptcha:
        site_key: '%env(RECAPTCHA_SITE_KEY)%'
        secret: '%env(RECAPTCHA_SECRET)%'
    google:
        api_key: ~
        client_id: ~
        client_secret: ~
    backend_user_class: App\Entity\User      # alapértelmezés; a user-bundle a saját user_class értékéből tölti ki
    public_access_role: PUBLIC_ACCESS        # alapértelmezés
    admin_firewall_name: admin               # alapértelmezés
```

A bundle `prepend`-del a Twig konfigurációba (űrlap-téma: `@HgabkaUtils/Form/fields.html.twig`), és a Doctrine konfigurációba is bejegyzi a saját hydratorokat és DQL függvényeket minden entity managerhez. A `LongblobType` DBAL típust a bundle `boot()`-ja regisztrálja.

## Mit tartalmaz?

### Doctrine

- **Hydratorok** (`$query->getResult('<név>')`):
  - `key_value` – kulcs → érték tömb (első két oszlop)
  - `column` – egyetlen oszlop értékei lapos tömbben
  - `count` – szám visszaadása
  - `indexed` – az eredménysorok az első oszlop értéke szerint indexelve (`fetchAllAssociativeIndexed`)
- **DQL függvények**: `CAST`, `RAND`, `IF`, `IFNULL`, `REPEAT`, `INSTR`, `DATE`, `ROUND`, `FORMAT`, `REGEXP`, `SUBSTR`, `LEFT`, `CHAR_LENGTH`, `FIRST`, `YEAR`, `MONTH`, `DAY`.
- **Típusok**: `LongblobType`; `AbstractEnumType` + `EnumTypeInterface` – PHP backed enum tárolása Doctrine típusként (a `EnumTypeInterface`-t megvalósító osztályok automatikusan megkapják a `hg_utils.doctrine_enum_type` taget). Az `Enums/TranslatableEnumInterface` és a `Form\Type\TranslatedEnumType` fordítható enum-címkékhez való.
- **Entity traitek / ősök**: `TimestampableEntity` (`createdAt`/`updatedAt`), `TranslatableTrait` (lásd lent), `NestedTreeFieldsTrait` (Gedmo nested set mezők) és `AbstractNestedTreeEntity`, `ArrayAdminTrait`, `BreadcrumbTrait`; `DeepCloneInterface` + `CloneListener`/`CloneHelper` entitások mély klónozásához.

### Fordítható entitások

A `Hgabka\UtilsBundle\Traits\TranslatableTrait` a [`hgabka/doctrine-translatable`](https://github.com/hgabka/doctrine-translatable) trait-jét egészíti ki a `translate($locale = null)` metódussal, ami a megadott (vagy aktuális) nyelvű fordítás-objektumot adja vissza, és ha még nincs ilyen, létrehozza.

```php
#[ORM\Entity]
class Article implements TranslatableInterface
{
    /**
     * @use TranslatableTrait<ArticleTranslation>
     */
    use TranslatableTrait;

    /**
     * @var Collection<int|string, ArticleTranslation>
     */
    #[Hgabka\Translations(targetEntity: ArticleTranslation::class)]
    private Collection $translations;

    public function __construct()
    {
        $this->translations = new ArrayCollection();
    }

    public static function getTranslationEntityClass(): string
    {
        return ArticleTranslation::class;
    }
    // ...
}
```

A trait sablon (`@template T`): a `@use TranslatableTrait<ArticleTranslation>` mondja meg, melyik osztály a fordítás, így a `translate()` és a `getTranslations()` pontos típust ad (PHPStan szerint is). A `$translations` mindig `Collection` (a konstruktorban inicializálva), a fordítás oldalán a `TranslationTrait<Article>` hasonlóan a `$translatable` típusát adja.

### Sonata admin

- `Admin\AbstractSortableAdmin` + `Controller\SortableCRUDController` – kézzel sorbarendezhető listák (`SortableInterface`).
- `Admin\NestedTreeAdmin` + `Controller\NestedTreeCRUDController` – fa struktúrájú entitások adminja (`toStringInTree`, `getSubFormBuilder`).
- `Controller\UrlChooserCRUDController` – URL-választó popup a szerkesztőkhöz.
- `Query\CustomSortProxyQuery`, `Query\ArrayAdminProxyQuery` – egyedi rendezés / tömb alapú lista (lásd lentebb).
- `Form\Type\*Autocomplete*`, `Form\Type\DatepickerType`, `DateTimepickerType`, `DatepickerRangeType`, `NumberRangeType`, `ColorType`, `RangeType`, `LocaleType`, `DynamicCollectionType`, `StaticControlType`, `RecaptchaType`, `InvisibleRecaptchaType`, `Form\WysiwygType`, `Form\GroupType`, `Form\RoleType` – űrlaptípusok. A `Filter\NumberRangeFilter` Sonata szűrő.

### AdminList

Saját, Sonata-független lista keretrendszer (`AdminList\AdminList`, `AdminListFactory`, `Configurator\AbstractDoctrineORMAdminListConfigurator`, `AbstractDoctrineDBALAdminListConfigurator`). Támogatja a szűrőket (`FilterType\ORM\{String,Number,Boolean,Date,DateTime,Enumeration}FilterType`), item/list/bulk actionöket, lapozást (Pagerfanta) és exportot (`ExportableInterface`, `ExportListConfiguratorInterface`). Twig oldalról az `adminlist_widget()` függvénnyel renderelhető.

### Export

`Export\AdminExporter` és `Export\EntityExporter` CSV (`CsvWriter`), XLSX (`XlsxWriter`, PhpSpreadsheet) és XML (`XmlWriter`) formátumba. A támogatott kiterjesztések Twigből: `supported_export_extensions()`.

### Biztonság

A felhasználók (entity, belépés, parancsok) a [`hgabka/user-bundle`](https://github.com/hgabka/user-bundle) csomagban vannak. Itt maradt:

- ACL: `Helper\Security\Acl\AclHelper`, `AclNativeHelper` (ACL-szűrt lekérdezések), `AclVoter`, `Permission\PermissionMap`, `MaskBuilder`, `PermissionAdmin`, `Entity\AclChangeset`.
- Konzol parancsok:

| Parancs | Leírás |
|---|---|
| `hgabka:acl:apply` | függő ACL changesetek alkalmazása |
| `hgabka:acl:update` | egy szerep ACL jogainak frissítése az összes node-ra |

Az `AbstractLockableCommand` egyszerre csak egy példányban futó parancsokhoz használható ősosztály.

### Menü, breadcrumb, admin panel

- `Helper\Menu\MenuBuilder` + `MenuAdaptorInterface` (`SimpleMenuAdaptor`, `ModulesMenuAdaptor`) – adaptor alapú admin menüépítés, Twigben `get_admin_menu()`.
- `Breadcrumb\BreadcrumbManager` – morzsamenü (`add()`, `addCurrentRoute()`, `addHomePage()`, `trim()`, `clear()`).
- `Helper\AdminPanel` – admin panel akciók (`get_admin_panel_actions()`).
- `Helper\FormWidgets` (`Tab`, `TabPane`, `ListWidget`) – fülek és widgetek az űrlapokon (`tabs_widget()`).

### Twig

| Függvény / szűrő | Mit csinál |
|---|---|
| `slugify`, `hg_spaceless`, `localeDate`, `utils_format_number`, `utils_format_price` | szűrők |
| `hg_date`, `hg_datetime` | szűrők: dátum, illetve dátum és idő a nyelv hosszú formájában (2026. december 1. 10:05) |
| `get_locales`, `get_backend_locales`, `locale_display_name`, `localeswitcher_widget` | nyelvek, nyelvváltó |
| `adminlist_widget`, `permissionsadmin_widget`, `tabs_widget` | widgetek |
| `form_errors_recursive`, `form_has_errors_recursive` | űrlaphibák |
| `get_admin_menu`, `get_admin_panel_actions`, `hideSidebarInNodeEditAdmin` | admin felület |

### Egyéb helperek

- `Helper\HgabkaUtils` (`hgabka_utils` szolgáltatás) – nyelvkezelés (`getCurrentLocale`, `getAvailableLocales`, `getAdminLocale`, `getLocaleChoices`), slugify, `entityToArray`/`entityFromArray`, string/tömb/dátum/fájlrendszer segédek, római számok, dátumperiódus, `truncateToNearestWord`, stb.
- `Helper\Slugifier`, `Formatter`, `Number\NumberToText` / `Words` (számok szöveggé alakítása sok nyelven, köztük `hu`), `Cipher` / `UrlSafeCipher`, `Shell`, `ClassLookup`, `DomainConfiguration`, `RequestHelper`, `HttpCache\Manager`, `Google\DriveDownloader`, `Util\HtmlToText`.
- Validátorok: `Recaptcha`, `TaxId`, `TaxNo` (adószám), `Barcode\BarcodeValidator`.
- Imagine szűrők: `Fill`, `Fit`, `Paste` (LiipImagine).
- `FlashMessages\FlashTypes`, `Choices\ConstantsChoiceList`, `Enums\ConstantsChoiceLoader`.

### Frontend

Az `assets/` könyvtár SCSS/CSS és JS erőforrásokat tartalmaz (alertify, datetimepicker, colorpicker, select2, jstree, ajax modal). Az AJAX-os typeahead leírása: [Readme.typeahead.md](Readme.typeahead.md).

---

## Egyedi rendezés Sonata listákban

Néha kellhet olyan, hogy egy oszlop header-rel speciális rendezést valósítsunk meg, vagy olyan dolgokat csináljunk, amit a Sonata nem tud.

Ehhez készült egy kiegészítés.

1. Rendezés custom field alapján:

Az admin osztályban felüldefináljuk a configureQuery metódust, abban a szokásos Doctrine-os AS HIDDEN szintakszissal definiáljuk a custom mezőket a query-hez:

```php
use Hgabka\UtilsBundle\Query\CustomSortProxyQuery;

    protected function configureQuery(ProxyQueryInterface $query): ProxyQueryInterface
    {
        $queryBuilder = $this->getModelManager()->getEntityManager($this->getClass())->createQueryBuilder();

        $queryBuilder
            ->select('o')
            ->from(GuaranteedPresent::class, 'o')
            ->addSelect('IF (
                        (o.validFrom IS NULL OR o.validFrom <= :now)
                        AND (o.validUntil IS NULL OR o.validUntil >= :now), 1, 0) AS HIDDEN sortactive
                        ')
            ->setParameter('now', new DateTime())
        ;

        return new CustomSortProxyQuery($queryBuilder);
    }
```
Fontos, hogy a visszaadott proxy query osztálya a CustomSortProxyQuery legyen.

Majd a configureListFields-ben a sort_field_mapping alatt egy callbacket definiálunk, ami megkapja a querybuilder-t:

```php
        $list
            ->add('activeReally', FieldDescriptionInterface::TYPE_BOOLEAN, [
                'label' => 'Aktív',
                'sort_field_mapping' => [
                    'fieldName' => static function ($query, $order) {
                        $query->orderBy('sortactive', $order);
                    },
                ],
                'sort_parent_association_mappings' => [],
                'sortable' => true,
            ])


```

2. A query eleve rendezett alapból valami olyan field szerint, ami nem szerepel a listában, de az oszlopnévre kattintva ez felülírható

A configureQuery-t felülírjuk:
```php
    protected function configureQuery(ProxyQueryInterface $query): ProxyQueryInterface
    {
        $queryBuilder = $this->getModelManager()->getEntityManager($this->getClass())->createQueryBuilder();

        $queryBuilder
            ->select('o')
            ->from(Order::class, 'o')
            ->leftJoin('o.buyer', 'b')
            ->leftJoin('o.items', 'i')
            ->leftJoin('i.productPackaging', 'p')
            ->leftJoin('p.product', 'pr')
            ->leftJoin('pr.brand', 'br')
        ;
        $alias = current($queryBuilder->getRootAliases());
        $statusIn = $queryBuilder->expr()->in($alias . '.adminStatus', [OrderAdminStatusChoices::ADMIN_STATUS_LATER, OrderAdminStatusChoices::ADMIN_STATUS_TOCALL]);

        $queryBuilder->orderBy('IF (' . $statusIn . ',0,1)');
        $queryBuilder->andWhere($queryBuilder->expr()->in($alias . '.status', [OrderStatusChoices::AVAILABLE, OrderStatusChoices::DONE, OrderStatusChoices::ORDERED]));

        return new CustomSortProxyQuery($queryBuilder);
    }
```

Majd a configureListFields-ben egy tömböt adunk át, aminek van egy 'priority' kulcsa 'high' értékkel.
A high priority azt jelenti, hogy az oszlop szerinti rendezés történik meg először, és csak utána a configureQuery-ben definiált.

```php
         $list
            ->add('totalPriceGross', null, [
                'label' => 'Érték',
                'template' => 'admin/order/list_field_totalPriceGross.html.twig',
                'sort_field_mapping' => [
                    'fieldName' => [
                        'priority' => 'high',
                        'field' => 'totalPriceGross',
                    ],
                ],
            ])


```
Itt tehát először a totalPriceGross mező szerinti a rendezés, utána jön az adminStatus szerinti.
Ha az alapból rendezést minden körülmények között meg kell őrizni, akkor a priority legyen 'low'. Ilyenkor az oszlop szerinti rendezés csak az alap rendezés után történik meg.

Ha nincs megadva priority, akkor a 'high'-nak számít.

3. Ha a kettőt kombinálni kell:

```php
         $list
            ->add('totalPriceGross', null, [
                'label' => 'Érték',
                'template' => 'admin/order/list_field_totalPriceGross.html.twig',
                'sort_field_mapping' => [
                    'fieldName' => [
                        'priority' => 'low',
                        'callback' => static function ($query, $order) {
                            $query->addOrderBy('sortactive', $order);
                        },
                    ],
                ],
            ])
```

## Tesztek

A `require-dev` tartalmazza a szükséges csomagokat, a hgabka bundle-ök repóit a `composer.json` `repositories` szekciója adja, így a bundle önmagában is telepíthető és tesztelhető (a `git@github.com:...` url-ekhez SSH kulcs kell, kulcs nélkül cseréld őket `https://github.com/...`-ra):

```bash
composer install
vendor/bin/phpunit
```

## 8.2.0: `\DateTimeImmutable` (nem visszafelé kompatibilis)

A Doctrine DBAL 4.6 elavultnak jelölte a módosítható `datetime` típust, ezért a bundle mezői `datetime_immutable` típusúak lettek. Az SQL oszloptípus ugyanaz, **migráció nem kell**.

Érintett (a getter `\DateTimeImmutable`-t ad, a setter ilyet vár):

- `Traits\TimestampableEntity`: `getCreatedAt()`, `setCreatedAt()`, `getUpdatedAt()`, `setUpdatedAt()` (ezt használja minden `hgabka/*` bundle, és az alkalmazások entitásai is);
- `Entity\AclChangeset`: `getCreated()`, `setCreated()`, `getLastModified()`, `setLastModified()`.

A `modify()`, `setTime()`, `setDate()` hívások immutable objektumon új példányt adnak vissza, a visszatérési értéket el kell tárolni. Űrlapon a `DateTimeType` mezőkhöz `'input' => 'datetime_immutable'` kellhet.

## 8.3.0: visszatérési típusok (a nem felülírt metódusokon)

- A korábban típus nélküli metódusok kb. fele natív visszatérési típust kapott (602 → 273 típus nélküli). Csak azok a metódusok, amelyeket sem a bundle-ök, sem a hgabka projektek nem írnak felül; a felülírt metódusok (az interfészek, az absztrakt osztályok és az őket implementáló/bővítő osztályok: `AdminListConfiguratorInterface`, `FormWidgetInterface`/`FormWidget`, `DomainConfigurationInterface`, `UserManagerInterface` stb.) **változatlanok maradtak**, azokat a felülírókkal együtt, külön kiadásban típusozzuk.
- A típusok a docblockokból és a kódból jönnek, de csak ahol a PHPStan (9-es szint), a bundle tesztjei, az osztály-betöltés és az öt projekt tesztjei nem találtak ellentmondást. Ahol a kód `null`-t vagy `false`-t is adhat, vagy a visszaadott property beállításig `null`, a típus ezt tükrözi (`?string`, `string|false` stb.), pl. `PermissionDefinition::getEntity(): ?string`, `Cipher::decrypt(): string|false` (`UrlSafeCipher::decrypt(): string|false`), `ClassLookup::getClass(): string|false`, `HgabkaUtils::getArrayValueForPath(): mixed`.
- A Symfony 8-cal összeegyeztethetetlen, nem betölthető osztályok javítva: `ObjectAutocompleteItemViewTransformer` (`transform()`/`reverseTransform(): mixed`), `CountSqlWalker::walkSelectStatement(): string`, `DoctrineDBALAdapter` (`getNbResults(): int`, `getSlice(): iterable`).
- Eltávolítva: `Query\ArrayAdminProxyQuery` (a Sonata `ProxyQuery` osztálya `final`, a bővítése nem tölthető be, és sehol nem volt használva).

## 8.4.0: visszatérési típusok az interfészeken és az absztrakt osztályokon (az implementálóknak törő változás)

- A felülírt metódusok (az interfészek, az absztrakt osztályok és az őket implementáló/bővítő osztályok: `AdminListConfiguratorInterface`, `FormWidgetInterface`/`FormWidget`, `DomainConfigurationInterface`, `UserManagerInterface`, `UserInterface`, `ExportableInterface`, `MenuAdaptorInterface`, `BulkActionInterface`, `ItemActionInterface`, `ListActionInterface`, `FilterTypeInterface` stb.) natív visszatérési típust kaptak, a bundle-ök felülírói is (összesen 147 metódus-család, 157 deklaráció). **Aki ezeket az interfészeket implementálja vagy az osztályokat örökli és felülírja, annak a metódusnak kompatibilis visszatérési típust kell adnia** (különben a PHP az osztály betöltésekor fatal errort ad).
- A `composer.json` `conflict` szakasza kizárja azokat a bundle-verziókat, amelyeknek a felülírói még típus nélküliek: `hgabka/node-bundle <8.3.3`, `hgabka/pagepart-bundle <8.3.0`, `hgabka/media-bundle <8.2.2`, `hgabka/seo-bundle <8.0.3`.
- A típusokat a bundle-ek már típusos felülírói határozták meg (egységes típusok), a maradék a docblockokból; a bundle-ek tesztjei, az osztály-betöltés és az öt hgabka projekt tesztjei nem találtak ellentmondást. A hgabka projektekben egyetlen utils-metódust sem írnak felül.
- `DomainConfigurationInterface::getRootNode()`, `getFullHost()`, `getFullHostById()`, `getHostSwitched()`, `getHostBaseUrl()`: `mixed` (az egyetlen implementáció `null`-t ad). `FormWidgetInterface::getTemplate(): ?string`, `setIdentifier(): static`, `UserManagerInterface::findUserBy*(): ?object`.
- Eltávolítva: `Helper\UrlTransactionNamingStrategy` (az opcionális `ekino/newrelic-bundle` integrációja, sehol nem volt használva).
- Nem típusozott (nincs egyértelmű típus): `AdminListConfiguratorInterface::getAdminType/getValue/decorateNewEntity/getItems/getDefaultSort`, `OAuthUserFinderInterface::findUserByGoogleSignInData`, `OAuthUserCreatorInterface::getOrCreateUser`, `SlugifierInterface::slugify`, `FormWidget::setIdentifier` paraméter-oldalon, `ConstantsChoiceLoader::getI18nPrefix`.

## 8.5.0: PHP 8.4 és típusos property-k

- Minimum PHP 8.4.
- Az osztályok property-i natív típust kaptak (ahol a kód ezt megengedi), a konstruktorban csak értékül adott paraméterek konstruktor-promóciót.
- BC: ha egy osztály felülír egy ilyen property-t, a felülíró deklarációnak ugyanazt a típust kell viselnie (a PHP property-típusok invariánsak). A `conflict` szakasz a bundle-ök régebbi verzióit kizárja (az öröklött property-k típusa egyeznie kell).

## 8.6.0: natív típusok a visszatérési értékeken, paramétereken, property-ken

- Újabb natív visszatérési típusok (a kódból, PHPStan-nal levezetve), paramétertípusok (a nem felülírt metódusokon) és property-típusok.
- BC: ha egy osztály felülír egy ilyen metódust vagy property-t, a deklarációnak kompatibilisnek kell lennie (a property-típusok invariánsak). A `conflict` szakasz a bundle-ök régebbi verzióit kizárja (a típusos öröklési lánc miatt).

## 8.7.0: paramétertípusok az öröklési családokon

- A bundle-ek belső felülírási családjainak paraméterei egyszerre kaptak natív típust (a tagok docblockjából), néhány metódus visszatérési típusa is (`LayoutVarInterface::getValue(): ?string`, `getI18nPrefix(): string`).
- BC: a felülíró osztályok paraméterei nem lehetnek szűkebbek a szülőnél. A `conflict` szakasz a bundle-ök régebbi verzióit kizárja.

## 8.8.0: típusos osztálykonstansok és további típusok

- Minden literális értékű osztálykonstans natív típust kapott (`public const string X = ...`, PHP 8.3+).
- További visszatérési, paraméter- és property-típusok (PHPStan-nal levezetve, a docblockokból és az alapértékekből).
- BC: ha egy osztály felülír egy típusos konstanst, a típusnak egyeznie vagy szűkebbnek kell lennie; a felülíró metódusok paramétere nem lehet szűkebb a szülőnél. A `conflict` szakasz a bundle-ök régebbi verzióit kizárja.

## 8.9.0: további típusok, hibajavítások

- `HgabkaUtils`: minden metódusa típusos; `addIncludePath(string $path): string|false` (a tömb-ág megszűnt), `slugify(?string, ...): string`, `getObjectProperty(?object, string, mixed)`, `createDateTime(DateTime|int|string|null)` (az egész timestamp is működik), `entityToArray(?object)`, `entityFromArray(object): object`.
- Javítva: `num2text()` negatív számra TypeError-t dobott; a `getGroupedTimezoneChoices()` felesleges, elavult `new DateTime(null)`-t hívott.
- A `SlugifierInterface`, `AdminListConfiguratorInterface` és társai a pontos visszatérési típust kapták; a felesleges `@param`/`@return` docblock-sorok kikerültek.
- BC: lásd a fentieket; a felülíró metódusok paramétere nem lehet szűkebb a szülőnél. A `conflict` szakasz a bundle-ök régebbi verzióit kizárja.

## 8.9.1

- BC: `ClassLookup::getClass(object)` csak objektumot fogad (nem objektumra eddig `false` volt), `getClass()` mindig `string`.
- BC: a `Helper\Math\BigInteger` törölve (PHP 8-on használhatatlan volt, egyetlen használója a `Words::toCurrency()` elérhetetlen ága volt).
- BC: `readonly class` lett több szolgáltatásosztály (pl. `CloneHelper`, `AclHelper`, `AclNativeHelper`, `DoctrineDBALAdapter`, `HgabkaUtils`, `Formatter` ...): nem származtathatók le nem readonly osztállyal.
- Javítások: `Words_*::toCurrencyWords(string $int_curr)` (a 8.5.x-ben a téves docblock miatt `int` volt: bármilyen pénznemkóddal TypeError), PHP 8 hibák a nyelvi osztályokban (`Words_pt_BR`, `Words_dk`, `Words_es_AR`, `es_MX`, `tr`), `AclNativeHelper` (`getUserIdentifier`), `AclHelper::applyToProxyQuery`, DBAL 4 kompatibilis `DoctrineDBALAdapter` és DBAL admin lista konfigurátor, `CloneHelper`, `MenuBuilder`, `Slugifier`.

## 8.9.4

- Admin assetek: a pagepart-választó modál (kereső, kártyák), a javított URL választó (típusváltás kérés nélkül) és az ikonválasztó működik a Sonata adminnal: a modált a Sonata (Bootstrap 3) jQuery-jén keresztül nyitja és zárja (az admin a saját, Bootstrap 4-es jQuery-jét is tartalmazza), a Sonata `Admin.setup_*` hívásai csak a telepített Sonatában létező függvényekre futnak.
- A kiadásban egységes a verzió: a `conflict` blokk szerint az `email`, `media`, `node`, `pagepart`, `seo`, `settings` és `simple-content` bundle-ök legalább 8.9.4-esek lehetnek.

## 8.10.0

- Kódkarbantartás: PHPStan 5-7. szint hibamentes. Javítások: `AdminListFactory` import, hiányzó `CsvWriterTerminate`, ORM hydratorok, `ApplyAclCommand` (futó changeset), vonalkód-típusok, `Words_*` (1000-es számok es/it/tr/pt_BR..., 100 és 0 pt_BR-ben, milliós egyes szám cs/et, duplikált pénznemkulcsok ru/tr). BC: `UserInterface`/`UserManagerInterface` bővült, `Configuration` alap `backend_user_class` az `AbstractUser`.

## 8.11.0

- Javítás: a `FormWidget` `getTypes()`, `getData()`, `getOptions()` és `persist()` metódusa nem hibázik azon a leszármazotton, amelyik nem hívja a szülő konstruktort (pl. a node-bundle `PermissionsFormWidget`-je).
- Javítás: az oldalfában a mappa és az offline elemek ikonja is megjelenik (a két `data-jstree` attribútum közül a második elveszett).
- Biztonság: törölve a `widgetcommon` CKEditor plugin demóoldala (`samples/index.html`), amely a projektek nyilvános `public/ckeditor` mappájába került és külső szkripteket töltött be; `moment` 2.31.0. A meglévő projektekben a `public/ckeditor/plugins/widgetcommon/samples` mappát kézzel kell törölni.

## 8.11.2

- Javítás: a bal oldali fa keresőmezőjének placeholdere (node admin) fordítva jelenik meg („Keresés” a „Search” helyett).

## 8.12.0

- Új követelmény: `hgabka/doctrine-translatable` ^8.11.0 (generikus `TranslatableInterface`/`TranslationInterface`).
- **Nem visszafelé kompatibilis:** a `Traits\TranslatableTrait` típusos sablon (`@template T`), a használó osztály `@use TranslatableTrait<MyTranslation>`-nal adja meg a fordítás osztályát. A `getTranslationEntityClass()` mostantól absztrakt statikus metódus (`@return class-string<T>`), minden használó osztálynak definiálnia kell. A `$translations` property `Collection` típusú és a konstruktorban inicializált. Az `Entity\TranslatableTrait` (második, típusos másolat) megszűnt, a `Traits\TranslatableTrait` marad.
- A `NestedTreeFieldsTrait` `$children` property-je, `getChildren()` és `setChildren()` metódusa null nélküli `Collection<int, self>`.
- Az `AclHelper::applyToProxyQuery()` generikus (`@template T`): az átadott `ProxyQueryInterface<T>` típusát adja vissza.
- A `conflict` blokk frissítve: a régebbi `email-bundle` (<8.11.0), `media-bundle` (<8.12.0), `settings-bundle` (<8.15.0), `simple-content-bundle` (<8.11.0) és `translator-bundle` (<8.13.0) a megszűnt trait miatt nem használható ezzel a verzióval.

## 8.12.1

- Javítás: a `HgabkaUtils::getAvailableLocales()` doc-ja `array<mixed>` helyett `list<string>` (a `requiredlocales` paraméterből `explode()`-dal jön), így a használó kód PHPStan 7-es szinten is hibamentes.

## 8.12.2

- A dokumentált `mixed` paraméterek, visszatérési értékek és property-k natív `mixed` típust kaptak, a típus nélküli paraméterek `mixed` típusúak lettek (ugyanaz a jelentés, kiírva). Interfészeken és absztrakt metódusokon a visszatérési `mixed` szándékosan kimaradt, mert tiltaná a `void` implementációkat. Aki osztályt örökít és egy property-t újradeklarál, annak az is `mixed` típusú legyen. A `NestedTreeAdmin::toStringInTree()` explicit `null`-t ad vissza.

## 8.12.3

- A `conflict` blokk kizárja a `node-bundle` 8.14.4-nél régebbi verzióit: a `PermissionsFormWidget` a 8.12.2 óta típusos (`mixed`) `FormWidget::$identifier` property-t újradeklarálta típus nélkül, az osztály nem fordult le.

## 8.13.0

- **Nem visszafelé kompatibilis:** kikerült a `Asset\TagRenderer` és az `encore_entry_link_tags_advanced` Twig függvény (`AdvancedEntryFilesTwigExtension`). A `TagRenderer` a WebpackEncoreBundle final osztályát terjesztette ki (deprecation), a függvényt egyik 8.x projekt sem használta. A helyettesítője a sima `encore_entry_link_tags`, a `preload: true` beállítás pedig a `Link` fejlécben megteszi a preloadot. A `symfony/webpack-encore-bundle` már nem követelmény.
- Javítás: az `AclWalker` a `SqlOutputWalker`-ből származik (az ORM deprecationje a finalizer nélküli output walkerekre).
- Figyelem: a 8.12.x óta az `AbstractSortableAdmin::$sortField` és a többi védett property natív `mixed` típusú, a leszármazottaknak is így kell újradeklarálniuk (`protected mixed $sortField = 'ordering';`).

## 8.13.1

- Javítás: a `mixed` natív típusú, `null` alapértékű property-k PHPDoc-ja `null|` típust kapott (`FormWidget::$identifier`, `TabPane::$activeTab`, `DomainConfiguration`, `AdminListEvent::$entity`, `CsvWriter::$file`, `SimpleItemAction::$routerGenerator`), PHPStan 7-es szinten így hibamentes.
- Új: GitHub Actions CI (tesztek és PHPStan 7-es szint), a fejlesztői függőségek között a vizsgált csomagokkal.

## 8.14.0

- A `framework.enabled_locales` alapértéke a `requiredlocales` paraméter nyelvei. Ha a projekt más nyelven is használ fordítást vagy útvonalat, adja meg a teljes listát a `framework.enabled_locales`-ben (az felülírja), vagy `[]`-t a korábbi viselkedéshez.

## 8.15.0

- Új: `Attribute\AsCronJob`: egy konzolparancsra tett jelölés, hogy mikor és milyen opciókkal kell futtatni (`#[AsCronJob(schedule: '0 * * * *')]`). Csak jelölés: a `hgabka/cron-bundle` futtatja, nélküle nem csinál semmit, ezért a bundle-ek függés nélkül adhatnak alapértelmezett ütemezést a parancsaikhoz. Egy parancson több is lehet (ugyanaz a parancs más opcióval), paraméterei: `schedule`, `options`, `name`, `timeout`, `enabled`, `requires`, `description`. A `description` fordítási kulcs is lehet a `messages` doménben (az admin lefordítva mutatja, ha van hozzá fordítás, egyébként a szöveget).

## 8.16.0

- Új: `AsCronJob::$manual` (alapból `true`): `false` esetén a feladat kézzel nem futtatható (a `hgabka/cron-bundle` admin „Futtatás most” gombja nincs, a `hgabka:cron:run --job` csak `--force`-szal). Olyan feladatnak, amely nem futhat az idején kívül (pl. havi számlázás). A projekt a cron-bundle konfigurációjában felülírhatja.

## 8.17.0

- A fa-szerkesztőben (`NestedTreeAdmin`) egy elem saját ikont kaphat: ha az admin definiál egy `getTreeIcon(array $node): ?string` metódust, a visszaadott CSS osztály lesz az elem ikonja; `null` vagy a metódus hiánya esetén marad a mappa ikon.

## 8.17.1

- Javítás: a `NestedTreeCRUDController` egy belső típusjelölése a PHPStan 2.4.1-gyel hibát adott. A működés nem változott.

## 8.17.2

- Javítás: a fa-szerkesztőben (`NestedTreeAdmin`) egy sikertelen áthelyezés (a szerver hibával válaszol, pl. `422`) után a felület nem hagyja a csomópontot az új helyén: kiírja a szerver üzenetét (ha a válasz `{"Error": "..."}`, különben az alapértelmezett `hg_utils.nested_tree.move_error` szöveget), és újratölti az oldalt, így a mentett fa látszik.

## 8.17.3

- Javítás: a Select2 3.x régi stíluslapja (`assets/css/select2.css`) a Select2 4.x keresőmezőire is ráfogta a szabályait. A többes választóban a keresőmezőn megjelent a régi nagyító, a mező a kiválasztott elem alatt külön sorba tört, rossz magasságú volt, és a `z-index: 10000` miatt egy legördülő alatt átütött. Mostantól a 4.x keresőmezői (a többes választóban és a legördülőben) nem kapják meg a háttérképet, a réteget, a szélességet és a magasságot, a Sonata `bootstrap` téma értékei érvényesülnek. Az üres, placeholderes többes választó keresőmezője kitölti a sort, így rejtett fülön sem csonkul a placeholder. Az admin asseteket újra kell buildelni.

## 8.17.5

- Új: a pagepart-admin időzítő gombja és modálja (óra ikon, az admin dátumválasztójával); a pagepart-választó modál 5 oszlopos, kompakt kártyákkal és hover-leírással.

## 8.17.6

- Az időzítő modál (pageparteditor) a picker formátumával és nyelvével olvassa vissza a dátumot (a mentett érték változatlanul `YYYY-MM-DDTHH:mm`).

## 8.18.0: rendszerállapot oldal és health végpont

```yaml
# config/packages/hgabka_utils.yaml
hgabka_utils:
    system_info:
        enabled: true
        disk_warning_percent: 10
        role: ROLE_SUPER_ADMIN   # ki látja az oldalt és a menüpontot

# config/routes.yaml
hgabka_utils_system_info:
    resource: '@HgabkaUtilsBundle/Resources/config/routing_system_info.yaml'
```

- `/admin/system-info` (alapból `ROLE_SUPER_ADMIN`, a `role` beállítással más): PHP, Symfony és környezet, adatbázis, migrációk, lemezhely, írható könyvtárak, a telepített hgabka csomagok verziói.
- `/health`: `{"status":"ok"}` 200-zal, vagy 503, ha az adatbázis, a lemez vagy a cache/log könyvtár nem használható. Részletet nem ad ki.
- Saját ellenőrzés: a `SystemCheck\SystemCheckInterface`-t (a health végponthoz: `HealthCheckInterface`) megvalósító szolgáltatás magától felkerül.

Saját szereppel a super adminnak is meg kell kapnia azt, különben ő sem látja az oldalt:

```yaml
# config/packages/hgabka_utils.yaml
hgabka_utils:
    system_info:
        enabled: true
        role: ROLE_SYSTEM_INFO

# config/packages/security.yaml
security:
    role_hierarchy:
        ROLE_SUPER_ADMIN: [ROLE_ADMIN, ROLE_SYSTEM_INFO]
        ROLE_ADMIN: [ROLE_USER, ROLE_SYSTEM_INFO]   # csak ha minden admin lássa
```

Az oldal a PHP, az adatbázis és a csomagok verzióit is mutatja, ezt vedd figyelembe, amikor kiosztod. A `/health` végpont szerepet nem ellenőriz.

## 8.19.0

- A rendszerállapot oldal szerepe beállítható.
- Javítás: a listák lenyíló menüje nem töri meg a sort.

## 8.19.1

- Javítás: a dátumválasztóba írt érvénytelen dátum űrlaphiba, nem szerverhiba.

## 8.21.0

- A dátumok egységes formája a nyelv hosszú dátuma (2026. december 1.): admin listák és adatlapok, dátumválasztók, admin lista szűrők (`Helper\DateFormats`, `hg_date` / `hg_datetime` Twig szűrők). Az ISO alakot (`2026-12-01`) a beolvasás továbbra is elfogadja.

## 8.21.1

- A `hg_date` és a `hg_datetime` szöveget és időbélyeget is elfogad.

## 8.21.2

- Javítás: a sorrendezhető gyűjtemény a sorszámokat az űrlap elküldése előtt újraszámozza.

## 8.22.0

- BC: a felhasználókezelés átkerült a `hgabka/user-bundle` csomagba: `Model\AbstractUser` (új helye `Hgabka\UserBundle\Entity\AbstractUser`), `UserManager`, `UserChecker`, `Sha1PasswordHasher`, `AbstractLoginController`, `AdminLoginForm`, a belépés sablonja és a felhasználó-parancsok.
- BC: törölve a nem használt `Helper\Security\OAuth`, `LoginManager`, `Md5PasswordHasher`, `UserProvider`, `TokenGenerator`, a `hgabka:user:*` parancsok és a `user_edit` levélsablon.
- A `backend_user_class` alapértéke `App\Entity\User`.
- A `hgabka/node-bundle` 8.27-nél régebbi verziója nem használható vele.

## 8.23.0

- Az `#[AsCronJob]` attribútumnak lehet `title` paramétere: rövid, embereknek szóló cím (fordítási kulcs vagy szöveg), amelyet a `hgabka/cron-bundle` 8.18 adminja a parancsnév helyett mutat.

## 8.24.0

- A `Slugifier` ICU-val (`intl` kiterjesztés) alakítja ASCII-vá a szöveget: nem függ a szerver nyelvi beállításaitól (`hu_HU` locale), és a nem latin írásjegyeket (cirill, görög, kínai stb.) átírja ahelyett, hogy kihagyná őket (pl. `Привет világ` → `privet-vilag`, eddig `vilag`). A magyar szövegekre az eredmény változatlan. Ha az `intl` nincs betöltve, a régi `iconv` ág marad tartalékként (az `iconv` hiánya sem okoz már hibát). Ilyenkor a `setlocale(LC_ALL, 'hu_HU.utf-8')` is csak ebben az ágban fut: az ICU-s úton a `Slugifier` már nem állítja át a folyamat locale-ját.

## Licenc

MIT, lásd: [LICENSE](LICENSE).
