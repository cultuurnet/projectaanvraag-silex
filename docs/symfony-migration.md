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
- The widget types and layouts are defined by annotations on Silex classes. Symfony reads a copy in `symfony/config/widget_types.json`; the Silex test `test/Widget/SymfonyWidgetTypesTest.php` fails when the copy is out of date and shows the new content.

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
| 10 | Public rendering and article links (Messenger) | `GET /widgets/api/render/{widgetPage}/{widgetId}[/detail\|/search-results-with-facets\|/tips-embed/{cdbid}]` |
| 11 | Layout JS | `GET /widgets/layout/{id}.js`, `GET /widgets/layout/v3/{id}.js` |
| 12 | Region autocomplete and share proxy | `GET /widgets/autocomplete/regions/…`, `GET /event/{offer}` |
| 13 | Upload, if still needed | `POST /upload` |
| 14 | Open project (creates the session) | `GET /project/{uuid}/widget/` |
| 15 | Remove Silex, move `symfony/` to the root, upgrade PHP | |

The open-project route comes last because it writes the session objects that the remaining Silex routes need for login.

## Deliberate differences from Silex

- `GET /project/{id}` returns the project as stored in MySQL. Silex also merged in the data of the project's
  UiTiD v1 (CultureFeed) consumers: name, description, logo, domain, content filter and the consumer secrets.
  widget-beheer-angular only uses the id and name, and dropping it keeps culturefeed-php (OAuth 1, Guzzle 3)
  out of the Symfony app.
- `GET /uitid/logout` deletes the session cookie instead of sending a new, empty session id.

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
