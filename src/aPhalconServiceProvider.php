<?php

namespace Elcreator\aPhalcon;

use Elcreator\aLatteX\LattexEngine;
use Elcreator\aPhalcon\Console\DemoInstallCommand;
use Elcreator\aPhalcon\Console\DemoRemoveCommand;
use Elcreator\aPhalcon\Frontend\Documents;
use Elcreator\aPhalcon\Frontend\Frontend;
use Elcreator\aPhalcon\Http\Bridge;
use Elcreator\aPhalcon\Latte\PhalconExtension;
use EvolutionCMS\ServiceProvider;
use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Phalcon\Di\DiInterface;

class aPhalconServiceProvider extends ServiceProvider
{
    /**
     * Manager icon: a Tabler name for 3.6 (check the installed blade-tabler-icons has it: `svg()` throws on one it
     * lacks) and Font Awesome 5 for 3.5. No menu entry uses it yet.
     */
    public const MODULE_ICON = 'tabler-feather';
    public const MODULE_ICON_FALLBACK = 'fa fa-feather-alt';

    public function register(): void
    {
        $this->mergeConfigFrom(dirname(__DIR__) . '/config/aphalcon.php', 'aphalcon');

        // One container for the site, built on first use from the config and
        // the CMS's own connection.
        $this->app->singleton(DiInterface::class, function ($app) {
            $factory = new DiFactory((array) $app['config']->get('aphalcon', []), $this->connection());

            return $factory->make([
                'cms' => fn () => $this->cms(),
                'evo' => fn () => $this->core(),
                'tablePrefix' => fn () => DbConfig::prefix($this->connection()),
                'site' => fn () => $app->make(Frontend::class),
            ]);
        });

        // The front controller: the document tree through Phalcon's db, and
        // the same Cms the routes use. Built on first use, like the DI.
        $this->app->singleton(Frontend::class, function ($app) {
            $di = $app->make(DiInterface::class);
            $cms = $di->get('cms');
            $dbService = (string) ($app['config']->get('aphalcon.db.service') ?: 'db');

            return new Frontend(
                new Documents(
                    $di->get($dbService),
                    DbConfig::prefix($this->connection()),
                    fn (string $name, mixed $default = null) => $cms->setting($name, $default),
                    fn (string $value, string $name, int $documentId): mixed => $this->bindTv($value, $name, $documentId),
                ),
                $cms,
                (bool) $app['config']->get('aphalcon.frontend.fallback', true),
            );
        });
        $this->app->alias(DiInterface::class, 'phalcon.di');

        $this->app->singleton(Bridge::class, function ($app) {
            return new Bridge($app->make(DiInterface::class), (array) $app['config']->get('aphalcon', []));
        });
    }

    public function boot(): void
    {
        $this->publishes([
            dirname(__DIR__) . '/config/aphalcon.php' => EVO_CORE_PATH . 'custom/config/aphalcon.php',
        ], 'config');

        $this->registerRoutes();
        $this->registerFrontend();
        $this->registerLatteFunction();
        $this->registerCommands();
    }

    /**
     * Mount the Phalcon app under routes.prefix. Registered from boot(), after
     * the core's parser fallback - which does not matter, because a fallback
     * route is matched last whatever the order of registration.
     */
    private function registerRoutes(): void
    {
        $routes = (array) config('aphalcon.routes', []);
        $prefix = trim((string) ($routes['prefix'] ?? ''), '/');

        if ($prefix === '' || !$this->routable()) {
            return;
        }

        $middleware = (array) ($routes['middleware'] ?? ['web']);

        Route::middleware($middleware)
            ->any($prefix . '/{aphalcon_path?}', static function (string $aphalcon_path = '') {
                return app(Bridge::class)->handle($aphalcon_path);
            })
            ->where('aphalcon_path', '.*')
            ->name('aphalcon');
    }

