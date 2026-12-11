# The demo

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
