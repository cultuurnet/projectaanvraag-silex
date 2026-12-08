# Migration from Silex to Symfony

We move this API from Silex 2 to **Symfony 5.4 LTS**, one feature per PR. Symfony 5.4 still runs on PHP 7.4 (Symfony 6+ needs PHP 8.1) and gets security fixes until February 2029. Once Silex is gone, we upgrade to PHP 8 and a newer Symfony.

## How both apps run side by side

Symfony 5.4 can't be installed next to Silex in one `composer.json`, because Silex holds the Symfony components at 3.x. The new app therefore lives in [`symfony/`](../symfony) with its own `composer.json` and `vendor/`.

```
request ──> web/index.php ──> App\Strangler\SymfonyRoutes::matches()?
                                 ├── yes ──> symfony/public/index.php  (Symfony 5.4)
                                 └── no  ──> Silex WebApplication      (unchanged)
```

- `web/index.php` checks the method and path against the allowlist in [`symfony/src/Strangler/SymfonyRoutes.php`](../symfony/src/Strangler/SymfonyRoutes.php) **before** any autoloader is loaded. Each request runs in only one of the two apps.
- A CORS preflight (`OPTIONS`) goes to the app that handles the method in its `Access-Control-Request-Method` header, because some paths have methods in both apps (e.g. `GET` and `PUT` on `…/widget-page`). Without that header it goes to Symfony when any method of the path is ported. `HEAD` follows `GET`.
- Customer URLs, the Apache config, CORS origins and the session cookie stay the same.
- Both apps read the same `config.yml`. `App\Kernel` exposes the values Symfony needs as `legacy.*` container parameters, so no extra config or environment variables are needed on the servers.
- Both apps use the same MySQL, MongoDB, Redis and RabbitMQ. Silex owns the database schema until it is removed.
- Symfony reads the MongoDB widget pages with the plain `mongodb/mongodb` library, without Doctrine ODM: ODM 2 needs a newer `ext-mongodb` than the servers have (1.9). `WidgetPageSerializer` builds the same JSON as the Silex entity, layout and widget type classes.
- Symfony also writes the widget pages without ODM. `App\LegacyWidget\WidgetPageDocumentMapper` stores them as Doctrine ODM 1.1 did in Silex: the same field types and BSON timestamps, ids from a port of the ODM uuid generator. Silex loaded pages in a way ODM did not track, so every save of an existing page was an upsert of all fields that are not null: a field that becomes null is not removed. The Symfony app does the same. `WidgetPageWriteControllerTest` replays a widget builder session that was recorded with the Silex handlers, and `MongoWidgetPageRepositoryTest` checks the BSON against a real MongoDB when `MONGODB_TEST_URI` is set (`make symfony-ci` sets it).
- The widget types and layouts are defined by annotations on Silex classes. Symfony reads a copy in `symfony/config/widget_types.json`; the Silex test `test/Widget/SymfonyWidgetTypesTest.php` fails when the copy is out of date and shows the new content.

## Shared widget rendering code

Rendering widgets (draft preview, public rendering, layout JS) is done by the Silex classes in `src/Widget` and the templates in `views/`: about 6,000 lines of PHP that build the search queries and the HTML for customer websites. Symfony reuses that code as is instead of rewriting it, so the output stays identical:

