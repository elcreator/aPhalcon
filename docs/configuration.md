# Configuration

```php
// core/custom/config/aphalcon.php
return [
    // null → Phalcon\Di\FactoryDefault; or a class name / callable returning a DiInterface
    'di' => null,

## See it in action

[![Config file](https://raw.githubusercontent.com/elcreator/videoassets/main/aPhalcon/14-config-file.webp)](https://raw.githubusercontent.com/elcreator/videoassets/main/aPhalcon/14-config-file.mp4)

    // The CMS connection, as a Phalcon PDO adapter under this service name
    'db' => ['connection' => null, 'service' => 'db'],

    // Phalcon\Di\ServiceProviderInterface classes (or callables taking the DI):
    // the site's models and services
    'providers' => [
        App\Providers\ModelsProvider::class,
    ],

    // null → a Micro built from routes.handlers; or a class name / callable
    // returning a Phalcon\Mvc\Micro or Phalcon\Mvc\Application
    'app' => null,

    'routes' => [
        'prefix' => 'app',          // mounted at /app/...; '' mounts nothing
        'middleware' => ['web'],
        'handlers' => [             // Micro only: Collection classes, or callables (Micro $app, DiInterface $di)
            App\Routes\Api::class,
        ],
    ],

    'frontend' => [
        'takeover' => false,    // true: Phalcon serves the whole front end (see frontend.md)
        'fallback' => true,     // hand what it cannot render back to the CMS parser
    ],

    'latte' => [
        'function' => 'phalcon',   // the Latte function name; '' for none
        'links_filter' => 'links', // resolves [~id~] links in rich text; '' for none
        'parse_filter' => 'evo',   // runs the CMS parser over a field; '' for none
    ],
];
```

## What is in the DI before your providers run

| Service | What it is |
|---|---|
| `db` | `Phalcon\Db\Adapter\Pdo\{Mysql,Postgresql,Sqlite}` on the CMS connection (lazy: opened on first use) |
| `cms` | `Elcreator\aPhalcon\Cms` — the CMS for a handler: `view()`, `respond()`, `url()`, `setting()`, `snippet()`, `evo()` |
| `evo` | the core, `evo()`, with system settings loaded |
| `tablePrefix` | the connection's table prefix, for a model's `setSource()` |
| `site` | `ElcreatorPhalcon\Frontend\Frontend` — the document tree as Phalcon reads it: `document($id)`, `handle($path)`, `render($row)`, `documents()` |

Everything `FactoryDefault` provides (`modelsManager`, `modelsMetadata`, `request`, `response`, `router`, …) is there as usual, so a `Phalcon\Mvc\Model` works with nothing more than a source name:

```php
final class Article extends Phalcon\Mvc\Model
{
    public function initialize(): void
    {
        $this->setSource($this->getDI()->get('tablePrefix') . 'articles');
    }
}
```

> Phalcon binds a closure definition to the container before calling it, and
> a route handler to the app. A **static** closure cannot be bound and resolves
> to `null` with a warning — use `function () use (...)`, not `static fn`.
