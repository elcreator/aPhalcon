# CMS views from Phalcon routes

Route handlers get the DI, so `$app->cms` (Micro) or `$this->cms` (a
controller) reaches the site:

```php
final class Api
{
    public function __invoke(Phalcon\Mvc\Micro $app, Phalcon\Di\DiInterface $di): void
    {
        // GET /app/articles → views/articles.latte, rendered by aLatteX
        $app->get('/articles', function () use ($app) {
            return $app->cms->respond('articles', [
                'articles' => Article::find(['order' => 'id DESC']),
            ]);
        });

        // GET /app/articles.json → an array is JSON
        $app->get('/articles.json', function () {
            return Article::find()->toArray();
        });

        // A string, an echo, or status/headers set on $app->response all work too
        $app->get('/missing', function () use ($app) {
            $app->response->setStatusCode(404);

            return $app->cms->view('not-found');
        });
    }
}
```

`Cms::view($alias, $data)` renders any view the CMS's view factory knows —
`views/<alias>.latte` first, `.blade.php` as well — to a string;
`Cms::respond()` wraps it in a `Phalcon\Http\Response`. The view sees `$data`,
`$evo`, and `{phalcon()}`.

The mount is a Laravel route registered ahead of the CMS's parser fallback:
`/app/...` never reaches the document tree, and the request the handler sees is
the real one (`$app->request` reads the same superglobals). Whatever the handler
produces — a Phalcon `Response`, a string, an array, printed output — becomes the
Laravel response the CMS sends.