    /**
     * With frontend.takeover on, every other path is Phalcon's: a catch-all
     * behind the mount (routes match in order of registration, so /<prefix>/
     * keeps winning) and in front of the CMS's parser fallback. A
     * NotFoundHttpException out of the controller is what the core answers by
     * running its parser, which is how 'fallback' hands a document back.
     */
    private function registerFrontend(): void
    {
        if (!(bool) config('aphalcon.frontend.takeover', false) || !$this->routable()) {
            return;
        }

        $middleware = (array) (config('aphalcon.routes.middleware') ?? ['web']);

        Route::middleware($middleware)
            ->any('{aphalcon_site_path?}', static function (Request $request, string $aphalcon_site_path = '') {
                return app(Frontend::class)->handle($aphalcon_site_path, $request->query());
            })
            ->where('aphalcon_site_path', '.*')
            ->name('aphalcon.frontend');
    }

    /** Whether this request is one the front-end routes should exist for. */
    private function routable(): bool
    {
        if (!$this->app->bound('router')) {
            return false;
        }

        return !method_exists($this->app, 'isFrontend') || $this->app->isFrontend() || $this->app->runningInConsole();
    }

    /**
     * Give aLatteX the {phalcon()} function. The engine is resolved lazily by
     * aLatteX and must have its extensions before it compiles anything, so the
     * hook rides on resolution rather than on provider order.
     */
    private function registerLatteFunction(): void
    {
        $name = (string) config('aphalcon.latte.function', 'phalcon');
        $links = (string) config('aphalcon.latte.links_filter', 'links');
        $parse = (string) config('aphalcon.latte.parse_filter', 'evo');

        if (($name === '' && $links === '' && $parse === '') || !class_exists(LattexEngine::class) || !method_exists(LattexEngine::class, 'addExtension')) {
            return;
        }

        $app = $this->app;
        $attach = static function (LattexEngine $engine) use ($app, $name, $links, $parse): void {
            $engine->addExtension(new PhalconExtension(static fn () => $app->make(DiInterface::class), $name, $links, $parse));
        };

        if ($this->app->resolved(LattexEngine::class)) {
            $attach($this->app->make(LattexEngine::class));

            return;
        }

        $this->app->afterResolving(LattexEngine::class, $attach);
    }

    private function registerCommands(): void
    {
        if (!$this->app->runningInConsole()) {
            return;
        }

        $this->commands([
            DemoInstallCommand::class,
            DemoRemoveCommand::class,
        ]);
    }

    /**
     * Evaluate a TV's @ binding with the core's own ProcessTVCommand(), the
     * function the parser calls when it outputs a TV: the same bindings, the
     * same enable_bindings setting, the same guards. A recordset (@SELECT)
     * becomes the core's "a==b||c==d" text, as the parser hands it on.
     */
    private function bindTv(string $value, string $name, int $documentId): mixed
    {
        if (!function_exists('ProcessTVCommand') && defined('EVO_CORE_PATH') && is_file(EVO_CORE_PATH . 'functions/tv.php')) {
            require_once EVO_CORE_PATH . 'functions/tv.php';
        }
        if (!function_exists('ProcessTVCommand')) {
            return $value;
        }

        $this->core();
        $output = ProcessTVCommand($value, $name, (string) $documentId);

        if ($output === null || is_scalar($output) || is_array($output)) {
            return $output ?? '';
        }

        return function_exists('parseInput') ? parseInput($output) : '';
    }

    /** @return array<string, mixed> the Laravel connection the DI's 'db' is opened from */
    private function connection(): array
    {
        $config = $this->app['config'];
        $name = (string) ($config->get('aphalcon.db.connection') ?: $config->get('database.default', 'default'));

        return (array) $config->get('database.connections.' . $name, []);
    }

    private function cms(): Cms
    {
        $app = $this->app;

        return new Cms(
            static function (string $alias, array $data) use ($app): string {
                /** @var ViewFactory $views */
                $views = $app->make('view');

                return $views->make($alias, $data)->render();
            },
            static function (string $alias) use ($app): bool {
                /** @var ViewFactory $views */
                $views = $app->make('view');

                return $views->exists($alias);
            },
            fn (): object => $this->core(),
        );
    }

    /**
     * The core with its settings loaded. A Laravel route runs before the
     * parser, which is what normally reads system_settings, so a Phalcon
     * handler asking for site_url or a document URL would otherwise see an
     * empty config.
     */
    private function core(): object
    {
        $core = evo();

        if (empty($core->config) && method_exists($core, 'getSettings')) {
            $core->getSettings();
        }

        return $core;
    }
}
