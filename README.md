# jdz/cspmaker

Build **Content Security Policy** header strings without forgetting a directive.

The whole point: a third party like Matomo needs to be whitelisted in `script-src`
**and** `img-src` **and** `connect-src`. Hand-list those and you will eventually
forget one — and the browser silently blocks the request. cspMaker gives you one
source of truth for the CSP directive vocabulary, plus reusable **integration
recipes** that know every directive a service touches.

```
composer require jdz/cspmaker
```

Requires PHP 8.5+, tested on 8.5 and 8.6. On PHP 8.2 to 8.4, use the 1.2 line (`^1.2`), which still
gets fixes; see [UPGRADE.md](UPGRADE.md). Zero runtime dependencies (`symfony/yaml` ^7.4.23 is only
needed for `CspBuilder::fromYaml()`).

## Three ways in, one header out

### 1. Fluent builder

```php
use JDZ\CspMaker\CspBuilder;

$csp = CspBuilder::create()
    ->defaultSrc("'none'")
    ->scriptSrc('self', 'unsafe-inline')
    ->styleSrc('self', 'unsafe-inline')
    ->fontSrc('self', 'data')
    ->imgSrc('self', 'data')
    ->connectSrc('self')
    ->matomo('piwik.example.com')   // script + img + connect + frame, atomically
    ->build();

// default-src 'none'; script-src 'self' 'unsafe-inline' piwik.example.com; …
```

`->allowHost($host, ['script','img','connect'])` is the low-level primitive when
there's no recipe: one host across many directives in a single call.

### 2. Config array or YAML file

```php
$csp = CspBuilder::fromYaml('config/csp.yml')->build();
```

```yaml
# config/csp.yml
policy:
  default-src: [self]
  script-src:  [self, unsafe-inline]
  img-src:     [self, data]
  connect-src: [self]
integrations:
  - matomo: piwik.example.com
  - googleFonts
```

`fromArray()` accepts the same structured shape, or a flat `directive => sources` map.

Config rules:

- A directive takes a string (`"'self' data:"`, split on spaces) or a list of strings. A nested
  list throws. An int or a float is taken as its string (`report-to: 1`).
- A standalone directive (`upgrade-insecure-requests`) is on with `true`, `null` or any value,
  off with `false` (or an empty string or list).
- `integrations` is a list of names or `name: options` entries, or a map `name: options`:
  `null` / `true` = the recipe's defaults, `false` = skip it, a list = its options, any other
  value = its first option (`matomo: piwik.example.com`).

```yaml
integrations:
  matomo: { host: piwik.example.com }
  googleFonts: true
  youtube: false
```

### 3. Named integration recipes

`matomo($host)`, `googleFonts()`, `googleAnalytics()`, `googleTagManager()`,
`youtube()`, `recaptcha()`, `stripe()` — each expands to exactly the directives
that service requires. Ship your own by implementing `IntegrationInterface` and
registering it:

```php
CspBuilder::create()->registerIntegration(new MyWidget())->with('my-widget');
```

## The rest of the builder

- `add($directive, $sources)` keeps what is there, `set()` replaces it, `remove($directive)`
  drops a directive and `remove($directive, $sources)` only those sources.
- `lockedDownDefaults()` — `default-src 'self'; object-src 'none'; base-uri 'self'; frame-ancestors 'self'`.
- `allowInline(...$directives)` adds `'unsafe-inline'` (default: `script-src` and `style-src`),
  `allowEval(...$directives)` adds `'unsafe-eval'` (default: `script-src`).
- `upgradeInsecureRequests($on = true)`, `reportUri($uri)`, `reportTo($group)`.
- `with($name, $options)` applies a registered recipe by name; `integrations($list)` takes the
  config forms above.
- `policy()` returns the live `Policy`: `has()`, `get()` (the collapsed tokens of a directive),
  `covers()` (set, or a fetch directive backed by `default-src`), `toArray()`, `lint()`, `build()`.
  A `Policy` is mutable; a policy given to two builders is shared (clone it to fork).
- `CspBuilder` and `Policy` can be extended: the fluent methods and `create()`, `fromArray()`,
  `fromYaml()` return the subclass.

## Niceties

- **Short aliases** — `script` ↔ `script-src`, `img` ↔ `img-src`, …
- **Token normalization** — `self` → `'self'`, `data` → `data:`, nonces/hashes quoted.
- **Validation** — adding a source to a misspelled directive throws instead of silently vanishing.
- **`'none'` collapse**, dedup, and a stable canonical render order.
- **`default-src` seeding** — a fetch directive created on the fly by `add()`, an integration or `allowInline()` starts from `default-src`'s sources (creating `script-src` would otherwise stop the `default-src` fallback and block the site's own scripts). Not with `set()`, not when `'none'` is added, not for `base-uri` / `form-action` / `frame-ancestors`, and only once `default-src` is there. The seed never carries `'unsafe-inline'`, `'unsafe-eval'` or `'strict-dynamic'`.
- **`report-to`** names one reporting group: the last one given.
- **`lint()`** — advisories: missing `default-src`; a fetch directive without `'self'` while `default-src` has it; `'unsafe-inline'`, and `'unsafe-inline'` next to a nonce or hash; unconstrained `object-src`; a directive present but empty (`report-to` included); `prefetch-src` (removed from the specification), `block-all-mixed-content` (deprecated), `report-uri` without `report-to`.

## Changelog

See [CHANGELOG.md](CHANGELOG.md). Upgrading from 1.x: [UPGRADE.md](UPGRADE.md).

## Used by

[`jdz/htaccessmaker`](https://jdz.joffreydemetz.com/htaccessmaker)'s `CspContainer`
delegates to cspMaker to emit the `Content-Security-Policy` header.
