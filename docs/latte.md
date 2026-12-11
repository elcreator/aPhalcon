# Phalcon services on a CMS page

Every Latte template aLatteX renders — a template held in the database, or a
file the manager's *Template code → In a file → Latte* switch made — gets the
`{phalcon()}` function:

## See it in action

[![Phalcon services in Latte](https://raw.githubusercontent.com/elcreator/videoassets/main/aPhalcon/03-phalcon-services-in-latte.webp)](https://raw.githubusercontent.com/elcreator/videoassets/main/aPhalcon/03-phalcon-services-in-latte.mp4)

[![links and evo filters](https://raw.githubusercontent.com/elcreator/videoassets/main/aPhalcon/10-links-evo-filters.webp)](https://raw.githubusercontent.com/elcreator/videoassets/main/aPhalcon/10-links-evo-filters.mp4)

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