- `symfony/composer.json` autoloads `CultuurNet\ProjectAanvraag\` from `../src` and `../app`, and installs what that code needs: Twig 2, Pimple, cultuurnet/search-v3, Guzzle, the Guzzle cache middleware, Doctrine Cache, SimpleBus and `guzzle/http` 3 (for `Guzzle\Http\Url`).
- `App\LegacyWidget\LegacyWidgetContainerFactory` builds a Pimple container with the same Silex service providers (`WidgetServiceProvider`, the search, UiTPAS and Curatoren API providers, `CacheProvider`) and the settings from `config.yml`. It uses the Silex `cache/` directory, so `projectaanvraag:cache-clear` still empties it.
- Changes in `src/Widget` therefore change both apps. Keep that code compatible with Symfony 3.4 (Silex) and 5.4: e.g. the translator is passed without a type, because the two versions have different interfaces.
- The tests in `symfony/tests/Controller/RenderWidgetControllerTest.php` compare the output with responses the real Silex app gave for the same pages and search API answers.
- The layout javascript (`/widgets/layout[/v3]/{id}.js`) is still cached as files in `web/widgets/layout`, shared by both apps. Saving or publishing a page removes `{id}.js` but not `v3/{id}.js`, like in Silex.
- Rewriting this code (and dropping Twig 2, Pimple and Guzzle 3) belongs to the PHP 8 upgrade, after Silex is gone.

## Porting a feature (one PR per feature)

1. Port the routes, services and tests to `symfony/`. The responses must stay identical to the Silex ones (status, headers, body, JSONP), because widget-beheer-angular, publiq-platform and customer websites depend on them.
2. Add the routes to `symfony/config/routes.yaml` **and** to `SymfonyRoutes::ROUTES`.
3. Leave the Silex code in place until the Symfony version has run in production. Rolling back means removing the routes from `SymfonyRoutes::ROUTES`.
4. Delete the Silex code in a follow-up PR.

## Planned order

| # | PR | Routes |
|---|----|--------|
| 1 | Symfony skeleton and request routing | `GET /symfony/health` |
| 2 | Sentry reporting on routes no known caller uses | (Silex only) |
| 3 | User, session login and CORS | `GET /uitid/user`, `GET /uitid/logout` |
| 4 | Get project | `GET /project/{id}` |
| 5 | Project import | `POST /project/{uuid}` |
| 6 | Widget builder, read side | `GET /widgets/api/widget-types`, `GET /widgets/api/project/{project}/widget-page[/{widgetPage}]` |
| 7 | Draft rendering | `GET /widgets/api/render/{widgetPage}/{widgetId}/draft` |
| 8 | Widget builder, write side | `PUT …/widget-page`, `POST …/publish`, `…/revert`, `…/upgrade`, `DELETE …/widget-page/{widgetPage}` |
| 9 | CSS stats | `GET /widgets/api/css-stats` |
| 10 | Public rendering and article links | `GET /widgets/api/render/{widgetPage}/{widgetId}[/detail\|/search-results-with-facets\|/tips-embed/{cdbid}]` |
| 11 | Layout JS | `GET /widgets/layout/{id}.js`, `GET /widgets/layout/v3/{id}.js` |
| 12 | Region autocomplete and share proxy | `GET /widgets/autocomplete/regions/…`, `GET /event/{offer}` |
| 13 | Upload, if still needed | `POST /upload` |
| 14 | Open project (creates the session) | `GET /project/{uuid}/widget/` |
| 15 | Remove Silex, move `symfony/` to the root, upgrade PHP. The article links then need a new consumer (e.g. Symfony Messenger) instead of `projectaanvraag:consumer`. | |

The open-project route comes last because it writes the session objects that the remaining Silex routes need for login.

After PR 14, Silex only handles the routes that PR 2 reports to Sentry as possibly unused (the project list and
management routes, coupons, integration types, the home page, the widget search example, the CultureFeed OAuth
login and `POST /project/{uuid}/` with a trailing slash). PR 15 removes them once Sentry has confirmed that
nobody calls them.

Opening a project stores the same session values as Silex (`culturefeed_minimal_user` as a serialized
`CultuurNet\Auth\User` and `id_token`, see `App\Security\SessionLogin`), so Silex still recognizes the login.

## Deliberate differences from Silex

- `GET /project/{id}` returns the project as stored in MySQL. Silex also merged in the data of the project's
  UiTiD v1 (CultureFeed) consumers: name, description, logo, domain, content filter and the consumer secrets.
  widget-beheer-angular only uses the id and name, and dropping it keeps culturefeed-php (OAuth 1, Guzzle 3)
  out of the Symfony app.
- `GET /uitid/logout` deletes the session cookie instead of sending a new, empty session id.
- Article links (`…/tips-embed/{cdbid}?origin=…`) are published to RabbitMQ in the Silex format, for the Silex consumer (`App\ArticleLinker\ArticleLinkPublisher`). Symfony declares the exchange before it binds the queue of failed messages to it, so it also works on a new RabbitMQ. Silex did it the other way around, on every request. Symfony only connects to RabbitMQ when it publishes an article link.

## Development

```bash
make install       # installs the Silex and the Symfony dependencies
make symfony-ci    # composer validate + phpcs (PSR-12) + phpstan + phpunit for symfony/
make symfony-test  # phpunit for symfony/
```

`symfony/.env` contains the production defaults (`APP_ENV=prod`, `APP_DEBUG=0`). For local debugging, create `symfony/.env.local` with `APP_ENV=dev` and `APP_DEBUG=1`.

In production, Symfony does not detect code or config changes by itself. `./bin/console projectaanvraag:cache-clear` also empties `symfony/var/cache`, so the deploy needs no extra step as long as that command runs after each release.

## Code standards for `symfony/`

- PHP 7.4: same restrictions as in [coding-guidelines.md](coding-guidelines.md).
- PSR-12 (phpcs), PHPStan level 8, PHPUnit 9.
- Namespace `App\`. Configure services in YAML with autowiring; PHP 7.4 has no attributes.
