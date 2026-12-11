# Replacing the CMS front end

```php
'frontend' => ['takeover' => true],
```

## See it in action

[![Front controller](https://raw.githubusercontent.com/elcreator/videoassets/main/aPhalcon/02-front-controller.webp)](https://raw.githubusercontent.com/elcreator/videoassets/main/aPhalcon/02-front-controller.mp4)

[![Takeover and fallback](https://raw.githubusercontent.com/elcreator/videoassets/main/aPhalcon/08-takeover-fallback.webp)](https://raw.githubusercontent.com/elcreator/videoassets/main/aPhalcon/08-takeover-fallback.mp4)

[![Weblink and 404 page](https://raw.githubusercontent.com/elcreator/videoassets/main/aPhalcon/12-weblink-and-404-page.webp)](https://raw.githubusercontent.com/elcreator/videoassets/main/aPhalcon/12-weblink-and-404-page.mp4)

With this on, Phalcon answers every front-end request and the CMS renders
only the manager (its own entry point, `manager/index.php`, never touched).
A request path is resolved to a document the way the CMS would resolve it —
`site_start` for `/`, `?id=N`, or the alias path with `friendly_url_prefix` /
`friendly_url_suffix` stripped and `use_alias_path` honoured — and the
document is rendered from its template's `views/<templatealias>.latte`, with
the content table's columns and the document's TVs as plain variables:

```latte
{extends 'layout.latte'}
{block content}
    <h1>{$pagetitle}</h1>
    <p>{$description}</p>
    {$content|links}
    <a href="{phalcon('cms')->url($parent)}">up</a>
{/block}
```

The template is Latte, and the CMS parser does not run over it: `{{chunk}}`,
`[[snippet]]` and `[*tv*]` written in the template are text. What a page needs
beyond its own row it asks Phalcon for through `{phalcon()}`. Weblinks
redirect, unpublished and deleted documents are misses, and a miss renders the
`error_page` document with a 404.

Before the view renders, the document becomes the core's current one, as the
parser would make it: `evo()->documentObject` (its fields, and its TVs in the
core's `[name, value, display, display_params, type]` shape),
`documentIdentifier` and `documentMethod`. Snippets that read the current page,
aLatteX's `evoTv()` and the `|evo` filter work from there.

A TV whose value is an `@` binding (`@INHERIT`, `@CHUNK`, `@DOCUMENT`,
`@SELECT`, `@EVAL`, `@FILE`, `@DIRECTORY`) reaches the view evaluated, by the
core's own `ProcessTVCommand()` - the function the parser calls when it
outputs a TV - with the same `enable_bindings` setting and the same guards. A
`@SELECT` recordset becomes the core's `a==b||c==d` text. Display widgets are
not applied: a TV is a value here, its markup is the template's.

Rich-text fields get two filters, both printing the field as markup:

| Filter | What it resolves |
|---|---|
| `{$content\|links}` | `[~id~]` (what the manager's link picker writes; numeric ids only, as the parser reads them), `[(site_url)]`, `[(base_url)]` |
| `{$content\|evo}` | everything the parser resolves: `{{chunks}}`, `[[snippets]]` and `[!snippets!]` (all run, nothing here is page-cached), `[*fields*]` and TVs of the page (bindings and display widgets included), `[(settings)]`, `[+placeholders+]`, output modifiers when `enable_filter` is on, and `[~id~]` |

`|evo` costs a parser pass per field and runs the snippets editors put there,
as the CMS would; keep it for fields where editors use CMS tags, and `|links`
for plain rich text. In PHP: `$cms->links($html)` and `$cms->parse($html)`.

Menus, sidebars and breadcrumbs come from the same repository:

```latte
{var $documents = phalcon('site')->documents()}
<nav>
    <a n:foreach="$documents->children(0, true) as $item" href="{phalcon('cms')->url($item['id'])}">{$item['menutitle'] ?: $item['pagetitle']}</a>
</nav>
{foreach array_reverse($documents->ancestors((int) $id)) as $ancestor}…{/foreach}
```

`children($parent, $menuOnly)` lists the live children in menu order (with
`$menuOnly`, without the ones hidden from the menu); `ancestors($id)` lists the
ids above a document, its parent first.

The reads go through the DI's `db` — `Frontend\Documents` is a small
repository over `site_content`, `site_templates` and the TV tables — so the
front end runs on Phalcon's connection with the CMS's credentials, and the
same object is the DI's `site` service, for a route that wants a page:

```php
$app->get('/latest', function () use ($app) {
    return $app->site->document((int) $app->documents->latest(1)[0]->id);
});
```

**`fallback`** (default `true`) is the escape hatch: a document whose template
has no view file — one still held in the database — and a miss whose
`error_page` cannot be rendered are handed back to the CMS parser, by the
`NotFoundHttpException` that `Core::processRoutes()` answers with
`executeParser()`. A site can move templates to Latte one at a time. With
`fallback => false` those are a plain 500 / 404 from Phalcon and the parser
never runs. Every response the front controller produces carries
`X-Rendered-By: aPhalcon`.

A private document (`privateweb`) is never rendered here. It goes to the parser,
which checks the visitor and answers with `unauthorized_page`; with
`fallback => false` it is a 404, so a site that restricts documents to web users
keeps `fallback` on.

What the parser did that this does not: the page cache and the document-level
plugin events (`OnLoadWebDocument`, `OnWebPagePrerender`, …). A site that needs
them for some documents keeps `fallback` on and their templates in the database.
