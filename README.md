# aPhalcon

**Phalcon inside Evolution CMS.**

One Phalcon DI for the site, opened on the CMS's own database credentials, with
the site's Phalcon models and services in it. Those services are one call away
from any Latte template aLatteX renders — a CMS page can list rows from a
`Phalcon\Mvc\Model` — and Phalcon routes mounted under a CMS path can render the
CMS's own `views/<alias>.latte` files. Two frameworks, one container, one
database, one set of templates.

Configurable for a plugin developer: which container to start from, which
connection to expose, which `Phalcon\Di\ServiceProviderInterface` classes
register the site's services, and whether the mount runs a `Phalcon\Mvc\Micro`
built from route handlers or a full `Phalcon\Mvc\Application` of your own.

## Features

- `{phalcon()}` in every Latte template aLatteX renders: a CMS page can list rows from a `Phalcon\Mvc\Model`.
- Phalcon routes mounted under a CMS path that render the CMS's own `views/<alias>.latte` files; an array return is JSON.
- A `Phalcon\Mvc\Micro` built from route handlers, or a full `Phalcon\Mvc\Application` of your own.
- Optionally, Phalcon answers every front-end request (`frontend.takeover`), and hands what it cannot render back to the CMS parser.
- `|links` and `|evo` filters for rich-text fields, and TV `@` bindings evaluated by the core.
- A demo that is also the test fixtures.

---

## Requirements

- PHP 8.3+ with the [Phalcon 5](https://phalcon.io) extension loaded
- Evolution CMS 3.5.9+
- [aLatteX](https://github.com/elcreator/aLatteX) 0.5+ (pulled in via Composer)

## Installation

```bash
cd core
php artisan package:installrequire elcreator/aphalcon "*"
php artisan vendor:publish --provider="Elcreator\aPhalcon\aPhalconServiceProvider"
```

The publish step copies `config/aphalcon.php` to `core/custom/config/aphalcon.php`.
That file is where a site says what it has; every key left out keeps the default.

## Quick start: the demo

```bash
cd core
php artisan aphalcon:demo:install      # or --force to skip the prompt
php artisan aphalcon:demo:remove
```

Installs one template kept in `views/aphalcon-demo-page.latte`, one document
at `/demo` (alias `demo`) using it, a Phalcon route set at `/app/` rendering
`views/aphalcon-demo.latte`, the two parents both of those extend —
`aphalcon-section.latte` → `aphalcon-base.latte`, a three-level `{extends}`
chain the way the aLatteX demo lays pages out, with the CMS document and the
Phalcon route as two roots of the same chain — and, only if the site has none
of its own,
`core/custom/config/aphalcon.php` naming the demo's provider and routes and
`core/custom/config/alattex.php` switching the parser off for file templates.
Removal deletes only files still identical to what was installed.

The demo config turns `frontend.takeover` on, so the demo page is served by
the front controller (`X-Rendered-By: aPhalcon`), `/app/page/{id}` renders any
document from a route through the `site` service, and the stock start page —
its template in the database — is handed back to the CMS by `fallback`.

The same classes are the test fixtures: `tests/Integration/DemoTest.php` runs
the demo's provider, model and routes over an in-memory sqlite and renders the
shipped views through the real aLatteX engine; `FrontendTest.php` resolves and
renders a small document tree the way the front controller does.

## Documentation

- [Configuration](docs/configuration.md): every key of `aphalcon.php`, and what is in the DI before your providers run
- [Phalcon services on a CMS page](docs/latte.md): `{phalcon()}` in Latte templates
- [CMS views from Phalcon routes](docs/routes.md): the `/app/...` mount and the `cms` service
- [Replacing the CMS front end](docs/frontend.md): `frontend.takeover`, rich-text filters, menus, `fallback`

## Videos

All 15 demo clips, by topic: [docs/videos.md](docs/videos.md).

[![Phalcon services in a Latte template](https://raw.githubusercontent.com/elcreator/videoassets/main/aPhalcon/03-phalcon-services-in-latte.webp)](https://raw.githubusercontent.com/elcreator/videoassets/main/aPhalcon/03-phalcon-services-in-latte.mp4)

## Development

```bash
# Unit and integration suite, borrowing the core's autoloader (see tests/bootstrap.php)
EVO_CORE_PATH_TEST=/path/to/evolution/core php /path/to/evolution/core/vendor/bin/pest

# A real CMS with the plugin and the demo, on http://localhost:8080
docker compose -f ci/compose.yaml up serve
```

See [ci/README.md](ci/README.md) for the docker toolchain and [AGENTS.md](AGENTS.md)
for the layout.

## License

GPL-3.0-or-later
