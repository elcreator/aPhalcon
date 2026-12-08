# Phalcon services on a CMS page

Every Latte template aLatteX renders — a template held in the database, or a
file the manager's *Template code → In a file → Latte* switch made — gets the
`{phalcon()}` function:

```latte
<h1>{$pagetitle}</h1>
<p>{phalcon('greeter')->greet($pagetitle)}</p>

<ul>
    <li n:foreach="phalcon('articles')->latest(5) as $article">
        <a href="{$evo->makeUrl($article->document_id)}">{$article->title}</a>
    </li>
</ul>

{var $di = phalcon()}
```

To keep the CMS's parser off a file template entirely, so `{{chunk}}` and
`[*field*]` are just text, set aLatteX's switch:

```php
// core/custom/config/alattex.php
return ['evo_tags' => false];
```

Document fields are still there as plain variables — that is aLatteX's own
`renderView()`, not the parser.
